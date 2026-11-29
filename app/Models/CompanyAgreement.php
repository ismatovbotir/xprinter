<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyAgreement extends Model
{
    protected $fillable = ['company_id', 'partner_term_id', 'user_id', 'accepted_at', 'ip', 'user_agent'];

    protected $casts = ['accepted_at' => 'datetime'];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(PartnerTerm::class, 'partner_term_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
