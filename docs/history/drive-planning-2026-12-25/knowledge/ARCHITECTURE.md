<!-- Archived Drive copy (dev export 2026-12-25), frozen evidence; repo register docs/progress.yaml governs current state. -->

# OdareHub — Architecture Reference for Agents
Version 0.1 | 2026-12-03 | DRAFT navigation aid. Repository architecture and applicable approved contracts remain authoritative; this is not a replacement architecture.

## Canonical hierarchy
Core Engine → Shell + Platform → Apps → Modules. Plugins and Packages are extension and lifecycle mechanisms, respectively. Studio and System Tools have separate governed purposes. Core is locked; changes are exceptional and require explicit approval.

| Owner | Responsibility | Boundary |
|---|---|---|
| Core | Low-level runtime primitives and platform law | No Shell chrome, Platform governance, Studio authoring or business logic |
| Shell | Generic runtime chrome and composition | No app-specific workflow/data authority |
| Platform | Shared governance and infrastructure | No unrelated domain semantics |
| Studio | Governed authoring, drafts, previews, approvals and handover | Runtime does not consume Studio drafts as truth |
| Business App | Domain and cross-module orchestration | No competing Core, ACL or Shell truth |
| Module | Focused capability, data/schema ownership, views, actions and reports as applicable | Belongs to one App; no unrelated top-level navigation |
| Plugin | Extension/provider/integration | Not a business-domain container |
| Package | Install/export/import/release lifecycle | Not feature ownership |
| System Tools | Governed maintenance and diagnostics | No governance bypass |

## Experience and authority
App/Module-owned capability catalog → ACL authorization filter → Workspace Profile role-experience shaping → User-specific Experience Override → Runtime renderer. ACL authorizes; Profile shapes experience, never grants denied authority. Shell composes declared owner contributions; UI hiding is not backend security. Verify actual record scope as well as route/module authority. Operator surfaces remain confined to `/u/{username}/*`, display surfaces read-only/actionless, admin/app surfaces follow canonical route contracts; legacy `/me` compatibility must follow approved routing rules. Do not infer new routes or replace wrappers from examples.

## Lifecycle and verification
Module capabilities are declared and verified against actual implementation and appropriate maturity; runtime contributions respect installed/active/inactive/uninstalled lifecycle. Missing capabilities may block activation under the existing contract. No activation or deployment is authorized by this reference. For architecture-related runtime edits consult current gate contracts and run the applicable read-only architecture gates as authorized. Passing gates do not establish business behavior, live safety or production readiness.

## Sources and conflict handling
- [Architecture](https://github.com/lazydeepak/OdareHub/blob/main/ARCHITECTURE.md)
- [Charter](https://github.com/lazydeepak/OdareHub/blob/main/docs/architecture/ODAREHUB-OS-ARCHITECTURE-CHARTER-V1.md)
- [Core lock](https://github.com/lazydeepak/OdareHub/blob/main/docs/architecture/CORE-LOCK-POLICY.md)
- [App contract](https://github.com/lazydeepak/OdareHub/blob/main/docs/architecture/APP-CONTRACT.md), [Module contract](https://github.com/lazydeepak/OdareHub/blob/main/docs/architecture/MODULE-CONTRACT.md), [Ownership contract](https://github.com/lazydeepak/OdareHub/blob/main/docs/architecture/business-app-module-ownership-contract.md)
- [Routing standard](https://github.com/lazydeepak/OdareHub/blob/main/docs/architecture/ROUTING-STANDARD.md), [Security policy](https://github.com/lazydeepak/OdareHub/blob/main/docs/architecture/SECURITY-POLICY.md)
- [Current router](https://github.com/lazydeepak/OdareHub/blob/main/docs/CURRENT.md), [Gate guidance](https://github.com/lazydeepak/OdareHub/blob/main/scripts/architecture/README.md), [Testing safeguards](https://github.com/lazydeepak/OdareHub/blob/main/scripts/testing/README.md)

ARCHITECTURE.md describes broad platform capabilities; the charter gives narrower owner boundaries for Core primitives and separate Shell/Platform ownership. Inspect specific current contracts before applying a summary. Historical terminology and architecture-first versus later product priorities need reconciliation, not arbitrary policy replacement. Existing approved exceptions and domain-specific gates must be established from current evidence.
