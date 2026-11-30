<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlatformSettingController extends Controller
{
    public function __construct(
        public AuditLogService $auditLogService,
    ) {}

    public function index(): View
    {
        PlatformSetting::query()->firstOrCreate(
            ['key' => 'auto_complete_hours'],
            [
                'value' => '48',
                'type' => 'integer',
                'description' => 'Batas waktu (jam) konfirmasi penerimaan barang oleh pembeli sebelum transaksi otomatis selesai.',
            ],
        );

        $settings = PlatformSetting::query()->orderBy('key')->get();

        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable', 'string', 'max:2000'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $admin = $request->user();

        foreach ($validated['settings'] as $key => $value) {
            PlatformSetting::query()
                ->where('key', $key)
                ->update([
                    'value' => $value,
                    'updated_by' => $admin->id,
                ]);
        }

        $this->auditLogService->log(
            admin: $admin,
            action: 'platform_settings.updated',
            target: null,
            reason: $validated['reason'],
            newValues: $validated['settings'],
            request: $request,
        );

        return back()->with('success', 'Pengaturan platform berhasil disimpan.');
    }
}
