<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int    $kb_article_id
 * @property string $lang
 * @property string $title
 * @property string|null $excerpt
 * @property string $body
 */
class KbArticleTranslation extends Model
{
    protected $table = 'kb_article_translations';

    protected $fillable = ['kb_article_id', 'lang', 'title', 'excerpt', 'body'];

    public function article(): BelongsTo
    {
        return $this->belongsTo(KbArticle::class, 'kb_article_id');
    }

    /** Body cleaned by an allow-list sanitizer (no scripts, event handlers or javascript: links). */
    public function safeBody(): string
    {
        return \App\Support\SafeHtml::clean($this->body);
    }

    /** Plain text for meta descriptions, search snippets and the chatbot. */
    public function plainText(): string
    {
        return trim(preg_replace('/\s+/u', ' ', strip_tags($this->safeBody())) ?? '');
    }
}
