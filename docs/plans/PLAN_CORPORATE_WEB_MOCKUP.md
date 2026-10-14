# แผนปรับปรุง Corporate Web Mockup

**อัปเดต:** มิ.ย. 2026  
**ขอบเขต:** `corporate-web/mockup/` — HTML mockup หน้าเว็บบริษัท (landing page)  
**Design system:** [`corporate-web/mockup/DESIGN.md`](../corporate-web/mockup/DESIGN.md)  
**ไฟล์หลักปัจจุบัน:** `corporate-web/mockup/index.html`

> เอกสารนี้กำหนด **ลำดับงานก่อน–หลัง** หลังวิเคราะห์ mockup รอบแรก  
> ติ๊ก `[x]` เมื่อปิดงานแล้ว · อัปเดตสถานะในไฟล์นี้เมื่อทีมยืนยันเสร็จ

---

## สารบัญ

1. [สรุปผู้บริหาร](#1-สรุปผู้บริหาร)
2. [ข้อกำหนดแบรนด์ (Locked)](#2-ข้อกำหนดแบรนด์-locked)
3. [สถานะปัจจุบันและช่องว่าง](#3-สถานะปัจจุบันและช่องว่าง)
4. [แผนงานตาม Phase](#4-แผนงานตาม-phase)
5. [โครงสร้างหน้าเป้าหมาย](#5-โครงสร้างหน้าเป้าหมาย)
6. [Copy และภาษา](#6-copy-และภาษา)
7. [เกณฑ์ยอมรับ (Definition of Done)](#7-เกณฑ์ยอมรับ-definition-of-done)
8. [เอกสารอ้างอิง](#8-เอกสารอ้างอิง)
9. [ประวัติการแก้ไข](#9-ประวัติการแก้ไข)

---

## 1. สรุปผู้บริหาร

| ด้าน | สถานะ | งานถัดไป |
|------|--------|----------|
| **Design system (DESIGN.md)** | อัปเดตแบรนด์ + Google Sans แล้ว | ใช้เป็น source of truth ตอน implement |
| **HTML mockup (index.html)** | Phase 0–4 implement แล้ว | Phase 5 handoff / review copy |
| **Asset / Branding** | ใช้ placeholder ภายนอก | ย้าย logo และรูปมา local |
| **Interaction** | Mobile menu / FAQ ยังไม่ทำงาน | Phase 3 |
| **Production readiness** | ยังเป็น mockup | Phase 4–5 (Laravel แยก track) |

**หลักการลำดับงาน:** แก้ **foundation ที่ผิด spec** ก่อน → **โครงสร้างและ navigation** → **interaction** → **content polish** → **เตรียม migrate Laravel** (ถ้ามีแผนต่อ)

---

## 2. ข้อกำหนดแบรนด์ (Locked)

| รายการ | ค่าที่ใช้ |
|--------|----------|
| **ชื่อบริษัท (ทางการ)** | Thai Environment System Co., Ltd. |
| **ชื่อย่อ / โลโก้** | TES |
| **Tagline (อ้างอิงระบบภายใน)** | Energy for Environment |
| **แนว design** | Industrial Vitality — Corporate Modern, โทนสะอาด ฟ้า–เขียว |
| **ฟอนต์หลัก** | **Google Sans** — โหลดจาก [Google Fonts](https://fonts.google.com/specimen/Google+Sans) |
| **ฟอนต์สำรอง** | **Prompt** แล้วตามด้วย **Noto Sans Thai** |
| **สแต็กฟอนต์** | `'Google Sans', 'Prompt', 'Noto Sans Thai', sans-serif` |

### การโหลดฟอนต์ (Google Fonts)

Google Sans เปิดให้ใช้สาธารณะบน Google Fonts แล้ว (SIL Open Font License, ตั้งแต่ พ.ย. 2025) — ไม่ต้อง self-host จาก brand kit

```html
<link rel="preconnect" href="https://fonts.googleapis.com"/>
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
<link href="https://fonts.googleapis.com/css2?family=Google+Sans:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Prompt:wght@400;500;600;700&family=Noto+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet"/>
```

| ตัวเลือก | เมื่อไหร่ใช้ |
|----------|-------------|
| **Google Sans** (ค่าเริ่มต้น) | mockup / corporate web ทั่วไป |
| **Google Sans Flex** | ต้องการ variable font (weight, width, optical size ฯลฯ) — [specimen](https://fonts.google.com/specimen/Google+Sans+Flex) |
| Self-host (`@font-face`) | production ที่ต้องการลด third-party request หรือ offline build |

---

## 3. สถานะปัจจุบันและช่องว่าง

### 3.1 สิ่งที่ทำได้ดีแล้ว (ไม่ต้องรื้อ)

- โทนสี Material-style สอดคล้องโลโก้ (primary `#00658e`, secondary `#2d6c00`)
- โครง section ครบ: Hero → Trust → About → Services → Process → FAQ → Footer
- Bento grid บริการ + Process timeline 4 ขั้นตอน
- Spacing โปร่ง (`section-padding: 80px`)

### 3.2 ช่องว่างหลัก (จากการวิเคราะห์ มิ.ย. 2026)

| # | ช่องว่าง | Phase |
|---|---------|-------|
| G1 | ชื่อแบรนด์ไม่ตรง (TES/TRS/placeholder) | 0 |
| G2 | ฟอนต์อ้าง Google Sans แต่ HTML ยังไม่ได้โหลดจาก Google Fonts | 0 |
| G3 | DESIGN.md อ้าง Plus Jakarta Sans (แก้แล้วในรอบนี้) | 0 |
| G4 | รูป/logo จาก Google CDN ภายนอก | 0 |
| G5 | ไฟล์ชื่อ `code.html` ไม่ใช่ `index.html` | 0 |
| G6 | Nav `href="#"` ทั้งหมด — ไม่มี section `id` | 1 |
| G7 | เมนูมี "ข่าวสาร" แต่ไม่มี section | 1 |
| G8 | ไม่มี section ติดต่อเรา (มีแค่ FAQ + footer) | 1 |
| G9 | Mobile menu ไม่ทำงาน | 3 |
| G10 | FAQ แสดงคำตอบตลอด — ไม่ใช่ accordion | 3 |
| G11 | Footer โทนอ่อน — ไม่ตรง reference (dark navy) | 2 |
| G12 | Nav/footer padding ไม่ responsive บน mobile | 2 |
| G13 | Bug CSS `shadow-[0_8px_16_rgba(...)]` ขาด `px` | 2 |
| G14 | Dark mode class มีแต่ไม่มี toggle | 2 (ลบออก) หรือ 4 |
| G15 | เนื้อหาไทย–อังกฤษปนกัน (footer เป็นภาษาอังกฤษ) | 4 |
| G16 | ไม่มี meta SEO / favicon / accessibility พื้นฐาน | 4 |
| G17 | Copyright ยังเป็น 2024 | 4 |

---

## 4. แผนงานตาม Phase

### Phase 0 — Foundation & Brand Lock

**เป้าหมาย:** ทำให้ mockup อ้างอิงแบรนด์และ design system ได้จริง ก่อนแตะ layout ใหญ่

| # | งาน | ไฟล์ | สถานะ |
|---|-----|------|--------|
| 0.1 | อัปเดต `DESIGN.md` — ชื่อบริษัท, Google Sans, แบรนด์ TES | `corporate-web/mockup/DESIGN.md` | [x] |
| 0.2 | สร้างเอกสารแผนนี้ | `docs/PLAN_CORPORATE_WEB_MOCKUP.md` | [x] |
| 0.3 | เปลี่ยน `code.html` → `index.html` | `corporate-web/mockup/` | [x] |
| 0.4 | สร้างโฟลเดอร์ `assets/` — `logo.png`, รูป hero/about/services | `corporate-web/mockup/assets/` | [x] |
| 0.5 | แทนที่ URL ภายนอกด้วย asset local | `index.html` | [x] |
| 0.6 | โหลดฟอนต์จาก Google Fonts: **Google Sans** + **Prompt** + **Noto Sans Thai** (ดู snippet ใน §2) | `index.html` | [x] |
| 0.7 | แก้ `<title>`, meta, alt text เป็น **Thai Environment System Co., Ltd.** / **TES** | `index.html` | [x] |
| 0.8 | แยก CSS ออกจาก inline `<style>` — ใช้ CSS variables จาก token ใน DESIGN.md แทน `theme()` ที่ CDN อาจไม่ resolve | `assets/styles.css` | [x] |

**Exit criteria Phase 0:** เปิด `index.html` แล้วเห็นโลโก้ TES local · ฟอนต์ตรง stack ที่กำหนด · ไม่มี placeholder brand name ผิด

---

### Phase 1 — โครงสร้างหน้าและ Navigation

**เป้าหมาย:** เมนูและ section สอดคล้องกัน scroll ได้จริง

| # | งาน | รายละเอียด | สถานะ |
|---|-----|------------|--------|
| 1.1 | กำหนด section `id` มาตรฐาน | ดู [§5](#5-โครงสร้างหน้าเป้าหมาย) | [x] |
| 1.2 | อัปเดต nav links เป็น `#about`, `#services`, … | anchor scroll + `scroll-margin-top` ชดเชย fixed nav | [x] |
| 1.3 | ตัดสินใจเมนู **ข่าวสาร** | เลือก **ตัวเลือก A:** section placeholder `#news` | [x] |
| 1.4 | เพิ่ม section **ติดต่อเรา** (`#contact`) | ข้อมูลติดต่อ + ฟอร์มขอใบเสนอราคา (ตาม DESIGN.md Input Fields) | [x] |
| 1.5 | กำหนด CTA หลักบน nav | **ขอใบเสนอราคา** → `#contact` · **เข้าสู่ระบบ** → `/portal/login` | [x] |
| 1.6 | Active state nav ตาม section ที่มองเห็น | `support.js` — Intersection Observer | [x] |

**Exit criteria Phase 1:** คลิกทุกเมนูแล้ว scroll ไป section ถูกต้อง · มี `#contact` ครบ

---

### Phase 2 — Visual Polish ตาม DESIGN.md

**เป้าหมาย:** หน้าตาและ component ตรง design system

| # | งาน | รายละเอียด | สถานะ |
|---|-----|------------|--------|
| 2.1 | Footer โทนเข้ม (`inverse-surface` / navy) | ตาม DESIGN.md + reference `screen.png` | [x] |
| 2.2 | แก้ padding nav/footer บน mobile | `px-margin-mobile md:px-margin-desktop` ทุกที่ | [x] |
| 2.3 | แก้ bug shadow process step 2 | `0_8px_16px_rgba` | [x] |
| 2.4 | ปรับ `borderRadius.DEFAULT` เป็น `0.5rem` ให้ตรง DESIGN.md | tailwind config | [x] |
| 2.5 | พื้นหลัง section หลักใช้ `#FFFFFF` ตาม spec | คง `surface-container-*` สำหรับ band แยก section | [x] |
| 2.6 | ลบ class `dark:` ที่ไม่ใช้ | ลบออกจาก HTML แล้ว | [x] |
| 2.7 | Hero — ไม่ซ้ำรูปกับ bento card ใหญ่ | hero=`hero-truck.jpg`, bento=`about-facility.jpg` | [x] |
| 2.8 | Trust bar — placeholder ชัดเจน | ข้อความ "(ตัวอย่าง)" + dashed border | [x] |
| 2.9 | Stats card Hero แสดงบน mobile ได้ | แสดงใต้ hero content บน mobile | [x] |

**Exit criteria Phase 2:** เทียบกับ `screen.png` และ DESIGN.md แล้วไม่มี contradiction หลัก

---

### Phase 3 — Interaction (JavaScript)

**เป้าหมาย:** mockup ใช้งานได้บน mobile และ FAQ ใช้งานได้

| # | งาน | ไฟล์ | สถานะ |
|---|-----|------|--------|
| 3.1 | สร้าง `support.js` | `corporate-web/mockup/support.js` | [x] |
| 3.2 | Mobile menu — open/close, overlay, `aria-expanded` | `support.js` | [x] |
| 3.3 | FAQ accordion — เปิดทีละข้อ, keyboard accessible | `support.js` + HTML | [x] |
| 3.4 | Smooth scroll สำหรับ anchor | `support.js` | [x] |
| 3.5 | ปุ่ม "ชมวิดีโอแนะนำ" — modal placeholder | modal พร้อมปิด · รอ YouTube URL | [x] |

**Exit criteria Phase 3:** ทดสอบ viewport 375px — menu เปิดปิดได้ · FAQ accordion ทำงาน

---

### Phase 4 — Content, ภาษา และ SEO

**เป้าหมาย:** เนื้อหาพร้อม review โดยทีม และพื้นฐาน SEO

| # | งาน | สถานะ |
|---|-----|--------|
| 4.1 | แปล footer links เป็นไทย | [x] |
| 4.2 | ย่อหัวข้อ Process step 4 | [x] |
| 4.3 | อัปเดต copyright เป็นปีปัจจุบัน + ชื่อบริษัทเต็ม | [x] |
| 4.4 | เพิ่ม `<meta name="description">`, OG tags, favicon | [x] |
| 4.5 | Review copy ทั้งหน้ากับทีมการตลาด/ฝ่ายขาย | [ ] |
| 4.6 | นโยบายภาษา: หัวข้อ UI ไทย · brand tag "Industrial Vitality" คงเป็นภาษาอังกฤษได้ | [x] |

**Exit criteria Phase 4:** ไม่มีข้อความแบรนด์ผิด · meta description ครบ · ทีม sign-off copy

---

### Phase 5 — Quality Gate & Handoff (Mockup → Production)

**เป้าหมาย:** พร้อมส่งต่อทีม dev สำหรับ Laravel/Blade (ถ้ามีแผน)

| # | งาน | สถานะ |
|---|-----|--------|
| 5.1 | Accessibility pass — `aria-label`, focus visible, skip link | [x] |
| 5.2 | Smoke test หน้าใน browser (desktop + mobile) | HTTP 200 ทุก asset · content pattern pass (มิ.ย. 2026) | [x] |
| 5.3 | จัดทำ component inventory — map HTML section → Blade partials | [ ] |
| 5.4 | ตัดสินใจ stack production — Tailwind build แทน CDN, Vite, ฯลฯ | [ ] |
| 5.5 | (Optional) Dusk smoke test เมื่อ integrate เข้า Laravel | ดู `docs/LARAVEL_DUSK.md` | [ ] |

---

## 5. โครงสร้างหน้าเป้าหมาย

```
#home          Hero
#trust         Trusted by (logo bar)
#about         เกี่ยวกับเรา
#services      บริการ (bento)
#process       กระบวนการ
#faq           คำถามที่พบบ่อย
#contact       ติดต่อเรา / ขอใบเสนอราคา
footer         ลิงก์ + copyright
```

### เมนูนำทาง (เป้าหมาย)

| เมนู | Target | หมายเหตุ |
|------|--------|----------|
| หน้าแรก | `#home` | |
| เกี่ยวกับเรา | `#about` | |
| บริการ | `#services` | |
| กระบวนการ | `#process` | |
| ข่าวสาร | `#news` หรือ URL ภายนอก | ต้องตัดสินใจใน Phase 1.3 |
| ติดต่อเรา | `#contact` | |
| ปุ่ม CTA | `#contact` หรือ portal login | แยกจากเมนูหลัก |

---

## 6. Copy และภาษา

### ชื่อที่ใช้ในหน้าเว็บ

| บริบท | ข้อความ |
|-------|---------|
| Legal / copyright | Thai Environment System Co., Ltd. |
| โลโก้ / การสื่อสารทั่วไป | TES |
| `<title>` | TES — พันธมิตรด้านการจัดการมูลฝอยอย่างยั่งยืน \| Thai Environment System |
| Tagline (ถ้าใช้) | Energy for Environment |

### ปุ่ม Hero (แนะนำ — รอ confirm ทีม)

| ปุ่ม | ข้อความ | Action |
|------|---------|--------|
| Primary | เริ่มต้นกับเรา | `#contact` |
| Secondary | ชมวิดีโอแนะนำ | modal / YouTube |

---

## 7. เกณฑ์ยอมรับ (Definition of Done)

Mockup ถือว่า **ปิด Phase 0–4** เมื่อ:

- [x] เปิด `corporate-web/mockup/index.html` ผ่าน local server ได้โดยไม่พึ่ง CDN รูปภายนอก
- [x] ชื่อแบรนด์เป็น Thai Environment System Co., Ltd. / TES ทุกจุด
- [x] ฟอนต์ stack ตรง DESIGN.md (Google Sans → Prompt → Noto Sans Thai)
- [x] Navigation scroll ไปทุก section ที่มีในเมนู
- [x] Mobile menu และ FAQ accordion ทำงาน
- [x] Footer โทนเข้มตรง design
- [x] ไม่มี bug CSS ที่มองเห็นได้ (shadow, padding mobile)
- [x] มี meta description และ favicon
- [ ] ทีม review copy แล้ว

---

## 8. เอกสารอ้างอิง

| เอกสาร | ความสัมพันธ์ |
|--------|--------------|
| [`corporate-web/mockup/DESIGN.md`](../corporate-web/mockup/DESIGN.md) | Design tokens, components |
| [`corporate-web/mockup/screen.png`](../corporate-web/mockup/screen.png) | Visual reference |
| [`docs/UI_STANDARD.md`](./UI_STANDARD.md) | มาตรฐาน UI ระบบ CMS (คนละ design system — อ้างอิงเฉพาะ pattern ทั่วไป) |
| [`docs/LARAVEL_DUSK.md`](./LARAVEL_DUSK.md) | Browser test เมื่อ integrate Laravel |

---

## 9. ประวัติการแก้ไข

| วันที่ | การเปลี่ยนแปลง |
|--------|----------------|
| มิ.ย. 2026 | สร้างเอกสาร · lock แบรนด์ Thai Environment System Co., Ltd. · Google Sans · อัปเดต DESIGN.md |
| มิ.ย. 2026 | แก้หมายเหตุฟอนต์ — Google Sans โหลดได้จาก Google Fonts (open-source พ.ย. 2025) |
| มิ.ย. 2026 | ฟอนต์สำรอง: Prompt, Noto Sans Thai |
| มิ.ย. 2026 | Implement Phase 0–4 ใน `index.html` + `support.js` + `assets/` |
