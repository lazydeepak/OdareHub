#!/usr/bin/env python3
"""Generate docs/architecture/code-index.md (deterministic, stdlib only).

Indexes apps/modules, services/controllers (public methods + class
docblock coverage), delegate/compatibility-alias files, routes, owned
tables (migrations/installers/runtime DDL), static cross-App imports,
and test/probe inventory. Excludes vendor/, public/, storage/, and
generated caches. Re-run to regenerate; output is fully sorted.
"""
import pathlib
import re
import sys

ROOT = pathlib.Path(__file__).resolve().parents[2]
OUT = ROOT / "docs" / "architecture" / "code-index.md"

SKIP_PARTS = {"vendor", "public", "storage", "node_modules", ".git"}
CLASS_RE = re.compile(r"^(?:final\s+|abstract\s+)?class\s+(\w+)", re.M)
NAMESPACE_RE = re.compile(r"^namespace\s+([\w\\\\]+);", re.M)
METHOD_RE = re.compile(r"^\s*public(?:\s+static)?\s+(?:function\s+)?(\w+)\s*\(", re.M)
ROUTE_RE = re.compile(r"\$router->(get|post|put|patch|delete)\(\s*'([^']+)'")
TABLE_RE = re.compile(r"CREATE TABLE(?: IF NOT EXISTS)?\s+`?([a-zA-Z0-9_]+)`?", re.I)
EXTENDS_RE = re.compile(r"^(?:final\s+|abstract\s+)?class\s+\w+(?:\s+extends\s+([\\A-Za-z_][\w\\\\]*))?", re.M)
ALL_METHODS_RE = re.compile(r"^\s*(?:public|private|protected)(?:\s+static)?\s+(?:function\s+)?\w+\s*\(", re.M)
ALIAS_RE = re.compile(r"class_alias\(\s*\\?([\w\\\\]+)::class", re.S)
USE_APP_RE = re.compile(r"^use\s+Apps\\([A-Za-z0-9_]+)\\", re.M)


def iter_php(base):
    for p in sorted(base.rglob("*.php")):
        if any(part in SKIP_PARTS for part in p.parts):
            continue
        yield p


def rel(p):
    return str(p.relative_to(ROOT))


def class_info(path):
    text = path.read_text(errors="ignore")
    cm = CLASS_RE.search(text)
    if not cm:
        return None
    ns = NAMESPACE_RE.search(text)
    methods = METHOD_RE.findall(text)
    documented = "/**" in text[: cm.start()]
    parent = None
    em = EXTENDS_RE.search(text)
    if em and em.group(1):
        parent = em.group(1).lstrip("\\")
    return {
        "file": rel(path),
        "fqcn": ((ns.group(1) + "\\") if ns else "") + cm.group(1),
        "methods": methods,
        "documented": documented,
        "parent": parent,
        "declared_methods": len(ALL_METHODS_RE.findall(text)),
    }


def main():
    apps = sorted(d for d in (ROOT / "apps").iterdir() if d.is_dir())
    services, controllers = [], []
    delegates = []  # (file, delegate_class, canonical_parent)
    routes = []  # (method, path, file)
    tables = {}  # name -> set(files)
    tests = {}  # app -> [files]

    for app in apps:
        if app.name == "Generated":
            continue
        for p in iter_php(app):
            s = rel(p)
            if "routes.php" in s or "/Routes/" in s:
                text = p.read_text(errors="ignore")
                for m, rpath in ROUTE_RE.findall(text):
                    routes.append((m.upper(), rpath, s))
            if "/Tests/" in s or "/tests/" in s or p.name.startswith("probe_"):
                tests.setdefault(app.name, []).append(s)
                continue
            if p.name.endswith("Service.php") or p.name.endswith("Service.php"):
                info = class_info(p)
                if info:
                    services.append(info)
                    if info["parent"] and info["declared_methods"] == 0:
                        delegates.append((info["file"], info["fqcn"], info["parent"]))
                else:
                    am = ALIAS_RE.search(p.read_text(errors="ignore"))
                    if am:
                        ns = NAMESPACE_RE.search(p.read_text(errors="ignore"))
                        dname = ((ns.group(1) + "\\") if ns else "") + p.stem
                        delegates.append((s, dname, am.group(1).lstrip("\\")))
            elif p.name.endswith("Controller.php"):
                info = class_info(p)
                if info:
                    controllers.append(info)
                    if info["parent"] and info["declared_methods"] == 0:
                        delegates.append((info["file"], info["fqcn"], info["parent"]))
                else:
                    am = ALIAS_RE.search(p.read_text(errors="ignore"))
                    if am:
                        ns = NAMESPACE_RE.search(p.read_text(errors="ignore"))
                        dname = ((ns.group(1) + "\\") if ns else "") + p.stem
                        delegates.append((s, dname, am.group(1).lstrip("\\")))

    # Tables: CREATE TABLE in migrations, installers, and runtime DDL strings
    # across apps/plugins/platform/shared/app (tests/probes excluded).
    for base_name in ("apps", "plugins", "platform", "shared", "app"):
        base = ROOT / base_name
        if not base.is_dir():
            continue
        for p in sorted(base.rglob("*")):
            if p.is_dir() or any(part in SKIP_PARTS for part in p.parts):
                continue
            if "Generated" in p.parts or "Tests" in p.parts or "tests" in p.parts or p.name.startswith("probe_"):
                continue
            if p.suffix not in (".sql", ".php"):
                continue
            text = p.read_text(errors="ignore")
            for tname in TABLE_RE.findall(text):
                if tname.upper() == "IF":
                    continue
                tables.setdefault(tname, set()).add(rel(p))

    # Cross-App static imports: `use Apps\<Other>\...` file counts per consumer app.
    cross_app = {}  # consumer -> {foreign: set(files)}
    for app in apps:
        if app.name == "Generated":
            continue
        deps = {}
        for p in iter_php(app):
            s = rel(p)
            if "/Tests/" in s or "/tests/" in s or p.name.startswith("probe_"):
                continue
            text = p.read_text(errors="ignore")
            for foreign in set(USE_APP_RE.findall(text)):
                if foreign != app.name:
                    deps.setdefault(foreign, set()).add(s)
        if deps:
            cross_app[app.name] = deps

    # Top-level plugin/platform/shared classes (bounded, non-runtime dirs only)
    for base_name in ("plugins", "platform", "shared"):
        base = ROOT / base_name
        if not base.is_dir():
            continue
        for p in iter_php(base):
            if "/Tests/" in str(p) or "/tests/" in str(p) or p.name.startswith("probe_"):
                continue
            if p.name.endswith("Service.php"):
                info = class_info(p)
                if info:
                    services.append(info)
                    if info["parent"] and info["declared_methods"] == 0:
                        delegates.append((info["file"], info["fqcn"], info["parent"]))
                else:
                    am = ALIAS_RE.search(p.read_text(errors="ignore"))
                    if am:
                        ns = NAMESPACE_RE.search(p.read_text(errors="ignore"))
                        dname = ((ns.group(1) + "\\") if ns else "") + p.stem
                        delegates.append((rel(p), dname, am.group(1).lstrip("\\")))
            elif p.name.endswith("Controller.php"):
                info = class_info(p)
                if info:
                    controllers.append(info)
                    if info["parent"] and info["declared_methods"] == 0:
                        delegates.append((info["file"], info["fqcn"], info["parent"]))
                else:
                    am = ALIAS_RE.search(p.read_text(errors="ignore"))
                    if am:
                        ns = NAMESPACE_RE.search(p.read_text(errors="ignore"))
                        dname = ((ns.group(1) + "\\") if ns else "") + p.stem
                        delegates.append((rel(p), dname, am.group(1).lstrip("\\")))

    services.sort(key=lambda x: x["file"])
    controllers.sort(key=lambda x: x["file"])
    delegates.sort()
    routes.sort()
    pub_methods = sum(len(x["methods"]) for x in services + controllers)
    undoc = [x for x in services + controllers if not x["documented"]]

    lines = []
    lines.append("# Code Index (generated)")
    lines.append("")
    lines.append("Generated by `scripts/architecture/generate_code_index.py` — do not hand-edit.")
    lines.append("Regenerate: `python3 scripts/architecture/generate_code_index.py`")
    lines.append("")
    lines.append("## Summary")
    lines.append("")
    lines.append(f"- Apps indexed: {len([a for a in apps if a.name != 'Generated'])}")
    lines.append(f"- Service classes: {len(services)}")
    lines.append(f"- Controller classes: {len(controllers)}")
    lines.append(f"- Public methods (services+controllers): {pub_methods}")
    lines.append(f"- Classes without class docblock: {len(undoc)}")
    lines.append(f"- Delegate/alias files: {len(delegates)}")
    lines.append(f"- Routes (get/post/put/patch/delete): {len(routes)}")
    lines.append(f"- Tables (migrations/installers/runtime DDL): {len(tables)}")
    lines.append(f"- Test/probe files: {sum(len(v) for v in tests.values())}")
    lines.append("")
    lines.append("## Services")
    lines.append("")
    lines.append("| File | Class | Public methods | Docblock |")
    lines.append("|---|---|---|---|")
    for x in services:
        meth = ", ".join(x["methods"][:12]) + ("…" if len(x["methods"]) > 12 else "")
        lines.append(f"| `{x['file']}` | `{x['fqcn']}` | {len(x['methods'])}: {meth} | {'yes' if x['documented'] else 'no'} |")
    lines.append("")
    lines.append("## Controllers")
    lines.append("")
    lines.append("| File | Class | Public methods | Docblock |")
    lines.append("|---|---|---|---|")
    for x in controllers:
        meth = ", ".join(x["methods"][:12]) + ("…" if len(x["methods"]) > 12 else "")
        lines.append(f"| `{x['file']}` | `{x['fqcn']}` | {len(x['methods'])}: {meth} | {'yes' if x['documented'] else 'no'} |")
    lines.append("")
    lines.append("## Delegates / compatibility aliases")
    lines.append("")
    lines.append("Inherits-only subclasses and `class_alias` files; the canonical owner is the parent class.")
    lines.append("")
    lines.append("| File | Delegate class | Canonical parent |")
    lines.append("|---|---|---|")
    for f, dname, parent in delegates:
        lines.append(f"| `{f}` | `{dname}` | `{parent}` |")
    lines.append("")
    lines.append("## Routes")
    lines.append("")
    lines.append("| Method | Path | File |")
    lines.append("|---|---|---|")
    for m, rpath, f in routes:
        lines.append(f"| {m} | `{rpath}` | `{f}` |")
    lines.append("")
    lines.append("## Tables (migrations/installers/runtime DDL)")
    lines.append("")
    lines.append("| Table | Defined in |")
    lines.append("|---|---|")
    for tname in sorted(tables):
        files = ", ".join(f"`{f}`" for f in sorted(tables[tname])[:4])
        lines.append(f"| `{tname}` | {files} |")
    lines.append("")
    lines.append("## Cross-App imports (static `use Apps\\...` file counts)")
    lines.append("")
    lines.append("| Consumer app | Imported app | Files |")
    lines.append("|---|---|---|")
    for consumer in sorted(cross_app):
        for foreign in sorted(cross_app[consumer]):
            lines.append(f"| {consumer} | {foreign} | {len(cross_app[consumer][foreign])} |")
    lines.append("")
    lines.append("## Tests / Probes")
    lines.append("")
    for app in sorted(tests):
        files = tests[app]
        lines.append(f"- {app} ({len(files)}): " + ", ".join(f"`{f}`" for f in files))
    lines.append("")

    OUT.write_text("\n".join(lines))
    print(f"wrote {OUT} services={len(services)} controllers={len(controllers)} methods={pub_methods} undocumented={len(undoc)} delegates={len(delegates)} routes={len(routes)} tables={len(tables)}")


if __name__ == "__main__":
    sys.exit(main())
