<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Hospital;
use App\Services\HospitalRegionAssignerService;

$assigner = app(HospitalRegionAssignerService::class);

$emptyText = 0;
$hasTextNoMatch = 0;
$wouldMatch = 0;
$falsePositiveRisk = [];

$sampleNoMatch = [];

Hospital::query()
    ->where('inactive', 0)
    ->whereNull('parent_zone_id')
    ->orderBy('id')
    ->chunkById(500, function ($rows) use ($assigner, &$emptyText, &$hasTextNoMatch, &$wouldMatch, &$sampleNoMatch) {
        foreach ($rows as $h) {
            $blob = trim(implode("\n", array_filter([
                (string) $h->hospital_name,
                (string) $h->note,
                (string) $h->zone_id,
            ])));
            if ($blob === '') {
                $emptyText++;
                continue;
            }
            $match = $assigner->resolve($h);
            if ($match) {
                $wouldMatch++;
            } else {
                $hasTextNoMatch++;
                if (count($sampleNoMatch) < 15) {
                    $sampleNoMatch[] = [
                        'id' => $h->id,
                        'code' => $h->hospital_code,
                        'name' => mb_strimwidth($h->hospital_name, 0, 60, '…'),
                        'note' => mb_strimwidth((string) $h->note, 0, 40, '…') ?: '—',
                    ];
                }
            }
        }
    });

$total = $emptyText + $hasTextNoMatch + $wouldMatch;

echo "โรงพยาบาลใช้งาน ยังไม่มีภูมิภาค: {$total}\n";
echo "  ข้อความว่าง (ชื่อ+หมายเหตุ+zone ว่าง): {$emptyText}\n";
echo "  มีข้อความ แต่ไม่พบชื่อจังหวัด: {$hasTextNoMatch}\n";
echo "  ระบบจับจังหวัดได้ (dry run จะอัปเดตกลุ่มนี้): {$wouldMatch}\n";
echo "\nตัวอย่างที่มีข้อความแต่จับจังหวัดไม่ได้:\n";
foreach ($sampleNoMatch as $row) {
    echo "  #{$row['id']} {$row['code']} | {$row['name']} | note: {$row['note']}\n";
}

$withNote = Hospital::query()->where('inactive', 0)->whereNull('parent_zone_id')->whereNotNull('note')->where('note', '!=', '')->count();
$withZone = Hospital::query()->where('inactive', 0)->whereNull('parent_zone_id')->whereNotNull('zone_id')->where('zone_id', '!=', '')->count();

echo "\nในที่ยังไม่มีภูมิภาค:\n";
echo "  มีหมายเหตุ (note): {$withNote}\n";
echo "  มี zone_id: {$withZone}\n";

$hasRegion = Hospital::query()->where('inactive', 0)->whereNotNull('parent_zone_id')->limit(5)->get(['hospital_name', 'note', 'zone_id']);
echo "\nตัวอย่างที่ระบุภูมิภาคแล้ว (มักมีชื่อจังหวัดในชื่อ):\n";
foreach ($hasRegion as $h) {
    echo '  '.mb_strimwidth($h->hospital_name, 0, 70)."\n";
}

echo "\nตัวอย่าง zone_id ที่ยังไม่มีภูมิภาค (ไม่ใช่ชื่อจังหวัด):\n";
$zones = Hospital::query()
    ->where('inactive', 0)
    ->whereNull('parent_zone_id')
    ->whereNotNull('zone_id')
    ->where('zone_id', '!=', '')
    ->selectRaw('zone_id, COUNT(*) as c')
    ->groupBy('zone_id')
    ->orderByDesc('c')
    ->limit(10)
    ->get();
foreach ($zones as $z) {
    echo "  {$z->zone_id} ({$z->c} แห่ง)\n";
}

$missing = Hospital::query()->where('inactive', 0)->whereNull('parent_zone_id');
$totalMissing = (clone $missing)->count();
$withCoords = (clone $missing)->whereNotNull('latitude')->where('latitude', '!=', '')
    ->whereNotNull('longitude')->where('longitude', '!=', '')
    ->count();
$matchableByText = 0;
(clone $missing)->chunkById(500, function ($rows) use ($assigner, &$matchableByText) {
    foreach ($rows as $h) {
        if ($assigner->resolve($h)) {
            $matchableByText++;
        }
    }
});

echo "\n=== พิกัด vs ภูมิภาค ===\n";
echo "ยังไม่มีภูมิภาค: {$totalMissing}\n";
echo "  มีพิกัดครบ (lat+lng): {$withCoords}\n";
echo "  ไม่มีพิกัด: ".($totalMissing - $withCoords)."\n";
echo "  จับจังหวัดจากชื่อได้ (สคริปต์ปัจจุบัน): {$matchableByText}\n";
$matchableByCoords = 0;
(clone $missing)->whereNotNull('latitude')->where('latitude', '!=', '')
    ->whereNotNull('longitude')->where('longitude', '!=', '')
    ->chunkById(500, function ($rows) use ($assigner, &$matchableByCoords) {
        foreach ($rows as $h) {
            if ($assigner->resolve($h)) {
                $matchableByCoords++;
            }
        }
    });
echo "  ระบุได้หลังเปิดแมปพิกัด (ชื่อ+พิกัด): {$matchableByCoords}\n";

$coordRows = Hospital::query()
    ->where('inactive', 0)
    ->whereNull('parent_zone_id')
    ->whereNotNull('latitude')->where('latitude', '!=', '')
    ->whereNotNull('longitude')->where('longitude', '!=', '')
    ->get(['id', 'hospital_code', 'hospital_name', 'latitude', 'longitude']);

$inThailand = 0;
$outOfThailand = 0;
$samples = [];
foreach ($coordRows as $h) {
    $lat = (float) $h->latitude;
    $lng = (float) $h->longitude;
    // กรอบคร่าว ๆ ประเทศไทย (รวมชายแดน)
    $ok = $lat >= 5.0 && $lat <= 20.5 && $lng >= 97.0 && $lng <= 105.8;
    if ($ok) {
        $inThailand++;
    } else {
        $outOfThailand++;
        if (count($samples) < 5) {
            $samples[] = "#{$h->id} {$h->hospital_code} lat={$lat} lng={$lng}";
        }
    }
}

echo "\n=== พิกัดที่จะใช้แมป (ข้อ 2 offline) ===\n";
echo "จำนวนแถวที่มี lat/lng ในตาราง tb_hospital: {$withCoords}\n";
echo "  อยู่ในกรอบประเทศไทย (คร่าว ๆ): {$inThailand}\n";
echo "  นอกกรอบ / น่าสงสัย: {$outOfThailand}\n";
if ($samples !== []) {
    echo "  ตัวอย่างนอกกรอบ:\n";
    foreach ($samples as $s) {
        echo "    {$s}\n";
    }
}

$sampleIn = $coordRows->take(3);
echo "\nตัวอย่างพิกัดที่จะเอาไปแมป (lat, lng → จังหวัด → ภาค):\n";
foreach ($sampleIn as $h) {
    echo "  #{$h->id} {$h->hospital_code} | ".mb_strimwidth($h->hospital_name, 0, 40, '…')
        ." | {$h->latitude}, {$h->longitude}\n";
}
