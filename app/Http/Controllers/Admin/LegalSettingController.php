<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Services\DashboardCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LegalSettingController extends Controller
{
    public function __construct(protected DashboardCacheService $dashboardCache) {}

    public function edit(): View
    {
        $privacy = $this->dashboardCache->getLegalDocument(SiteSetting::KEY_PRIVACY);
        $terms = $this->dashboardCache->getLegalDocument(SiteSetting::KEY_TERMS);

        return view('admin.legal.edit', compact('privacy', 'terms'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'privacy_title' => ['required', 'string', 'max:255'],
            'privacy_content' => ['required', 'string', 'max:50000'],
            'terms_title' => ['required', 'string', 'max:255'],
            'terms_content' => ['required', 'string', 'max:50000'],
        ], [
            'privacy_title.required' => 'Judul Kebijakan Privasi wajib diisi.',
            'privacy_content.required' => 'Isi Kebijakan Privasi wajib diisi.',
            'terms_title.required' => 'Judul Syarat dan Ketentuan wajib diisi.',
            'terms_content.required' => 'Isi Syarat dan Ketentuan wajib diisi.',
        ]);

        $actorId = $request->user()->id;

        SiteSetting::updateOrCreate(
            ['key' => SiteSetting::KEY_PRIVACY],
            [
                'title' => trim($data['privacy_title']),
                'content' => trim($data['privacy_content']),
                'updated_by' => $actorId,
            ]
        );

        SiteSetting::updateOrCreate(
            ['key' => SiteSetting::KEY_TERMS],
            [
                'title' => trim($data['terms_title']),
                'content' => trim($data['terms_content']),
                'updated_by' => $actorId,
            ]
        );

        return back()->with('success', 'Kebijakan Privasi serta Syarat dan Ketentuan berhasil diperbarui.');
    }
}
