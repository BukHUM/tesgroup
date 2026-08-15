{{-- จำนวนถุงล่วงหน้าไม่ใช้แล้วสำหรับขยะโยน — คง input ไว้ใน DOM (ซ่อน) เพื่อไม่ให้กระทบ payload เดิม --}}
<input type="hidden" id="qty" name="qty" value="{{ (int) $txv('qty', 0) }}">
