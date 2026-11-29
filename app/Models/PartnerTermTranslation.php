<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerTermTranslation extends Model
{
    protected $fillable = ['partner_term_id', 'lang', 'title', 'body'];

    public function term(): BelongsTo
    {
        return $this->belongsTo(PartnerTerm::class, 'partner_term_id');
    }
}
