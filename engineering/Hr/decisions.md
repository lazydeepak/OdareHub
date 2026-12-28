# HR — Decisions

## 2026-12-28 — HR ownership transferred from SBAIO to the independent HR App (Pass 226)

Owner direction: Manufacturing, SBAIO and Hospitality must operate
independently; shared HR capability therefore lives in its own App
(`apps/Hr`), not inside SBAIO. Existing SBAIO classes remain as
inheritance shims so historical references keep working. Table
renaming and SBAIO module-UI migration are staged later slices;
persistent schema execution beyond identified targets remains
separately authorized.
