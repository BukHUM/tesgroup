<?php

namespace App\Support;

final class CollectionCancelStatus
{
    public const PENDING = 'pending';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    public const WITHDRAWN = 'withdrawn';

    /** @var list<string> */
    public const ALL = [
        self::PENDING,
        self::APPROVED,
        self::REJECTED,
        self::WITHDRAWN,
    ];

    public static function label(string $status): string
    {
        return match ($status) {
            self::APPROVED => 'อนุมัติแล้ว',
            self::REJECTED => 'ปฏิเสธ',
            self::WITHDRAWN => 'ถอนคำขอ',
            default => 'รออนุมัติ',
        };
    }

    /**
     * Badge under สถานะ on the main collection list (รายการทั้งหมด).
     *
     * @param  array{status?: string, reason_label?: ?string, reject_reason?: ?string}|null  $cancelRequest
     * @return array{key: string, label: string, badge_class: string, title: ?string}|null
     */
    public static function indexListBadge(?array $cancelRequest): ?array
    {
        if ($cancelRequest === null) {
            return null;
        }

        $status = (string) ($cancelRequest['status'] ?? '');
        if ($status === self::WITHDRAWN || $status === self::APPROVED) {
            return null;
        }

        $reason = trim((string) ($cancelRequest['reason_label'] ?? ''));
        $reject = trim((string) ($cancelRequest['reject_reason'] ?? ''));

        if ($status === self::REJECTED) {
            $title = $reason !== '' ? $reason : null;
            if ($reject !== '') {
                $title = trim(($title ? $title.' — ' : '').'ปฏิเสธ: '.$reject);
            }

            return [
                'key' => self::REJECTED,
                'label' => 'ขอยกเลิก · ปฏิเสธ',
                'badge_class' => 'inline-flex px-2 py-0.5 text-xs font-semibold rounded-full bg-rose-50 text-rose-800 ring-1 ring-rose-200',
                'title' => $title,
            ];
        }

        return [
            'key' => self::PENDING,
            'label' => 'ขอยกเลิก · รออนุมัติ',
            'badge_class' => 'inline-flex px-2 py-0.5 text-xs font-semibold rounded-full bg-rose-100 text-rose-900 ring-1 ring-rose-300',
            'title' => $reason !== '' ? $reason : 'พนักงานขอยกเลิก — รอฝ่ายปฏิบัติการโรงอนุมัติ',
        ];
    }
}
