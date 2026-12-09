<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EventRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $prefix = is_string($this->code_prefix)
            ? strtoupper(trim($this->code_prefix))
            : $this->code_prefix;

        $name = is_string($this->name)
            ? preg_replace('/\s+/', ' ', trim($this->name))
            : $this->name;

        $emailSubject = is_string($this->email_subject) ? trim($this->email_subject) : null;
        $emailMessage = is_string($this->email_message) ? trim($this->email_message) : null;

        $this->merge([
            'name' => $name,
            'code_prefix' => $prefix,
            'certificate_template_id' => $this->certificate_template_id ?: null,
            'is_active' => $this->boolean('is_active'),
            'email_subject' => $emailSubject !== '' ? $emailSubject : null,
            'email_message' => $emailMessage !== '' ? $emailMessage : null,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $roleId = $this->route('role')?->id;
        $templateId = $this->input('certificate_template_id');

        $uniquePerTemplate = function (string $column) use ($roleId, $templateId) {
            return Rule::unique('event_roles', $column)
                ->ignore($roleId)
                ->where(function ($query) use ($templateId) {
                    if ($templateId === null) {
                        $query->whereNull('certificate_template_id');
                    } else {
                        $query->where('certificate_template_id', (int) $templateId);
                    }
                });
        };

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                $uniquePerTemplate('name'),
            ],
            'code_prefix' => [
                'required',
                'string',
                'regex:/^[A-Z0-9]{2,10}$/',
                $uniquePerTemplate('code_prefix'),
            ],
            'certificate_template_id' => [
                'nullable',
                'integer',
                Rule::exists('certificate_templates', 'id'),
            ],
            'is_active' => ['required', 'boolean'],
            'email_subject' => ['nullable', 'string', 'max:200'],
            'email_message' => ['nullable', 'string', 'max:3000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama role wajib diisi.',
            'name.unique' => 'Nama role sudah digunakan pada tujuan sertifikat/template ini.',
            'code_prefix.required' => 'Kode prefix wajib diisi.',
            'code_prefix.regex' => 'Kode prefix harus terdiri dari 2–10 karakter huruf kapital (A–Z) atau angka (0–9).',
            'code_prefix.unique' => 'Kode prefix sudah digunakan oleh role lain pada tujuan sertifikat/template ini.',
            'certificate_template_id.exists' => 'Template sertifikat yang dipilih tidak valid.',
            'email_subject.max' => 'Subjek email maksimal 200 karakter.',
            'email_message.max' => 'Pesan email maksimal 3.000 karakter.',
        ];
    }
}
