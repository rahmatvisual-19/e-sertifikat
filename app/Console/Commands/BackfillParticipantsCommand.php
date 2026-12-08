<?php

namespace App\Console\Commands;

use App\Models\Certificate;
use App\Models\EventParticipant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BackfillParticipantsCommand extends Command
{
    protected $signature = 'participants:backfill';

    protected $description = 'Membuat record event_participants dari sertifikat lama dan menautkan event_participant_id secara idempotent.';

    public function handle(): int
    {
        $certificates = Certificate::query()
            ->whereNull('event_participant_id')
            ->orderBy('id')
            ->get();

        if ($certificates->isEmpty()) {
            $this->info('Tidak ada sertifikat lama tanpa event_participant_id. Tidak ada perubahan dilakukan.');
            return self::SUCCESS;
        }

        $createdCount = 0;
        $linkedCount = 0;
        $conflicts = [];

        foreach ($certificates as $certificate) {
            $normalizedName = (string) preg_replace('/\s+/', ' ', trim($certificate->participant_name));
            if ($normalizedName === '') {
                $conflicts[] = "Sertifikat #{$certificate->id} ({$certificate->certificate_number}): nama peserta kosong.";
                continue;
            }

            DB::transaction(function () use ($certificate, $normalizedName, &$createdCount, &$linkedCount, &$conflicts) {
                $participant = EventParticipant::query()
                    ->where('event_role_id', $certificate->event_role_id)
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($normalizedName)])
                    ->first();

                if (! $participant) {
                    $participant = EventParticipant::create([
                        'event_role_id' => $certificate->event_role_id,
                        'name' => $normalizedName,
                        'email' => $certificate->participant_email,
                        'notes' => 'Backfill dari sertifikat lama',
                    ]);
                    $createdCount++;
                }

                $alreadyLinked = Certificate::query()
                    ->where('event_participant_id', $participant->id)
                    ->exists();

                if ($alreadyLinked) {
                    $conflicts[] = "Sertifikat #{$certificate->id} ({$certificate->certificate_number}) — nama \"{$normalizedName}\" pada role #{$certificate->event_role_id} sudah tertaut ke sertifikat lain.";
                    return;
                }

                $certificate->update([
                    'event_participant_id' => $participant->id,
                ]);
                $linkedCount++;
            });
        }

        $this->info("Backfill selesai: {$createdCount} peserta baru dibuat, {$linkedCount} sertifikat ditautkan, " . count($conflicts) . ' konflik.');

        if ($conflicts !== []) {
            $this->warn('Daftar konflik yang dilewati (data tetap utuh):');
            foreach ($conflicts as $conflict) {
                $this->line(' - ' . $conflict);
            }
        }

        return self::SUCCESS;
    }
}
