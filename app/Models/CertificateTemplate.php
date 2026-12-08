<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class CertificateTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'image_path',
        'name_x',
        'name_y',
        'name_font_size',
        'name_color',
        'name_font_family',
        'name_font_weight',
        'name_font_style',
        'number_x',
        'number_y',
        'number_font_size',
        'number_color',
        'number_font_family',
        'number_font_weight',
        'number_font_style',
        'custom_font_path',
        'custom_font_name',
        'text_layers',
        'number_format',
    ];

    protected function casts(): array
    {
        return [
            'name_x' => 'float',
            'name_y' => 'float',
            'name_font_size' => 'integer',
            'number_x' => 'float',
            'number_y' => 'float',
            'number_font_size' => 'integer',
            'text_layers' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $template) {
            if (empty($template->slug)) {
                $template->slug = static::generateUniqueSlug($template->title);
            }
        });

        static::updating(function (self $template) {
            if (empty($template->slug)) {
                $template->slug = static::generateUniqueSlug($template->title, $template->id);
            }
        });
    }

    public static function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'sertifikat';
        $slug = $base;
        $counter = 2;

        while (static::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()
        ) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    public function eventRoles(): HasMany
    {
        return $this->hasMany(EventRole::class);
    }

    public function getImageUrlAttribute(): string
    {
        return '/storage/' . ltrim($this->image_path, '/');
    }

    public function getCustomFontUrlAttribute(): ?string
    {
        if (! $this->custom_font_path) {
            return null;
        }

        return '/storage/' . ltrim($this->custom_font_path, '/');
    }

    /**
     * Kembalikan daftar layer teks aktif (menggunakan text_layers JSON jika ada, atau fallback ke kolom legacy).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getResolvedTextLayersAttribute(): array
    {
        if (is_array($this->text_layers) && count($this->text_layers) > 0) {
            return array_values($this->text_layers);
        }

        $sampleNumber = sprintf('001/PAN/%s/%s', config('certificate.event_code', 'EVENT'), date('Y'));

        return [
            [
                'id' => 'layer_number',
                'key' => 'number',
                'label' => 'No. Sertifikat',
                'sample' => $sampleNumber,
                'x' => (float) ($this->number_x ?? 50),
                'y' => (float) ($this->number_y ?? 40),
                'font_family' => (string) ($this->number_font_family ?: 'poppins'),
                'font_size' => (int) ($this->number_font_size ?? 16),
                'color' => (string) ($this->number_color ?: '#333333'),
                'font_weight' => (string) ($this->number_font_weight ?: 'normal'),
                'font_style' => (string) ($this->number_font_style ?: 'normal'),
                'text_align' => 'center',
            ],
            [
                'id' => 'layer_name',
                'key' => 'name',
                'label' => 'Nama',
                'sample' => 'CONTOH NAMA PESERTA',
                'x' => (float) ($this->name_x ?? 50),
                'y' => (float) ($this->name_y ?? 50),
                'font_family' => (string) ($this->name_font_family ?: 'poppins'),
                'font_size' => (int) ($this->name_font_size ?? 32),
                'color' => (string) ($this->name_color ?: '#000000'),
                'font_weight' => (string) ($this->name_font_weight ?: 'bold'),
                'font_style' => (string) ($this->name_font_style ?: 'normal'),
                'text_align' => 'center',
            ],
        ];
    }
}
