<?php

namespace App\Models;

use App\Enums\EmailStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Certificate extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_role_id',
        'event_participant_id',
        'certificate_number',
        'participant_name',
        'participant_email',
        'pdf_path',
        'email_status',
        'email_error',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'email_status' => EmailStatus::class,
            'sent_at' => 'datetime',
        ];
    }

    public function eventRole(): BelongsTo
    {
        return $this->belongsTo(EventRole::class);
    }

    public function eventParticipant(): BelongsTo
    {
        return $this->belongsTo(EventParticipant::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->email_status?->label() ?? 'Pending';
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return $this->email_status?->badgeClass() ?? EmailStatus::Pending->badgeClass();
    }

    public function getMaskedEmailAttribute(): string
    {
        $parts = explode('@', $this->participant_email);
        if (count($parts) !== 2) {
            return $this->participant_email;
        }

        [$local, $domain] = $parts;
        $visible = mb_substr($local, 0, min(2, mb_strlen($local)));

        return $visible . '***@' . $domain;
    }
}
