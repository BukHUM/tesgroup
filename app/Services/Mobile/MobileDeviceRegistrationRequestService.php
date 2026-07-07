<?php

namespace App\Services\Mobile;

use App\Models\MobileDeviceRegistrationRequest;
use App\Models\User;
use App\Support\AuditLogRecorder;
use App\Support\MobileDeviceId;
use App\Support\UserIdentifierNormalizer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MobileDeviceRegistrationRequestService
{
    private static ?bool $requestsTableExists = null;

    private static ?int $pendingCountCache = null;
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
        if (! $this->requestsTableExists()) {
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
        if (! $this->requestsTableExists()) {
            return 0;
        }

        if (self::$pendingCountCache === null) {
            self::$pendingCountCache = (int) MobileDeviceRegistrationRequest::query()
                ->where('status', MobileDeviceRegistrationRequest::STATUS_PENDING)
                ->count();
        }

        return self::$pendingCountCache;
    }

    private function requestsTableExists(): bool
    {
        if (self::$requestsTableExists === null) {
            self::$requestsTableExists = Schema::hasTable('tb_mobile_device_registration_requests');
        }

        return self::$requestsTableExists;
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
     * @return array{fnsuccess: bool, message: string}
     */
    public function approve(int $requestId, int $processedBy): array
    {
        if (! $this->requestsTableExists()) {
            return [
                'fnsuccess' => false,
                'message' => 'ระบบคำขอลงทะเบียนเครื่องยังไม่พร้อมใช้งาน',
            ];
        }

        return DB::transaction(function () use ($requestId, $processedBy) {
            $registrationRequest = MobileDeviceRegistrationRequest::query()
                ->where('id', $requestId)
                ->where('status', MobileDeviceRegistrationRequest::STATUS_PENDING)
                ->lockForUpdate()
                ->first();

            if ($registrationRequest === null) {
                return [
                    'fnsuccess' => false,
                    'message' => 'ไม่พบคำขอหรือดำเนินการแล้ว',
                ];
            }

            $user = User::query()->find($registrationRequest->user_id);
            if ($user === null) {
                return [
                    'fnsuccess' => false,
                    'message' => 'ไม่พบข้อมูลพนักงานที่เกี่ยวข้อง',
                ];
            }

            if ((int) $user->inactive === 1) {
                return [
                    'fnsuccess' => false,
                    'message' => 'บัญชีพนักงานนี้ถูกปิดใช้งาน',
                ];
            }

            $deviceId = MobileDeviceId::normalize($registrationRequest->device_id);
            if ($deviceId === null || ! MobileDeviceId::isValid($deviceId)) {
                return [
                    'fnsuccess' => false,
                    'message' => 'รหัสเครื่องในคำขอไม่ถูกต้อง',
                ];
            }

            $boundElsewhere = User::query()
                ->where('mobile_device_id', $deviceId)
                ->where('id', '!=', $user->id)
                ->first(['full_name', 'uname', 'user_code']);
            if ($boundElsewhere !== null) {
                $duplicate = MobileDeviceId::duplicateAssignmentMessage($deviceId, (int) $user->id);

                return [
                    'fnsuccess' => false,
                    'message' => $duplicate ?? 'รหัสเครื่องนี้ถูกผูกกับพนักงานคนอื่นแล้ว',
                ];
            }

            $userBefore = AuditLogRecorder::userSnapshot($user);

            $note = trim((string) ($registrationRequest->device_note ?? ''));
            $user->update([
                'mobile_device_id' => $deviceId,
                'mobile_device_note' => $note !== '' ? $note : $user->mobile_device_note,
                'update_by' => $processedBy,
            ]);

            $registrationRequest->update([
                'status' => MobileDeviceRegistrationRequest::STATUS_APPROVED,
                'processed_by' => $processedBy,
                'processed_at' => now(),
            ]);

            MobileDeviceRegistrationRequest::query()
                ->where('user_id', $user->id)
                ->where('status', MobileDeviceRegistrationRequest::STATUS_PENDING)
                ->where('id', '!=', $registrationRequest->id)
                ->update([
                    'status' => MobileDeviceRegistrationRequest::STATUS_SUPERSEDED,
                    'processed_by' => $processedBy,
                    'processed_at' => now(),
                ]);

            $user->refresh();
            try {
                AuditLogRecorder::recordUserUpdate($user, $userBefore);
            } catch (\Throwable $e) {
                report($e);
            }

            return [
                'fnsuccess' => true,
                'message' => 'อนุมัติและบันทึกรหัสเครื่องให้ '.$user->full_name.' แล้ว',
            ];
        });
    }

    /**
     * @return array{fnsuccess: bool, message: string}
     */
    public function reject(int $requestId, int $processedBy): array
    {
        if (! $this->requestsTableExists()) {
            return [
                'fnsuccess' => false,
                'message' => 'ระบบคำขอลงทะเบียนเครื่องยังไม่พร้อมใช้งาน',
            ];
        }

        $registrationRequest = MobileDeviceRegistrationRequest::query()
            ->where('id', $requestId)
            ->where('status', MobileDeviceRegistrationRequest::STATUS_PENDING)
            ->first();

        if ($registrationRequest === null) {
            return [
                'fnsuccess' => false,
                'message' => 'ไม่พบคำขอหรือดำเนินการแล้ว',
            ];
        }

        $registrationRequest->update([
            'status' => MobileDeviceRegistrationRequest::STATUS_REJECTED,
            'processed_by' => $processedBy,
            'processed_at' => now(),
        ]);

        return [
            'fnsuccess' => true,
            'message' => 'ปฏิเสธคำขอลงทะเบียนเครื่องแล้ว',
        ];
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

        $hasPending = $this->requestsTableExists()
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
