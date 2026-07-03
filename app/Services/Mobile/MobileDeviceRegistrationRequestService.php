<?php

namespace App\Services\Mobile;

use App\Models\MobileDeviceRegistrationRequest;
use App\Models\User;
use App\Support\MobileDeviceId;
use App\Support\UserIdentifierNormalizer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MobileDeviceRegistrationRequestService
{
    /**
     * @return array{fnsuccess: bool, message: string}
     */
    public function submit(
        string $userCode,
        string $deviceId,
        string $devicePlatform = 'android',
        ?string $deviceNote = null,
    ): array {
        $normalizedCode = UserIdentifierNormalizer::userCode($userCode);
        if ($normalizedCode === null || $normalizedCode === '') {
            return [
                'fnsuccess' => false,
                'message' => 'กรุณากรอกรหัสพนักงาน',
            ];
        }

        $normalizedDeviceId = MobileDeviceId::normalize($deviceId);
        if ($normalizedDeviceId === null || ! MobileDeviceId::isValid($normalizedDeviceId)) {
            return [
                'fnsuccess' => false,
                'message' => 'ไม่พบรหัสเครื่อง กรุณาติดต่อผู้ดูแลระบบ',
            ];
        }

        $platform = strtolower(trim($devicePlatform));
        if (! in_array($platform, ['android', 'ios'], true)) {
            $platform = 'android';
        }

        $user = User::query()
            ->where('user_code', $normalizedCode)
            ->orWhere('uname', $normalizedCode)
            ->first();

        if ($user === null) {
            return [
                'fnsuccess' => false,
                'message' => 'ไม่พบรหัสพนักงานในระบบ ตรวจสอบรหัสแล้วลองใหม่',
            ];
        }

        if ((int) $user->inactive === 1) {
            return [
                'fnsuccess' => false,
                'message' => 'บัญชีพนักงานนี้ถูกปิดใช้งาน ติดต่อผู้ดูแลระบบ',
            ];
        }

        $boundUser = User::query()
            ->where('mobile_device_id', $normalizedDeviceId)
            ->where('id', '!=', $user->id)
            ->first();
        if ($boundUser !== null) {
            return [
                'fnsuccess' => false,
                'message' => 'รหัสเครื่องนี้ถูกผูกกับพนักงานคนอื่นแล้ว',
            ];
        }

        if (trim((string) $user->mobile_device_id) === $normalizedDeviceId) {
            return [
                'fnsuccess' => true,
                'message' => 'เครื่องนี้ลงทะเบียนกับบัญชีของคุณแล้ว — ลองเข้าสู่ระบบ',
            ];
        }

        $recentDuplicate = MobileDeviceRegistrationRequest::query()
            ->where('status', MobileDeviceRegistrationRequest::STATUS_PENDING)
            ->where('user_id', $user->id)
            ->where('device_id', $normalizedDeviceId)
            ->where('created_at', '>=', now()->subHours(24))
            ->exists();
        if ($recentDuplicate) {
            return [
                'fnsuccess' => true,
                'message' => 'ส่งคำขอลงทะเบียนแล้ว — รอผู้ดูแลระบบอนุมัติ',
            ];
        }

        DB::transaction(function () use ($user, $normalizedCode, $normalizedDeviceId, $platform, $deviceNote) {
            MobileDeviceRegistrationRequest::query()
                ->where('status', MobileDeviceRegistrationRequest::STATUS_PENDING)
                ->where('user_id', $user->id)
                ->update([
                    'status' => MobileDeviceRegistrationRequest::STATUS_SUPERSEDED,
                    'processed_at' => now(),
                ]);

            $request = MobileDeviceRegistrationRequest::query()->create([
                'user_id' => $user->id,
                'user_code' => $normalizedCode,
                'device_id' => $normalizedDeviceId,
                'device_platform' => $platform,
                'device_note' => $deviceNote !== null ? mb_substr(trim($deviceNote), 0, 255) : null,
                'status' => MobileDeviceRegistrationRequest::STATUS_PENDING,
            ]);

            app(MobileDeviceRegistrationNotificationService::class)->notifyNewRequest($request);
        });

        return [
            'fnsuccess' => true,
            'message' => 'ส่งคำขอลงทะเบียนเครื่องแล้ว — ผู้ดูแลระบบจะตรวจสอบและอนุมัติ',
        ];
    }

    /**
     * @return Collection<int, MobileDeviceRegistrationRequest>
     */
    public function pendingRequests(int $limit = 30): Collection
    {
        if (! Schema::hasTable('tb_mobile_device_registration_requests')) {
            return collect();
        }

        return MobileDeviceRegistrationRequest::query()
            ->with(['user:id,full_name,user_code,uname'])
            ->where('status', MobileDeviceRegistrationRequest::STATUS_PENDING)
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();
    }

    public function pendingCount(): int
    {
        if (! Schema::hasTable('tb_mobile_device_registration_requests')) {
            return 0;
        }

        return MobileDeviceRegistrationRequest::query()
            ->where('status', MobileDeviceRegistrationRequest::STATUS_PENDING)
            ->count();
    }

    public function latestPendingForUser(int $userId): ?MobileDeviceRegistrationRequest
    {
        return MobileDeviceRegistrationRequest::query()
            ->where('user_id', $userId)
            ->where('status', MobileDeviceRegistrationRequest::STATUS_PENDING)
            ->orderByDesc('created_at')
            ->first();
    }

    public function markApprovedForUserDevice(User $user, int $processedBy): void
    {
        $deviceId = MobileDeviceId::normalize($user->mobile_device_id);
        if ($deviceId === null) {
            return;
        }

        MobileDeviceRegistrationRequest::query()
            ->where('user_id', $user->id)
            ->where('device_id', $deviceId)
            ->where('status', MobileDeviceRegistrationRequest::STATUS_PENDING)
            ->update([
                'status' => MobileDeviceRegistrationRequest::STATUS_APPROVED,
                'processed_by' => $processedBy,
                'processed_at' => now(),
            ]);
    }

    /**
     * @return array{status: string, message: string}
     */
    public function resolveDeviceStatus(string $deviceId): array
    {
        $normalizedDeviceId = MobileDeviceId::normalize($deviceId);
        if ($normalizedDeviceId === null || ! MobileDeviceId::isValid($normalizedDeviceId)) {
            return [
                'status' => 'unknown',
                'message' => 'ไม่พบรหัสเครื่อง กรุณาติดต่อผู้ดูแลระบบ',
            ];
        }

        if (! Schema::hasTable('tb_user')) {
            return [
                'status' => 'unknown',
                'message' => 'ไม่สามารถตรวจสอบสถานะเครื่องได้ในขณะนี้',
            ];
        }

        $boundUser = User::query()
            ->where('mobile_device_id', $normalizedDeviceId)
            ->where('inactive', 0)
            ->first();
        if ($boundUser !== null) {
            return [
                'status' => 'registered',
                'message' => 'เครื่องนี้ลงทะเบียนแล้ว — กดเข้าสู่ระบบได้',
            ];
        }

        $hasPending = Schema::hasTable('tb_mobile_device_registration_requests')
            && MobileDeviceRegistrationRequest::query()
                ->where('device_id', $normalizedDeviceId)
                ->where('status', MobileDeviceRegistrationRequest::STATUS_PENDING)
                ->exists();
        if ($hasPending) {
            return [
                'status' => 'pending',
                'message' => 'ส่งคำขอลงทะเบียนแล้ว — รอผู้ดูแลระบบอนุมัติ',
            ];
        }

        return [
            'status' => 'unregistered',
            'message' => 'ยังไม่ได้ลงทะเบียน — แจ้งผู้ดูแลระบบหรือส่งคำขอลงทะเบียน',
        ];
    }
}
