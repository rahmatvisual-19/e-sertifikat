<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class EventParticipant extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_role_id',
        'name',
        'assigned_certificate_number',
        'email',
        'notes',
        'custom_fields',
    ];

    protected function casts(): array
    {
        return [
            'custom_fields' => 'array',
        ];
    }

    protected function name(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => $value !== null
                ? (string) preg_replace('/\s+/', ' ', trim($value))
                : null,
        );
    }

    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => ($value !== null && trim($value) !== '')
                ? mb_strtolower(trim($value))
                : null,
        );
    }

    public function eventRole(): BelongsTo
    {
        return $this->belongsTo(EventRole::class);
    }

    public function certificate(): HasOne
    {
        return $this->hasOne(Certificate::class);
    }

    public function getIsClaimedAttribute(): bool
    {
        if ($this->relationLoaded('certificate')) {
            return $this->certificate !== null;
        }

        if (array_key_exists('certificate_exists', $this->attributes)) {
            return (bool) $this->attributes['certificate_exists'];
        }

        return $this->certificate()->exists();
    }

    public function scopeUnclaimed(Builder $query): Builder
    {
        return $query->whereDoesntHave('certificate');
    }

    public function scopeClaimed(Builder $query): Builder
    {
        return $query->whereHas('certificate');
    }
}
