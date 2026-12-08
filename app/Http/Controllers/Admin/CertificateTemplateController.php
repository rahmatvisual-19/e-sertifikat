<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTemplateRequest;
use App\Http\Requests\UpdateTemplateRequest;
use App\Models\CertificateTemplate;
use App\Models\EventParticipant;
use App\Models\EventRole;
use App\Services\CertificateGeneratorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CertificateTemplateController extends Controller
{
    private const A4_LANDSCAPE_RATIO = 297 / 210; // ~1.4143

    public function index(): View
    {
        $templates = CertificateTemplate::query()
            ->withCount('eventRoles')
            ->latest()
            ->get();

        return view('admin.templates.index', compact('templates'));
    }

    public function create(): View
    {
        return view('admin.templates.create');
    }

    public function store(StoreTemplateRequest $request): RedirectResponse
    {
        $file = $request->file('image');
        $path = $file->store('templates', 'public');

        $template = CertificateTemplate::create([
            'title' => $request->validated('title'),
            'image_path' => $path,
        ]);

        $redirect = redirect()
            ->route('admin.templates.edit', $template)
            ->with('success', 'Template berhasil diunggah. Silakan atur posisi teks nama dan nomor sertifikat.');

        if ($warning = $this->checkAspectRatioWarning(Storage::disk('public')->path($path))) {
            $redirect->with('warning', $warning);
        }

        return $redirect;
    }

    public function edit(CertificateTemplate $template, CertificateGeneratorService $service): View
    {
        $sampleNumber = $service->formatCertificateNumber(1, 'PAN', $template->number_format);
        $pageWidthPx = (float) config('certificate.page_width_px', 1122.52);
        $availableFonts = config('certificate.fonts', []);
        $initialLayers = $template->resolved_text_layers;
        $eventCode = (string) config('certificate.event_code', 'EVENT');
        $templateRoles = EventRole::query()
            ->where('certificate_template_id', $template->id)
            ->orderBy('name')
            ->get(['id', 'name', 'code_prefix', 'last_sequence', 'is_active']);

        $eventRoles = $templateRoles->isNotEmpty()
            ? $templateRoles
            : EventRole::query()
                ->orderBy('name')
                ->get(['id', 'name', 'code_prefix', 'last_sequence', 'is_active']);

        // Muat baris spreadsheet awal langsung dari database event_participants milik template ini
        $initialRows = [];
        if ($templateRoles->isNotEmpty()) {
            $dbParticipants = EventParticipant::query()
                ->whereIn('event_role_id', $templateRoles->pluck('id'))
                ->with('eventRole:id,name')
                ->orderBy('event_role_id')
                ->orderBy('id')
                ->get();

            foreach ($dbParticipants as $p) {
                $customFields = is_array($p->custom_fields) ? $p->custom_fields : [];
                $roleName = $p->eventRole?->name ?? '';
                $rowValues = [];

                foreach ($initialLayers as $layer) {
                    $key = mb_strtolower((string) ($layer['key'] ?? ''));
                    $label = (string) ($layer['label'] ?? '');
                    $lblLower = mb_strtolower($label);

                    if ($key === 'name' || str_contains($lblLower, 'nama')) {
                        $rowValues[] = $p->name;
                    } elseif ($key === 'number' || str_contains($lblLower, 'nomor') || str_contains($lblLower, 'no.')) {
                        $rowValues[] = (string) ($p->assigned_certificate_number ?? '');
                    } elseif (array_key_exists($label, $customFields)) {
                        $rowValues[] = (string) $customFields[$label];
                    } elseif ($key === 'role' || str_contains($lblLower, 'peran') || str_contains($lblLower, 'role')) {
                        $rowValues[] = $roleName;
                    } else {
                        $rowValues[] = '';
                    }
                }

                $initialRows[] = [
                    'values' => $rowValues,
                    'role' => $roleName,
                ];
            }
        }

        $aspectWarning = null;
        if (Storage::disk('public')->exists($template->image_path)) {
            $aspectWarning = $this->checkAspectRatioWarning(
                Storage::disk('public')->path($template->image_path)
            );
        }

        return view('admin.templates.edit', compact(
            'template',
            'sampleNumber',
            'pageWidthPx',
            'availableFonts',
            'initialLayers',
            'initialRows',
            'eventCode',
            'eventRoles',
            'aspectWarning'
        ));
    }

    public function update(UpdateTemplateRequest $request, CertificateTemplate $template): RedirectResponse|JsonResponse
    {
        $data = $request->safe()->except(['image', 'custom_font', 'text_layers_json']);
        $warning = null;

        if ($request->hasFile('image')) {
            $oldPath = $template->image_path;
            $newPath = $request->file('image')->store('templates', 'public');
            $data['image_path'] = $newPath;

            if ($oldPath && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }

            $warning = $this->checkAspectRatioWarning(Storage::disk('public')->path($newPath));
        }

        if ($request->hasFile('custom_font')) {
            $oldFont = $template->custom_font_path;
            $fontFile = $request->file('custom_font');
            $fontFilename = Str::uuid()->toString() . '.ttf';
            $newFontPath = $fontFile->storeAs('fonts', $fontFilename, 'public');

            if ($oldFont && Storage::disk('public')->exists($oldFont)) {
                Storage::disk('public')->delete($oldFont);
            }

            $originalBase = pathinfo($fontFile->getClientOriginalName(), PATHINFO_FILENAME);
            $cleanFontName = Str::limit(trim((string) preg_replace('/[^A-Za-z0-9\s\-_]/', '', $originalBase)) ?: 'Font Kustom', 100, '');

            $data['custom_font_path'] = $newFontPath;
            $data['custom_font_name'] = $cleanFontName;
        }

        // Sinkronisasi layer 'name' dan 'number' ke kolom legacy agar alur klaim publik tetap sinkron
        if (isset($data['text_layers']) && is_array($data['text_layers'])) {
            $normalizedLayers = array_values(array_map(fn (array $layer) => [
                'id' => (string) $layer['id'],
                'key' => (string) ($layer['key'] ?? ''),
                'label' => (string) $layer['label'],
                'sample' => (string) ($layer['sample'] ?? ''),
                'x' => round((float) $layer['x'], 2),
                'y' => round((float) $layer['y'], 2),
                'font_size' => (int) $layer['font_size'],
                'color' => (string) $layer['color'],
                'font_family' => (string) $layer['font_family'],
                'font_weight' => (string) $layer['font_weight'],
                'font_style' => (string) $layer['font_style'],
                'text_align' => (string) $layer['text_align'],
            ], $data['text_layers']));

            $data['text_layers'] = $normalizedLayers;

            foreach ($normalizedLayers as $layer) {
                $lblLower = mb_strtolower($layer['label']);
                if ($layer['key'] === 'name' || str_contains($lblLower, 'nama')) {
                    $data['name_x'] = $layer['x'];
                    $data['name_y'] = $layer['y'];
                    $data['name_font_size'] = $layer['font_size'];
                    $data['name_color'] = $layer['color'];
                    $data['name_font_family'] = $layer['font_family'];
                    $data['name_font_weight'] = $layer['font_weight'];
                    $data['name_font_style'] = $layer['font_style'];
                } elseif ($layer['key'] === 'number' || str_contains($lblLower, 'nomor') || str_contains($lblLower, 'no.')) {
                    $data['number_x'] = $layer['x'];
                    $data['number_y'] = $layer['y'];
                    $data['number_font_size'] = $layer['font_size'];
                    $data['number_color'] = $layer['color'];
                    $data['number_font_family'] = $layer['font_family'];
                    $data['number_font_weight'] = $layer['font_weight'];
                    $data['number_font_style'] = $layer['font_style'];
                }
            }
        }

        $template->update($data);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Posisi, layer teks, dan pengaturan font template berhasil disimpan.',
                'saved_at' => now()->format('H:i:s'),
                'image_url' => $template->fresh()->image_url,
                'redirect_url' => route('admin.templates.index'),
                'warning' => $warning,
            ]);
        }

        $redirect = redirect()
            ->route('admin.templates.index')
            ->with('success', 'Posisi, layer teks, dan pengaturan font template berhasil disimpan.');

        if ($warning) {
            $redirect->with('warning', $warning);
        }

        return $redirect;
    }

    public function destroy(CertificateTemplate $template): RedirectResponse
    {
        if ($template->image_path && Storage::disk('public')->exists($template->image_path)) {
            Storage::disk('public')->delete($template->image_path);
        }

        if ($template->custom_font_path && Storage::disk('public')->exists($template->custom_font_path)) {
            Storage::disk('public')->delete($template->custom_font_path);
        }

        $template->eventRoles()->update(['certificate_template_id' => null]);
        $template->delete();

        return redirect()
            ->route('admin.templates.index')
            ->with('success', 'Template berhasil dihapus beserta file gambarnya.');
    }

    public function preview(Request $request, CertificateGeneratorService $service): Response
    {
        $allowedFonts = array_merge(array_keys(config('certificate.fonts', [])), ['custom']);

        // Mode dinamis (text_layers_json)
        if ($request->filled('text_layers_json')) {
            $decodedLayers = json_decode((string) $request->input('text_layers_json'), true);
            $decodedRow = $request->filled('row_values_json')
                ? json_decode((string) $request->input('row_values_json'), true)
                : [];

            $request->merge([
                'layers' => is_array($decodedLayers) ? $decodedLayers : [],
                'row_values' => is_array($decodedRow) ? $decodedRow : [],
            ]);

            $validated = $request->validate([
                'template_id' => ['required', 'integer', 'exists:certificate_templates,id'],
                'layers' => ['required', 'array', 'min:1'],
                'layers.*.label' => ['required', 'string', 'max:60'],
                'layers.*.sample' => ['nullable', 'string', 'max:200'],
                'layers.*.x' => ['required', 'numeric', 'between:0,100'],
                'layers.*.y' => ['required', 'numeric', 'between:0,100'],
                'layers.*.font_size' => ['required', 'integer', 'between:8,120'],
                'layers.*.color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
                'layers.*.font_family' => ['required', 'string', Rule::in($allowedFonts)],
                'layers.*.font_weight' => ['required', 'string', Rule::in(['normal', 'bold'])],
                'layers.*.font_style' => ['required', 'string', Rule::in(['normal', 'italic'])],
                'layers.*.text_align' => ['required', 'string', Rule::in(['left', 'center', 'right'])],
                'row_values' => ['nullable', 'array'],
            ]);

            $template = CertificateTemplate::findOrFail($validated['template_id']);

            return $service
                ->buildPreviewPdf($template, [
                    'layers' => $validated['layers'],
                    'row_values' => $validated['row_values'] ?? [],
                ])
                ->stream('preview-sertifikat.pdf');
        }

        // Mode legacy (kompatibilitas)
        $validated = $request->validate([
            'template_id' => ['required', 'integer', 'exists:certificate_templates,id'],
            'name_x' => ['required', 'numeric', 'between:0,100'],
            'name_y' => ['required', 'numeric', 'between:0,100'],
            'name_font_size' => ['required', 'integer', 'between:8,120'],
            'name_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'name_font_family' => ['nullable', 'string', Rule::in($allowedFonts)],
            'name_font_weight' => ['nullable', 'string', Rule::in(['normal', 'bold'])],
            'name_font_style' => ['nullable', 'string', Rule::in(['normal', 'italic'])],
            'number_x' => ['required', 'numeric', 'between:0,100'],
            'number_y' => ['required', 'numeric', 'between:0,100'],
            'number_font_size' => ['required', 'integer', 'between:8,120'],
            'number_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'number_font_family' => ['nullable', 'string', Rule::in($allowedFonts)],
            'number_font_weight' => ['nullable', 'string', Rule::in(['normal', 'bold'])],
            'number_font_style' => ['nullable', 'string', Rule::in(['normal', 'italic'])],
        ]);

        $template = CertificateTemplate::findOrFail($validated['template_id']);

        return $service
            ->buildPreviewPdf($template, $validated)
            ->stream('preview-sertifikat.pdf');
    }

    public function batchZip(
        Request $request,
        CertificateTemplate $template,
        CertificateGeneratorService $service
    ): BinaryFileResponse {
        $allowedFonts = array_merge(array_keys(config('certificate.fonts', [])), ['custom']);

        $decodedLayers = json_decode((string) $request->input('text_layers_json'), true);
        $decodedRows = json_decode((string) $request->input('rows_json'), true);

        $request->merge([
            'layers' => is_array($decodedLayers) ? $decodedLayers : [],
            'rows' => is_array($decodedRows) ? $decodedRows : [],
        ]);

        $validated = $request->validate([
            'layers' => ['required', 'array', 'min:1'],
            'layers.*.label' => ['required', 'string', 'max:60'],
            'layers.*.sample' => ['nullable', 'string', 'max:200'],
            'layers.*.x' => ['required', 'numeric', 'between:0,100'],
            'layers.*.y' => ['required', 'numeric', 'between:0,100'],
            'layers.*.font_size' => ['required', 'integer', 'between:8,120'],
            'layers.*.color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'layers.*.font_family' => ['required', 'string', Rule::in($allowedFonts)],
            'layers.*.font_weight' => ['required', 'string', Rule::in(['normal', 'bold'])],
            'layers.*.font_style' => ['required', 'string', Rule::in(['normal', 'italic'])],
            'layers.*.text_align' => ['required', 'string', Rule::in(['left', 'center', 'right'])],
            'rows' => ['required', 'array', 'min:1', 'max:200'],
            'rows.*.values' => ['required', 'array'],
            'rows.*.role' => ['nullable', 'string', 'max:60'],
        ], [
            'rows.required' => 'Tambahkan minimal satu baris data peserta untuk mengunduh ZIP.',
            'rows.min' => 'Tambahkan minimal satu baris data peserta untuk mengunduh ZIP.',
            'rows.max' => 'Maksimal 200 sertifikat per unduhan ZIP sekaligus.',
        ]);

        $zipPath = $service->generateBatchZip($template, $validated['layers'], $validated['rows']);
        $downloadName = 'sertifikat-' . Str::slug($template->title ?: 'batch') . '.zip';

        return response()
            ->download($zipPath, $downloadName, ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend(true);
    }

    /**
     * Publikasikan baris data dari Spreadsheet Editor langsung ke tabel event_participants
     * agar langsung muncul di form klaim publik (/klaim/{slug}).
     */
    public function syncParticipants(Request $request, CertificateTemplate $template): JsonResponse
    {
        $decodedLayers = json_decode((string) $request->input('text_layers_json'), true);
        $decodedRows = json_decode((string) $request->input('rows_json'), true);

        $layers = is_array($decodedLayers) ? array_values($decodedLayers) : [];
        $rows = is_array($decodedRows) ? array_values($decodedRows) : [];

        if ($rows === []) {
            return response()->json([
                'ok' => false,
                'message' => 'Belum ada baris data peserta di spreadsheet untuk dipublikasikan.',
            ], 422);
        }

        // Cari indeks kolom Nama dan No. Sertifikat pada layers
        $nameColIdx = null;
        $numberColIdx = null;
        foreach ($layers as $idx => $layer) {
            $key = mb_strtolower((string) ($layer['key'] ?? ''));
            $lbl = mb_strtolower((string) ($layer['label'] ?? ''));
            if ($nameColIdx === null && ($key === 'name' || str_contains($lbl, 'nama'))) {
                $nameColIdx = $idx;
            }
            if ($numberColIdx === null && ($key === 'number' || str_contains($lbl, 'nomor') || str_contains($lbl, 'no.'))) {
                $numberColIdx = $idx;
            }
        }
        if ($nameColIdx === null) {
            $nameColIdx = count($layers) > 1 ? 1 : 0;
        }

        // Ambil role milik template ini
        $templateRoles = EventRole::query()
            ->where('certificate_template_id', $template->id)
            ->get(['id', 'name', 'code_prefix']);

        if ($templateRoles->isEmpty()) {
            return response()->json([
                'ok' => false,
                'message' => 'Template ini belum memiliki Role Event. Buat minimal 1 role untuk template ini di menu Role Event terlebih dahulu.',
            ], 422);
        }

        $roleLookup = [];
        foreach ($templateRoles as $r) {
            $roleLookup[mb_strtolower(trim($r->name))] = $r->id;
            $roleLookup[mb_strtolower(trim($r->code_prefix))] = $r->id;
        }
        $fallbackRoleId = $templateRoles->first()->id;

        $existingParticipants = EventParticipant::query()
            ->whereIn('event_role_id', $templateRoles->pluck('id'))
            ->withExists('certificate')
            ->get(['id', 'event_role_id', 'name'])
            ->keyBy(fn (EventParticipant $p) => $p->event_role_id . '|' . mb_strtolower($p->name));

        $seen = [];
        $toInsert = [];
        $toUpdate = [];
        $skipped = 0;

        foreach ($rows as $row) {
            $values = is_array($row['values'] ?? null) ? array_values($row['values']) : [];
            $rawName = (string) preg_replace('/\s+/', ' ', trim((string) ($values[$nameColIdx] ?? '')));
            $rawName = ltrim($rawName, "=+-@\t\r");

            $len = mb_strlen($rawName);
            if ($len < 3 || $len > 100) {
                $skipped++;
                continue;
            }

            $assignedNumber = null;
            if ($numberColIdx !== null && isset($values[$numberColIdx])) {
                $cleanNum = trim(ltrim((string) $values[$numberColIdx], "=+-@\t\r"));
                $assignedNumber = $cleanNum !== '' ? mb_substr($cleanNum, 0, 150) : null;
            }

            $customFields = [];
            foreach ($layers as $lIdx => $layer) {
                if ($lIdx === $nameColIdx || $lIdx === $numberColIdx) {
                    continue;
                }
                $lbl = (string) ($layer['label'] ?? '');
                if ($lbl !== '' && isset($values[$lIdx])) {
                    $customFields[$lbl] = trim(ltrim((string) $values[$lIdx], "=+-@\t\r"));
                }
            }

            $roleText = mb_strtolower(trim((string) ($row['role'] ?? '')));
            $roleId = $roleLookup[$roleText] ?? $fallbackRoleId;

            $key = $roleId . '|' . mb_strtolower($rawName);
            if (isset($seen[$key])) {
                $skipped++;
                continue;
            }
            $seen[$key] = true;

            if ($existing = $existingParticipants->get($key)) {
                // Perbarui nomor sertifikat & kolom kustom dari spreadsheet untuk peserta yang sudah ada
                $toUpdate[] = [
                    'id' => $existing->id,
                    'assigned_certificate_number' => $assignedNumber,
                    'custom_fields' => $customFields ?: null,
                ];
                continue;
            }

            $toInsert[] = [
                'event_role_id' => $roleId,
                'name' => $rawName,
                'assigned_certificate_number' => $assignedNumber,
                'email' => null,
                'notes' => null,
                'custom_fields' => $customFields ? json_encode($customFields, JSON_UNESCAPED_UNICODE) : null,
            ];
        }

        DB::transaction(function () use ($toInsert, $toUpdate) {
            $now = now();

            if ($toInsert !== []) {
                $payload = array_map(fn (array $item) => [
                    ...$item,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $toInsert);

                foreach (array_chunk($payload, 200) as $chunk) {
                    EventParticipant::insert($chunk);
                }
            }

            foreach ($toUpdate as $upd) {
                EventParticipant::whereKey($upd['id'])->update([
                    'assigned_certificate_number' => $upd['assigned_certificate_number'],
                    'custom_fields' => $upd['custom_fields'] ? json_encode($upd['custom_fields'], JSON_UNESCAPED_UNICODE) : null,
                    'updated_at' => $now,
                ]);
            }
        });

        $added = count($toInsert);
        $updated = count($toUpdate);
        $publicUrl = $template->slug ? route('claim.template', $template->slug) : route('claim.form');

        return response()->json([
            'ok' => true,
            'added' => $added,
            'updated' => $updated,
            'skipped' => $skipped,
            'public_url' => $publicUrl,
            'message' => "{$added} peserta baru ditambahkan, {$updated} peserta diperbarui nomor & datanya ({$skipped} kosong/duplikat dilewati). Link publik siap digunakan!",
        ]);
    }

    private function checkAspectRatioWarning(string $absolutePath): ?string
    {
        $size = @getimagesize($absolutePath);
        if (! is_array($size) || empty($size[0]) || empty($size[1])) {
            return null;
        }

        [$width, $height] = $size;
        $ratio = $width / $height;
        $deviation = abs($ratio - self::A4_LANDSCAPE_RATIO) / self::A4_LANDSCAPE_RATIO;

        if ($deviation > 0.03) {
            $formattedRatio = number_format($ratio, 3);
            $deviationPct = number_format($deviation * 100, 1);

            return "Peringatan rasio gambar: dimensi {$width}×{$height} px (rasio {$formattedRatio}) menyimpang {$deviationPct}% dari rasio A4 landscape (1.414). Gambar dapat tampak terpotong/tertarik di PDF. Disarankan menggunakan resolusi minimal 1754×1240 px.";
        }

        return null;
    }
}
