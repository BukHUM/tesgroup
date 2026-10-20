# แผนงาน: ศูนย์พัก / ขนถ่าย → ส่งต่อโรงกำจัด (Transfer Hub)

- Requirement: `docs/requirements/REQ-transfer-hub-staging.md`
- Mockup: (ใช้ UI kit ที่มี — ไม่แยก mockup รอบนี้)
- วันที่: 19 ต.ค. 2569 · สถานะ: อนุมัติแล้ว (implement)
- แหล่งอ้างอิง Excel: `data-log/4. สรุปรายงานขนถ่ายขยะ.xlsx`

## 1. สรุปความเข้าใจ

รายการบางรายการพักที่ศูนย์ขนถ่ายโดยไม่ชั่ง แล้วรวมขึ้นพ่วงส่งโรงกำจัดอื่น (มักคนละวัน)
`completed_at` ใช้เฉพาะตอนรับมอบปลายทางจริง

## 2. วิเคราะห์สิ่งที่มีอยู่แล้ว

| สิ่งที่พบ | ไฟล์ / ตาราง | ตัดสินใจ | เหตุผล |
|---|---|---|---|
| Transaction + collection status | `tb_transaction`, CollectionStatusService | ขยาย | ขาเก็บจนถึงศูนย์ |
| Factory / FactoryVisit | `tb_factory`, `tb_factory_visit` | ขยาย / ใช้ซ้ำที่ปลายทาง | ชั่ง NON |
| Car | `tb_car` | ขยาย vehicle_kind | หัว/พ่วง/6/4 ล้อ |

## 3. การเปลี่ยนแปลงฐานข้อมูล

| ตาราง | คอลัมน์ / FK | Index |
|---|---|---|
| `tb_factory` | `can_receive_transfer`, `can_dispose` | — |
| `tb_car` | `vehicle_kind` | — |
| `tb_transaction` | `delivery_mode`, `transfer_factory_id`, `hub_received_at` | `(delivery_mode, hub_received_at, transfer_factory_id)` |
| `tb_transfer_load` | ใหม่ | `(transfer_factory_id, transfer_shipment_id)`, `transaction_id` |
| `tb_transfer_shipment` | ใหม่ | `(transfer_factory_id, status, shipment_date)` |
| `tb_transfer_shipment_item` | ใหม่ | unique(shipment, load) |

3NF: น้ำหนักขึ้นทบ. อยู่ที่ load; สรุป Manifest/NON บน shipment เป็น snapshot ตอนรวม/ชั่ง

## 4. ขั้นตอนการทำงาน

| # | งาน | วิธี verify |
|---|---|---|
| 0 | REQ + แผนนี้ | review |
| 1 | Migration + enums + models | migrate + unit |
| 2 | Form Request / UI delivery_mode | feature |
| 3 | ReceiveAtTransferHub + mobile filter | feature |
| 4 | transfer_load API/UI | feature แยก 2 พ่วง |
| 5 | shipment เที่ยว | feature |
| 6 | NON + complete ทั้งเที่ยว | e2e feature |
| 7 | รายงาน | เทียบ Excel ตัวอย่าง |
| 8 | Mobile menus / remote config | UAT |
| 9 | ERD / API contract / verification-log | docs |

## 5. ความปลอดภัย (OWASP)

Policy แยก hub receive / load / shipment / complete; ห้าม completeAtFactory ที่ศูนย์เมื่อ via_transfer; audit เปลี่ยนปลายทาง

## 6. ประสิทธิภาพ

Index ตาม §3; list คิวศูนย์ filter ตาม factory + hub_received; eager load รายงาน

## 7. ความเสี่ยงและแผนถอยกลับ

เที่ยวหลายพ่วง → MVP 1 พ่วงหลัก; migration มี `down()`; feature flag เมนูมือถือปิดได้ผ่าน remote config
