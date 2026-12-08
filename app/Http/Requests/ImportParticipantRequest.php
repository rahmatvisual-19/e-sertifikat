<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportParticipantRequest extends FormRequest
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
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'csv_file.required' => 'File CSV wajib dipilih.',
            'csv_file.file' => 'Upload harus berupa file yang valid.',
            'csv_file.mimes' => 'Format file harus .csv atau .txt.',
            'csv_file.max' => 'Ukuran file CSV maksimal 2 MB.',
        ];
    }
}
