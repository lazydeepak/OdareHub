# IPM-020 — Consolidated Database Qualification Readiness

**Status:** Disposable qualification **PASS** on the owner-authorized isolated
environment; runtime activation remains disabled.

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
- the existing Core `users` table prerequisite required by revision foreign
  keys, created in the disposable database using the unchanged first-boot
  definition without booting unrelated plugins;
- Shared Item prerequisite migration;
- Products migrations 001–006 and 008–015 against a pre-016 legacy mold
  shape; Migration 007 is explicitly recorded as historical index/column SQL
  outside the AppMigrationService additive replay because Migration 006 already
  supplies both columns and the authority rejects standalone `CREATE INDEX`;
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
> preparation commit `42885df98b36ca33ee8859ee729088e0d57fed24`.**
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

Actual IPM-020 database qualification is complete for the covered contracts.
Revision mutation workflows, lifecycle transition policy, release,
supersession, archival, deletion, and ownership transfer remain outside this
qualification and require separate owner decisions.

## 8. Actual qualification evidence — 2026-11-29

The owner-authorized command was:

```sh
OH_TEST_ONLY=ipm-consolidated \
bash scripts/testing/run_business_integrity_regression.sh
```

The runner independently verified the fresh source root, temporary InnoDB
process, loopback binding, ephemeral socket/port/datadir, unique database and
test user, configuration identity, and process/socket/datadir identity before
creating the disposable database or running migrations. It reported:

```text
configuration-guard=PASS
authorizer=PASS checks=24
IPM-020 consolidated probe: passed=38 failed=0
SUITE PASS ipm-consolidated cleanup=true installed_service_preserved=true
REGRESSION RESULTS suites=4 failed=0
```

The first attempt stopped before fixture mutation because qualification
staging exposed the existing additive-authority rejection of standalone
`CREATE INDEX` statements in historical Migration 007. The migration remains
unchanged to preserve migration-byte and installed-evidence integrity. The
qualification stages the effective pre-016 schema through migrations 001–006
and 008–015, while the actual PluginManager lifecycle remains a separate
ordinary-install acceptance requirement. The successful rerun then found and
corrected the Products-owned prepared-statement affected-row check: controller mutation paths now use
`SELECT ROW_COUNT()` through the existing DB read boundary rather than the
unreliable connection-level `affected_rows` value.

The successful run verified:

- Products Migration 016 install, replay idempotency, nullable legacy
  ownership, index, foreign-key, and restrictive-delete evidence;
- revision migration install/replay, mandatory ownership, all restrictive
  foreign keys, and lifecycle schema;
- active membership context, authorized mold ownership, cross-organization and
  NULL-owned denial;
- creation rollback, exact affected-row behavior, canonical row locking, and
  independent concurrent deletion;
- scoped revision lookup/listing, inconsistent ownership denial, deterministic
  pagination, stored lifecycle-state preservation, restrictive deletion, and
  generic read failure handling.

The runner shut down the temporary MySQL process, removed the temporary socket,
source root, datadir, credentials, database, and test user, and reported the
installed service preserved. No installed, development, incident, or
production database was accessed.
