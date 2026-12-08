<?php

namespace App\Http\Requests;

use App\Models\CertificateTemplate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->text_layers_json) && trim($this->text_layers_json) !== '') {
            $decoded = json_decode($this->text_layers_json, true);
            if (is_array($decoded)) {
                $this->merge(['text_layers' => $decoded]);
            }
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $maxKb = (int) config('certificate.max_template_kb', 5120);
        $allowedFonts = array_merge(array_keys(config('certificate.fonts', [])), ['custom']);

        /** @var CertificateTemplate|null $template */
        $template = $this->route('template');
        $hasCustomFont = $template && ! empty($template->custom_font_path);
        $uploadingCustomFont = $this->hasFile('custom_font');

        $customFontGuard = function (string $attribute, mixed $value, \Closure $fail) use ($hasCustomFont, $uploadingCustomFont) {
            if ($value === 'custom' && ! $hasCustomFont && ! $uploadingCustomFont) {
                $fail('Unggah file font .ttf kustom terlebih dahulu sebelum memilih Font Kustom.');
            }
        };

        // Mode dinamis (text_layers dikirim dari editor)
        if ($this->has('text_layers')) {
            return [
                'title' => ['required', 'string', 'max:150'],
                'number_format' => ['nullable', 'string', 'max:150'],
                'image' => ['nullable', 'image', 'mimes:png,jpg,jpeg', "max:{$maxKb}"],
                'custom_font' => ['nullable', 'file', 'extensions:ttf', 'max:3072'],
                'text_layers' => ['required', 'array', 'min:1'],
                'text_layers.*.id' => ['required', 'string', 'max:64'],
                'text_layers.*.key' => ['nullable', 'string', 'max:32'],
                'text_layers.*.label' => ['required', 'string', 'max:60'],
                'text_layers.*.sample' => ['nullable', 'string', 'max:200'],
                'text_layers.*.x' => ['required', 'numeric', 'between:0,100'],
                'text_layers.*.y' => ['required', 'numeric', 'between:0,100'],
                'text_layers.*.font_size' => ['required', 'integer', 'between:8,120'],
                'text_layers.*.color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
                'text_layers.*.font_family' => ['required', 'string', Rule::in($allowedFonts), $customFontGuard],
                'text_layers.*.font_weight' => ['required', 'string', Rule::in(['normal', 'bold'])],
                'text_layers.*.font_style' => ['required', 'string', Rule::in(['normal', 'italic'])],
                'text_layers.*.text_align' => ['required', 'string', Rule::in(['left', 'center', 'right'])],
            ];
        }

        // Mode kompatibilitas lama (form legacy)
        return [
            'title' => ['required', 'string', 'max:150'],
            'number_format' => ['nullable', 'string', 'max:150'],
            'image' => ['nullable', 'image', 'mimes:png,jpg,jpeg', "max:{$maxKb}"],
            'custom_font' => ['nullable', 'file', 'extensions:ttf', 'max:3072'],
            'name_x' => ['required', 'numeric', 'between:0,100'],
            'name_y' => ['required', 'numeric', 'between:0,100'],
            'name_font_size' => ['required', 'integer', 'between:8,120'],
            'name_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'name_font_family' => ['nullable', 'string', Rule::in($allowedFonts), $customFontGuard],
            'name_font_weight' => ['nullable', 'string', Rule::in(['normal', 'bold'])],
            'name_font_style' => ['nullable', 'string', Rule::in(['normal', 'italic'])],
            'number_x' => ['required', 'numeric', 'between:0,100'],
            'number_y' => ['required', 'numeric', 'between:0,100'],
            'number_font_size' => ['required', 'integer', 'between:8,120'],
            'number_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'number_font_family' => ['nullable', 'string', Rule::in($allowedFonts), $customFontGuard],
            'number_font_weight' => ['nullable', 'string', Rule::in(['normal', 'bold'])],
            'number_font_style' => ['nullable', 'string', Rule::in(['normal', 'italic'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul template wajib diisi.',
            'image.image' => 'File yang diunggah harus berupa gambar.',
            'image.mimes' => 'Format gambar harus PNG, JPG, atau JPEG.',
            'image.max' => 'Ukuran gambar maksimal 5 MB.',
            'custom_font.extensions' => 'File font kustom harus berformat .ttf.',
            'custom_font.max' => 'Ukuran file font kustom maksimal 3 MB.',
            'text_layers.required' => 'Minimal harus terdapat satu layer teks pada template.',
            'text_layers.min' => 'Minimal harus terdapat satu layer teks pada template.',
        ];
    }
}
