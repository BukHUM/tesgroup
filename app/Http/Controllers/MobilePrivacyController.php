<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class MobilePrivacyController extends Controller
{
    public function show(): View
    {
        return view('mobile.privacy', [
            'version' => (string) config('mobile.privacy.version', '2026-07-01'),
            'contactEmail' => $this->nullableConfig('mobile.privacy.contact_email'),
            'contactPhone' => $this->nullableConfig('mobile.privacy.contact_phone'),
        ]);
    }

    private function nullableConfig(string $key): ?string
    {
        $value = config($key);

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
