# Shell Design System

> Status: active Shell governance domain (refreshed 2026-12-12, replacing the 2026-09-13 "factually outdated" placeholder note).

Shell-owned design-system governance for style contracts, socket catalog metadata, diagnostics, and style-building services.

## Contents

- `Contracts/` — style socket, primitive, and consumer contracts, plus the Shell overlay contract set (`shell-overlay-contract.md`, framework, runtime, ownership, and inventory docs). The overlay roadmap is historical: the overlay implementation is complete.
- `Resources/socket-catalog/` — canonical socket catalogs (21 JSON files). Consumed by Customization Studio tooling (`VisualCustomizerMetadataService`, `TokenImpactDiscoveryService`, `StyleValidationService`, `CssPathResolver`).
- `Services/` — `StyleSocketCatalog`, `StyleAttributeBuilder`, `StyleVariableBuilder`, and the retained `ResolvedStyleConsumer`.
- `Diagnostics/`, `Views/` — placeholders. This tree registers no routes and renders no views.

## Ownership

- Shell owns design-system governance: style sockets, contracts, and metadata.
- Shell does not own style decisions.
- Platform/System owns approved active/default style registry truth.
- Customization Studio edits drafts/previews only.
- Apps/modules own scoped CSS and consume shared sockets.
- Organization owns brand identity.
- `public/assets` is generated delivery output only.
