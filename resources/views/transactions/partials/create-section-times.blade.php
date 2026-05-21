<p class="{{ $fh }} mb-4">บันทึกเวลาเข้า–ออกจริงของรอบนี้ (สามารถดึงจากข้อมูลโรงพยาบาลได้เมื่อเลือกโรงแล้ว)</p>

@include('partials.form-time-fields', [
    'fc' => $fc,
    'fl' => $fl,
    'fh' => $fh,
    'fe' => $fe,
    'timeInLabel' => 'เวลาเข้าเก็บขน',
    'timeOutLabel' => 'เวลาออก',
    'timeInRequired' => true,
    'timeInValue' => old('time_in'),
    'timeOutValue' => old('time_out'),
])
