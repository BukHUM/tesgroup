<?php

namespace App\Services;

use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class TransactionCollectionStatusService
{
    public function __construct(
        private readonly LineCollectionNotificationService $lineNotifications,
        private readonly CollectionSurveyService $collectionSurvey,
    ) {}

    /**
     * ถึงหน้างาน (เช็คอิน) — บันทึก checked_in_at ไม่ทับ time_in ตามแผน
     *
     * @return array{fnsuccess: string, message: string, data?: array}
     */
    public function checkIn(
        Transaction $transaction,
        ?float $latitude = null,
        ?float $longitude = null,
        ?string $chkAddress = null,
        ?int $updateBy = null,
    ): array {
        $transaction = $transaction->fresh();
        if ($transaction->inactive) {
            return $this->fail('รายการไม่พร้อมใช้งาน');
        }

        if ($transaction->completed_at) {
            return $this->fail('รายการเสร็จสิ้นแล้ว ไม่สามารถเช็คอินได้');
        }

        if ($transaction->checked_in_at) {
            return [
                'fnsuccess' => 'true',
                'message' => 'เช็คอินแล้วก่อนหน้า',
                'data' => [
                    'transaction_id' => $transaction->id,
                    'checked_in_at' => $transaction->checked_in_at->toIso8601String(),
                    'status' => 'in_progress',
                ],
            ];
        }

        $docDate = Carbon::parse($transaction->doc_date)->startOfDay();
        if ($docDate->gt(now()->startOfDay())) {
            return $this->fail('ยังไม่ถึงวันเก็บขน');
        }

        $now = now();
        $transaction->checked_in_at = $now;
        if ($updateBy) {
            $transaction->update_by = $updateBy;
        }
        $transaction->save();

        $this->notifyWebCheckIn($transaction, $latitude, $longitude, $chkAddress);

        return [
            'fnsuccess' => 'true',
            'message' => 'บันทึกเช็คอิน (ถึงหน้างาน) แล้ว',
            'data' => [
                'transaction_id' => $transaction->id,
                'checked_in_at' => $now->toIso8601String(),
                'status' => 'in_progress',
            ],
        ];
    }

    /**
     * เสร็จสิ้น (เช็คเอาท์) — บันทึกเวลาออกจริง + ปิด track + LINE ประเมิน (ไม่มีลิงก์ติดตาม)
     *
     * @return array{fnsuccess: string, message: string, line_sent: bool, data?: array}
     */
    public function checkOut(Transaction $transaction, ?int $updateBy = null): array
    {
        $transaction->loadMissing(['hospital', 'factory', 'driver']);
        if ($transaction->inactive) {
            return $this->fail('รายการไม่พร้อมใช้งาน', lineSent: false);
        }

        if ($transaction->completed_at) {
            return [
                'fnsuccess' => 'true',
                'message' => 'เช็คเอาท์แล้วก่อนหน้า',
                'line_sent' => false,
                'data' => [
                    'transaction_id' => $transaction->id,
                    'completed_at' => $transaction->completed_at->toIso8601String(),
                    'status' => 'completed',
                ],
            ];
        }

        if (! $transaction->checked_in_at) {
            return $this->fail('กรุณาเช็คอิน (ถึงหน้างาน) ก่อนเช็คเอาท์', lineSent: false);
        }

        $now = now();
        $transaction->time_out = $now->format('H:i');
        $transaction->completed_at = $now;
        if ($updateBy) {
            $transaction->update_by = $updateBy;
        }
        if (! $transaction->track_expires_at || $transaction->track_expires_at->isFuture()) {
            $transaction->track_expires_at = $now;
        }
        $this->collectionSurvey->prepareSurveyToken($transaction);
        $transaction->save();

        $lineResult = $this->lineNotifications->sendCompletedAfterCheckOut($transaction);

        $this->notifyWebCompleted($transaction);

        return [
            'fnsuccess' => 'true',
            'message' => $lineResult['message'],
            'line_sent' => $lineResult['line_sent'],
            'data' => [
                'transaction_id' => $transaction->id,
                'time_out' => $transaction->time_out,
                'completed_at' => $now->toIso8601String(),
                'status' => 'completed',
            ],
        ];
    }

    private function notifyWebCheckIn(
        Transaction $transaction,
        ?float $latitude,
        ?float $longitude,
        ?string $chkAddress,
    ): void {
        try {
            $transaction->loadMissing(['hospital', 'factory', 'driver']);
            $hospital = $transaction->hospital;
            $factory = $transaction->factory;
            $driver = $transaction->driver;
            $driverLabel = $driver
                ? ($driver->full_name ?? $driver->uname ?? '—')
                : '—';

            app(NotificationDispatcherService::class)->dispatch(
                'transaction_checkin',
                'รายการเริ่มดำเนินการ',
                'รายการ #'.$transaction->ref_no.' จาก '.($hospital->hospital_name ?? '—').' ถึงหน้างานแล้ว โดย '.$driverLabel,
                [
                    'transaction_id' => $transaction->id,
                    'ref_no' => $transaction->ref_no,
                    'hospital_name' => $hospital->hospital_name ?? '',
                    'factory_name' => $factory->full_name ?? '',
                    'driver_name' => $driver?->full_name ?? '',
                    'checkin_at' => $transaction->checked_in_at?->format('Y-m-d H:i:s'),
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'address' => $chkAddress,
                    'checkin_source' => 'web',
                ],
            );
        } catch (\Throwable $e) {
            Log::warning('notifyWebCheckIn failed', [
                'transaction_id' => $transaction->id,
                'message' => $e->getMessage(),
            ]);
        }
    }

    private function notifyWebCompleted(Transaction $transaction): void
    {
        app(NotificationDispatcherService::class)->dispatch(
            'transaction_completed',
            'รายการเสร็จสิ้น',
            'รายการ #'.$transaction->ref_no.' เช็คเอาท์แล้ว โดย '.($transaction->driver->full_name ?? $transaction->driver->uname ?? '—'),
            [
                'transaction_id' => $transaction->id,
                'ref_no' => $transaction->ref_no,
                'hospital_name' => $transaction->hospital->hospital_name ?? '',
                'factory_name' => $transaction->factory->full_name ?? '',
                'completed_at' => $transaction->completed_at?->format('Y-m-d H:i:s'),
                'completed_source' => 'mobile_checkout',
            ],
        );
    }

    /** @return array{fnsuccess: string, message: string, line_sent?: bool} */
    private function fail(string $message, bool $lineSent = false): array
    {
        return [
            'fnsuccess' => 'false',
            'message' => $message,
            'line_sent' => $lineSent,
        ];
    }
}
