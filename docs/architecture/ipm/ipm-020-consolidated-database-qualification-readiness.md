# IPM-020 — Consolidated Database Qualification Readiness

**Status:** Qualification preparation complete; actual database acceptance
**NOT RUN / BLOCKED** pending owner-controlled disposable authorization.

## 1. Existing governed mechanism

IPM-020 reuses `scripts/testing/run_business_integrity_regression.sh` and its
existing `OH_IPM` path. The runner owns only:

1. a fresh runner-owned temporary root and isolated source workspace;
2. a fresh loopback-only Homebrew MySQL process;
3. unique database/test-user creation;
4. configuration identity validation;
5. live process/socket/datadir attestation;
6. execution of the guarded probe; and
7. shutdown, source-root cleanup, temporary-root cleanup, and installed-service
   preservation checks.

The application probe remains responsible for assertions. No new database
framework, provisioning abstraction, authorization subsystem, or cleanup
mechanism was introduced.

## 2. Consolidated entry point

The new database-capable entry point is:

```text
OH_TEST_ONLY=ipm-consolidated \
bash scripts/testing/run_business_integrity_regression.sh
```

It dispatches:

```text
apps/Manufacturing/modules/InjectionMolding/Tests/
probe_ipm020_consolidated_database_qualification.php
```

The probe invokes `DisposableDbTestEntryPointGuard::authorize('OH_IPM', ...)`
before defining `APP_ROOT` or loading Composer. Missing, contradictory, or
non-disposable evidence exits `2` before application bootstrap or SQL.

## 3. Qualification sequence

The single sequence covers:

### Schema and upgrade compatibility

- Core tables and Platform organization migrations through the existing
  migration ledger;
- Shared Item prerequisite migration;
- Products migrations 001–015 against a pre-016 legacy mold shape;
- legacy Product/mold rows created with NULL ownership;
- real Products Migration 016 installation through the migration ledger;
- replay/idempotency of the Products migration;
- preservation of legacy NULL ownership;
- column, index, FK, and `ON DELETE RESTRICT` evidence;
- InjectionMolding revision migration installation and replay;
- mandatory revision organization, revision FK, lifecycle enum, and restrictive
  identity constraints.

### Mold ownership and transaction behavior

- active membership context resolution through the existing Platform repository
  and `ProductOrganizationScope`;
- cross-organization selection denial;
- authorized mold creation admission derived from membership context;
- persisted organization identity;
- NULL-owned legacy mold denial;
- cross-organization deletion admission denial;
- affected-row validation;
- rollback of a multi-row mold creation transaction;
- restrictive revision FK protection;
- parent canonical mold lock before exact-owner deletion;
- concurrent child deletion waiting on the parent lock and completing only after
  release.

The probe uses the existing admission classes and the exact owner predicates
from the guarded Products transaction contract. It does not toggle
`ProductMoldMutationAdmission::isRuntimeActivationEnabled()` and therefore
does not activate production controller behavior.

### Revision read behavior

- organization-scoped individual lookup;
- missing, cross-organization, NULL-owned, and inconsistent ownership denial;
- explicit field projection;
- deterministic bounded listing;
- page-local `has_more` and `next_offset`;
- all stored lifecycle states;
- restrictive mold deletion with dependent revisions;
- read-service database failure translated to
  `MoldRevisionReadException`.

The final failure-boundary assertion drops only the revision table inside the
fresh disposable database, after all other assertions, and confirms that no
database error is projected as a protected read result. Runner teardown then
removes the entire disposable resource.

## 4. Authorization and environment prerequisites

An owner must explicitly authorize one execution using:

- the `ipm` checkout and current verified commit;
- a fresh temporary source root produced by
  `prepare_isolated_source_root.php`;
- a fresh temporary InnoDB MySQL instance, not the installed/development
  service;
- loopback-only binding and an ephemeral port/socket/datadir;
- a unique database name and test-only user;
- runner-owned credentials and resource teardown;
- no production network, storage mount, or installed database access;
- permission to create/drop the disposable database and test user;
- permission for the probe to apply the Products, Platform, Shared, and
  InjectionMolding migrations and create/delete only fixture rows in that
  database;
- permission for the final probe assertion to drop the disposable revision
  table before full teardown;
- evidence that the installed MySQL service, if present, remains running and
  untouched.

The runner must provide the existing `OH_IPM_*` variables indirectly through
its own provisioned process. The operator must not set them to a repository
path, installed config, production identity, or pre-existing database.

## 5. Owner authorization request

> **Authorize one disposable IPM-020 qualification run on the current `ipm`
> commit `0375f64d7198ce53bbe1305fb4acddb6d428848b`.**
>
> Provision one fresh, runner-owned, loopback-only InnoDB MySQL instance with
> an ephemeral port/socket/datadir, unique database name, and test-only user.
> Permit the existing `run_business_integrity_regression.sh` runner to create
> that database/user, apply the existing Platform, Shared, Products, and
> InjectionMolding migrations, insert/update/delete only namespaced fixture rows,
> exercise the consolidated IPM-013–019 assertions and one concurrent deletion
> child, and drop/tear down only those runner-owned resources. Do not permit
> access to any installed, development, incident, production, or pre-existing
> database; do not permit production network/storage mounts, deployment,
> activation, ownership backfill/transfer, or revision mutation workflow
> activation. Preserve the process/socket/config/source-root attestation and
> complete cleanup evidence.

## 6. Database-free evidence

Before authorization, the following are safe and required:

```sh
php apps/Manufacturing/modules/InjectionMolding/Tests/probe_ipm020_consolidated_qualification_contract.php
php scripts/testing/probe_disposable_db_harness_safety.php
php scripts/testing/probe_disposable_db_execution_authorizer.php
php scripts/testing/probe_disposable_db_test_configuration_guard.php
php scripts/testing/probe_isolated_source_root_runner.php
```

The first probe is the IPM-020 source-contract check. The remaining probes are
existing database-free safeguards. No command above starts MySQL or connects
to a database.

## 7. Remaining blocker

Actual migration qualification, read behavior, transaction behavior, and
concurrency acceptance remain **NOT RUN** until the owner supplies the exact
authorization and independently attested disposable environment. No further
unqualified persistence implementation, revision mutation, lifecycle
transition, release, supersession, archival, deletion, or ownership transfer
work should proceed before that dependency is resolved or separately
authorized.
