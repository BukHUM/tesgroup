<?php

namespace App\Services;

use App\Models\Hospital;
use App\Models\HospitalLineRecipient;
use App\Models\Transaction;
use App\Support\GeoDistance;
use Illuminate\Support\Collection;

class LineCollectionNotificationService
{
    public function __construct(
        private readonly LineMessagingService $lineMessaging,
    ) {}

    /**
     * @return array{fnsuccess: string, message: string, line_sent: bool, line_recipients: int, line_errors?: array}
     */
    public function startDeparture(Transaction $transaction, ?int $nextHospitalId = null): array
    {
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

        if ($transaction->line_departure_sent_at) {
            return [
                'fnsuccess' => 'true',
                'message' => 'บันทึกการเดินทางแล้ว (ส่ง LINE ไปแล้วก่อนหน้า)',
                'line_sent' => false,
                'line_recipients' => 0,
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
     * หลังลายเซ็นโรงพยาบาล (sign_type=hos) — Gate A2 default
     *
     * @return array{fnsuccess: string, message: string, line_sent: bool}
     */
    public function sendCompletedAfterHospitalSign(Transaction $transaction): array
    {
        $transaction = $transaction->fresh(['hospital']);
        if ($transaction->line_completed_sent_at) {
            return [
                'fnsuccess' => 'true',
                'message' => 'ส่ง LINE สำเร็จไปแล้ว',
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
            'completed_survey',
            $this->buildCompletedMessage($transaction, $hospital),
        );

        if ($result['any_sent']) {
            $transaction->line_completed_sent_at = now();
            $transaction->save();
        }

        return [
            'fnsuccess' => 'true',
            'message' => $result['message'],
            'line_sent' => $result['any_sent'],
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

        return (float) config('line.near_distance_km', 3);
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

        return "ทีม TES กำลังเดินทางไป {$hospital->hospital_name} รหัสงาน {$ref}";
    }

    private function buildNearArrivalMessage(Transaction $transaction, Hospital $hospital, float $distanceKm): string
    {
        $ref = $transaction->ref_no ?: '#'.$transaction->id;
        $km = number_format($distanceKm, 1);

        return "ใกล้ถึง {$hospital->hospital_name} แล้ว (ประมาณ {$km} กม.) รหัสงาน {$ref}";
    }

    private function buildCompletedMessage(Transaction $transaction, Hospital $hospital): string
    {
        $ref = $transaction->ref_no ?: '#'.$transaction->id;
        $surveyUrl = url('/survey/placeholder?tx='.$transaction->id);

        return "เก็บขนสำเร็จที่ {$hospital->hospital_name} รหัสงาน {$ref}\nกรุณาประเมินบริการ: {$surveyUrl}";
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
