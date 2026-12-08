---
name: aidlc-gate-review
description: >-
  Use this skill when the user wants to review, approve, or request changes at an
  AI-DLC Human Approval Gate (Gate 1 Inception, Gate 2A Bolt Design, Gate 2B Bolt
  Acceptance, or Gate 3 Pilot Release). Updates aidlc-state.md and audit.md.
---

# AI-DLC Human Approval Gate Review (`/aidlc-gate-review`)

Enforce AI-DLC human governance by presenting gate criteria clearly and recording the founder's decision in the persistent audit trail.

## Steps

1. **Identify Current Gate**:
   - Read `aidlc-docs/aidlc-state.md` and the latest entry in `aidlc-docs/audit.md`.
2. **Present Gate Checklist**:
   - **Gate 1 (Inception Sign-Off)**: Verify SRS, Domain Model, MySQL ERD, and Units of Work are complete and all ambiguities resolved.
   - **Gate 2A (Bolt Design Sign-Off)**: Verify `uow-<n>-design.md` covers schema, financial invariants, Policies, UI scope, and test plan.
   - **Gate 2B (Bolt Acceptance Sign-Off)**: Verify `uow-<n>-verify.md` shows all Pest/PHPUnit & E2E tests passing with zero financial-integrity defects.
   - **Gate 3 (Pilot Release Sign-Off)**: Verify security audit, MySQL backup/restore drill, and pilot checklist pass.
3. **Ask Founder Decision**:
   - Ask the user whether they **Approve** the gate, **Approve with notes**, or **Request changes** (using `ask_question` or direct prompt).
4. **Persist Decision**:
   - Append a dated entry to `aidlc-docs/audit.md` with Gate ID, Decision (`APPROVED` or `CHANGES_REQUESTED`), Reviewer (`Naimur Rahman`), and notes.
   - Update `aidlc-docs/aidlc-state.md` to advance to the next stage/Bolt (or remain on the current gate if changes were requested).
