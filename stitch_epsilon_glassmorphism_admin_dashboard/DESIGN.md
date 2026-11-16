---
name: Epsilon Administrative Glass
colors:
  surface: '#0a1323'
  surface-dim: '#0a1323'
  surface-bright: '#30394a'
  surface-container-lowest: '#050e1d'
  surface-container-low: '#121c2b'
  surface-container: '#17202f'
  surface-container-high: '#212a3a'
  surface-container-highest: '#2c3546'
  on-surface: '#d9e3f8'
  on-surface-variant: '#c4c5d7'
  inverse-surface: '#d9e3f8'
  inverse-on-surface: '#283141'
  outline: '#8e90a0'
  outline-variant: '#434655'
  surface-tint: '#b7c4ff'
  primary: '#b7c4ff'
  on-primary: '#002682'
  primary-container: '#1d4ed8'
  on-primary-container: '#cad3ff'
  inverse-primary: '#2151da'
  secondary: '#4edea3'
  on-secondary: '#003824'
  secondary-container: '#00a572'
  on-secondary-container: '#00311f'
  tertiary: '#b0c7f9'
  on-tertiary: '#173059'
  tertiary-container: '#465c88'
  on-tertiary-container: '#c3d5ff'
  error: '#ffb4ab'
  on-error: '#690005'
  error-container: '#93000a'
  on-error-container: '#ffdad6'
  primary-fixed: '#dce1ff'
  primary-fixed-dim: '#b7c4ff'
  on-primary-fixed: '#001551'
  on-primary-fixed-variant: '#0039b5'
  secondary-fixed: '#6ffbbe'
  secondary-fixed-dim: '#4edea3'
  on-secondary-fixed: '#002113'
  on-secondary-fixed-variant: '#005236'
  tertiary-fixed: '#d8e2ff'
  tertiary-fixed-dim: '#b0c7f9'
  on-tertiary-fixed: '#001a41'
  on-tertiary-fixed-variant: '#304671'
  background: '#0a1323'
  on-background: '#d9e3f8'
  surface-variant: '#2c3546'
typography:
  headline-xl:
    fontFamily: Plus Jakarta Sans
    fontSize: 40px
    fontWeight: '700'
    lineHeight: 48px
    letterSpacing: -0.02em
  headline-xl-mobile:
    fontFamily: Plus Jakarta Sans
    fontSize: 28px
    fontWeight: '700'
    lineHeight: 36px
    letterSpacing: -0.01em
  headline-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 32px
    fontWeight: '600'
    lineHeight: 40px
    letterSpacing: -0.02em
  headline-lg-mobile:
    fontFamily: Plus Jakarta Sans
    fontSize: 24px
    fontWeight: '600'
    lineHeight: 32px
    letterSpacing: -0.01em
  headline-md:
    fontFamily: Plus Jakarta Sans
    fontSize: 24px
    fontWeight: '600'
    lineHeight: 32px
    letterSpacing: -0.01em
  headline-sm:
    fontFamily: Plus Jakarta Sans
    fontSize: 20px
    fontWeight: '600'
    lineHeight: 28px
    letterSpacing: 0em
  body-lg:
    fontFamily: Inter
    fontSize: 16px
    fontWeight: '400'
    lineHeight: 24px
    letterSpacing: 0em
  body-md:
    fontFamily: Inter
    fontSize: 14px
    fontWeight: '400'
    lineHeight: 20px
    letterSpacing: 0.01em
  body-sm:
    fontFamily: Inter
    fontSize: 12px
    fontWeight: '400'
    lineHeight: 16px
    letterSpacing: 0.01em
  label-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 14px
    fontWeight: '600'
    lineHeight: 20px
    letterSpacing: 0.02em
  label-md:
    fontFamily: Plus Jakarta Sans
    fontSize: 12px
    fontWeight: '600'
    lineHeight: 16px
    letterSpacing: 0.04em
  label-sm:
    fontFamily: Plus Jakarta Sans
    fontSize: 10px
    fontWeight: '700'
    lineHeight: 14px
    letterSpacing: 0.06em
rounded:
  sm: 0.25rem
  DEFAULT: 0.5rem
  md: 0.75rem
  lg: 1rem
  xl: 1.5rem
  full: 9999px
spacing:
  gutter: 1.5rem
  gutter-mobile: 1rem
  margin: 2rem
  margin-mobile: 1rem
  space-xs: 0.25rem
  space-sm: 0.5rem
  space-md: 1rem
  space-lg: 1.5rem
  space-xl: 2rem
  space-2xl: 3rem
---

## Brand & Style

This design system establishes a high-tier executive environment for advanced enterprise administration and intelligence oversight. It fuses dark-mode architectural depth with an opulent frosted-glass aesthetic (Glassmorphism). The atmosphere evokes prestige, structural clarity, and cutting-edge precision.

The visual direction centers on deep oceanic and midnight substrates layered with frosted crystallographic panels, luminous ambient edge lighting, and vibrant emerald accents that indicate operational stability and high-value status. The UI prioritizes visual breathing room, subtle surface reflections, and translucent depth over heavy, opaque surfaces.

## Colors

The palette operates in a dark spectrum engineered around nocturnal blue depths, regal blue optics, and crystalline illumination:

- **Deep Midnight Matrix (Neutrals):** `#050E1D` constitutes the primary canvas foundation, accompanied by `#0B192C` for mid-level background structures and `#0F2952` for elevated deep-tier containers.
- **Ocean & Royal Blues (Primary & Accents):** `#1D4ED8` and `#1E40AF` provide active states, primary focal actions, and illuminated aura effects behind blurred panels.
- **Vivid Emerald (Secondary & Status):** `#10B981` (active) and `#059669` (hover/darker contrast) deliver decisive visual feedback for metric gains, valid states, live nodes, and affirmative actions.
- **Frosted Translucents & Specular Overlays:**
  - Standard glass fill: `rgba(15, 41, 82, 0.45)` to `rgba(255, 255, 255, 0.05)` layered over backdrop filters.
  - Primary text and bright surfaces: `rgba(255, 255, 255, 0.85)` to `#FFFFFF`.
  - Secondary/Muted text: `rgba(255, 255, 255, 0.55)`.
  - Specular edge highlights: `rgba(255, 255, 255, 0.20)` transitioning up to `rgba(255, 255, 255, 0.45)` on top-lit borders.

## Typography

The typographic hierarchy combines **Plus Jakarta Sans** for display, headings, and functional metadata with **Inter** for data tables, analytical body copy, and form inputs.

- **Hierarchy & Proportions:** Headlines employ negative letter-spacing to reinforce architectural density, while uppercase indicators and labels use expanded tracking for legibility over translucent backgrounds.
- **Rendering over Glass:** To maintain high legibility against varied blurred backdrops, headline and body copy must utilize strong text anti-aliasing (`-webkit-font-smoothing: antialiased`) and avoid low-weight text below 400.

## Layout & Spacing

The layout adopts a 12-column fluid grid system with expansive exterior gutters to preserve structural separation between glass planes. 

- **Desktop (1280px+):** 12 columns with 24px (`1.5rem`) gutters and 32px (`2rem`) canvas margins. Side navigation occupies a floating vertical glass dock (280px fixed width).
- **Tablet (768px - 1279px):** 8 columns, 24px gutters, navigation collapses into an anchored translucent icon bar or drawer.
- **Mobile (Below 768px):** 4 columns, 16px (`1rem`) gutters and margins. Glass sheets display edge-to-edge with subtle internal gutters to maximize touch targets and dashboard data density.

## Elevation & Depth

Visual depth is achieved through optical physics: variable translucency, dual directional specular borders, and soft color-tinted ambient glows instead of opaque drop shadows.

- **Level 1 (Subordinate Cards & List Modules):**
  - Background: `rgba(11, 25, 44, 0.65)`
  - Backdrop Filter: `blur(12px) saturate(160%)`
  - Border: 1px solid `rgba(255, 255, 255, 0.12)`
  - Shadow: `0 4px 20px -2px rgba(5, 14, 29, 0.5)`
- **Level 2 (Active Panels, Metric Tiles, KPI Displays):**
  - Background: `rgba(15, 41, 82, 0.40)` with linear gradient top highlight `rgba(255, 255, 255, 0.05)` to `transparent`
  - Backdrop Filter: `blur(20px) saturate(180%)`
  - Border: 1px solid `rgba(255, 255, 255, 0.25)`
  - Shadow: `0 8px 32px 0 rgba(0, 0, 0, 0.37), inset 0 1px 1px 0 rgba(255, 255, 255, 0.3)`
- **Level 3 (Modals, Overlays, Dropdowns):**
  - Background: `rgba(11, 25, 44, 0.85)`
  - Backdrop Filter: `blur(28px) saturate(200%)`
  - Border: 1px solid `rgba(255, 255, 255, 0.40)`
  - Shadow: `0 24px 60px -8px rgba(0, 0, 0, 0.6), 0 0 20px 0 rgba(29, 78, 216, 0.15)`

## Shapes

The design system incorporates generous curvature to soften executive dashboard layouts and emphasize liquid glass optical properties:

- **Standard Containers & Data Cards:** Radius scales between 20px (`rounded-lg`) and 24px (`rounded-xl`) to form distinct, pillowed frosted surfaces.
- **Primary Interactive Elements (Buttons, Inputs, Badges):** 10px to 14px for internal elements, maintaining proportional nesting within the 20px+ parent structures.
- **Pill Elements:** 9999px for high-priority live indicators, status pips, and navigation toggle pills.

## Components

### Buttons
- **Primary:** Background in `#1D4ED8` with a subtle top edge gradient (`rgba(255, 255, 255, 0.35)` to `transparent`), white text, 12px border radius, and a diffuse royal blue glow (`0 0 16px rgba(29, 78, 216, 0.45)`).
- **Secondary (Glass):** Frosted surface (`rgba(255, 255, 255, 0.08)`), 1px border `rgba(255, 255, 255, 0.25)`, `backdrop-blur-md`, text `#FFFFFF`. Hover increases background to `rgba(255, 255, 255, 0.15)` and border to `rgba(255, 255, 255, 0.5)`.
- **Destructive/Emerald Actions:** Follow identical frosted architectures using localized tinted highlights (`#10B981` glow for success confirmations).

### Form Inputs & Search Fields
- Base fill: `rgba(5, 14, 29, 0.6)` with backdrop blur (12px).
- Rest border: 1px `rgba(255, 255, 255, 0.15)`.
- Focus state: Border shifts to `#1D4ED8` accompanied by an outer illumination ring of `0 0 0 3px rgba(29, 78, 216, 0.25)`. Text sits at `rgba(255, 255, 255, 0.95)`, placeholder text at `rgba(255, 255, 255, 0.35)`.

### Cards & KPI Tiles
- Corner radius: 24px.
- Enclosed with a light-catcher effect: border gradient running from `rgba(255, 255, 255, 0.45)` at the top-left to `rgba(255, 255, 255, 0.08)` at the bottom-right.
- Ambient interior: faint directional radial glow (`rgba(29, 78, 216, 0.1)`) pinned beneath top metrics.

### Status Chips & Pills
- Micro-glass construction (`backdrop-blur-sm`, `rgba(255, 255, 255, 0.06)`).
- Emerald Status: Text `#10B981`, border `rgba(16, 185, 129, 0.35)`, containing an active glowing emerald pip (`box-shadow: 0 0 8px #10B981`).
- Informational Status: Text `#93C5FD`, border `rgba(29, 78, 216, 0.3)`.

### Checkboxes & Radio Buttons
- 20px dimension with 6px border radius (checkbox) or circular contour (radio).
- Unchecked: Inset glass fill `rgba(11, 25, 44, 0.8)` with `rgba(255, 255, 255, 0.2)` border.
- Checked: Fill `#1D4ED8` or `#10B981` featuring a crisp white geometric icon mark and subtle outward radial aura.

### Lists & Data Tables
- Header row rests on `rgba(15, 41, 82, 0.3)` with a lower border of `rgba(255, 255, 255, 0.1)`.
- Data rows possess alternating subtle translucencies; hover triggers a light sweep using `rgba(255, 255, 255, 0.06)` and brightens the row's left-hand border.