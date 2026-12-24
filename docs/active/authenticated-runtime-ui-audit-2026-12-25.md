# Authenticated-Runtime UI Audit — 2026-12-25

Executes the release condition of
`docs/active/owner-hold-authenticated-runtime-verification.md` against the
local ServBay HTTPS environment (authenticated as `admin`, DEMO-seeded DB).
Read-only browser audit in the OpenCode inbuilt browser; no submissions.

## Method

Per page: computed-style contrast sampling of leaf text elements in `<main>`
(WCAG AA: 4.5:1 normal text, 3.0:1 large), horizontal-overflow check at the
inbuilt viewport (713–780px), console-error count, raw i18n-key sweep.
Lighthouse is not bundled in this desktop build, so no Lighthouse scores are
claimed. True 375/320px device emulation and `prefers-color-scheme: dark`
emulation are unavailable in this browser (account theme resolves to light;
OS dark does not override the explicit app theme), so dark-mode and small-
viewport results below are **not** covered by this audit — the earlier
setup-surface audit (light + real OS dark, 375/320px, 0 failures) stands for
that surface only.

## Results (15 pages)

| Page | Contrast sampled | AA failures | Overflow | Console errors | Raw keys |
|---|---|---|---|---|---|
| /admin/admin | 32 | 0 | no | 0 | 0 |
| /u/admin/dashboard | 47 | 0 | no | 0 | 0 |
| production-workboard | 160 | 0 | no | 0 | 0 |
| production-plans | 160 | 0 | no | 0 | 0 |
| coverage | 160 | 0 | no | 0 | 0 |
| daily-orders | 119 | 0 | no | 0 | 0 |
| qc-entries | 150 | 0 | no | 0 | 0 |
| dispatch-entries | 149 | 0 | no | 0 | 0 |
| /ops/approval-inbox | 14 | 0 | no | 0 | 0 |
| /ops/access-control | 20 | 0 | no | 0* | 0* |
| /displays/user/admin | 36 | **21** | no | 0 | 0 |
| /me (→/admin/admin) | 32 | 0 | no | 0 | 0 |
| /apps/studio | 103 | 0 | no | 0 | **34** |
| /apps/sbaio | 28 | 0 | no | 0 | 0 |
| /apps/procurement | 16 | 0 | no | 0 | 0 |

\* `odarehub.local` hostname text matched the raw-key regex (false positive).

## Findings and fixes applied

1. **Floor display muted text failed AA** — `--df-muted: #6c7289` measured
   3.68:1 (panel) / 4.05:1 (bg) at 11–14px across 21 elements. Brightened to
   `#95a0b5` in `apps/Manufacturing/styles/display-floor.css` (owner source)
   and republished via `publish_registered_css.php --apply` (exactly 1 asset
   updated). Re-audit: **0 failures**.
2. **Studio home printed raw lang keys for tool descriptions (34×)** — root
   cause: `StudioToolPresentationService::loadLocale()` read
   `apps/Studio/lang/*.php` (nonexistent) instead of
   `apps/Studio/Resources/lang/*.php`, so every tool description fell back to
   its key. Path fixed. Home view's `$sh` helper also gained a global `t()`
   fallback for fully-qualified keys. One tool
   (`localization_scan_extraction`) had no lang keys at all — added
   name/description to en/ja/ne. Re-audit: **0 raw keys**.

## Not covered / still open

- Dark-mode rendering of authenticated surfaces (theme resolves to light
  for this account; needs a dark-preference session or OS-level pass).
- 375/320px responsive checks (no device emulation in this browser;
  verified only at 713–780px + structural checks: viewport meta, wrapped
  tables, no h-overflow).
- Keyboard/focus-order audit and screen-reader pass (not performed;
  snapshot tree inspection only).
- Production-like disposable-environment qualification remains an Owner
  decision; this audit covers the local ServBay development environment.
