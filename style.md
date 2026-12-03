# style.md — Cartographic Instrument Design Tokens (Depok Transit GIS)

## 1. Visual Archetype & Responsive Layout
- **Archetype:** Swiss-grid urban transit planning instrument (inspired by TransitCenter, Felt, and Mapbox Studio).
- **Desktop Layout (`>= 768px`):** Full-viewport `100vh` interactive map (`z-0`), collapsible left analytical drawer (`380px` width, `z-20`), compact floating top-right basemap/simulator pills (`z-20`), bottom-right legend (`z-20`).
- **Mobile Layout (`< 768px`):** Collapsible bottom drawer (`max-h-[55vh]`) with drag/toggle handle so map remains visible.

## 2. Exact Design Tokens
- **Fonts (Google Fonts CDN in `<head>`):**
  - UI & Headings: `'Plus Jakarta Sans', system-ui, sans-serif` (500, 600, 700)
  - Numbers, Coordinates, BPS Codes, Radii, %: `'JetBrains Mono', monospace` with `tabular-nums`
- **Surface & Borders (Light Cartographic Mode — Default):**
  - Drawer Surface: `#FFFFFF` | Secondary Surface: `#F4F4F5`
  - Hairline Border: `1px solid #E4E4E7` (NO drop-shadow blobs)
  - Primary Text: `#18181B` | Muted Text: `#52525B`
- **Surface & Borders (Dark Tactical Mode — Toggleable):**
  - Drawer Surface: `#111113` | Secondary Surface: `#18181B`
  - Hairline Border: `1px solid #27272A`
  - Primary Text: `#F4F4F5` | Muted Text: `#A1A1AA`
- **Corner Radius:** `4px` (`rounded`) or `6px` (`rounded-md`) for panels/buttons; `9999px` (`rounded-full`) for filter chips.
- **Semantic Transit Mode Palette:**
  - `KRL`: `#DC2626` | `LRT`: `#2563EB` | `BISKITA`: `#059669` | `TRANSJAKARTA`: `#D97706`
- **Choropleth Scale (Composite difficulty score, 0–100):**
  - 0–25: `#22C55E` | 26–45: `#84CC16` | 46–62: `#FACC15` | 63–78: `#F97316` | 79–100: `#DC2626`
  - Polygon `fillOpacity`: `0.38` on Peta Jalan, `0.32` on Peta Satelit (SVG renderer); stroke weight `1px`.

## 3. Banned Patterns (Zero Tolerance)
- NO purple/indigo/violet gradients (`from-indigo-*`, `from-purple-*`, `bg-gradient-to-r`).
- NO neon glow shadows, NO `backdrop-blur-md` glassmorphism blur over map tiles.
- NO marketing hero sections, NO SaaS feature grids, NO emoji characters anywhere in UI labels/buttons/legends.

## 4. Mandatory Self-Review Loop
Before completing the PR, audit all generated Blade, CSS, and JS files (1–10 scale) across:
1. Typography & `tabular-nums` alignment
2. Responsive `380px` desktop / mobile drawer density
3. Strict `style.md` hex colors, basemap opacity, & zero banned patterns
4. Turf.js v7 signature accuracy & memoized performance
Fix any item scoring below `8` before finalizing.
