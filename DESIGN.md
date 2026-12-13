# DESIGN.md | GembokX Visual & Copy Direction

## 1. Product Identity
- **Product:** GembokX (Self-Hosted Zero-Knowledge Password Manager)
- **Character:** Utilitarian security tool — crisp, high-contrast, calm, no decorative hype.
- **Dials:** `ENERGY 2` | `RHYTHM 2` | `MOTION 1`

## 2. Color Palette (Max 3 Core + 1 Primary Accent)
- **Neutral Base (Light):** `#f3f4f6` (`gray-100`) canvas, `#ffffff` (`white`) surface, `#e5e7eb` (`gray-200`) borders, `#111827` (`gray-900`) text.
- **Neutral Base (Dark):** `#030712` (`gray-950`) canvas, `#111827` (`gray-900`) surface, `#1f2937` (`gray-800`) borders, `#f9fafb` (`gray-50`) text.
- **Primary Accent:** Cobalt Blue `#2563eb` (`blue-600` / `blue-500`) — reserved for primary actions, active navigation states, and focus rings.
- **Semantic Status Only:**
  - `emerald` (`#10b981`): verified, active, strong password, 2FA enabled.
  - `amber` (`#f59e0b`): warning, favorites, medium strength, reset action.
  - `rose` (`#ef4444`): destructive actions, weak/breached password, errors.
- **Forbidden:** Blue-to-purple or blue-to-indigo gradients, neon glows, and decorative purple/indigo accents.

## 3. Typography (`R-06` Rationale)
- **UI Sans (`Inter`):** Chosen for compact, legible labels and dense credential lists across desktop and mobile.
- **Monospace (`JetBrains Mono`):** Chosen specifically to disambiguate lookalike characters (`0`/`O`, `1`/`l`/`I`) in passwords, TOTP codes, KDF salts, and recovery keys.

## 4. Elevation & Blur (`R-10`, `R-12`)
- **Glassmorphism Cap:** `backdrop-blur-xs` is used **only** on the sticky top header (`views/layouts/main.php`) so scrolled vault rows remain subtly separated beneath it.
- **Modals & Bottom Nav:** Use solid surfaces (`bg-white dark:bg-gray-900`) over a plain `bg-black/60` or `bg-black/70` scrim (no `backdrop-blur`).

## 5. Copywriting Rules (`R-02`, `R-36`)
- Never use em dashes (`—`) in UI titles, labels, or prose; use `|`, `:`, or `-`.
- Never use unverified claims or buzzwords (`Enterprise-Grade`, `ultra-cepat`, `berstandar perbankan`, `astronomis`).
