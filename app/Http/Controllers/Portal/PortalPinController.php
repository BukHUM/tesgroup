<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Hospital;
use App\Support\PortalSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PortalPinController extends Controller
{
    public function edit(): View|RedirectResponse
    {
        $hospital = $this->hospitalForPin();

        return view('portal.pin', [
            'hospital' => $hospital,
            'hasPin' => $hospital->hasCustomerConfirmPin(),
            'displayName' => session(PortalSession::KEY_DISPLAY_NAME),
            'allowedHospitalCount' => count(PortalSession::allowedHospitalIds()),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $hospital = $this->hospitalForPin();
        $hasPin = $hospital->hasCustomerConfirmPin();

        $rules = [
            'pin' => ['required', 'string', 'regex:/^\d{6}$/', 'confirmed'],
        ];
        $messages = [
            'pin.required' => 'กรุณาระบุ PIN ใหม่',
            'pin.regex' => 'PIN ต้องเป็นตัวเลข 6 หลัก',
            'pin.confirmed' => 'PIN ใหม่กับยืนยันไม่ตรงกัน',
        ];

        if ($hasPin) {
            $rules['current_pin'] = ['required', 'string', 'regex:/^\d{6}$/'];
            $messages['current_pin.required'] = 'กรุณาระบุ PIN ปัจจุบัน';
            $messages['current_pin.regex'] = 'PIN ปัจจุบันต้องเป็นตัวเลข 6 หลัก';
        }

        $validated = $request->validate($rules, $messages);

        if ($hasPin) {
            if (! Hash::check($validated['current_pin'], (string) $hospital->customer_confirm_pin_hash)) {
                throw ValidationException::withMessages([
                    'current_pin' => 'PIN ปัจจุบันไม่ถูกต้อง',
                ]);
            }
        }

        $hospital->setCustomerConfirmPin($validated['pin']);
        $hospital->save();

        Log::channel('portal')->info('portal.pin_updated', [
            'hospital_id' => $hospital->id,
            'was_reset' => $hasPin,
        ]);

        return redirect()->route('portal.pin.edit')
            ->with('success', $hasPin ? 'เปลี่ยน PIN ยืนยันเรียบร้อยแล้ว' : 'ตั้ง PIN ยืนยันเรียบร้อยแล้ว');
    }

    private function hospitalForPin(): Hospital
    {
        $hospitalId = (int) PortalSession::hospitalId();
        PortalSession::assertHospitalAllowed($hospitalId);

        $hospital = Hospital::query()
            ->select(['id', 'hospital_name', 'customer_confirm_pin_hash', 'inactive'])
            ->find($hospitalId);

        abort_if(! $hospital, 404);

        return $hospital;
    }
}
