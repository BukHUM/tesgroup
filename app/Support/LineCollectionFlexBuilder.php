<?php

namespace App\Support;

/**
 * สร้าง Flex Message (bubble) สำหรับแจ้งเตือนลูกค้างานเก็บขน
 *
 * @phpstan-type FlexPayload array{altText: string, contents: array<string, mixed>}
 */
final class LineCollectionFlexBuilder
{
    private const COLOR_DEPARTURE = '#1B6CA8';

    private const COLOR_NEAR = '#C2410C';

    private const COLOR_CHECKIN = '#0F766E';

    private const COLOR_CHECKOUT = '#15803D';

    private const COLOR_AWAITING = '#B45309';

    private const COLOR_CONFIRMED = '#15803D';

    private const COLOR_BACKLOG = '#475569';

    private const COLOR_TEST = '#1B6CA8';

    /**
     * @return FlexPayload
     */
    public static function departure(string $hospitalName, string $ref, string $trackUrl): array
    {
        $altText = "ทีม TES กำลังเดินทางไป {$hospitalName} รหัสงาน {$ref}";

        return self::payload(
            $altText,
            self::bubble(
                self::COLOR_DEPARTURE,
                'กำลังเดินทาง',
                $hospitalName,
                $ref,
                ['ทีม TES กำลังเดินทางไปหน้างาน'],
                $trackUrl !== '' ? 'ติดตามตำแหน่ง' : null,
                $trackUrl !== '' ? $trackUrl : null,
            ),
        );
    }

    /**
     * @return FlexPayload
     */
    public static function nearArrival(string $hospitalName, string $ref, float $distanceKm, string $trackUrl = ''): array
    {
        $km = number_format($distanceKm, 1);
        $altText = "ใกล้ถึง {$hospitalName} แล้ว (ประมาณ {$km} กม.) รหัสงาน {$ref}";

        return self::payload(
            $altText,
            self::bubble(
                self::COLOR_NEAR,
                'ใกล้ถึงหน้างาน',
                $hospitalName,
                $ref,
                ["ประมาณ {$km} กม. จากหน้างาน"],
                $trackUrl !== '' ? 'ติดตามตำแหน่ง' : null,
                $trackUrl !== '' ? $trackUrl : null,
            ),
        );
    }

    /**
     * @return FlexPayload
     */
    public static function hospitalCheckIn(string $hospitalName, string $ref): array
    {
        $altText = "ทีม TES ถึงหน้างานแล้วที่ {$hospitalName} รหัสงาน {$ref}";

        return self::payload(
            $altText,
            self::bubble(
                self::COLOR_CHECKIN,
                'ถึงหน้างานแล้ว',
                $hospitalName,
                $ref,
                ['กำลังเริ่มเก็บขน'],
            ),
        );
    }

    /**
     * @return FlexPayload
     */
    public static function hospitalCheckOut(string $hospitalName, string $ref, string $surveyUrl): array
    {
        $altText = "เก็บขนที่ {$hospitalName} เสร็จสิ้นแล้ว รหัสงาน {$ref}";

        return self::payload(
            $altText,
            self::bubble(
                self::COLOR_CHECKOUT,
                'เก็บขนเสร็จสิ้น',
                $hospitalName,
                $ref,
                ['ออกจากหน้างานแล้ว — ขอบคุณที่ใช้บริการ'],
                $surveyUrl !== '' ? 'ประเมินบริการ' : null,
                $surveyUrl !== '' ? $surveyUrl : null,
            ),
        );
    }

    /**
     * @return FlexPayload
     */
    public static function awaitingCustomerConfirm(string $hospitalName, string $ref, string $portalUrl): array
    {
        $altText = "รอลูกค้ายืนยันน้ำหนัก — {$hospitalName} รหัสงาน {$ref}";

        return self::payload(
            $altText,
            self::bubble(
                self::COLOR_AWAITING,
                'รอลูกค้ายืนยัน',
                $hospitalName,
                $ref,
                [
                    'ทีม TES ถ่ายรูปหลักฐานครบแล้ว',
                    'กรุณาตรวจสอบรูป/น้ำหนักและกรอก PIN',
                ],
                $portalUrl !== '' ? 'เปิดพอร์ทัล' : null,
                $portalUrl !== '' ? $portalUrl : null,
            ),
        );
    }

    /**
     * @return FlexPayload
     */
    public static function customerConfirmed(string $hospitalName, string $ref): array
    {
        $altText = "ลูกค้ายืนยันน้ำหนักแล้ว — {$hospitalName} รหัสงาน {$ref}";

        return self::payload(
            $altText,
            self::bubble(
                self::COLOR_CONFIRMED,
                'ยืนยันน้ำหนักแล้ว',
                $hospitalName,
                $ref,
                ['ขอบคุณที่ยืนยัน — ทีม TES จะดำเนินการขั้นถัดไป'],
            ),
        );
    }

    /**
     * @param  list<array{label: string, value: string}>  $rows
     * @return FlexPayload
     */
    public static function backlogResolution(
        string $hospitalName,
        string $ref,
        array $rows,
        string $portalUrl = '',
    ): array {
        $altText = "แจ้งจัดการงานเก็บขน — {$hospitalName} {$ref}";
        $detailLines = [];
        foreach ($rows as $row) {
            $detailLines[] = $row['label'].': '.$row['value'];
        }

        return self::payload(
            $altText,
            self::bubble(
                self::COLOR_BACKLOG,
                'แจ้งจัดการงานเก็บขน',
                $hospitalName,
                $ref,
                $detailLines,
                $portalUrl !== '' ? 'เปิดพอร์ทัล' : null,
                $portalUrl !== '' ? $portalUrl : null,
            ),
        );
    }

    /**
     * @return FlexPayload
     */
    public static function testPush(string $hospitalName): array
    {
        $altText = '[TES] ทดสอบการแจ้งเตือน LINE — '.$hospitalName;

        return self::payload(
            $altText,
            self::bubble(
                self::COLOR_TEST,
                'ทดสอบการแจ้งเตือน',
                $hospitalName,
                'TEST',
                ['ข้อความนี้ยืนยันว่า LINE OA ของโรงพยาบาลเชื่อมต่อสำเร็จ'],
            ),
        );
    }

    /**
     * @param  array<string, mixed>  $contents
     * @return FlexPayload
     */
    private static function payload(string $altText, array $contents): array
    {
        return [
            'altText' => mb_substr(trim($altText), 0, 400),
            'contents' => $contents,
        ];
    }

    /**
     * @param  list<string>  $detailLines
     * @return array<string, mixed>
     */
    private static function bubble(
        string $headerColor,
        string $headerTitle,
        string $hospitalName,
        string $ref,
        array $detailLines,
        ?string $buttonLabel = null,
        ?string $buttonUrl = null,
    ): array {
        $bodyContents = [
            [
                'type' => 'text',
                'text' => $hospitalName,
                'weight' => 'bold',
                'size' => 'lg',
                'wrap' => true,
                'color' => '#111827',
            ],
            [
                'type' => 'text',
                'text' => 'รหัสงาน '.$ref,
                'size' => 'sm',
                'color' => '#6B7280',
                'margin' => 'sm',
                'wrap' => true,
            ],
        ];

        foreach ($detailLines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $bodyContents[] = [
                'type' => 'text',
                'text' => $line,
                'size' => 'sm',
                'color' => '#374151',
                'margin' => 'md',
                'wrap' => true,
            ];
        }

        $bubble = [
            'type' => 'bubble',
            'size' => 'kilo',
            'header' => [
                'type' => 'box',
                'layout' => 'vertical',
                'contents' => [
                    [
                        'type' => 'text',
                        'text' => $headerTitle,
                        'color' => '#FFFFFF',
                        'weight' => 'bold',
                        'size' => 'md',
                        'wrap' => true,
                    ],
                    [
                        'type' => 'text',
                        'text' => 'TES Group',
                        'color' => '#FFFFFF',
                        'size' => 'xs',
                        'margin' => 'xs',
                    ],
                ],
                'backgroundColor' => $headerColor,
                'paddingAll' => '16px',
            ],
            'body' => [
                'type' => 'box',
                'layout' => 'vertical',
                'contents' => $bodyContents,
                'paddingAll' => '16px',
            ],
        ];

        if ($buttonLabel !== null && $buttonUrl !== null && $buttonUrl !== '') {
            $bubble['footer'] = [
                'type' => 'box',
                'layout' => 'vertical',
                'contents' => [
                    [
                        'type' => 'button',
                        'style' => 'primary',
                        'color' => $headerColor,
                        'action' => [
                            'type' => 'uri',
                            'label' => mb_substr($buttonLabel, 0, 40),
                            'uri' => $buttonUrl,
                        ],
                    ],
                ],
                'paddingAll' => '12px',
            ];
        }

        return $bubble;
    }
}
