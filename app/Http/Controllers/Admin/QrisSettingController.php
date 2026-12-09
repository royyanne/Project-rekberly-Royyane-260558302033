<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateQrisSettingRequest;
use App\Models\PlatformSetting;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QrisSettingController extends Controller
{
    public function __construct(
        public AuditLogService $auditLogService,
    ) {}

    public static function resolveImageUrl(?string $imagePath = null): ?string
    {
        $path = $imagePath ?? PlatformSetting::getValue('qris_image_path');
        $normalized = self::normalizeImagePath($path);

        if ($normalized === null || ! Storage::disk('public')->exists($normalized)) {
            return null;
        }

        return route('qris.merchant-image', ['v' => substr(sha1($normalized), 0, 12)]);
    }

    public function image(Request $request): StreamedResponse
    {
        abort_unless($request->user() !== null, 401);

        $normalizedPath = self::normalizeImagePath(PlatformSetting::getValue('qris_image_path'));

        if ($normalizedPath === null || ! Storage::disk('public')->exists($normalizedPath)) {
            abort(404);
        }

        return Storage::disk('public')->response($normalizedPath, null, [
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function edit(): View
    {
        $merchantName = (string) PlatformSetting::getValue('qris_merchant_name', 'REKBERLY Official Merchant');
        $instructions = (string) PlatformSetting::getValue(
            'qris_instructions',
            'Scan kode QRIS di atas menggunakan aplikasi mobile banking atau e-wallet Anda. Pastikan nominal transfer sesuai persis dengan Total Pembayaran, lalu unggah bukti transfer.',
        );
        $imagePath = PlatformSetting::getValue('qris_image_path');
        $imageUrl = self::resolveImageUrl(is_string($imagePath) ? $imagePath : null);

        return view('admin.settings.qris', compact('merchantName', 'instructions', 'imageUrl', 'imagePath'));
    }

    public function update(UpdateQrisSettingRequest $request): RedirectResponse
    {
        $admin = $request->user();
        $validated = $request->validated();
        $oldImagePath = PlatformSetting::getValue('qris_image_path');

        $newValues = [
            'qris_merchant_name' => $validated['qris_merchant_name'],
            'qris_instructions' => $validated['qris_instructions'],
        ];

        if ($request->hasFile('qris_image')) {
            $file = $request->file('qris_image');
            $extension = strtolower($file->extension() ?: 'png');
            $filename = 'qris-merchant-'.Str::uuid().'.'.$extension;
            $storedPath = $file->storeAs('qris', $filename, 'public');

            if ($oldImagePath && Storage::disk('public')->exists($oldImagePath)) {
                Storage::disk('public')->delete($oldImagePath);
            }

            $newValues['qris_image_path'] = $storedPath;
        }

        foreach ($newValues as $key => $value) {
            PlatformSetting::query()->updateOrCreate(
                ['key' => $key],
                [
                    'value' => $value,
                    'type' => 'string',
                    'updated_by' => $admin->id,
                ],
            );
        }

        $this->auditLogService->log(
            admin: $admin,
            action: 'qris_settings.updated',
            target: null,
            reason: 'Pembaruan pengaturan QRIS Merchant resmi oleh Admin.',
            oldValues: ['qris_image_path' => $oldImagePath],
            newValues: $newValues,
            request: $request,
        );

        return back()->with('success', 'Pengaturan QRIS Merchant berhasil disimpan.');
    }

    private static function normalizeImagePath(mixed $imagePath): ?string
    {
        if (! is_string($imagePath)) {
            return null;
        }

        $trimmed = trim($imagePath);

        if ($trimmed === '' || str_contains($trimmed, "\0") || str_contains($trimmed, '..')) {
            return null;
        }

        $normalized = ltrim(str_replace('\\', '/', $trimmed), '/');

        if (! str_starts_with($normalized, 'qris/')) {
            return null;
        }

        return $normalized;
    }
}
