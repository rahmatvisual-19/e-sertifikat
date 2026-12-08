<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\BulkParticipantRequest;
use App\Http\Requests\EventParticipantRequest;
use App\Http\Requests\ImportParticipantRequest;
use App\Models\EventParticipant;
use App\Models\EventRole;
use App\Services\CertificateGeneratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ParticipantController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $roleId = $request->query('role');
        $status = $request->query('status');

        $participants = EventParticipant::query()
            ->with([
                'eventRole:id,name,code_prefix',
                'certificate:id,event_participant_id,certificate_number',
            ])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('notes', 'like', "%{$q}%");
                });
            })
            ->when($roleId !== null && $roleId !== '', fn ($query) => $query->where('event_role_id', (int) $roleId))
            ->when($status === 'claimed', fn ($query) => $query->claimed())
            ->when($status === 'unclaimed', fn ($query) => $query->unclaimed())
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        // Ringkasan teragregasi untuk role terpilih (atau semua role)
        $summaryBase = EventParticipant::query()
            ->when($roleId !== null && $roleId !== '', fn ($query) => $query->where('event_role_id', (int) $roleId));

        $totalRegistered = (clone $summaryBase)->count();
        $totalClaimed = (clone $summaryBase)->claimed()->count();
        $summary = [
            'registered' => $totalRegistered,
            'claimed' => $totalClaimed,
            'unclaimed' => max(0, $totalRegistered - $totalClaimed),
        ];

        $roles = EventRole::query()
            ->with('certificateTemplate:id,title')
            ->orderBy('certificate_template_id')
            ->orderBy('name')
            ->get(['id', 'name', 'code_prefix', 'certificate_template_id']);

        return view('admin.participants.index', compact(
            'participants',
            'roles',
            'summary',
            'q',
            'roleId',
            'status'
        ));
    }

    public function create(): View
    {
        $roles = EventRole::query()
            ->with('certificateTemplate:id,title')
            ->orderBy('certificate_template_id')
            ->orderBy('name')
            ->get(['id', 'name', 'code_prefix', 'certificate_template_id']);

        return view('admin.participants.create', compact('roles'));
    }

    public function store(EventParticipantRequest $request): RedirectResponse
    {
        EventParticipant::create($request->validated());

        return redirect()
            ->route('admin.participants.index')
            ->with('success', 'Peserta berhasil ditambahkan ke daftar.');
    }

    public function edit(EventParticipant $participant): View
    {
        $participant->load('certificate:id,event_participant_id,certificate_number');
        $roles = EventRole::query()
            ->with('certificateTemplate:id,title')
            ->orderBy('certificate_template_id')
            ->orderBy('name')
            ->get(['id', 'name', 'code_prefix', 'certificate_template_id']);

        return view('admin.participants.edit', compact('participant', 'roles'));
    }

    public function update(EventParticipantRequest $request, EventParticipant $participant): RedirectResponse
    {
        $participant->load('certificate:id,event_participant_id');

        if ($participant->is_claimed) {
            $participant->update([
                'email' => $request->validated('email'),
                'notes' => $request->validated('notes'),
            ]);
        } else {
            $participant->update($request->validated());
        }

        return redirect()
            ->route('admin.participants.index')
            ->with('success', 'Data peserta berhasil diperbarui.');
    }

    public function destroy(EventParticipant $participant): RedirectResponse
    {
        if ($participant->certificate()->exists()) {
            return redirect()
                ->route('admin.participants.index')
                ->with('error', "Peserta \"{$participant->name}\" tidak dapat dihapus karena sudah mengklaim sertifikat. Gunakan aksi Cabut Klaim terlebih dahulu.");
        }

        $participant->delete();

        return redirect()
            ->route('admin.participants.index')
            ->with('success', 'Peserta berhasil dihapus dari daftar.');
    }

    public function revoke(
        EventParticipant $participant,
        CertificateGeneratorService $service
    ): RedirectResponse {
        $revoked = $service->revokeClaim($participant);

        if (! $revoked) {
            return redirect()
                ->route('admin.participants.index')
                ->with('error', "Peserta \"{$participant->name}\" belum memiliki sertifikat untuk dicabut.");
        }

        return redirect()
            ->route('admin.participants.index')
            ->with('success', "Klaim sertifikat untuk \"{$participant->name}\" berhasil dicabut. Peserta kini dapat mengklaim ulang.");
    }

    public function bulkForm(): View
    {
        $roles = EventRole::query()
            ->with('certificateTemplate:id,title')
            ->orderBy('certificate_template_id')
            ->orderBy('name')
            ->get(['id', 'name', 'code_prefix', 'certificate_template_id']);

        return view('admin.participants.bulk', compact('roles'));
    }

    public function bulkStore(BulkParticipantRequest $request): RedirectResponse
    {
        $roleId = (int) $request->validated('event_role_id');
        $rawLines = preg_split('/\r\n|\r|\n/', (string) $request->validated('names')) ?: [];

        $existingLower = EventParticipant::query()
            ->where('event_role_id', $roleId)
            ->pluck('name')
            ->map(fn (string $n) => mb_strtolower($n))
            ->flip()
            ->all();

        $seenInInput = [];
        $toInsert = [];
        $skippedNames = [];
        $invalidNames = [];

        foreach ($rawLines as $line) {
            $clean = (string) preg_replace('/\s+/', ' ', trim($line));
            if ($clean === '') {
                continue;
            }

            $clean = $this->sanitizeFormulaInjection($clean);

            $len = mb_strlen($clean);
            if ($len < 3 || $len > 100) {
                $invalidNames[] = "{$clean} (panjang harus 3–100 karakter)";
                continue;
            }

            $lower = mb_strtolower($clean);

            if (isset($existingLower[$lower]) || isset($seenInInput[$lower])) {
                $skippedNames[] = $clean;
                continue;
            }

            $seenInInput[$lower] = true;
            $toInsert[] = $clean;
        }

        DB::transaction(function () use ($roleId, $toInsert) {
            $now = now();
            $rows = array_map(fn (string $name) => [
                'event_role_id' => $roleId,
                'name' => $name,
                'email' => null,
                'notes' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ], $toInsert);

            if ($rows !== []) {
                EventParticipant::insert($rows);
            }
        });

        $addedCount = count($toInsert);
        $skippedCount = count($skippedNames);

        return redirect()
            ->route('admin.participants.bulk')
            ->with('bulk_summary', [
                'added' => $addedCount,
                'skipped' => $skippedCount,
                'skipped_names' => $skippedNames,
                'invalid_names' => $invalidNames,
            ])
            ->with('success', "{$addedCount} ditambahkan, {$skippedCount} dilewati karena sudah ada.");
    }

    public function importCsv(ImportParticipantRequest $request): RedirectResponse
    {
        $file = $request->file('csv_file');
        $realPath = $file->getRealPath();

        if (! $realPath || ! is_readable($realPath)) {
            return redirect()
                ->route('admin.participants.index')
                ->with('error', 'File CSV tidak dapat dibaca.');
        }

        $handle = fopen($realPath, 'r');
        if ($handle === false) {
            return redirect()
                ->route('admin.participants.index')
                ->with('error', 'Gagal membuka file CSV.');
        }

        // Deteksi UTF-8 BOM & delimiter (, atau ;) dari baris pertama
        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);
            return redirect()
                ->route('admin.participants.index')
                ->with('error', 'File CSV kosong.');
        }

        $firstLineClean = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);
        $delimiter = substr_count($firstLineClean, ';') > substr_count($firstLineClean, ',') ? ';' : ',';

        rewind($handle);
        $rawHeader = fgetcsv($handle, 0, $delimiter);

        if (! is_array($rawHeader) || $rawHeader === []) {
            fclose($handle);
            return redirect()
                ->route('admin.participants.index')
                ->with('error', 'Header CSV tidak valid.');
        }

        $rawHeader[0] = (string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $rawHeader[0]);
        $headers = array_map(fn ($h) => mb_strtolower(trim((string) $h)), $rawHeader);

        $roleIdx = array_search('role', $headers, true);
        $nameIdx = array_search('name', $headers, true);
        $emailIdx = array_search('email', $headers, true);
        $notesIdx = array_search('notes', $headers, true);

        if ($roleIdx === false || $nameIdx === false) {
            fclose($handle);
            return redirect()
                ->route('admin.participants.index')
                ->with('error', 'Header CSV wajib memiliki kolom "role" dan "name".');
        }

        // Bangun peta role berdasarkan nama (lowercase) & code_prefix (lowercase)
        $roles = EventRole::query()->get(['id', 'name', 'code_prefix']);
        $roleLookup = [];
        foreach ($roles as $role) {
            $roleLookup[mb_strtolower(trim($role->name))] = $role->id;
            $roleLookup[mb_strtolower(trim($role->code_prefix))] = $role->id;
        }

        // Bangun set peserta existing untuk cek duplikat case-insensitive
        $existingKeys = EventParticipant::query()
            ->get(['event_role_id', 'name'])
            ->mapWithKeys(fn (EventParticipant $p) => [
                $p->event_role_id . '|' . mb_strtolower($p->name) => true,
            ])
            ->all();

        $seenInCsv = [];
        $toInsert = [];
        $skippedCount = 0;
        $errors = [];
        $lineNumber = 1;

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $lineNumber++;

            // Abaikan baris kosong sepenuhnya
            $allEmpty = true;
            foreach ($row as $cell) {
                if (trim((string) $cell) !== '') {
                    $allEmpty = false;
                    break;
                }
            }
            if ($allEmpty) {
                continue;
            }

            $roleVal = trim((string) ($row[$roleIdx] ?? ''));
            $rawName = (string) preg_replace('/\s+/', ' ', trim((string) ($row[$nameIdx] ?? '')));
            $rawEmail = $emailIdx !== false ? trim((string) ($row[$emailIdx] ?? '')) : '';
            $rawNotes = $notesIdx !== false ? trim((string) ($row[$notesIdx] ?? '')) : '';

            $nameVal = $this->sanitizeFormulaInjection($rawName);
            $emailVal = $rawEmail !== '' ? mb_strtolower($this->sanitizeFormulaInjection($rawEmail)) : null;
            $notesVal = $rawNotes !== '' ? $this->sanitizeFormulaInjection($rawNotes) : null;

            $matchedRoleId = $roleLookup[mb_strtolower($roleVal)] ?? null;
            if (! $matchedRoleId) {
                $errors[] = "Baris {$lineNumber}: Role \"{$roleVal}\" tidak ditemukan.";
                continue;
            }

            $nameLen = mb_strlen($nameVal);
            if ($nameLen < 3 || $nameLen > 100) {
                $errors[] = "Baris {$lineNumber}: Nama \"{$nameVal}\" harus terdiri dari 3–100 karakter.";
                continue;
            }

            if ($emailVal !== null && (! filter_var($emailVal, FILTER_VALIDATE_EMAIL) || mb_strlen($emailVal) > 150)) {
                $errors[] = "Baris {$lineNumber}: Format email \"{$emailVal}\" tidak valid.";
                continue;
            }

            if ($notesVal !== null && mb_strlen($notesVal) > 255) {
                $notesVal = mb_substr($notesVal, 0, 255);
            }

            $key = $matchedRoleId . '|' . mb_strtolower($nameVal);
            if (isset($existingKeys[$key]) || isset($seenInCsv[$key])) {
                $skippedCount++;
                continue;
            }

            $seenInCsv[$key] = true;
            $toInsert[] = [
                'event_role_id' => $matchedRoleId,
                'name' => $nameVal,
                'email' => $emailVal,
                'notes' => $notesVal,
            ];
        }

        fclose($handle);

        DB::transaction(function () use ($toInsert) {
            if ($toInsert === []) {
                return;
            }

            $now = now();
            $rows = array_map(fn (array $item) => [
                ...$item,
                'created_at' => $now,
                'updated_at' => $now,
            ], $toInsert);

            foreach (array_chunk($rows, 200) as $chunk) {
                EventParticipant::insert($chunk);
            }
        });

        $addedCount = count($toInsert);
        $failedCount = count($errors);

        return redirect()
            ->route('admin.participants.index')
            ->with('import_summary', [
                'added' => $addedCount,
                'skipped' => $skippedCount,
                'failed' => $failedCount,
                'errors' => $errors,
            ])
            ->with('success', "Impor CSV selesai: {$addedCount} berhasil, {$skippedCount} duplikat dilewati, {$failedCount} gagal.");
    }

    public function downloadTemplate(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM agar Excel membuka aksen/karakter Indonesia dengan benar
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['role', 'name', 'email', 'notes']);
            fputcsv($out, ['Peserta', 'Andi Pratama', 'andi@example.com', 'Universitas Indonesia']);
            fputcsv($out, ['PAN', 'Nadia Putri Ramadhani', '', 'Divisi Acara']);
            fputcsv($out, ['Pengurus', 'Hendra Wijaya, M.Kom.', 'hendra@example.com', 'Ketua Umum']);
            fclose($out);
        }, 'contoh-impor-peserta.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Cegah CSV formula injection dengan menghapus prefix =, +, -, @, tab, CR di awal sel.
     */
    private function sanitizeFormulaInjection(string $value): string
    {
        return ltrim($value, "=+-@\t\r");
    }
}
