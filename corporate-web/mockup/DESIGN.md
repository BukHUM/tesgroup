---
name: Industrial Vitality
brand:
  legalName: Thai Environment System Co., Ltd.
  shortName: TES
  tagline: Energy for Environment
  designConcept: Industrial Vitality
colors:
  surface: '#f9f9ff'
  surface-dim: '#cfdaf1'
  surface-bright: '#f9f9ff'
  surface-container-lowest: '#ffffff'
  surface-container-low: '#f0f3ff'
  surface-container: '#e7eeff'
  surface-container-high: '#dee8ff'
  surface-container-highest: '#d8e3fa'
  on-surface: '#111c2c'
  on-surface-variant: '#3f484f'
  inverse-surface: '#263142'
  inverse-on-surface: '#ebf1ff'
  outline: '#6f7880'
  outline-variant: '#bec8d0'
  surface-tint: '#00658e'
  primary: '#00658e'
  on-primary: '#ffffff'
  primary-container: '#38a1d8'
  on-primary-container: '#00344b'
  inverse-primary: '#84cfff'
  secondary: '#2d6c00'
  on-secondary: '#ffffff'
  secondary-container: '#a6f875'
  on-secondary-container: '#317300'
  tertiary: '#5a5f61'
  on-tertiary: '#ffffff'
  tertiary-container: '#93999b'
  on-tertiary-container: '#2c3133'
  error: '#ba1a1a'
  on-error: '#ffffff'
  error-container: '#ffdad6'
  on-error-container: '#93000a'
  primary-fixed: '#c7e7ff'
  primary-fixed-dim: '#84cfff'
  on-primary-fixed: '#001e2e'
  on-primary-fixed-variant: '#004c6c'
  secondary-fixed: '#a6f875'
  secondary-fixed-dim: '#8bda5c'
  on-secondary-fixed: '#092100'
  on-secondary-fixed-variant: '#215100'
  tertiary-fixed: '#dee3e5'
  tertiary-fixed-dim: '#c2c7c9'
  on-tertiary-fixed: '#171c1e'
  on-tertiary-fixed-variant: '#424849'
  background: '#ffffff'
  on-background: '#111c2c'
  surface-variant: '#d8e3fa'
typography:
  fontStack: "'Google Sans', 'Prompt', 'Noto Sans Thai', sans-serif"
  latin: Google Sans
  fallback:
    - Prompt
    - Noto Sans Thai
  display-lg:
    fontFamily: Google Sans
    fontSize: 48px
    fontWeight: '700'
    lineHeight: 56px
    letterSpacing: -0.02em
  headline-lg:
    fontFamily: Google Sans
    fontSize: 32px
    fontWeight: '700'
    lineHeight: 40px
    letterSpacing: -0.01em
  headline-lg-mobile:
    fontFamily: Google Sans
    fontSize: 28px
    fontWeight: '700'
    lineHeight: 36px
  headline-md:
    fontFamily: Google Sans
    fontSize: 24px
    fontWeight: '600'
    lineHeight: 32px
  body-lg:
    fontFamily: Google Sans
    fontSize: 18px
    fontWeight: '400'
    lineHeight: 28px
  body-md:
    fontFamily: Google Sans
    fontSize: 16px
    fontWeight: '400'
    lineHeight: 24px
  label-md:
    fontFamily: Google Sans
    fontSize: 14px
    fontWeight: '600'
    lineHeight: 20px
    letterSpacing: 0.01em
  label-sm:
    fontFamily: Google Sans
    fontSize: 12px
    fontWeight: '700'
    lineHeight: 16px
    letterSpacing: 0.05em
rounded:
  sm: 0.25rem
  DEFAULT: 0.5rem
  md: 0.75rem
  lg: 1rem
  xl: 1.5rem
  full: 9999px
spacing:
  base: 8px
  container-max: 1280px
  gutter: 24px
  margin-mobile: 16px
  margin-desktop: 40px
  section-padding: 80px
---

## Brand & Style

**Thai Environment System Co., Ltd.** (TES) — design system ชื่อ **Industrial Vitality** ผสานความแม่นยำทางวิศวกรรมกับความสดใหม่ด้านสิ่งแวดล้อม ภาษาภาพมีพลัง สะอาด และมองโลกในแง่ดี สื่อถึงความปลอดภัย นวัตกรรม และความโปร่งใส

- **ชื่อทางการ:** Thai Environment System Co., Ltd.
- **ชื่อย่อ / โลโก้:** TES
- **Tagline:** Energy for Environment
- **แนวสไตล์:** Corporate Modern เน้น Minimalism — ไม่ใช้เทาเข้มแบบอุตสาหกรรมทั่วไป ใช้พื้นที่โล่งและสีฟ้า–เขียวสดใส

## Colors

โทนสีอ้างอิงจากโลโก้ TES เพื่อความต่อเนื่องของแบรนด์

- **Primary (Vibrant Blue):** จากตัวอักษร "T" และ "S" — ใช้กับ action, navigation, ความน่าเชื่อถือ
- **Secondary (Fresh Green):** จากไอคอนโลก — ใช้กับข้อความสิ่งแวดล้อม, success state, accent รอง
- **Surface & Backgrounds:** แนว **Pure Light** — พื้นหลังหลัก `#FFFFFF` · band แยก section ใช้ tint อ่อน เช่น `#F0F3FF`, `#F4F9FB` แทนเส้นแบ่งเทาเข้ม
- **Footer (Inverse):** `#263142` (`inverse-surface`) พร้อมข้อความ `#EBF1FF` (`inverse-on-surface`)
- **Typography & Neutrals:** ข้อความใช้ charcoal โทนเย็น `#111C2C` ไม่ใช้ดำสนิท

## Typography

### ฟอนต์หลัก

| บทบาท | ฟอนต์ | หมายเหตุ |
|-------|-------|----------|
| Latin / หัวข้อ / UI | **Google Sans** | ฟอนต์หลักของแบรนด์ |
| สำรอง 1 | **Prompt** | fallback ทั่วไป — สอดคล้องกับระบบ CMS ภายใน (`docs/UI_STANDARD.md`) |
| สำรอง 2 | **Noto Sans Thai** | fallback สำหรับอักขระไทย |

**Font stack:** `'Google Sans', 'Prompt', 'Noto Sans Thai', sans-serif`

### การโหลดฟอนต์

โหลดจาก [Google Fonts](https://fonts.google.com/) — Google Sans เปิดให้ใช้สาธารณะแล้ว (SIL Open Font License)

```html
<link rel="preconnect" href="https://fonts.googleapis.com"/>
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
<link href="https://fonts.googleapis.com/css2?family=Google+Sans:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Prompt:wght@400;500;600;700&family=Noto+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet"/>
```

| ฟอนต์ | Specimen | Weights | บทบาท |
|-------|----------|---------|--------|
| Google Sans | [fonts.google.com/specimen/Google+Sans](https://fonts.google.com/specimen/Google+Sans) | 400, 500, 600, 700 | หลัก |
| Prompt | [fonts.google.com/specimen/Prompt](https://fonts.google.com/specimen/Prompt) | 400, 500, 600, 700 | สำรอง |
| Noto Sans Thai | [fonts.google.com/specimen/Noto+Sans+Thai](https://fonts.google.com/specimen/Noto+Sans+Thai) | 400, 500, 600, 700 | สำรอง (ไทย) |

**ทางเลือก:** [Google Sans Flex](https://fonts.google.com/specimen/Google+Sans+Flex) (variable font) — ใช้เมื่อต้องการปรับ weight/width/optical size ละเอียดขึ้น

ดูแผน implement: [`docs/PLAN_CORPORATE_WEB_MOCKUP.md`](../../docs/PLAN_CORPORATE_WEB_MOCKUP.md)

### Type scale

สเกลตัวอักษรกว้างเพื่อ accessibility — หัวข้อใช้ letter-spacing แน่นและน้ำหนักหนา เนื้อหาใช้ line-height สมดุล label และ trust tag ใช้ uppercase + tracking กว้าง

## Layout & Spacing

- **Desktop:** 12 คอลัมน์, gutter 24px, max-width 1280px
- **Mobile:** 4 คอลัมน์, margin 16px
- **Rhythm:** ช่องว่างแนวตั้งระหว่าง section อย่างน้อย 80px
- **Fixed nav:** ชดเชย scroll ด้วย `scroll-margin-top` บน section anchor

## Elevation & Depth

ใช้ **Tonal Layers** และ **Soft Ambient Glows** แทนเงาเข้ม

- เงา (เมื่อจำเป็น): `rgba(56, 161, 216, 0.08)` โทนฟ้า
- ขอบ: 1px สี `#BEC8D0` (`outline-variant`) หรือ `#E2E8F0` สำหรับ card

## Shapes

ภาษารูปทรง **Rounded** สะท้อนเส้นโค้งของโลกในโลโก้

- ปุ่ม / input: `0.5rem` (8px)
- Card / container ใหญ่: `1rem` (16px) ถึง `1.5rem` (24px)

## Components

### Buttons

- **Primary:** พื้น Primary Blue, ข้อความขาว, hover มืดลง ~5%
- **Secondary:** เส้นขอบ 2px สีฟ้าหรือเขียว
- **Tertiary:** ข้อความลิงก์ + ไอคอนลูกศร (Read more)

### Cards

พื้นขาว, ขอบ 1px `#E2E8F0` — hover เปลี่ยนขอบเป็น Primary Blue + glow ฟ้าอ่อน

### Input Fields

พื้นขาว, ขอบเทาอ่อน — focus: ขอบ 2px Primary Blue + outer glow อ่อน

### Chips & Tags

พื้นสี chroma โปร่ง (เช่น เขียว 10%) + ข้อความสีเต็ม — ใช้กับ badge เช่น "Industrial Vitality"

### Progress Indicators

แถบ linear ใช้ Fresh Green สำหรับประสิทธิภาพ/ผลกระทบเชิงบวก · loading ทั่วไปใช้ Primary Blue

### Footer

พื้น `inverse-surface` (#263142), โลโก้/ข้อความ `inverse-on-surface`, ปุ่ม CTA ใช้ primary หรือ outline สีอ่อน

## เอกสารที่เกี่ยวข้อง

- แผน implement: [`docs/PLAN_CORPORATE_WEB_MOCKUP.md`](../../docs/PLAN_CORPORATE_WEB_MOCKUP.md)
- Mockup HTML: `corporate-web/mockup/index.html`
- Visual reference: `corporate-web/mockup/screen.png`
