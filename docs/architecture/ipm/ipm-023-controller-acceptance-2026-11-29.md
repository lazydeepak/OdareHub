# IPM-023 Controller-Level Mold Mutation Acceptance

**Date:** 2026-11-29  
**Status:** PASS for disposable authenticated controller acceptance; runtime
activation remains disabled.

## Scope

The guarded acceptance entry point
`apps/Manufacturing/modules/InjectionMolding/Tests/probe_ipm023_controller_acceptance.php`
dispatches the real Products route closures in child PHP requests. Each child
uses the real `Auth` session, login state, CSRF token validation, app-access
admission, organization membership resolver, route dispatch, and Products
controller methods.

The entry point is authorized through the existing `OH_IPM` disposable
configuration/process/datadir attestation. It stages no installed or
repository database. The only activation used for this proof is an exact,
runner-owned source overlay in the staged source root; the original
`ProductMoldMutationAdmission` bytes are restored in shutdown cleanup.

## Acceptance Evidence

- Canonical create: authenticated organization-owned mold created.
- `/products` compatibility create: equivalent successful mutation.
- Canonical delete: exact owned mold deleted.
- `/products` compatibility delete: equivalent successful mutation.
- Unauthenticated create/delete: denied with unchanged state.
- Missing Manufacturing assignment: denied before mutation.
- Invalid CSRF: rejected with HTTP 419 and unchanged state.
- Missing organization selection: denied before insert.
- Missing/revoked membership: denied before insert/delete.
- Spoofed ownership input: ignored/denied; no ownership is inferred.
- Cross-organization delete: denied and transaction rollback preserves state.
- NULL-owned legacy mold: denied and preserved.
- Product/mold identity mismatch: denied and preserved.
- Assigned Production lead: successful create through the authenticated route.

Disposable result: **20/20 assertions**, runner suite PASS, cleanup PASS, and
installed-service preservation confirmed.

## Regression and Safety Validation

- IPM-020 consolidated disposable qualification: PASS; runner suites 4/4.
- IPM-017 mold transaction-safety probe: **17/17**.
- IPM-020 qualification contract probe: **23/23**.
- Architecture gates: PASS; deletion family **28/28**.
- Deployment readiness: PASS in read-only verify mode.
- PHP lint, shell syntax, and `git diff --check`: PASS.
- Core lock: PASS.

## Boundaries

This evidence does not authorize committed runtime activation, migration
replay, Part 360 visibility changes, NULL-owned legacy disposition, or ordinary
PluginManager lifecycle acceptance. No production, installed, development, or
incident database was accessed.
