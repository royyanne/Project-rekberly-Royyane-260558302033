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

        return view('public.home', compact('feePercentage'));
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
        return view('public.contact');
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
}
