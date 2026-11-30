<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function __construct(
        public AuditLogService $auditLogService,
    ) {}

    public function edit(): View
    {
        $active = (string) PlatformSetting::getValue('announcement_active', '0') === '1';
        $type = (string) PlatformSetting::getValue('announcement_type', 'info');
        $title = (string) PlatformSetting::getValue('announcement_title', 'Info Operasional REKBERLY');
        $message = (string) PlatformSetting::getValue('announcement_message', '');

        return view('admin.announcement.edit', compact('active', 'type', 'title', 'message'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'announcement_active' => ['nullable', 'boolean'],
            'announcement_type' => ['required', 'string', 'in:info,warning,danger'],
            'announcement_title' => ['nullable', 'string', 'max:150'],
            'announcement_message' => ['required_if:announcement_active,1', 'nullable', 'string', 'max:2000'],
        ], [
            'announcement_message.required_if' => 'Isi pesan pengumuman wajib diisi saat papan pengumuman diaktifkan.',
        ]);

        $admin = $request->user();
        $isActive = $request->boolean('announcement_active') ? '1' : '0';

        $values = [
            'announcement_active' => [$isActive, 'boolean'],
            'announcement_type' => [$validated['announcement_type'], 'string'],
            'announcement_title' => [trim((string) ($validated['announcement_title'] ?? '')), 'string'],
            'announcement_message' => [trim((string) ($validated['announcement_message'] ?? '')), 'string'],
        ];

        foreach ($values as $key => [$val, $type]) {
            PlatformSetting::query()->updateOrCreate(
                ['key' => $key],
                [
                    'value' => $val,
                    'type' => $type,
                    'updated_by' => $admin->id,
                ],
            );
        }

        $this->auditLogService->log(
            admin: $admin,
            action: 'announcement.updated',
            target: null,
            reason: $isActive === '1'
                ? 'Mengaktifkan/memperbarui papan pengumuman sistem.'
                : 'Menonaktifkan papan pengumuman sistem.',
            newValues: [
                'announcement_active' => $isActive,
                'announcement_type' => $validated['announcement_type'],
                'announcement_title' => $values['announcement_title'][0],
            ],
            request: $request,
        );

        return back()->with('success', 'Pengaturan papan pengumuman sistem berhasil disimpan.');
    }
}
