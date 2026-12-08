<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkParticipantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'event_role_id' => ['required', 'integer', Rule::exists('event_roles', 'id')],
            'names' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $lines = preg_split('/\r\n|\r|\n/', (string) $value) ?: [];
                    $nonEmpty = array_filter($lines, fn (string $line) => trim($line) !== '');

                    if (count($nonEmpty) === 0) {
                        $fail('Masukkan minimal satu nama peserta.');
                        return;
                    }

                    if (count($nonEmpty) > 500) {
                        $fail('Maksimal 500 baris nama per pengiriman (saat ini ' . count($nonEmpty) . ' baris).');
                    }
                },
            ],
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
            'names.required' => 'Daftar nama peserta wajib diisi.',
        ];
    }
}
