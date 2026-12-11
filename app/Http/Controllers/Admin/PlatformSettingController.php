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
        $existingSettings = PlatformSetting::query()
            ->whereNotIn('key', $this->protectedKeys())
            ->get()
            ->keyBy('key');

        foreach ($this->defaultSettingDefinitions() as $key => $definition) {
            if (! $existingSettings->has($key)) {
                $existingSettings->put($key, new PlatformSetting([
                    'key' => $key,
                    'value' => $definition['value'],
                    'type' => $definition['type'],
                    'description' => $definition['description'],
                ]));
            }
        }

        $settings = $existingSettings->sortBy('key')->values();

        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $defaultDefinitions = $this->defaultSettingDefinitions();
        $allowedKeys = array_values(array_unique(array_merge(
            PlatformSetting::query()
                ->whereNotIn('key', $this->protectedKeys())
                ->pluck('key')
                ->all(),
            array_keys($defaultDefinitions),
        )));

        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable', 'string', 'max:2000'],
            'settings.default_fee_percentage' => ['sometimes', 'required', 'numeric', 'min:0', 'max:50'],
            'settings.auto_complete_hours' => ['sometimes', 'required', 'integer', 'min:1', 'max:720'],
            'settings.support_email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'settings.support_whatsapp' => ['sometimes', 'nullable', 'string', 'max:32', 'regex:/^[0-9+\-\s]*$/'],
            'settings.support_telegram' => ['sometimes', 'nullable', 'string', 'max:64', 'regex:/^@?[A-Za-z0-9_]*$/'],
            'settings.support_hours' => ['sometimes', 'nullable', 'string', 'max:120'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'settings.default_fee_percentage.min' => 'Persentase biaya admin tidak boleh negatif.',
            'settings.default_fee_percentage.max' => 'Persentase biaya admin maksimal 50%.',
            'settings.auto_complete_hours.min' => 'Batas waktu auto-complete minimal 1 jam.',
            'settings.auto_complete_hours.max' => 'Batas waktu auto-complete maksimal 720 jam.',
            'settings.support_email.email' => 'Format email dukungan resmi tidak valid.',
            'settings.support_whatsapp.regex' => 'Nomor WhatsApp dukungan hanya boleh berisi angka, spasi, tanda + atau -.',
            'settings.support_telegram.regex' => 'Username Telegram hanya boleh berisi huruf, angka, dan garis bawah.',
        ]);

        $admin = $request->user();
        $filteredSettings = array_intersect_key($validated['settings'], array_flip($allowedKeys));

        foreach ($filteredSettings as $key => $value) {
            $existing = PlatformSetting::query()->where('key', $key)->first();

            if ($existing) {
                $existing->update([
                    'value' => $value,
                    'updated_by' => $admin->id,
                ]);
            } else {
                $definition = $defaultDefinitions[$key] ?? ['type' => 'string', 'description' => null];

                PlatformSetting::query()->updateOrCreate(
                    ['key' => $key],
                    [
                        'value' => $value,
                        'type' => $definition['type'],
                        'description' => $definition['description'],
                        'updated_by' => $admin->id,
                    ],
                );
            }
        }

        $this->auditLogService->log(
            admin: $admin,
            action: 'platform_settings.updated',
            target: null,
            reason: $validated['reason'],
            newValues: $filteredSettings,
            request: $request,
        );

        return back()->with('success', 'Pengaturan platform berhasil disimpan.');
    }

    /**
     * Default platform settings displayed safely even before seeding.
     *
     * @return array<string, array{value: string, type: string, description: string}>
     */
    private function defaultSettingDefinitions(): array
    {
        return [
            'default_fee_percentage' => [
                'value' => (string) config('rekberly.default_fee_percentage', 0),
                'type' => 'string',
                'description' => 'Persentase biaya layanan platform default (%) untuk transaksi baru.',
            ],
            'auto_complete_hours' => [
                'value' => '48',
                'type' => 'integer',
                'description' => 'Batas waktu (jam) konfirmasi penerimaan barang oleh pembeli sebelum transaksi otomatis selesai.',
            ],
            'support_email' => [
                'value' => (string) config('rekberly.support.email', ''),
                'type' => 'string',
                'description' => 'Alamat email resmi dukungan pelanggan REKBERLY yang ditampilkan di halaman Kontak.',
            ],
            'support_whatsapp' => [
                'value' => (string) config('rekberly.support.whatsapp', ''),
                'type' => 'string',
                'description' => 'Nomor WhatsApp resmi dukungan pelanggan (format internasional tanpa spasi, mis. 6281234567890). Kosongkan jika tidak ditampilkan.',
            ],
            'support_telegram' => [
                'value' => (string) config('rekberly.support.telegram', ''),
                'type' => 'string',
                'description' => 'Username Telegram resmi dukungan pelanggan (tanpa https://t.me/, mis. rekberly_official). Kosongkan jika tidak ditampilkan.',
            ],
            'support_hours' => [
                'value' => (string) config('rekberly.support.hours', 'Setiap Hari, 08.00 - 22.00 WIB'),
                'type' => 'string',
                'description' => 'Jam operasional layanan bantuan pelanggan REKBERLY.',
            ],
        ];
    }

    /**
     * Keys managed by dedicated settings controllers.
     *
     * @return list<string>
     */
    private function protectedKeys(): array
    {
        return [
            'qris_merchant_name',
            'qris_instructions',
            'qris_image_path',
            'announcement_active',
            'announcement_type',
            'announcement_title',
            'announcement_message',
        ];
    }
}
