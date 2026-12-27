<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiSetting;
use App\Models\AiUsage;
use App\Models\Product;
use App\Services\Ai\AiException;
use App\Services\Ai\ContentWriter;
use App\Services\Ai\SalesAssistant;
use App\Services\Chatbot\ChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AiController extends Controller
{
    public function edit(): View
    {
        $settings = AiSetting::current();

        $today = AiUsage::where('created_at', '>=', now()->startOfDay())->get();
        $month = AiUsage::where('created_at', '>=', now()->subDays(30))->get();

        $usage = [
            'today_calls' => $today->count(),
            'today_cost' => $today->sum(fn (AiUsage $u) => $u->cost()),
            'month_calls' => $month->count(),
            'month_cost' => $month->sum(fn (AiUsage $u) => $u->cost()),
            'month_failed' => $month->where('ok', false)->count(),
            'by_feature' => $month->groupBy('feature')->map->count(),
        ];

        return view('admin.ai.edit', [
            'settings' => $settings,
            'usage' => $usage,
            'hasKey' => (bool) $settings->resolvedKey(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'model' => ['required', Rule::in(array_keys(AiSetting::MODELS))],
            'bot_instructions' => ['nullable', 'string', 'max:4000'],
            'daily_limit' => ['required', 'integer', 'min:0', 'max:100000'],
            'daily_budget_usd' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'customer_daily_messages' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ]);

        $settings = AiSetting::current();
        $settings->fill([
            'enabled' => $request->boolean('enabled'),
            'bot_telegram' => $request->boolean('bot_telegram'),
            'bot_web' => $request->boolean('bot_web'),
            'content_tools' => $request->boolean('content_tools'),
            'model' => $data['model'],
            'bot_instructions' => $data['bot_instructions'] ?? null,
            'daily_limit' => $data['daily_limit'],
            'daily_budget_usd' => $data['daily_budget_usd'] ?? $settings->daily_budget_usd ?? 5,
            'customer_daily_messages' => $data['customer_daily_messages'] ?? $settings->customer_daily_messages ?? 30,
        ]);

        $settings->save();
        AiSetting::forgetCache();
        SalesAssistant::forgetCache();

        return redirect()->route('admin.ai.edit')->with('success', 'AI sozlamalari saqlandi');
    }

    /** Ask the bot a question the way a buyer would, without saving anything for the inbox. */
    public function test(Request $request, SalesAssistant $assistant): JsonResponse
    {
        $data = $request->validate(['question' => ['required', 'string', 'max:1000']]);

        if (! $assistant->available('telegram') && ! $assistant->available('web')) {
            return response()->json(['ok' => false, 'message' => "AI yoqilmagan, .env da ANTHROPIC_API_KEY yo'q, bot kanallari o'chiq yoki kunlik limit tugagan."]);
        }

        try {
            $answer = $assistant->answer($data['question'], ChatbotService::detectLang($data['question']),
                $assistant->available('telegram') ? 'telegram' : 'web');
        } catch (AiException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }

        return response()->json([
            'ok' => true,
            'answer' => $answer ?? '→ Bot savolni administratorga uzatadi (operator kerak).',
        ]);
    }

    /** Draft texts for a content form (see ContentWriter::FORMS). Nothing is saved: the admin reviews the form. */
    public function generate(Request $request, ContentWriter $writer): JsonResponse
    {
        $data = $request->validate([
            'form' => ['required', Rule::in(array_keys(ContentWriter::FORMS))],
            'topic' => ['nullable', 'string', 'max:1000'],
            'context' => ['nullable', 'array', 'max:10'],
            'context.*' => ['nullable', 'string', 'max:2000'],
            'current' => ['nullable', 'array', 'max:10'],
            'current.*' => ['nullable', 'string', 'max:10000'],
        ]);

        if (! $writer->available()) {
            return response()->json(['ok' => false, 'message' => "AI yordamchi o'chiq yoki kunlik limit tugagan. Tekshiring: AI sozlamalari."], 422);
        }

        $current = array_intersect_key($data['current'] ?? [], ContentWriter::FORMS[$data['form']]);

        if (! array_filter([$data['topic'] ?? null, ...array_values($data['context'] ?? []), ...array_values($current)])) {
            return response()->json(['ok' => false, 'message' => 'Mavzuni yozing.'], 422);
        }

        try {
            $draft = $writer->form($data['form'], trim($data['topic'] ?? ''), $data['context'] ?? [], $current);
        } catch (AiException) {
            // Details are already in the log (Claude::ask reports them).
            return response()->json(['ok' => false, 'message' => "AI javob bermadi. Birozdan keyin qayta urinib ko'ring."], 502);
        }

        return response()->json(['ok' => true, 'draft' => $draft]);
    }

    /** Draft a knowledge-base article in three languages. */
    public function kbDraft(Request $request, ContentWriter $writer): JsonResponse
    {
        $data = $request->validate([
            'topic' => ['required', 'string', 'max:500'],
            'type' => ['required', Rule::in(['troubleshooting', 'settings', 'driver', 'tool', 'glossary', 'faq'])],
            'products' => ['nullable', 'array'],
            'products.*' => ['integer', 'exists:products,id'],
        ]);

        if (! $writer->available()) {
            return response()->json(['ok' => false, 'message' => "AI yordamchi o'chiq. Yoqish: AI sozlamalari."], 422);
        }

        try {
            $models = Product::whereIn('id', $data['products'] ?? [])->pluck('model_number')->all();
            $draft = $writer->kbArticle($data['topic'], $data['type'], $models);
        } catch (AiException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 502);
        }

        return response()->json(['ok' => true, 'draft' => $draft]);
    }
}
