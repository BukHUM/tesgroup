<?php

namespace App\Http\Controllers\Corporate;

use App\Http\Controllers\Controller;
use App\Models\Corporate\ContactLead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        // Honeypot
        if (filled($request->input('website'))) {
            return back()->with('corporate_contact_ok', true);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'organization' => ['nullable', 'string', 'max:180'],
            'email' => ['required', 'email', 'max:180'],
            'phone' => ['nullable', 'string', 'max:40'],
            'message' => ['required', 'string', 'max:5000'],
        ], [], [
            'name' => 'ชื่อ',
            'organization' => 'องค์กร',
            'email' => 'อีเมล',
            'phone' => 'โทรศัพท์',
            'message' => 'ข้อความ',
        ]);

        ContactLead::query()->create([
            ...$data,
            'ip' => $request->ip(),
        ]);

        return back()->with('corporate_contact_ok', true);
    }
}
