# Spec review (fallback mode, one pass)

Self-critique through three lenses, one after another.

## Scope

- Kept Impex's integration out: only its dev constraint moves; whether to `require` it is left to the user (open question in the report).
- Confirmed Keen's `keen:import-roster` needs nothing from Roster (unchanged in Keen 3, reads the old table only) and recorded it as out of scope.
- Folded the local `roster/testbench-environment` standard update into the job (criterion 11): the provider order it pins changes.

## Risk

- Added the "Keen in every test" risk and the mitigation (base `TestCase` sets `roster.audit.enabled` false; fix tests, never guard Keen in `src/`).
- Added the OpenAPI drift (Keen's history 404 message) to criterion 12 and the risks.
- Listed the public API changes Guardian could see; checked Guardian names none of them.

## Testability

- Criterion 4: made the 200 case precise (holder of `roster.audit.view` with no `keen.entries.view` and no app-defined `viewAuditLog`), so it proves the rule registered with Keen.
- Criterion 9: named the exact removed classes and scoped the arch check to `src/` and `config/`, exempting docs that describe the move.
- Criteria 2 and 11 are structural; 2 is covered by criteria 4, 8 and 9's arch check, 11 by the suite booting at all.

No architectural findings beyond the open question.

## Recheck after D-001 to D-003 (2026-12-09)

- D-001 landed: criterion 1 revised (Impex in `require`), criteria 15-18 added in the Addendum, Design "Transfers switch", tasks group 2; group 3 (docs) covers criterion 18.
- D-002 and D-003 recorded; they confirm the spec's existing design (criteria 2, 4, 11).
