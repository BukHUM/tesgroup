---
name: Industrial Precision & Environmental Excellence
colors:
  surface: '#f8f9f9'
  surface-dim: '#d9dada'
  surface-bright: '#f8f9f9'
  surface-container-lowest: '#ffffff'
  surface-container-low: '#f3f4f4'
  surface-container: '#edeeee'
  surface-container-high: '#e7e8e8'
  surface-container-highest: '#e1e3e3'
  on-surface: '#191c1c'
  on-surface-variant: '#40484e'
  inverse-surface: '#2e3131'
  inverse-on-surface: '#f0f1f1'
  outline: '#70787f'
  outline-variant: '#bec8d0'
  surface-tint: '#00658d'
  primary: '#004c6b'
  on-primary: '#ffffff'
  primary-container: '#00658d'
  on-primary-container: '#b0deff'
  inverse-primary: '#88cffc'
  secondary: '#346b00'
  on-secondary: '#ffffff'
  secondary-container: '#b3f581'
  on-secondary-container: '#3a7108'
  tertiary: '#004c6b'
  on-tertiary: '#ffffff'
  tertiary-container: '#00658d'
  on-tertiary-container: '#afdeff'
  error: '#ba1a1a'
  on-error: '#ffffff'
  error-container: '#ffdad6'
  on-error-container: '#93000a'
  primary-fixed: '#c6e7ff'
  primary-fixed-dim: '#88cffc'
  on-primary-fixed: '#001e2d'
  on-primary-fixed-variant: '#004c6b'
  secondary-fixed: '#b3f581'
  secondary-fixed-dim: '#98d868'
  on-secondary-fixed: '#0b2000'
  on-secondary-fixed-variant: '#265100'
  tertiary-fixed: '#c6e7ff'
  tertiary-fixed-dim: '#82cfff'
  on-tertiary-fixed: '#001e2d'
  on-tertiary-fixed-variant: '#004c6b'
  background: '#f8f9f9'
  on-background: '#191c1c'
  surface-variant: '#e1e3e3'
  status-green: '#acf771'
  blue-glow: rgba(63, 169, 224, 0.35)
typography:
  headline-xl:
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
    fontWeight: '500'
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
    fontWeight: '500'
    lineHeight: 20px
    letterSpacing: 0.01em
  label-sm:
    fontFamily: Google Sans
    fontSize: 12px
    fontWeight: '500'
    lineHeight: 16px
    letterSpacing: 0.05em
rounded:
  sm: 0.125rem
  DEFAULT: 0.25rem
  md: 0.375rem
  lg: 0.5rem
  xl: 0.75rem
  full: 9999px
spacing:
  xs: 4px
  base: 8px
  sm: 12px
  md: 24px
  lg: 48px
  xl: 80px
  gutter: 24px
  margin-desktop: 64px
  margin-mobile: 16px
  container-max: 1216px
  section-gap: 6rem
---

## Brand & Style
The brand personality is **Industrial-Tech meets Environmental Stewardship**. It targets enterprise healthcare and industrial sectors that require high-stakes logistics with absolute transparency. The UI should evoke feelings of **security, cleanliness, and real-time precision**.

The design style is **Corporate Modern with Glassmorphic accents**. It balances the clinical, high-contrast nature of medical environments with the technical robustness of logistics. Key visual motifs include:
- **Tactile Grain**: A subtle noise overlay to prevent the interface from feeling "too digital" and adding a sense of physical material.
- **Ambient Glows**: Soft, radial blue and green orbs in the background to signify "clean energy" and "digital intelligence."
- **Glass Panels**: High-blur, semi-transparent containers for floating information to maintain a sense of lightness despite the dense data.

## Colors
The palette is rooted in **Deep Industrial Blue** (Primary) and **Environmental Forest Green** (Secondary). 
- **Primary Gradient**: A linear 135-degree blend from #3fa9e0 (Cerulean) to #00658d (Midnight Blue) is used for high-impact actions and hero text.
- **Functional Accents**: `#acf771` (Lime Green) is reserved for "Live" status indicators and success states, providing high visibility against both light and dark surfaces.
- **Surface Strategy**: The system uses a multi-tier light grey system for structural hierarchy, moving from `#ffffff` (lowest) to `#f3f4f4` (low) to `#edeeee` (standard container).

## Typography
The system utilizes **Google Sans** (or **Hanken Grotesk** as a web-safe alternative) to achieve a "Humanist-Industrial" look—clean, geometric, but approachable.
- **Hierarchy**: Headlines use tight letter spacing and heavy weights (700) to command attention. 
- **Functional Labels**: Used for navigation and tags, these employ 0.05em tracking (letter-spacing) to ensure legibility at small sizes.
- **Body Text**: Maintains a generous 1.5x line height to handle technical Thai and English scripts comfortably.

## Layout & Spacing
The system follows a **Fixed-Grid Hero** transitioning into a **Bento-Grid Content** model.
- **Max Width**: Content is constrained to `1216px` for optimal readability on wide monitors.
- **Breakpoints**: 
  - Desktop: 12-column grid with 24px gutters.
  - Mobile: Single-column flow with 16px side margins.
- **Vertical Rhythm**: A massive `6rem` (96px) gap is used between major sections to emphasize the "clean/minimal" brand attribute. Internal components use a strict 8px-based scale for consistent alignment.

## Elevation & Depth
Elevation is expressed through **Material Stacking** rather than high-contrast shadows:
- **Level 0 (Background)**: Solid `#f8f9f9` with grain texture.
- **Level 1 (Bento Cards)**: White or light-grey backgrounds with a subtle 1px border (`#e1e3e3`) and a `shadow-sm` for definition.
- **Level 2 (Active/Hover States)**: Upon interaction, cards shift upwards by 4px and gain a deeper, diffused shadow (`rgba(10, 22, 40, 0.08)`).
- **Glass Layer**: Navigation bars and floating status widgets use `backdrop-blur-md` (20px) and a `white/10` border to appear as if floating on a separate physical plane above the content.

## Shapes
The shape language is **Soft-Industrial**. We avoid extreme "organic" roundness to maintain professional authority.
- **Standard UI (Buttons/Inputs)**: 4px (`rounded-lg`) for a precise, "tooled" look.
- **Containers (Bento Cards/Modals)**: 8px (`rounded-xl`) to provide enough softness to feel modern.
- **Status Pills**: Fully rounded (pill-shaped) to distinguish them from interactive buttons.

## Components
- **Buttons**:
  - *Primary*: Uses the 135° Blue Gradient. On hover, it gains a matching blue glow (`shadow-[0_4px_14px_rgba(63,169,224,0.35)]`).
  - *Secondary*: 1.5px solid border in `#e1e3e3`. Subtle background shift to `#f3f4f4` on hover.
- **Bento Cards**: The core organizational unit. Must include a 1px internal border. "Hero" cards can utilize a dark background (`#2e3131`) with a luminosity-blended background image to create depth.
- **Inputs**: Field borders use `#e1e3e3` by default, shifting to the Primary Blue with a 2px outer glow (`blue-glow`) on focus to guide user attention.
- **Process Timeline**: Uses a 2px horizontal line in `#e1e3e3` behind numbered nodes. Nodes are 48px circles with a 2px border, providing a high-contrast step-by-step indicator.
- **Navigation**: Persistent 80px height, blur-background, and active links highlighted via a 2px bottom border in the Primary Blue.