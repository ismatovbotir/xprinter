<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** A certificate the manufacturer's representative attached to a dealer. The file is on the private disk. */
class CompanyCertificate extends Model
{
    use Concerns\HiddenInEmulation, LogsActivity;

    protected $fillable = ['company_id', 'user_id', 'title', 'number', 'valid_until', 'file', 'file_name'];

    protected $casts = ['valid_until' => 'date'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['company_id', 'title', 'number', 'valid_until'])->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function isExpired(): bool
    {
        return $this->valid_until !== null && $this->valid_until->toDateString() < now('Asia/Tashkent')->toDateString();
    }

    public function download(): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($this->file), 404);

        return Storage::disk('local')->download($this->file, preg_replace('~[/\\\\%]~', '-', $this->file_name));
    }
}
