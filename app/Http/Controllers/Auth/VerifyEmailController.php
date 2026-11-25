<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

class VerifyEmailController extends Controller
{
    /**
     * Mark the authenticated user's email address as verified.
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        $landingUrl = route($request->user()->landingRouteName(), absolute: false);

        if ($request->user()->hasVerifiedEmail()) {
            return $this->redirectAfterVerification($request->user()->isPelanggan(), $landingUrl);
        }

        if ($request->user()->markEmailAsVerified()) {
            event(new Verified($request->user()));
        }

        return $this->redirectAfterVerification($request->user()->isPelanggan(), $landingUrl);
    }

    private function redirectAfterVerification(bool $isPelanggan, string $landingUrl): RedirectResponse
    {
        $url = $landingUrl . '?verified=1';

        return $isPelanggan
            ? redirect($url)
            : redirect()->intended($url);
    }
}
