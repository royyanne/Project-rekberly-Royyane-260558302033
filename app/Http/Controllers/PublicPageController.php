<?php

namespace App\Http\Controllers;

use App\Models\PlatformSetting;
use Illuminate\View\View;
use Throwable;

class PublicPageController extends Controller
{
    public function home(): View
    {
        $defaultFee = (float) config('rekberly.default_fee_percentage', 0);

        try {
            $rawFee = PlatformSetting::getValue('default_fee_percentage', $defaultFee);
            $feePercentage = max(0.0, (float) $rawFee);
        } catch (Throwable) {
            $feePercentage = max(0.0, $defaultFee);
        }

        $supportContacts = $this->resolveSupportContacts();

        return view('public.home', compact('feePercentage', 'supportContacts'));
    }

    public function about(): View
    {
        return view('public.about');
    }

    public function howItWorks(): View
    {
        return view('public.how-it-works');
    }

    public function faq(): View
    {
        return view('public.faq');
    }

    public function contact(): View
    {
        $supportContacts = $this->resolveSupportContacts();

        return view('public.contact', compact('supportContacts'));
    }

    public function terms(): View
    {
        return view('public.terms');
    }

    public function privacy(): View
    {
        return view('public.privacy');
    }

    public function transactionRoom(): View
    {
        return view('public.transaction-room');
    }

    /**
     * Resolve official support contact channels from platform settings with config fallback.
     *
     * @return array{email: ?string, whatsapp_url: ?string, whatsapp_display: ?string, telegram_url: ?string, telegram_handle: ?string, hours: string}
     */
    private function resolveSupportContacts(): array
    {
        $defaultEmail = trim((string) config('rekberly.support.email', ''));
        $defaultWhatsapp = trim((string) config('rekberly.support.whatsapp', ''));
        $defaultTelegram = trim((string) config('rekberly.support.telegram', ''));
        $defaultHours = trim((string) config('rekberly.support.hours', 'Setiap Hari, 08.00 - 22.00 WIB'));

        try {
            $email = trim((string) PlatformSetting::getValue('support_email', $defaultEmail));
            $whatsapp = trim((string) PlatformSetting::getValue('support_whatsapp', $defaultWhatsapp));
            $telegram = trim((string) PlatformSetting::getValue('support_telegram', $defaultTelegram));
            $hours = trim((string) PlatformSetting::getValue('support_hours', $defaultHours));
        } catch (Throwable) {
            $email = $defaultEmail;
            $whatsapp = $defaultWhatsapp;
            $telegram = $defaultTelegram;
            $hours = $defaultHours;
        }

        if ($email === '' || str_ends_with(strtolower($email), '@example.com') || str_ends_with(strtolower($email), '.local')) {
            $email = '';
        }

        $whatsappDigits = preg_replace('/\D+/', '', $whatsapp) ?? '';
        $telegramUsername = ltrim($telegram, '@');

        return [
            'email' => $email !== '' ? $email : null,
            'whatsapp_url' => $whatsappDigits !== '' ? 'https://wa.me/'.$whatsappDigits : null,
            'whatsapp_display' => $whatsapp !== '' ? $whatsapp : null,
            'telegram_url' => $telegramUsername !== '' ? 'https://t.me/'.$telegramUsername : null,
            'telegram_handle' => $telegramUsername !== '' ? '@'.$telegramUsername : null,
            'hours' => $hours !== '' ? $hours : 'Setiap Hari, 08.00 - 22.00 WIB',
        ];
    }
}
