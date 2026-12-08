<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTemplateRequest extends FormRequest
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
        $maxKb = (int) config('certificate.max_template_kb', 5120);

        return [
            'title' => ['required', 'string', 'max:150'],
            'image' => ['required', 'image', 'mimes:png,jpg,jpeg', "max:{$maxKb}"],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul template wajib diisi.',
            'title.max' => 'Judul template maksimal :max karakter.',
            'image.required' => 'File gambar template wajib diunggah.',
            'image.image' => 'File yang diunggah harus berupa gambar.',
            'image.mimes' => 'Format gambar harus PNG, JPG, atau JPEG.',
            'image.max' => 'Ukuran gambar maksimal 5 MB.',
        ];
    }
}
