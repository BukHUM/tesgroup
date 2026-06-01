<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Hospital;
use App\Models\HospitalPortalAccess;
use App\Support\AuditLogRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class HospitalPortalAccessController extends Controller
{
    public function index(Hospital $hospital): JsonResponse
    {
        $rows = $hospital->portalAccess()
            ->orderByDesc('is_active')
            ->orderBy('email')
            ->get()
            ->map(fn (HospitalPortalAccess $row) => [
                'id' => $row->id,
                'auth_type' => $row->auth_type,
                'email' => $row->email,
                'display_name' => $row->display_name,
                'line_user_id' => $row->line_user_id,
                'is_active' => $row->is_active,
                'granted_at' => $row->granted_at?->format('d/m/Y H:i'),
                'last_login_at' => $row->last_login_at?->format('d/m/Y H:i'),
            ]);

        return response()->json(['access' => $rows]);
    }

    public function store(Request $request, Hospital $hospital): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:120'],
            'password' => ['required', 'string', 'min:8', 'max:255'],
            'display_name' => ['nullable', 'string', 'max:120'],
        ], [], [
            'email' => 'อีเมล',
            'password' => 'รหัสผ่าน',
            'display_name' => 'ชื่อแสดง',
        ]);

        $email = strtolower(trim($data['email']));

        $exists = HospitalPortalAccess::query()
            ->where('hospital_id', $hospital->id)
            ->where('email', $email)
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'อีเมลนี้มีสิทธิ์พอร์ทัลในโรงพยาบาลนี้แล้ว',
            ], 422);
        }

        $row = HospitalPortalAccess::create([
            'hospital_id' => $hospital->id,
            'auth_type' => HospitalPortalAccess::AUTH_WEB,
            'email' => $email,
            'password' => Hash::make($data['password']),
            'display_name' => $data['display_name'] ?? null,
            'is_active' => true,
            'granted_by' => auth()->id(),
            'granted_at' => now(),
        ]);

        AuditLogRecorder::recordWorkflow(
            'portal_access_grant',
            'hospitals.portal-access.store',
            $hospital,
            ['email' => $email, 'id' => $row->id],
        );

        return response()->json([
            'success' => true,
            'access' => [
                'id' => $row->id,
                'email' => $row->email,
                'display_name' => $row->display_name,
                'is_active' => $row->is_active,
            ],
        ]);
    }

    public function destroy(Hospital $hospital, HospitalPortalAccess $portalAccess): JsonResponse
    {
        if ((int) $portalAccess->hospital_id !== (int) $hospital->id) {
            abort(404);
        }

        $email = $portalAccess->email;
        $portalAccess->delete();

        AuditLogRecorder::recordWorkflow(
            'portal_access_revoke',
            'hospitals.portal-access.destroy',
            $hospital,
            ['email' => $email],
        );

        return response()->json(['success' => true]);
    }

    public function toggle(Hospital $hospital, HospitalPortalAccess $portalAccess): JsonResponse
    {
        if ((int) $portalAccess->hospital_id !== (int) $hospital->id) {
            abort(404);
        }

        $portalAccess->update(['is_active' => ! $portalAccess->is_active]);

        return response()->json([
            'success' => true,
            'is_active' => $portalAccess->is_active,
        ]);
    }
}
