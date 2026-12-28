<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The manufacturer's representative writes to the super admin: a new product, a new spare part, news. */
class ProducerMessage extends Model
{
    use Concerns\HiddenInEmulation;

    /** type => name for the admin; the producer's names are in the language files (producer_messages) */
    public const TYPES = ['product' => 'Yangi mahsulot', 'part' => 'Yangi ehtiyot qism', 'news' => 'Yangilik', 'other' => 'Boshqa'];

    protected $fillable = ['user_id', 'type', 'subject', 'body', 'file', 'file_name', 'read_at', 'reply', 'replied_at'];

    protected $casts = ['read_at' => 'datetime', 'replied_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
