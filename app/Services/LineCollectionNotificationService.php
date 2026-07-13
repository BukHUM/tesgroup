<?php

namespace App\Services;

use App\Models\Hospital;
use App\Models\HospitalLineRecipient;
use App\Models\Transaction;
use App\Support\GeoDistance;
use App\Support\PortalUrl;
use Illuminate\Support\Collection;

class LineCollectionNotificationService
{
    public function __construct(
        private readonly LineMessagingService $lineMessaging,
        private readonly DriverTrackService $driverTrack,
        private readonly CollectionSurveyService $collectionSurvey,
        private readonly ChannelSettingsService $channelSettings,
    ) {}

    /**
     * @return array{fnsuccess: string, message: string, line_sent: bool, line_recipients: int, line_errors?: array}
     */
    public function startDeparture(
        Transaction $transaction,
        ?int $nextHospitalId = null,
        ?float $driverLat = null,
        ?float $driverLng = null,
    ): array {
        $transaction = $transaction->fresh(['hospital']);
        if ($transaction->inactive) {
            return $this->fail('รายการไม่พร้อมใช้งาน');
        }

        $targetHospitalId = $nextHospitalId ?? $transaction->hospital_id;
        $targetHospital = Hospital::find($targetHospitalId);
        if (! $targetHospital) {
            return $this->fail('ไม่พบโรงพยาบาลปลายทาง');
        }

        $now = now();
        if (! $transaction->departure_started_at) {
            $transaction->departure_started_at = $now;
        }
        $transaction->next_hospital_id = $targetHospitalId;
        $transaction->save();

        $this->driverTrack->ensureTrackToken($transaction->fresh());

        $transaction = $transaction->fresh();

        if ($driverLat !== null && $driverLng !== null) {
            $this->updateDriverLocation($transaction, $driverLat, $driverLng);
            $transaction = $transaction->fresh();
        }

        if ($transaction->line_departure_sent_at) {
            return [
                'fnsuccess' => 'true',
                'message' => 'บันทึกการเดินทางแล้ว (ส่ง LINE ไปแล้วก่อนหน้า)',
                'line_sent' => false,
                'line_recipients' => 0,
                'track_url' => $this->driverTrack->trackUrl($transaction),
            ];
        }

        $result = $this->broadcastToHospital(
            $targetHospital,
            $transaction,
            'departure',
            $this->buildDepartureMessage($transaction, $targetHospital),
        );

        if ($result['any_sent']) {
            $transaction->line_departure_sent_at = $now;
            $transaction->save();
        }

        return [
            'fnsuccess' => 'true',
            'message' => $result['message'],
            'line_sent' => $result['any_sent'],
            'line_recipients' => $result['sent_count'],
            'line_errors' => $result['errors'] ?: null,
            'track_url' => $this->driverTrack->trackUrl($transaction->fresh()),
        ];
    }

    /**
     * @return array{fnsuccess: string, message: string, line_sent: bool, distance_km?: float}
     */
    public function reportLocation(Transaction $transaction, float $lat, float $lng): array
    {
        $transaction = $transaction->fresh();
        if ($transaction->inactive || ! $transaction->departure_started_at) {
            return $this->fail('ยังไม่ได้เริ่มเดินทางไปปลายทาง');
        }

        if ($transaction->line_near_arrival_sent_at) {
            $transaction->driver_last_lat = $lat;
            $transaction->driver_last_lng = $lng;
            $transaction->driver_location_at = now();
            $transaction->save();

            return [
                'fnsuccess' => 'true',
                'message' => 'อัปเดตพิกัดแล้ว (แจ้งใกล้ถึงไปแล้ว)',
                'line_sent' => false,
            ];
        }

        $hospitalId = $transaction->next_hospital_id ?? $transaction->hospital_id;
        $hospital = Hospital::find($hospitalId);
        if (! $hospital || ! $hospital->line_notify_enabled) {
            $this->updateDriverLocation($transaction, $lat, $lng);

            return [
                'fnsuccess' => 'true',
                'message' => 'อัปเดตพิกัดแล้ว',
                'line_sent' => false,
            ];
        }

        $hosLat = GeoDistance::parseCoordinate($hospital->latitude);
        $hosLng = GeoDistance::parseCoordinate($hospital->longitude);
        if ($hosLat === null || $hosLng === null) {
            $this->updateDriverLocation($transaction, $lat, $lng);

            return [
                'fnsuccess' => 'true',
                'message' => 'อัปเดตพิกัดแล้ว (โรงพยาบาลไม่มีพิกัด — ข้ามแจ้งใกล้ถึง)',
                'line_sent' => false,
            ];
        }

        $distanceKm = GeoDistance::haversineKm($lat, $lng, $hosLat, $hosLng);
        $threshold = $this->nearDistanceKm($hospital);
        $this->updateDriverLocation($transaction, $lat, $lng);

        if ($distanceKm > $threshold) {
            return [
                'fnsuccess' => 'true',
                'message' => 'อัปเดตพิกัดแล้ว',
                'line_sent' => false,
                'distance_km' => round($distanceKm, 2),
            ];
        }

        $result = $this->broadcastToHospital(
            $hospital,
            $transaction,
            'near_arrival',
            $this->buildNearArrivalMessage($transaction, $hospital, $distanceKm),
        );

        if ($result['any_sent']) {
            $transaction->line_near_arrival_sent_at = now();
            $transaction->save();
        }

        return [
            'fnsuccess' => 'true',
            'message' => $result['message'],
            'line_sent' => $result['any_sent'],
            'distance_km' => round($distanceKm, 2),
        ];
    }

    /**
     * ขั้นที่ 3 — เช็คอินถึงหน้างาน — แจ้งลูกค้าว่าทีมถึงแล้ว
     *
     * @return array{fnsuccess: string, message: string, line_sent: bool}
     */
    public function sendAfterHospitalCheckIn(Transaction $transaction): array
    {
        $transaction->loadMissing(['hospital']);
        if ($transaction->line_hospital_checkin_sent_at) {
            return [
                'fnsuccess' => 'true',
                'message' => 'ส่ง LINE เช็คอินหน้างานไปแล้ว',
                'line_sent' => false,
            ];
        }

        $hospital = $transaction->hospital;
        if (! $hospital) {
            return $this->fail('ไม่พบโรงพยาบาล');
        }

        $result = $this->broadcastToHospital(
            $hospital,
            $transaction,
            'hospital_checkin',
            $this->buildHospitalCheckInMessage($transaction, $hospital),
        );

        if ($result['any_sent']) {
            $transaction->line_hospital_checkin_sent_at = now();
            $transaction->save();
        }

        return [
            'fnsuccess' => 'true',
            'message' => $result['message'],
            'line_sent' => $result['any_sent'],
        ];
    }

    /**
     * ขั้นที่ 4 — เช็คเอาท์จาก รพ. — แจ้งลูกค้า + ลิงก์ประเมิน (ไม่มีลิงก์ติดตาม)
     *
     * @return array{fnsuccess: string, message: string, line_sent: bool}
     */
    public function sendAfterHospitalCheckOut(Transaction $transaction): array
    {
        $transaction->loadMissing(['hospital']);
        if ($transaction->line_hospital_checkout_sent_at) {
            return [
                'fnsuccess' => 'true',
                'message' => 'ส่ง LINE เช็คเอาท์ รพ. ไปแล้ว',
                'line_sent' => false,
            ];
        }

        $hospital = $transaction->hospital;
        if (! $hospital) {
            return $this->fail('ไม่พบโรงพยาบาล');
        }

        $result = $this->broadcastToHospital(
            $hospital,
            $transaction,
            'hospital_checkout',
            $this->buildHospitalCheckOutMessage($transaction, $hospital),
        );

        if ($result['any_sent']) {
            $transaction->line_hospital_checkout_sent_at = now();
            $transaction->save();
        }

        return [
            'fnsuccess' => 'true',
            'message' => $result['message'],
            'line_sent' => $result['any_sent'],
        ];
    }

    /**
     * แจ้งลูกค้าเมื่อถ่ายรูปครบแล้ว รอยืนยัน PIN ผ่านพอร์ทัล (ลูกค้าไม่อยู่หน้างาน)
     *
     * @return array{fnsuccess: string, message: string, line_sent: bool}
     */
    public function sendAwaitingCustomerConfirmation(Transaction $transaction): array
    {
        $transaction = $transaction->fresh(['hospital']);
        if ($transaction->inactive || $transaction->line_customer_confirm_sent_at) {
            return [
                'fnsuccess' => 'true',
                'message' => 'แจ้งรอยืนยัน PIN ไปแล้ว',
                'line_sent' => false,
            ];
        }

        if ($transaction->customer_confirmed_at !== null) {
            return [
                'fnsuccess' => 'true',
                'message' => 'ลูกค้ายืนยันแล้ว',
                'line_sent' => false,
            ];
        }

        $hospital = $transaction->hospital;
        if (! $hospital || ! $hospital->hasCustomerConfirmPin()) {
            return $this->fail('โรงพยาบาลยังไม่ได้ตั้ง PIN ลูกค้า');
        }

        $result = $this->broadcastToHospital(
            $hospital,
            $transaction,
            'customer_confirm',
            $this->buildAwaitingCustomerConfirmMessage($transaction, $hospital),
        );

        if ($result['any_sent']) {
            $transaction->line_customer_confirm_sent_at = now();
            $transaction->save();
        }

        return [
            'fnsuccess' => 'true',
            'message' => $result['message'],
            'line_sent' => $result['any_sent'],
        ];
    }

    /**
     * แจ้งลูกค้าเมื่อยืนยัน PIN / น้ำหนักสำเร็จแล้ว
     *
     * @return array{fnsuccess: string, message: string, line_sent: bool}
     */
    public function sendAfterCustomerConfirmed(Transaction $transaction): array
    {
        $transaction = $transaction->fresh(['hospital']);
        if ($transaction->inactive) {
            return $this->fail('รายการไม่พร้อมใช้งาน');
        }

        if ($transaction->line_customer_confirmed_sent_at) {
            return [
                'fnsuccess' => 'true',
                'message' => 'ส่ง LINE ลูกค้ายืนยันแล้วไปก่อนหน้า',
                'line_sent' => false,
            ];
        }

        if ($transaction->customer_confirmed_at === null) {
            return $this->fail('ลูกค้ายังไม่ได้ยืนยัน');
        }

        $hospital = $transaction->hospital;
        if (! $hospital) {
            return $this->fail('ไม่พบโรงพยาบาล');
        }

        $result = $this->broadcastToHospital(
            $hospital,
            $transaction,
            'customer_confirmed',
            $this->buildCustomerConfirmedMessage($transaction, $hospital),
        );

        if ($result['any_sent']) {
            $transaction->line_customer_confirmed_sent_at = now();
            $transaction->save();
        }

        return [
            'fnsuccess' => 'true',
            'message' => $result['message'],
            'line_sent' => $result['any_sent'],
        ];
    }

    /**
     * @deprecated ขั้นที่ 4 (ศูนย์กำจัด) ไม่ส่ง LINE ลูกค้า — ใช้ sendAfterHospitalCheckOut แทน
     */
    public function sendCompletedAfterCheckOut(Transaction $transaction): array
    {
        return [
            'fnsuccess' => 'true',
            'message' => 'ไม่ส่ง LINE ที่ศูนย์กำจัด (แจ้งลูกค้าเมื่อเช็คเอาท์ รพ. แล้ว)',
            'line_sent' => false,
        ];
    }

    /**
     * @deprecated ใช้ sendCompletedAfterCheckOut — ลายเซ็น รพ. ไม่ส่ง LINE อีกต่อไป
     */
    public function sendCompletedAfterHospitalSign(Transaction $transaction): array
    {
        return [
            'fnsuccess' => 'true',
            'message' => 'LINE สำเร็จส่งเมื่อเช็คเอาท์เท่านั้น',
            'line_sent' => false,
        ];
    }

    public function sendTestToHospital(Hospital $hospital, string $lineUserId): array
    {
        $message = '[TES] ทดสอบการแจ้งเตือน LINE — '.$hospital->hospital_name;
        $push = $this->lineMessaging->pushText(
            $lineUserId,
            $message,
            $hospital->id,
            null,
            'test',
        );

        return [
            'ok' => $push['ok'] ?? false,
            'message' => ($push['ok'] ?? false) ? 'ส่งข้อความทดสอบแล้ว' : ($push['error'] ?? $push['reason'] ?? 'ส่งไม่สำเร็จ'),
        ];
    }

    private function nearDistanceKm(Hospital $hospital): float
    {
        if ($hospital->line_near_distance_km !== null && (float) $hospital->line_near_distance_km > 0) {
            return (float) $hospital->line_near_distance_km;
        }

        return $this->channelSettings->getFloat('line', 'near_distance_km', 3.0);
    }

    private function updateDriverLocation(Transaction $transaction, float $lat, float $lng): void
    {
        $transaction->driver_last_lat = $lat;
        $transaction->driver_last_lng = $lng;
        $transaction->driver_location_at = now();
        $transaction->save();
    }

    /**
     * @return array{any_sent: bool, sent_count: int, message: string, errors: array<int, string>}
     */
    private function broadcastToHospital(
        Hospital $hospital,
        Transaction $transaction,
        string $messageType,
        string $text,
    ): array {
        if (! $hospital->line_notify_enabled) {
            return [
                'any_sent' => false,
                'sent_count' => 0,
                'message' => 'โรงพยาบาลปิดการแจ้ง LINE',
                'errors' => [],
            ];
        }

        $recipients = $this->activeRecipients($hospital->id);
        if ($recipients->isEmpty()) {
            return [
                'any_sent' => false,
                'sent_count' => 0,
                'message' => 'ยังไม่มีผู้รับ LINE ที่ผูกกับโรงพยาบาล',
                'errors' => [],
            ];
        }

        $sent = 0;
        $errors = [];
        foreach ($recipients as $recipient) {
            $push = $this->lineMessaging->pushText(
                $recipient->line_user_id,
                $text,
                $hospital->id,
                $transaction->id,
                $messageType,
            );
            if ($push['ok'] ?? false) {
                $sent++;
            } else {
                $errors[] = ($recipient->display_name ?: $recipient->line_user_id).': '.($push['error'] ?? $push['reason'] ?? 'failed');
            }
        }

        return [
            'any_sent' => $sent > 0,
            'sent_count' => $sent,
            'message' => $sent > 0
                ? 'ส่ง LINE แล้ว '.$sent.' ราย'
                : 'ส่ง LINE ไม่สำเร็จ',
            'errors' => $errors,
        ];
    }

    /** @return Collection<int, HospitalLineRecipient> */
    private function activeRecipients(int $hospitalId): Collection
    {
        return HospitalLineRecipient::query()
            ->where('hospital_id', $hospitalId)
            ->active()
            ->orderByRaw("CASE WHEN role = 'primary' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get();
    }

    private function buildDepartureMessage(Transaction $transaction, Hospital $hospital): string
    {
        $ref = $transaction->ref_no ?: '#'.$transaction->id;
        $trackUrl = $this->driverTrack->trackUrl($transaction->fresh());

        return "ทีม TES กำลังเดินทางไป {$hospital->hospital_name} รหัสงาน {$ref}\nติดตามตำแหน่ง: {$trackUrl}";
    }

    private function buildNearArrivalMessage(Transaction $transaction, Hospital $hospital, float $distanceKm): string
    {
        $ref = $transaction->ref_no ?: '#'.$transaction->id;
        $km = number_format($distanceKm, 1);
        $trackUrl = $transaction->track_token
            ? $this->driverTrack->trackUrl($transaction)
            : '';

        $suffix = $trackUrl !== '' ? "\nติดตามตำแหน่ง: {$trackUrl}" : '';

        return "ใกล้ถึง {$hospital->hospital_name} แล้ว (ประมาณ {$km} กม.) รหัสงาน {$ref}{$suffix}";
    }

    private function buildHospitalCheckInMessage(Transaction $transaction, Hospital $hospital): string
    {
        $ref = $transaction->ref_no ?: '#'.$transaction->id;

        return "ทีม TES ถึงหน้างานแล้วที่ {$hospital->hospital_name} รหัสงาน {$ref}\nกำลังเริ่มเก็บขน";
    }

    private function buildHospitalCheckOutMessage(Transaction $transaction, Hospital $hospital): string
    {
        $ref = $transaction->ref_no ?: '#'.$transaction->id;
        $surveyUrl = $transaction->survey_token
            ? url('/survey/'.$transaction->survey_token)
            : $this->collectionSurvey->surveyUrl($transaction);

        return "เก็บขนที่ {$hospital->hospital_name} เสร็จสิ้นแล้ว (ออกจากหน้างาน) รหัสงาน {$ref}\nกรุณาประเมินบริการ: {$surveyUrl}";
    }

    private function buildAwaitingCustomerConfirmMessage(Transaction $transaction, Hospital $hospital): string
    {
        $ref = $transaction->ref_no ?: '#'.$transaction->id;
        $portalUrl = PortalUrl::transaction((int) $transaction->id);

        return "ทีม TES ถ่ายรูปหลักฐานครบแล้ว รอลูกค้ายืนยันน้ำหนัก\n{$hospital->hospital_name} รหัสงาน {$ref}\n".
            "หากไม่อยู่หน้างาน กรุณาเข้าพอร์ทัลลูกค้าเพื่อตรวจสอบรูป/น้ำหนักและกรอก PIN:\n{$portalUrl}";
    }

    private function buildCustomerConfirmedMessage(Transaction $transaction, Hospital $hospital): string
    {
        $ref = $transaction->ref_no ?: '#'.$transaction->id;

        return "ลูกค้ายืนยันน้ำหนักแล้ว\n{$hospital->hospital_name} รหัสงาน {$ref}\nขอบคุณที่ยืนยัน — ทีม TES จะดำเนินการขั้นถัดไป";
    }

    /**
     * @return array{line_sent: bool, line_recipients: int, line_errors?: list<string>|null}
     */
    public function notifyBacklogResolution(Hospital $hospital, Transaction $transaction, string $text): array
    {
        $result = $this->broadcastToHospital($hospital, $transaction, 'backlog_resolution', $text);

        return [
            'line_sent' => $result['any_sent'],
            'line_recipients' => $result['sent_count'],
            'line_errors' => $result['errors'] !== [] ? $result['errors'] : null,
        ];
    }

    /** @return array{fnsuccess: string, message: string, line_sent: bool} */
    private function fail(string $message): array
    {
        return [
            'fnsuccess' => 'false',
            'message' => $message,
            'line_sent' => false,
        ];
    }
}
