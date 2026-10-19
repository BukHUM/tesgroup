<p class="{{ $fh }} mb-4">กำหนดเวลาเข้า–ออกตามแผนของรอบนี้ (ดึงจากข้อมูลโรงพยาบาลได้เมื่อเลือกโรงแล้ว) — สถานะ "กำลังดำเนินการ" จะเริ่มเมื่อพนักงานเช็คอินที่แอปมือถือ</p>

@include('partials.form-time-fields', [
    'fc' => $fc,
    'fl' => $fl,
    'fh' => $fh,
    'fe' => $fe,
    'timeInLabel' => 'เวลาเข้าเก็บขน',
    'timeOutLabel' => 'เวลาออก',
    'timeInRequired' => (bool) old('collection_schedule_strict'),
    'timeInValue' => old('time_in'),
    'timeOutValue' => old('time_out'),
])
