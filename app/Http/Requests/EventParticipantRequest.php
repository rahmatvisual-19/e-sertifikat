<?php

namespace App\Http\Requests;

use App\Models\EventParticipant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EventParticipantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $name = is_string($this->name)
            ? preg_replace('/\s+/', ' ', trim($this->name))
            : $this->name;

        $email = is_string($this->email) && trim($this->email) !== ''
            ? mb_strtolower(trim($this->email))
            : null;

        $notes = is_string($this->notes) && trim($this->notes) !== ''
            ? trim($this->notes)
            : null;

        $this->merge([
            'name' => $name,
            'email' => $email,
            'notes' => $notes,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var EventParticipant|null $participant */
        $participant = $this->route('participant');
        $participantId = $participant?->id;
        $isClaimed = $participant?->is_claimed ?? false;

        return [
            'event_role_id' => [
                'required',
                'integer',
                Rule::exists('event_roles', 'id'),
                function (string $attribute, mixed $value, \Closure $fail) use ($participant, $isClaimed) {
                    if ($isClaimed && $participant && (int) $value !== (int) $participant->event_role_id) {
                        $fail('Role peserta tidak dapat diubah karena sertifikat sudah diklaim.');
                    }
                },
            ],
            'name' => [
                'required',
                'string',
                'min:3',
                'max:100',
                function (string $attribute, mixed $value, \Closure $fail) use ($participant, $isClaimed, $participantId) {
                    if ($isClaimed && $participant && (string) $value !== $participant->name) {
                        $fail('Nama peserta tidak dapat diubah karena sertifikat sudah diklaim. Cabut klaim terlebih dahulu bila ingin mengganti nama.');
                        return;
                    }

                    $roleId = (int) $this->input('event_role_id');
                    $duplicate = EventParticipant::query()
                        ->where('event_role_id', $roleId)
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower((string) $value)])
                        ->when($participantId, fn ($q) => $q->where('id', '!=', $participantId))
                        ->exists();

                    if ($duplicate) {
                        $fail('Nama peserta ini sudah terdaftar pada role yang dipilih. Gunakan pembeda (mis. divisi/instansi) jika ada dua orang bernama sama.');
                    }
                },
            ],
            'email' => ['nullable', 'string', 'email', 'max:150'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'event_role_id.required' => 'Role event wajib dipilih.',
            'event_role_id.exists' => 'Role event tidak valid.',
            'name.required' => 'Nama peserta wajib diisi.',
            'name.min' => 'Nama peserta minimal :min karakter.',
            'name.max' => 'Nama peserta maksimal :max karakter.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal :max karakter.',
            'notes.max' => 'Catatan maksimal :max karakter.',
        ];
    }
}
