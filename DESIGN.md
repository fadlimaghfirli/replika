# DESIGN.md -- TUGAS AKHIR

<!-- extraction-meta
source: Figma file "TUGAS AKHIR"
scope: 1 selected node(s) on page "Admin 2"
date: 2026-12-28
nodes-scanned: 206
confidence: { extracted: 100%, inferred: 0%, known: 0% }
-->

## 1. Identity

**In one line:** A design system using Nunito with 23 unique colors extracted directly from Figma.

**Signature Techniques:**

- Consistent auto-layout spacing system
- Rounded shape language (12px+ radii)
- Layered shadow system for depth

## 2. Structure

High-level composition of the design, extracted from Figma pages and top-level frames. Each entry shows the frame name, type, dimensions, and auto-layout direction.

### Page: Admin 2

_1 top-level frame(s)_

- **Page / Dashboard** · `FRAME` · 1728×1117 · 3 children
    - **Sidebar** · `FRAME` · 359×1021 · vertical stack, gap 40px, padding 40/59/40/59px · 3 children
        - **SidebarHeaderControls** · `FRAME` · 241×42 · horizontal row, gap 157px · 2 children
            - **SidebarToggleButton** · `FRAME` · 42×42 · 2 children
                - _...and 2 more_
            - **MoreOptionsButton** · `FRAME` · 42×42 · 1 children
                - _...and 1 more_
        - **UserProfileCard** · `FRAME` · 161×215 · vertical stack, gap 39px · 2 children
            - **Img / UserAvatar** · `ELLIPSE` · 120×120
            - **profileDetails** · `FRAME` · 161×56 · vertical stack, gap 15px · 2 children
                - _...and 2 more_
        - **SidebarNavGrid** · `FRAME` · 241×368 · 2 children
            - **NavItemGrid** · `FRAME` · 241×480 · free, gap 10px · 6 children
                - _...and 6 more_
            - **NavItem / Dashboard (Active)** · `FRAME` · 135×135 · vertical stack, gap 20px, padding 34/29/34/29px · 2 children
                - _...and 2 more_
    - **MainContent** · `FRAME` · 1330×1014 · vertical stack · 2 children
        - **PageHeader** · `FRAME` · 1330×100 · 1 children
            - **PageTitleBadge** · `FRAME` · 130×40 · horizontal row, gap 8px, padding 10/20/10/20px · 2 children
                - _...and 2 more_
        - **DashboardContent** · `FRAME` · 1330×914 · vertical stack, gap 30px, padding 40px · 2 children
            - **KpiStatsRow** · `FRAME` · 1250×152 · horizontal row, gap 30px · 3 children
                - _...and 3 more_
            - **ChartCard** · `FRAME` · 1250×652 · vertical stack, padding 32px · 2 children
                - _...and 2 more_
    - **TopNavbar** · `FRAME` · 1728×96 · horizontal row, gap 180px, padding 20/100/20/100px · 4 children
        - **BrandLogo** · `FRAME` · 129×32 · horizontal row, gap 10px · 2 children
            - **Icon / OpenBook** · `FRAME` · 32×32 · 1 children
                - _...and 1 more_
            - **brandName** · `TEXT` · 87×27 · “REPLIKA”
        - **PrimaryNavLinks** · `FRAME` · 226×19 · horizontal row, gap 30px · 3 children
            - **navLinkBeranda** · `TEXT` · 55×19 · “Beranda”
            - **navLinkTentang** · `TEXT` · 53×19 · “Tentang”
            - **navLinkPanduan** · `TEXT` · 58×19 · “Panduan”
        - **SearchBar** · `FRAME` · 430×46 · horizontal row, gap 20px, padding 10/24/10/24px · 2 children
            - **searchInput** · `FRAME` · 185×24 · horizontal row, gap 20px · 2 children
                - _...and 2 more_
            - **shortcutBadge** · `FRAME` · 53×26 · horizontal row, gap 10px, padding 5px · 1 children
                - _...and 1 more_
        - **HeaderMeta** · `FRAME` · 185×48 · horizontal row, gap 28px · 2 children
            - **DateTime** · `FRAME` · 109×40 · vertical stack, gap 2px · 2 children
                - _...and 2 more_
            - **NotificationButton** · `FRAME` · 48×48 · 2 children
                - _...and 2 more_

## 3. Color

### Palette

| Token            | Value     | Role       | Usage | Similar   | Source |
| ---------------- | --------- | ---------- | ----- | --------- | ------ |
| `accent`         | `#94a3b8` | accent     | 21×   | `#90a1b9` | node   |
| `accent-alt`     | `#adb8cc` | accent     | 19×   | —         | node   |
| `background`     | `#ffffff` | background | 10×   | —         | node   |
| `surface`        | `#eaecf0` | surface    | 10×   | —         | node   |
| `accent-3`       | `#6b7a99` | accent     | 9×    | —         | node   |
| `background-alt` | `#fafbfc` | background | 8×    | `#f7f8fa` | node   |
| `accent-4`       | `#4d5e80` | accent     | 6×    | —         | node   |
| `surface-alt`    | `#e2e8f0` | surface    | 6×    | —         | node   |
| `background-3`   | `#f1f5f9` | background | 4×    | —         | node   |
| `accent-5`       | `#3361ff` | accent     | 3×    | —         | node   |
| `accent-6`       | `#62748e` | accent     | 3×    | —         | node   |
| `accent-7`       | `#009966` | accent     | 2×    | —         | node   |
| `accent-8`       | `#f54900` | accent     | 2×    | —         | node   |
| `accent-9`       | `#155dfc` | accent     | 2×    | —         | node   |
| `accent-10`      | `#d0fae5` | accent     | 1×    | —         | node   |
| `accent-11`      | `#00bc7d` | accent     | 1×    | —         | node   |
| `accent-12`      | `#2b7fff` | accent     | 1×    | —         | node   |
| `accent-13`      | `#3b82f6` | accent     | 1×    | —         | node   |
| `surface-3`      | `#ffedd4` | surface    | 1×    | —         | node   |
| `surface-4`      | `#dbeafe` | surface    | 1×    | —         | node   |

_The **Similar** column lists hexes that were visually indistinguishable (Δ < 12) and collapsed into the canonical token. Use the canonical token in code; treat the similar values as the same intent._

## 4. Typography

### Fonts

- **Nunito**

### Scale

| Role          | Token              | Size | Weight | Line Height | Letter Spacing | Source |
| ------------- | ------------------ | ---- | ------ | ----------- | -------------- | ------ |
| Display       | `display`          | 20px | 900    | auto        | normal         | node   |
| Body (700)    | `body-bold`        | 16px | 700    | auto        | normal         | node   |
| Body sm (600) | `body-sm-semibold` | 14px | 600    | auto        | normal         | node   |
| Body sm (700) | `body-sm-bold`     | 14px | 700    | auto        | normal         | node   |
| Caption (700) | `caption-bold`     | 12px | 700    | auto        | normal         | node   |

## 5. Spacing & Layout

### Base Unit

Values found: 2, 4, 5, 6, 8, 10, 12, 15, 20, 24, 28, 29, 30, 32, 34, 39, 40, 59, 100, 157, 180

### Border Radius

| Token         | Value | Usage Count |
| ------------- | ----- | ----------- |
| `radius-sm-7` | 5px   | 1           |
| `radius-sm-6` | 10px  | 3           |
| `radius-sm-5` | 12px  | 1           |
| `radius-sm-4` | 14px  | 1           |
| `radius-sm-3` | 15px  | 1           |
| `radius-sm-2` | 20px  | 6           |
| `radius-sm`   | 500px | 4           |
| `radius-md`   | 999px | 36          |

## 6. Depth & Motion

### Elevation

| Token         | Shadow                                 | Source |
| ------------- | -------------------------------------- | ------ |
| `elevation-1` | `0px 3px 10px 2px rgba(0, 0, 0, 0.03)` | node   |
| `elevation-2` | `0px 4px 14px 0px rgba(0, 0, 0, 0.08)` | node   |
| `elevation-3` | `0px 8px 30px 2px rgba(0, 0, 0, 0.03)` | node   |

## 7. Components

No named components detected.

## 8. States

State tokens should be derived from the base palette above. Recommended mappings:

| State    | Treatment                                    |
| -------- | -------------------------------------------- |
| Hover    | Lighten/darken accent by 10%                 |
| Focus    | 2px ring using accent color with 30% opacity |
| Disabled | 40% opacity, no pointer events               |
| Error    | Use danger color for border and text         |

## 9. Rules

### Do

- Use `#ffffff` (`background`) as the page background
- Use `#94a3b8` (`accent`) as the primary accent color
- Keep border-radius consistent: 5px, 10px, 12px, 14px, 15px, 20px, 500px, 999px
- Use the spacing scale above for all padding and margins
- Maintain the type scale hierarchy for visual rhythm

### Don't

- Don't use colors outside the extracted palette
- Don't mix font families arbitrarily
- Don't use arbitrary spacing values outside the scale
- Don't flatten the shadow system to single-layer shadows

## 10. Extending this system

This file captures the visual language of one screen (or a small set). Most products grow from a landing page into a full app — auth, dashboard, settings, marketing pages, emails. Reuse this document as the canonical reference so new screens stay coherent.

### How to reuse this DESIGN.md

1. **Treat it as the source of truth.** Commit it at the repo root. Any new page or component should be built from the tokens above, not re-invented.
2. **Feed it to your AI coding tool.** Paste this file (or include it via `@DESIGN.md`) when prompting Copilot / Cursor / Claude to generate new pages. The model will reuse the exact tokens instead of inventing new ones.
3. **Re-run this plugin** whenever the Figma file changes substantially and diff the output. The diff itself is your design-system changelog.
4. **Promote tokens to code.** Mirror the palette, type scale, spacing, and radii into CSS variables, a Tailwind config, or a tokens file. Reference them by name in components — never hardcode hex/px values.

### Adding a new screen

- Start from the **Identity** statement above — the new screen must read as the same product.
- Pick layouts from existing **Structure** patterns (same containers, same gaps, same padding rhythm) before introducing new ones.
- Use only the existing spacing scale (2px, 4px, 5px, 6px, 8px, 10px, 12px, 15px, 20px, 24px, 28px, 29px, 30px, 32px, 34px, 39px, 40px, 59px, 100px, 157px, 180px). If you need a new value, add it here first so the next person knows it's allowed.
- Reuse the same **States** treatments (hover, focus, disabled, error). Consistency across screens is what makes states feel intentional.

### When to add a new token vs reuse

| Situation                                                   | Action                                                |
| ----------------------------------------------------------- | ----------------------------------------------------- |
| Need a color that's a tint/shade of an existing one         | Reuse + adjust opacity, don't add a new hex           |
| Need a font size between two existing steps                 | Pick the closer existing step; resist filling the gap |
| Need a one-off spacing value                                | Round to the nearest scale value first                |
| Need a genuinely new semantic role (e.g. `info`, `brand-2`) | Add it here with a clear role + confidence note       |
| Need a new component pattern used 3+ times                  | Promote to the Components section                     |

### Page types likely to come next

If this design is a landing page, here are common follow-on surfaces and what to inherit:

| Surface                    | Inherit                                               | Likely new tokens                                          |
| -------------------------- | ----------------------------------------------------- | ---------------------------------------------------------- |
| Auth (sign in / sign up)   | Inputs, buttons, type scale, background               | Form validation states, link color                         |
| Dashboard / app shell      | Spacing, radii, shadows, nav patterns                 | Sidebar widths, data-density type step, table row heights  |
| Settings                   | Inputs, buttons, type scale                           | Section dividers, toggle component, danger-zone treatment  |
| Marketing / content pages  | Identity, type scale, hero patterns                   | Long-form body width, blockquote, code block (if relevant) |
| Empty / error / 404 states | Type scale, illustration tone, CTA pattern            | Illustration sizing tokens                                 |
| Transactional emails       | Color palette (with email-safe fallbacks), type scale | Email-safe font stack, fixed widths (600px)                |

### Versioning

- Bump a header (`<!-- version: X.Y -->`) when the palette, type scale, or spacing scale changes — those are breaking.
- Non-breaking additions (a new component, a new shadow level) are minor.
- Keep this file in the same PR as the code change that introduces or consumes the new token, so design and code never drift.

## 11. Machine-readable tokens

The block below is the canonical token map. Reference this when generating code or syncing to CSS variables / Tailwind config. It mirrors the tables above but is unambiguous and parseable.

```json design-tokens
{
    "$schema": "design-tokens.v1",
    "meta": {
        "source": "TUGAS AKHIR",
        "generated": "2026-12-28"
    },
    "color": {
        "accent": "#94a3b8",
        "accent-alt": "#adb8cc",
        "background": "#ffffff",
        "surface": "#eaecf0",
        "accent-3": "#6b7a99",
        "background-alt": "#fafbfc",
        "accent-4": "#4d5e80",
        "surface-alt": "#e2e8f0",
        "background-3": "#f1f5f9",
        "accent-5": "#3361ff",
        "accent-6": "#62748e",
        "accent-7": "#009966",
        "accent-8": "#f54900",
        "accent-9": "#155dfc",
        "accent-10": "#d0fae5",
        "accent-11": "#00bc7d",
        "accent-12": "#2b7fff",
        "accent-13": "#3b82f6",
        "surface-3": "#ffedd4",
        "surface-4": "#dbeafe",
        "text-primary": "#000000"
    },
    "typography": {
        "display": {
            "fontFamily": "Nunito",
            "fontSize": 20,
            "fontWeight": 900,
            "lineHeight": "auto",
            "letterSpacing": "normal"
        },
        "body-bold": {
            "fontFamily": "Nunito",
            "fontSize": 16,
            "fontWeight": 700,
            "lineHeight": "auto",
            "letterSpacing": "normal"
        },
        "body-sm-semibold": {
            "fontFamily": "Nunito",
            "fontSize": 14,
            "fontWeight": 600,
            "lineHeight": "auto",
            "letterSpacing": "normal"
        },
        "body-sm-bold": {
            "fontFamily": "Nunito",
            "fontSize": 14,
            "fontWeight": 700,
            "lineHeight": "auto",
            "letterSpacing": "normal"
        },
        "caption-bold": {
            "fontFamily": "Nunito",
            "fontSize": 12,
            "fontWeight": 700,
            "lineHeight": "auto",
            "letterSpacing": "normal"
        }
    },
    "spacing": {
        "space-2": 2,
        "space-4": 4,
        "space-5": 5,
        "space-6": 6,
        "space-8": 8,
        "space-10": 10,
        "space-12": 12,
        "space-15": 15,
        "space-20": 20,
        "space-24": 24,
        "space-28": 28,
        "space-29": 29,
        "space-30": 30,
        "space-32": 32,
        "space-34": 34,
        "space-39": 39,
        "space-40": 40,
        "space-59": 59,
        "space-100": 100,
        "space-157": 157,
        "space-180": 180
    },
    "radius": {
        "radius-md": 999,
        "radius-sm": 500,
        "radius-sm-2": 20,
        "radius-sm-3": 15,
        "radius-sm-4": 14,
        "radius-sm-5": 12,
        "radius-sm-6": 10,
        "radius-sm-7": 5
    },
    "shadow": {
        "elevation-1": "0px 3px 10px 2px rgba(0, 0, 0, 0.03)",
        "elevation-2": "0px 4px 14px 0px rgba(0, 0, 0, 0.08)",
        "elevation-3": "0px 8px 30px 2px rgba(0, 0, 0, 0.03)"
    },
    "fonts": ["Nunito"]
}
```
