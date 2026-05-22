วางชุดแผนที่ tile ที่ export แล้วไว้ที่นี่ (ในโปรเจกต์ Laravel)

รูปแบบที่รองรับ:
  A) โฟลเดอร์ย่อยที่มี 10/500/300.png  (zoom/x/y.png)
  B) ไฟล์เดียว tiles-bangkok.zip แตกแล้วมีโครงเดียวกัน

จากนั้นรัน:
  php artisan track:install-tiles

ระบบจะคัดลอกไป public/tiles/ อัตโนมัติ

หรือวางตรง public/tiles/{z}/{x}/{y}.png ได้เลย (ไม่ต้องรันคำสั่ง)
