# OH-SHELL-REPORT-BUILDER-CSV-HONESTY-01

## Objective

Make the Report Builder's CSV behavior honest and predictable.

## Agreement (recorded before code changes)

Planner-Worker agreement (Relay 6ed4e70d, 2027-01-01): Planner bound the scope below and confirmed agreement for one new bounded job subject to recording the job and agreement in the canonical register before code changes. Repeated Sections chrome and mobile filter placement remain separate work and are not part of this job.

Confirmed defect (Pass 512 live fetch + source): in Sections mode the "CSV / Save" action returns a source-list attachment (`report_key,title,view_url` rows for selected sources) instead of report data (`apps/Shell/routes.php` CSV branch listing fallback), while Merged mode returns real merged rows.

## Scope (in)

- In Sections mode, do not show a CSV data-download action.
- A direct Sections-mode `format=csv` request must not return a source-list attachment. Return a clear, localized response indicating CSV export is available only in Merged mode.
- In Merged mode, CSV must represent the merged report data. If the result has no rows but has a known column schema, return a header-only CSV. If no exportable schema exists, return a clear localized no-data response without a source-list attachment.
- Focused regression assertions for Sections UI behavior, direct Sections-mode requests, populated Merged CSV, and the empty Merged case.
- Keep existing merged data, filters, authorization, and CSV-safety behavior unchanged.

## Exclusions

No provider expansion, repeated-chrome or wrapper changes, mobile filter relocation, preset changes, Designer/E1 work, database or migration work, grants, deployment, or unrelated report changes.

## Acceptance evidence

For each case report the exact request or probe, expected behavior, actual status/headers/body or rendered control, and PASS/FAIL:
- Sections mode (desktop + 375px): no CSV data-download action presented.
- Direct Sections-mode `format=csv` request: never returns a source-list attachment; localized Merged-mode-only response.
- Merged mode populated CSV: exports merged columns and rows (baseline columns/rows preserved).
- Merged mode empty with schema: header-only CSV attachment with the known column schema.
- Merged mode with no exportable schema: localized no-data response, no source-list attachment.
- Relevant builder probe and existing Shell reporting gates pass; Worker and Planner inspect Sections and Merged modes at desktop and 375px before technical acceptance.

## Evidence

Worker evidence (implementation commit `a2955d1c` record → this commit; served demo `odarehub.local.com`, account username `admin`). Per case — request/probe, expected, actual, verdict:

| Case | Expected | Actual | Verdict |
|---|---|---|---|
| Sections UI, desktop | No CSV data-download action | Main actions = Print / Save PDF, PDF / Save only; no CSV link | PASS |
| Sections UI, 375px (iframe emulation, innerWidth 371) | No CSV action; no page sideways scroll | Actions = Print / Save PDF, PDF / Save; `scrollWidth ≤ clientWidth` | PASS |
| Direct Sections `format=csv` (production-plans source) | No source-list attachment; localized Merged-only response | 302 → builder `csv_requires_merged=1` HTML notice "CSV export is available in Merged table mode only."; `Content-Disposition: null`; listing header absent | PASS |
| Merged populated CSV (machines) | Attachment with merged columns + rows, unchanged | 200 `text/csv`, attachment `reports-*.csv`, header `Source,Machine,Section,Status,"Today Jobs","Open Jobs"` + data rows (baseline-identical) | PASS |
| Merged empty with schema (production-plans, 0 rows on demo) | Header-only CSV attachment with known schema | 200 `text/csv` attachment; single header line `Source,Date,Part,Machine,"Planned Qty",Status` | PASS |
| Merged no exportable schema (procurement-only selection) | Localized no-data response; no source-list attachment | 302 → builder `csv_no_data=1` HTML notice "No merged report data to export for the current selection."; disposition null; listing header absent | PASS |
| Merged UI link, desktop | CSV action present in Merged mode | Actions include "CSV / Save" in merged mode | PASS |

Probes/gates: builder probe 157/157 PASS exit 0 (incl. 6 new Pass 514 assertions: redirect/no-data handling, listing-fallback removal, Merged-only gating, en/ja/ne strings); hub probe 15/15; route-drift 69/69; shell-CSS-ownership + operator-confinement gates PASS; PHPStan `[OK]` exit 0; php -l clean (routes, view, 3 lang files); progress check ok. Existing merged data/filters/authorization and CSV-safety (`$csvSafe`) unchanged — diff limited to CSV branch gating/schema handling, view link gating + two notices, lang keys, probe assertions.

Joint inspection at implementation submission: Worker rendered/fetch verification recorded above; Planner independent review of this evidence and rendered Sections/Merged inspection at desktop + 375px was still required at that point and the job remained claimed (technical state pending). That review and inspection were later completed and the job technically accepted in Pass 514 — see the Planner technical acceptance section below.

Separate unresolved items preserved, untouched: repeated full chrome inside Sections previews (decision-gated); mobile filter placement after previews.

## Planner technical acceptance (Pass 514, 2027-01-01)

Planner verdict recorded by Worker in canonical register: **technically_accepted** (limited to the agreed CSV-honesty scope), Relay 7efdc7db.

Planner review evidence:
- Reviewed commit b7b5c484 source diff against agreed behavior: Sections hides CSV action; direct Sections CSV redirects to localized Merged-only notice without attachment or source-list fallback; Merged CSV exports merged columns/rows, header-only when schema exists without rows, localized no-data notice when no exportable schema.
- Independently inspected served Report Builder at desktop and 375px: Sections showed no CSV link at either size; Merged showed CSV link at both sizes; no horizontal overflow at either viewport.
- Reviewed Worker-reported evidence for direct Sections requests, populated/empty Merged exports, probes and gates; Planner did not rerun those commands.

Explicitly outside this verdict: repeated full chrome inside Sections previews and mobile filter placement remain separate unresolved items. Owner acceptance not requested for this routine in-scope fix; technical acceptance does not imply it.
