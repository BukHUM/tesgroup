<?php

namespace Tests\Unit;

use App\Support\QrLabelSheetLayout;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Tests\TestCase;

class TankQrPdfPageFitTest extends TestCase
{
    public function test_multi_page_pdf_has_exact_sheet_count_without_overflow_pages(): void
    {
        // 50 stickers → ceil(50/24) = 3 sheets; old layout produced phantom blank pages.
        $count = 50;
        $perPage = 24;
        $expectedPages = (int) ceil($count / $perPage);

        $qrSrc = $this->tinyQrDataUri();
        $items = [];
        for ($i = 1; $i <= $count; $i++) {
            $items[] = [
                'tank_code' => 'TANK-LONG-CODE-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'qrcode' => 'payload-'.$i,
                'route_label' => 'สายงานทดสอบชื่อยาวมากเพื่อเช็คว่าข้อความไม่ดันความสูงเซลล์',
                'qr_src' => $qrSrc,
            ];
        }

        $pages = array_chunk($items, $perPage);
        $fontRegular = str_replace('\\', '/', storage_path('fonts/Sarabun-Regular.ttf'));
        $fontBold = str_replace('\\', '/', storage_path('fonts/Sarabun-Bold.ttf'));

        $logoPath = public_path('logo-landscape-white-background.jpg');
        $logoSrc = is_readable($logoPath)
            ? 'data:image/jpeg;base64,'.base64_encode((string) file_get_contents($logoPath))
            : null;

        $pdf = Pdf::loadView('tanks.pdf.qr-labels', [
            'pages' => $pages,
            'meta' => [
                'route_label' => 'สายงานทดสอบ',
                'hospital_label' => 'ทุกโรงพยาบาลในสายงาน',
                'count' => $count,
                'printed_at' => now()->format('d/m/Y H:i'),
            ],
            'cols' => 4,
            'rows' => 6,
            'qrMm' => 32,
            'fontRegular' => $fontRegular,
            'fontBold' => $fontBold,
            'logoSrc' => $logoSrc,
        ])
            ->setPaper('a4', 'portrait')
            ->setOption('defaultFont', 'sarabun')
            ->setOption('defaultMediaType', 'print')
            ->setOption('convert_entities', false);

        $binary = $pdf->output();
        $this->assertNotEmpty($binary);

        $pageCount = $pdf->getDomPDF()->getCanvas()->get_page_count();

        $this->assertSame(
            $expectedPages,
            $pageCount,
            "Expected {$expectedPages} A4 sheets for {$count} labels, got {$pageCount} (overflow phantom pages?)"
        );
    }

    public function test_full_batch_with_logo_has_no_blank_pages(): void
    {
        $count = 134;
        $expectedPages = (int) ceil($count / 24);
        $qrSrc = $this->tinyQrDataUri();
        $items = [];
        for ($i = 1; $i <= $count; $i++) {
            $items[] = [
                'tank_code' => 'BIN-'.$i,
                'qrcode' => 'q'.$i,
                'route_label' => 'สาย คลินิก',
                'qr_src' => $qrSrc,
            ];
        }

        $logoPath = public_path('logo-landscape-white-background.jpg');
        $this->assertFileExists($logoPath);

        $pdf = Pdf::loadView('tanks.pdf.qr-labels', [
            'pages' => array_chunk($items, 24),
            'meta' => [
                'route_label' => 'สาย คลินิก',
                'hospital_label' => 'ทุกโรงพยาบาลในสายงาน',
                'count' => $count,
                'printed_at' => now()->format('d/m/Y H:i'),
            ],
            'cols' => 4,
            'rows' => 6,
            'qrMm' => 32,
            'fontRegular' => str_replace('\\', '/', storage_path('fonts/Sarabun-Regular.ttf')),
            'fontBold' => str_replace('\\', '/', storage_path('fonts/Sarabun-Bold.ttf')),
            'logoSrc' => 'data:image/jpeg;base64,'.base64_encode((string) file_get_contents($logoPath)),
        ])
            ->setPaper('a4', 'portrait')
            ->setOption('defaultFont', 'sarabun')
            ->setOption('defaultMediaType', 'print')
            ->setOption('convert_entities', false);

        $pdf->output();
        $this->assertSame($expectedPages, $pdf->getDomPDF()->getCanvas()->get_page_count());
    }

    public function test_qr_label_views_exist(): void
    {
        foreach ([
            'tanks.pdf.qr-labels',
            'printers.pdf.qr-labels',
            'scales.pdf.qr-labels',
            'inverters.pdf.qr-labels',
            'vehicles.pdf.qr-labels',
            'users.pdf.qr-labels',
            'partials.pdf.qr-label-sheet-styles',
        ] as $view) {
            $this->assertTrue(view()->exists($view), "Missing view: {$view}");
        }
    }

    public function test_layout_pads_fixed_rows_and_fits_a4(): void
    {
        $layout = QrLabelSheetLayout::forPage(0, array_fill(0, 5, ['x' => 1]), 4, 6, 32.0, 3);

        $this->assertCount(6, $layout['rowsData']);
        $this->assertTrue($layout['hasHeader']);
        $this->assertTrue($layout['showPageNo']);
        $this->assertLessThanOrEqual(32.0, $layout['qrDisplayMm']);

        $usable = QrLabelSheetLayout::PAGE_HEIGHT_MM
            - QrLabelSheetLayout::MARGIN_TOP_MM
            - QrLabelSheetLayout::MARGIN_BOTTOM_MM;
        $this->assertEqualsWithDelta(
            $usable,
            QrLabelSheetLayout::HEADER_MM
                + QrLabelSheetLayout::FOOTER_MM
                + QrLabelSheetLayout::SAFETY_MM
                + ($layout['cellHeightMm'] * 6),
            0.01
        );
    }

    private function tinyQrDataUri(): string
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => true,
            'scale' => 3,
            'eccLevel' => EccLevel::L,
            'addQuietzone' => true,
            'quietzoneSize' => 1,
        ]);

        return (new QRCode($options))->render('tes-qr-fit');
    }
}
