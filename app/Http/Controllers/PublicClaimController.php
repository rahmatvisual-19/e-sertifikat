<?php

namespace App\Http\Controllers;

use App\Exceptions\ParticipantAlreadyClaimedException;
use App\Http\Requests\ClaimCertificateRequest;
use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\EventParticipant;
use App\Models\EventRole;
use App\Services\CertificateGeneratorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicClaimController extends Controller
{
    public function showForm(): View
    {
        $roles = EventRole::query()
            ->claimable()
            ->with('certificateTemplate:id,title')
            ->orderBy('certificate_template_id')
            ->orderBy('name')
            ->get(['id', 'name', 'certificate_template_id']);

        $activeTemplate = null;

        return view('public.claim', compact('roles', 'activeTemplate'));
    }

    public function showTemplateForm(CertificateTemplate $template): View
    {
        $roles = EventRole::query()
            ->claimable()
            ->where('certificate_template_id', $template->id)
            ->orderBy('name')
            ->get(['id', 'name', 'certificate_template_id']);

        $activeTemplate = $template;

        return view('public.claim', compact('roles', 'activeTemplate'));
    }

    public function participants(Request $request): JsonResponse
    {
        $roleId = filter_var($request->query('role'), FILTER_VALIDATE_INT);

        if ($roleId === false || $roleId <= 0) {
            return response()->json([
                'message' => 'Parameter role tidak valid.',
            ], 422);
        }

        $role = EventRole::query()
            ->claimable()
            ->find($roleId);

        if (! $role) {
            return response()->json([
                'message' => 'Role tidak ditemukan atau belum tersedia.',
            ], 404);
        }

        $participants = EventParticipant::query()
            ->where('event_role_id', $role->id)
            ->withExists('certificate')
            ->get(['id', 'name'])
            ->sortBy(fn (EventParticipant $p) => [
                $p->is_claimed ? 1 : 0,
                mb_strtolower($p->name),
            ])
            ->values()
            ->map(fn (EventParticipant $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'claimed' => $p->is_claimed,
            ]);

        return response()->json($participants);
    }

    public function store(
        ClaimCertificateRequest $request,
        CertificateGeneratorService $service
    ): RedirectResponse {
        try {
            $result = $service->claim(
                eventRoleId: (int) $request->validated('event_role_id'),
                eventParticipantId: (int) $request->validated('event_participant_id'),
                participantEmail: (string) $request->validated('participant_email'),
            );
        } catch (ParticipantAlreadyClaimedException $e) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors([
                    'participant_email' => $e->getMessage(),
                ]);
        }

        $certificate = $result['certificate'];
        $returnSlug = trim((string) $request->input('return_slug', ''));
        $returnUrl = $returnSlug !== ''
            ? route('claim.template', $returnSlug)
            : route('claim.form');

        // Simpan ID sertifikat di session agar bisa langsung diunduh oleh peserta ini
        $request->session()->put('claim_download_certificate_id', $certificate->id);

        return redirect()
            ->route('claim.success')
            ->with('claim_result', [
                'certificate_id' => $certificate->id,
                'certificate_number' => $certificate->certificate_number,
                'masked_email' => $certificate->masked_email,
                'participant_name' => $certificate->participant_name,
                'role_name' => $certificate->eventRole?->name,
                'already_claimed' => $result['already_claimed'],
                'resent' => $result['resent'],
                'return_url' => $returnUrl,
            ]);
    }

    public function success(): View|RedirectResponse
    {
        $result = session('claim_result');

        if (! is_array($result) || empty($result['certificate_number'])) {
            return redirect()->route('claim.form');
        }

        return view('public.success', compact('result'));
    }

    public function download(Request $request): StreamedResponse|RedirectResponse
    {
        $certificateId = $request->session()->get('claim_download_certificate_id');

        if (! $certificateId) {
            return redirect()->route('claim.form');
        }

        $certificate = Certificate::find($certificateId);

        if (! $certificate || ! $certificate->pdf_path || ! Storage::disk('private')->exists($certificate->pdf_path)) {
            return redirect()->route('claim.form');
        }

        $safeName = preg_replace('/[^A-Za-z0-9\-_]+/', '_', $certificate->participant_name);
        $safeNumber = preg_replace('/[^A-Za-z0-9\-_]+/', '_', $certificate->certificate_number);
        $filename = trim($safeName, '_') . '_' . trim($safeNumber, '_') . '.pdf';

        return Storage::disk('private')->download($certificate->pdf_path, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function signedDownload(Certificate $certificate): StreamedResponse|RedirectResponse
    {
        if (! $certificate->pdf_path || ! Storage::disk('private')->exists($certificate->pdf_path)) {
            return redirect()->route('claim.form');
        }

        $safeName = preg_replace('/[^A-Za-z0-9\-_]+/', '_', $certificate->participant_name);
        $safeNumber = preg_replace('/[^A-Za-z0-9\-_]+/', '_', $certificate->certificate_number);
        $filename = trim($safeName, '_') . '_' . trim($safeNumber, '_') . '.pdf';

        return Storage::disk('private')->download($certificate->pdf_path, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
