<?php

namespace App\Http\Requests;

use App\Models\EventRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClaimCertificateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $email = is_string($this->participant_email)
            ? mb_strtolower(trim($this->participant_email))
            : $this->participant_email;

        $this->merge([
            'participant_email' => $email,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'website' => ['nullable', 'max:0'],
            'event_role_id' => [
                'required',
                'integer',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $valid = EventRole::query()
                        ->claimable()
                        ->whereKey((int) $value)
                        ->exists();

                    if (! $valid) {
                        $fail('Role yang dipilih tidak tersedia, belum memiliki template, atau belum memiliki peserta terdaftar.');
                    }
                },
            ],
            'event_participant_id' => [
                'required',
                'integer',
                Rule::exists('event_participants', 'id')
                    ->where('event_role_id', (int) $this->input('event_role_id')),
            ],
            'participant_email' => ['required', 'string', 'email:rfc,dns', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'website.max' => 'Permintaan tidak valid.',
            'event_role_id.required' => 'Silakan pilih peran/role Anda pada event.',
            'event_participant_id.required' => 'Silakan pilih nama Anda dari daftar peserta.',
            'event_participant_id.exists' => 'Nama peserta yang dipilih tidak sesuai dengan role yang dipilih.',
            'participant_email.required' => 'Alamat email wajib diisi.',
            'participant_email.email' => 'Format alamat email tidak valid atau domain tidak ditemukan.',
            'participant_email.max' => 'Alamat email maksimal :max karakter.',
        ];
    }
}
