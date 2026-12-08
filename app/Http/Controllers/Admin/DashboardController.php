<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EmailStatus;
use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\EventParticipant;
use App\Models\EventRole;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $statusCounts = Certificate::query()
            ->select('email_status', DB::raw('COUNT(*) as total'))
            ->groupBy('email_status')
            ->pluck('total', 'email_status');

        $sentCount = (int) ($statusCounts[EmailStatus::Sent->value] ?? 0);
        $pendingCount = (int) ($statusCounts[EmailStatus::Pending->value] ?? 0);
        $failedCount = (int) ($statusCounts[EmailStatus::Failed->value] ?? 0);
        $totalCount = $sentCount + $pendingCount + $failedCount;

        $totalParticipants = EventParticipant::query()->count();
        $unclaimedParticipants = EventParticipant::query()->unclaimed()->count();

        $stats = [
            'total' => $totalCount,
            'sent' => $sentCount,
            'pending' => $pendingCount,
            'failed' => $failedCount,
            'participants_total' => $totalParticipants,
            'participants_unclaimed' => $unclaimedParticipants,
        ];

        $roleStats = EventRole::query()
            ->withCount([
                'certificates',
                'eventParticipants',
                'eventParticipants as claimed_participants_count' => fn ($q) => $q->claimed(),
            ])
            ->orderByDesc('certificates_count')
            ->orderBy('name')
            ->get();

        $maxRoleCount = max(1, (int) $roleStats->max('event_participants_count'), (int) $roleStats->max('certificates_count'));

        $recentCertificates = Certificate::query()
            ->with('eventRole:id,name,code_prefix')
            ->latest()
            ->limit(10)
            ->get();

        return view('admin.dashboard', compact('stats', 'roleStats', 'maxRoleCount', 'recentCertificates'));
    }
}
