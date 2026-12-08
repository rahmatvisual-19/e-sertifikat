<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EmailStatus;
use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\EventRole;
use App\Services\CertificateGeneratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CertificateController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $roleId = $request->query('role');
        $status = $request->query('status');

        $certificates = Certificate::query()
            ->with('eventRole:id,name,code_prefix')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('participant_name', 'like', "%{$q}%")
                        ->orWhere('participant_email', 'like', "%{$q}%")
                        ->orWhere('certificate_number', 'like', "%{$q}%");
                });
            })
            ->when($roleId !== null && $roleId !== '', fn ($query) => $query->where('event_role_id', (int) $roleId))
            ->when(
                $status !== null && $status !== '' && EmailStatus::tryFrom((string) $status) !== null,
                fn ($query) => $query->where('email_status', $status)
            )
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $roles = EventRole::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        $statuses = EmailStatus::cases();

        return view('admin.certificates.index', compact('certificates', 'roles', 'statuses', 'q', 'roleId', 'status'));
    }

    public function download(Certificate $certificate): StreamedResponse|RedirectResponse
    {
        if (! $certificate->pdf_path || ! Storage::disk('private')->exists($certificate->pdf_path)) {
            return redirect()
                ->back()
                ->with('error', 'File PDF sertifikat tidak ditemukan di server.');
        }

        $safeFilename = preg_replace('/[^A-Za-z0-9\-_]+/', '_', $certificate->certificate_number) . '.pdf';

        return Storage::disk('private')->download($certificate->pdf_path, $safeFilename, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function resend(
        Certificate $certificate,
        CertificateGeneratorService $service
    ): RedirectResponse {
        $service->forceResend($certificate);

        return redirect()
            ->back()
            ->with('success', "Email sertifikat {$certificate->certificate_number} telah dijadwalkan untuk dikirim ulang.");
    }
}
