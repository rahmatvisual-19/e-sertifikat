<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventRole extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code_prefix',
        'last_sequence',
        'certificate_template_id',
        'is_active',
        'email_subject',
        'email_message',
    ];

    protected function casts(): array
    {
        return [
            'last_sequence' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function certificateTemplate(): BelongsTo
    {
        return $this->belongsTo(CertificateTemplate::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function eventParticipants(): HasMany
    {
        return $this->hasMany(EventParticipant::class);
    }

    public function scopeClaimable(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->whereNotNull('certificate_template_id')
            ->whereHas('eventParticipants');
    }
}
