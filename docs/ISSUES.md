# Augment Humankind improvement programme: ISSUES.md

Tracker of record for the Augment Humankind improvement programme.

- **Repo:** `cfornesa/augment-humankind`
- **Live site:** https://augmenthumankind.com

## Rule set

1. One branch per slice.
2. Never delete until checks pass.
3. Never close a slice until its issues are closed.
4. Every implementation prompt updates this file in the same commit.
5. Merges carry the close-out that flips status lines to Closed.

Issues come before implementation. A full entry has five parts (deliverables;
functionalities; data structures and algorithms; testing; criteria and pass
test), a Ramifications line and a status line.

## Slice map (dependency order)

| Slice | Title | Scope |
|---|---|---|
| 0 | Programme stand-up | Tracker, rulings record and backlog pointer. Documents only. |
| Cleanup | Audit cleanup | The 18 approved audit items. |
| 1 | Verification and counts | Verify live behavior and reconcile disagreeing counts. |
| 2 | Auth and identity | Sign-in providers, connection status and the two identity systems. |
| 3 | Feeds and content | Atom feed content, Feed Sources and the public Feeds page. |
| 4 | Media library | One canonical media count and the Art Media taxonomy. |
| 5 | Pieces and immersive | Piece totals, screenshot feedback and immersive surfaces. |
| 6 | Design, glossary, and public copy | One glossary, matching labels, redirects and footer naming. |
| 7 | Platform | Profile and workspace. Groups home moves to a later unnumbered slice. |

Later slices are planned in their own passes.

## Slice 0: Programme stand-up

### S0-01: ISSUES.md and the slice map

- **Deliverables:** `docs/ISSUES.md` with the header, rule set, slice map and entries.
- **Functionalities:** One place to read what the programme holds and where each item stands.
- **Data structures and algorithms:** A Markdown list in slice dependency order. No algorithm.
- **Testing:** Count the Slice 0 entries, Cleanup entries and status lines with grep.
- **Criteria / pass test:** Slice 0 holds 4 entries and Cleanup holds exactly 18.
- **Ramifications:** Every later implementation prompt must update this file in the same commit.

Status: Closed

### S0-02: Rulings record

- **Deliverables:** A dated section in `DECISIONS.md` titled "Improvement programme rulings".
- **Functionalities:** Records rulings C1 to C13, the approved gaps, the cleanup approval, the email record and the tag correction.
- **Data structures and algorithms:** A dated Markdown section placed newest first, following the file. No algorithm.
- **Testing:** Read the section against the source rulings.
- **Criteria / pass test:** Every ruling from C1 to C13 is present, and all 12 gaps are listed with gap 9 marked WITHDRAWN.
- **Ramifications:** Later slices cite these rulings by number.

Status: Closed

### S0-03: GitHub milestones and issues

- **Deliverables:** GitHub milestones and issues for Slice 0 and Cleanup, built from these entries.
- **Functionalities:** Gives each entry a GitHub record alongside this file (ruling C2).
- **Data structures and algorithms:** One milestone per slice, one issue per entry. No algorithm.
- **Testing:** Compare the issue list with the entries in this file.
- **Criteria / pass test:** Every Slice 0 and Cleanup entry has a matching issue in the right milestone, with matching open or closed state.
- **Ramifications:** Muse creates these after this branch merges. The runner does not create them.

Status: Closed

### S0-04: BACKLOG.md pointer

- **Deliverables:** A short dated note at the end of `BACKLOG.md`.
- **Functionalities:** Points readers of the backlog to this file and records that the refactor-only rule is lifted per slice (ruling C7).
- **Data structures and algorithms:** A Markdown note. No algorithm.
- **Testing:** Diff `BACKLOG.md` and confirm the change is additions at the end only.
- **Criteria / pass test:** The note names `docs/ISSUES.md` and nothing else in `BACKLOG.md` changes.
- **Ramifications:** The standing constraint still applies until a slice record names its lift.

Status: Closed

## Cleanup

Eighteen audit items, in the audit's dependency order.

### C-01: Live-vs-repo checksum manifest

Compare the deployed files with the repository through a checksum manifest.

Progress: a top-level size-level pass ran Dec 23, 2026 and parity held (one host-only file, the deploy state JSON). The byte-exact SHA-256 remainder sits in Slice 1.

Status: Open

### C-02: Confirm the FTP deploy mechanism from Actions run history

Read the GitHub Actions run history and confirm how files reach the host.

Progress: run #126 (the FTPS merge) succeeded Dec 23, 2026. The two Dec 23 merge-push runs are still unread.

Status: Open

### C-03: FTPS switch

Move the deploy from FTP to FTPS.

Evidence: main `aa279c7a`, Actions run success, home and login 200.

Status: Closed

### C-04: Branch protection on main

Protect `main` against unreviewed or destructive changes.

Status: Open

### C-05: Single named deploy route in repo docs

Name one deploy route in the repository docs. It is defined before any fix slice merges (ruling C10).

Status: Open

### C-06: Delete the stale merged acceptance branch

Delete the merged acceptance branch once ancestor checks pass.

Evidence: deleted Dec 23, 2026 after ancestor checks passed; remote heads show main alone.

Note: the `chore/deploy-ftps` branch was also deleted in the same run, after the same checks.

Status: Closed

### C-07: contact@ credential rotation and Hostinger account status

Rotate the contact@ mailbox credential and confirm the Hostinger account status, following the Aug 18, 2026 sending suspension recorded in `DECISIONS.md`.

Status: Open

### C-08: DNS hardening

Run a DMARC reporting soak and then enforce. Move SPF to hard fail after the senders are enumerated. Repair the empty DKIM `hostingermail-b` record.

Status: Open

### C-09: Composer audit and gitleaks history scan

Audit Composer dependencies for known vulnerabilities and scan the git history for committed secrets.

Progress: the gitleaks half is done (scan passed Dec 23, 2026; two `aframe.min.js` false positives). Composer audit is not run.

Status: Open

### C-10: PHP floor raise after the host version read

Read the PHP version on the host, then raise the minimum version the project declares.

Status: Open

### C-11: CSRF sweep of admin POST handlers

Check every admin POST handler for CSRF protection and add it where it is missing.

Status: Open

### C-12: CI gate for the existing tests

Run the existing tests in CI and block a failing change.

Status: Open

### C-13: SSRF guarded-fetch helper

Add a fetch helper that refuses private addresses, and route server-side requests for supplied URLs through it.

Status: Open

### C-14: Magic-link host fix

Stop building the magic sign-in link from the request's Host header (`public/app/helpers/magic-link.php`).

Status: Open

### C-15: Legacy encryption retirement

Retire the legacy encryption path once no stored value depends on it.

Status: Open

### C-16: Root junk removal

Remove `.DS_Store` files and add them to `.gitignore`. Relocate `Friendly Guide.png` from the repo root behind a checksum check. Each removal runs behind its own check.

Status: Open

### C-17: SMTP validator collapse

Collapse the duplicated SMTP configuration validation into one validator.

Status: Open

### C-18: Register of record and Node future rulings

Name the tracker of record and rule on the future of the Node repository.

Evidence: this `ISSUES.md` is the register of record (ruling C2), and the Node repo is a reference rewrite, not a target (ruling C1 as amended by A2). Both are written in the `DECISIONS.md` section on this same branch.

Status: Closed

## Slice 1: Verification and counts

Titles only. Full entries are written in the Slice 1 planning pass.

- S1-01: Byte-exact manifest from the deploy state hashes. Status: Open
- S1-12: Collation sweep — grep-verified sweep for the NULLIF and mixed-collation class on a pinned clone (ruling C9 remainder; the upsertMember read is closed). Status: Open
- S1-02: Signed-out and phone-width live checks. Status: Open
- S1-03: ZIP download completion. Status: Open
- S1-04: Screenshot file output. Status: Open
- S1-05: Form submissions end to end. Status: Open
- S1-06: AI generation run. Status: Open
- S1-07: Dashboard count reconciliation (media canonical count; the 105 vs 108 piece gap; Platform Collections and Trash counts). Status: Open
- S1-08: ROLE column cause. Status: Open
- S1-09: Feed Sources state. Status: Open
- S1-10: Host PHP version read. Status: Open
- S1-11: CRON_SECRET set check. Status: Open
