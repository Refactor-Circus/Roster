---
description: "Roster's optional surfaces and their flags: roster.routes.enabled (the JSON API, and the public invitation lookup with its own lookup_middleware), roster.mcp.web.enabled, roster.mcp.local.enabled; API and web MCP on by default behind auth:api, local MCP on only under APP_ENV=local"
tags: [roster, config, surfaces, http, mcp]
kind: convention
---

# Optional Surfaces

Complements [[service-providers]] (optional surfaces behind a config flag, read through Keystone's `Package::flag()` with a hard default) with Roster's own surfaces and where their wiring comes from.

## Roster's surfaces

| Surface | Flag (default) | Wiring from |
|---|---|---|
| JSON API | `roster.routes.enabled` (`true`) | `roster.routes.prefix`, `roster.routes.middleware` |
| Public invitation lookup | `roster.routes.enabled` (`true`) | `roster.routes.prefix`, `roster.invitations.lookup_middleware` (never `roster.routes.middleware`) |
| MCP web transport | `roster.mcp.web.enabled` (`true`) | `roster.mcp.web.route`, `roster.mcp.web.middleware` |
| MCP local transport | `roster.mcp.local.enabled` (`APP_ENV === 'local'`) | `roster.mcp.local.handle` |

- The JSON API and web MCP are on by default (user decision 2026-12-07, suite-wide), behind Passport's `auth:api`; hosts turn them off with `ROSTER_ROUTES_ENABLED` / `ROSTER_MCP_WEB_ENABLED`. The local stdio server is on only under `APP_ENV=local`. The flags follow Keystone's shared config pattern (`ConfigShape::assertFollowsSuitePattern()`).
- The public invitation lookup is part of the API: it is registered only while `roster.routes.enabled` is `true`, but with its own middleware, because its caller is not signed in yet. Its default middleware keeps the `throttle:roster-invitation-lookup` limiter; never move it into `roster.routes.middleware`.
- The signed web routes (the invitation page behind `roster.invitations.middleware`, impersonation, the signed transfer-file link) are not optional surfaces: they follow the links Roster emails or returns.
- Roster has no screens to switch on; a frontend is the host's choice and calls the JSON API.
- A new optional surface is a `roster.<surface>.enabled` flag with the same shape, cast to bool with a hard default.
