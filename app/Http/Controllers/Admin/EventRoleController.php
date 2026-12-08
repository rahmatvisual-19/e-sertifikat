<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\EventRoleRequest;
use App\Models\CertificateTemplate;
use App\Models\EventRole;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventRoleController extends Controller
{
    public function index(Request $request): View
    {
        $selectedTemplateParam = $request->query('template');

        $templates = CertificateTemplate::query()
            ->withCount('eventRoles')
            ->orderBy('title')
            ->get(['id', 'title', 'slug']);

        $unassignedCount = EventRole::query()
            ->whereNull('certificate_template_id')
            ->count();

        $totalRolesCount = EventRole::query()->count();

        $selectedTemplate = null;
        if ($selectedTemplateParam !== null && $selectedTemplateParam !== '' && $selectedTemplateParam !== 'none') {
            $selectedTemplate = $templates->firstWhere('id', (int) $selectedTemplateParam);
        }

        $roles = EventRole::query()
            ->with('certificateTemplate:id,title,slug')
            ->withCount(['certificates', 'eventParticipants'])
            ->when($selectedTemplateParam === 'none', fn ($q) => $q->whereNull('certificate_template_id'))
            ->when($selectedTemplate !== null, fn ($q) => $q->where('certificate_template_id', $selectedTemplate->id))
            ->orderBy('certificate_template_id')
            ->orderBy('name')
            ->get();

        return view('admin.roles.index', compact(
            'roles',
            'templates',
            'selectedTemplate',
            'selectedTemplateParam',
            'unassignedCount',
            'totalRolesCount'
        ));
    }

    public function create(Request $request): View
    {
        $templates = CertificateTemplate::query()
            ->orderBy('title')
            ->get(['id', 'title']);

        $preselectedTemplateId = $request->query('template');

        return view('admin.roles.create', compact('templates', 'preselectedTemplateId'));
    }

    public function store(EventRoleRequest $request): RedirectResponse
    {
        $role = EventRole::create($request->validated());

        $params = $role->certificate_template_id ? ['template' => $role->certificate_template_id] : [];

        return redirect()
            ->route('admin.roles.index', $params)
            ->with('success', 'Role event berhasil ditambahkan.');
    }

    public function edit(EventRole $role): View
    {
        $templates = CertificateTemplate::query()
            ->orderBy('title')
            ->get(['id', 'title']);

        return view('admin.roles.edit', compact('role', 'templates'));
    }

    public function update(EventRoleRequest $request, EventRole $role): RedirectResponse
    {
        $role->update($request->validated());

        $params = $role->certificate_template_id ? ['template' => $role->certificate_template_id] : [];

        return redirect()
            ->route('admin.roles.index', $params)
            ->with('success', 'Role event berhasil diperbarui.');
    }

    public function destroy(EventRole $role): RedirectResponse
    {
        $params = $role->certificate_template_id ? ['template' => $role->certificate_template_id] : [];

        if ($role->certificates()->exists()) {
            return redirect()
                ->route('admin.roles.index', $params)
                ->with('error', "Role \"{$role->name}\" tidak dapat dihapus karena sudah memiliki sertifikat terbit. Nonaktifkan role ini sebagai gantinya.");
        }

        try {
            $role->delete();
        } catch (QueryException) {
            return redirect()
                ->route('admin.roles.index', $params)
                ->with('error', "Role \"{$role->name}\" tidak dapat dihapus karena masih terhubung dengan data sertifikat. Nonaktifkan role ini sebagai gantinya.");
        }

        return redirect()
            ->route('admin.roles.index', $params)
            ->with('success', 'Role event berhasil dihapus.');
    }
}
