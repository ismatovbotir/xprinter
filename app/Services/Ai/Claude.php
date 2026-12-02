<?php

namespace App\Services\Ai;

use Anthropic\Client;
use Anthropic\Core\Exceptions\AnthropicException;
use App\Models\AiSetting;
use App\Models\AiUsage;

/**
 * Thin wrapper over the Anthropic PHP SDK: applies the admin switches, the daily
 * call limit and usage logging, and turns every failure into an AiException so
 * callers can fall back to the rule-based bot.
 */
class Claude
{
    public const FEATURES = ['bot_telegram', 'bot_web', 'content'];

    private ?Client $client = null;

    public function settings(): AiSetting
    {
        return AiSetting::current();
    }

    /** Is this feature switched on, configured and under today's limit? */
    public function available(string $feature): bool
    {
        $s = $this->settings();

        $featureOn = match ($feature) {
            'bot_telegram' => $s->bot_telegram,
            'bot_web' => $s->bot_web,
            'content' => $s->content_tools,
            default => false,
        };

        return $s->enabled && $featureOn && $s->resolvedKey() && ! $this->overLimit();
    }

    public function overLimit(): bool
    {
        $s = $this->settings();

        if ($s->daily_limit > 0 && AiUsage::where('created_at', '>=', now()->startOfDay())->count() >= $s->daily_limit) {
            return true;
        }

        // Spend cap in USD (estimate from token counts); 0 = no cap. Cached briefly: summed per row by model price.
        $budget = (float) ($s->daily_budget_usd ?? 0);

        return $budget > 0 && self::todayCost() >= $budget;
    }

    /** Estimated USD spent today, cached for a minute. */
    public static function todayCost(): float
    {
        return \Illuminate\Support\Facades\Cache::remember('ai_today_cost', 60, fn () => (float) AiUsage::where('created_at', '>=', now()->startOfDay())
            ->get()->sum(fn (AiUsage $u) => $u->cost()));
    }

    /**
     * One Messages API call. Returns the text of the answer.
     *
     * @param  array<int, array{type:string, text:string}>|string  $system
     * @param  array<int, array{role:string, content:mixed}>  $messages
     * @param  array<string, mixed>|null  $outputConfig  effort and/or JSON schema format
     */
    public function ask(string $feature, array|string $system, array $messages, int $maxTokens = 2048, ?array $outputConfig = null): string
    {
        if (! $this->available($feature)) {
            throw new AiException('AI is switched off, not configured or over the daily limit.');
        }

        $model = $this->settings()->model;

        try {
            $message = $this->client()->messages->create(
                model: $model,
                maxTokens: $maxTokens,
                system: $system,
                messages: $messages,
                outputConfig: $outputConfig,
                requestOptions: ['timeout' => 60.0, 'maxRetries' => 1],
            );
        } catch (AnthropicException $e) {
            $this->log($feature, $model, ok: false);
            report($e);

            throw new AiException('Claude API error: '.$e->getMessage(), previous: $e);
        }

        $usage = $message->usage;
        $this->log(
            $feature,
            $model,
            input: $usage->inputTokens,
            output: $usage->outputTokens,
            cacheRead: (int) $usage->cacheReadInputTokens,
            cacheWrite: (int) $usage->cacheCreationInputTokens,
            ok: $message->stopReason !== 'refusal',
        );

        if ($message->stopReason === 'refusal') {
            throw new AiException('Claude declined this request.');
        }

        $text = '';
        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $text .= $block->text;
            }
        }

        if (trim($text) === '') {
            throw new AiException('Claude returned an empty answer (stop reason: '.$message->stopReason.').');
        }

        return trim($text);
    }

    /** ask() with a JSON schema; returns the decoded object. */
    public function askJson(string $feature, array|string $system, string $prompt, array $schema, int $maxTokens = 8000, string $effort = 'medium'): array
    {
        $text = $this->ask($feature, $system, [['role' => 'user', 'content' => $prompt]], $maxTokens, [
            'effort' => $effort,
            'format' => ['type' => 'json_schema', 'schema' => $schema],
        ]);

        $data = json_decode($text, true);
        if (! is_array($data)) {
            throw new AiException('Claude returned invalid JSON.');
        }

        return $data;
    }

    private function client(): Client
    {
        return $this->client ??= new Client(apiKey: $this->settings()->resolvedKey());
    }

    private function log(string $feature, string $model, int $input = 0, int $output = 0, int $cacheRead = 0, int $cacheWrite = 0, bool $ok = true): void
    {
        AiUsage::create([
            'feature' => $feature,
            'model' => $model,
            'input_tokens' => $input,
            'output_tokens' => $output,
            'cache_read_tokens' => $cacheRead,
            'cache_write_tokens' => $cacheWrite,
            'ok' => $ok,
        ]);
    }
}
