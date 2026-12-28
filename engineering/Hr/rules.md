# HR — Rules

- Consumers (Manufacturing, SBAIO, Hospitality, Shell) access workforce
  records only through HR-owned services; no direct cross-App table
  queries outside `apps/Hr`.
- Consumers must tolerate `unavailable` evidence when HR tables are
  absent; never fabricate staff, identity, or assignment records.
- Staff identity on submissions is explicit (selected active staff
  row); no login-user inference.
- Physical table names stay `sbaio_*` until a recorded rename decision;
  schema changes are additive and disposable-qualified first.
- SBAIO module installers and the HR migration both create the same
  tables with `IF NOT EXISTS`; either owner may run first.
