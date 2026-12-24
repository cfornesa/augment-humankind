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

Evidence: the top-level size pass held parity on Dec 23, 2026, with one host-only file, the deploy state JSON. The byte-exact pass in Slice 1 entry S1-01 then compared all 478 files and 79 folders at main 23bd2242 against the file hashes in the live deploy state file (SHA-256) and found 0 hash mismatches, 0 size mismatches and no file missing on either side. A File Manager listing showed the state file as the one host-only top-level file, and `debug_auth.php` is not live. The host-only check is a top-level listing, and that limit stands in the S1-01 record.

Status: Closed

### C-02: Confirm the FTP deploy mechanism from Actions run history

Read the GitHub Actions run history and confirm how files reach the host.

Evidence: GitHub Actions runs #124 and #125, the two Dec 23, 2026 merge pushes, both succeeded; run #126, the FTPS merge push, also succeeded. The deploy mechanism is the FTP Deploy workflow in `.github/workflows/deploy.yml`, which syncs `public/` to `/public_html/` on each push to main.

Status: Closed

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

Thirteen verification entries. Each names a read, a check or one bounded live exercise. None authorises a fix.

### S1-01: Byte-exact manifest from the deploy state hashes

- **Deliverables:** A manifest comparing each per-file hash in the live deploy state file `.ftp-deploy-sync-state-public.json` with the repository blob for the same path at the pinned commit; a list of mismatches by path; a list of host-only files by path; an answer on whether `debug_auth.php` sits in the live `public_html`.
- **Functionalities:** Shows whether the files the deploy recorded are byte-identical to the repository, and what the host holds that the repository does not. The Dec 23, 2026 top-level size pass held parity, with one host-only file, the deploy state JSON.
- **Data structures and algorithms:** A path-keyed join of the state file records with the files under `public/` at the pin. Each repository hash is computed from the blob content with the algorithm the state file uses (SHA-256 is expected; confirm it first). A git object id is not a content hash and is not compared.
- **Testing:** Read the state file and a listing of the live `public_html`. The state file records only what the deploy uploaded, and `deploy.yml` excludes `debug_auth.php`, so host-only files and `debug_auth.php` are settled from the listing, not from the state file.
- **Criteria / pass test:** Profile: Admin Owner. Closes on a manifest with every path compared, every mismatch and host-only file listed by path (or a count of zero), and a yes or no on `debug_auth.php`. Goes to a fix slice if any hash mismatches, any host-only file other than the deploy state JSON appears, or `debug_auth.php` is present.
- **Ramifications:** Feeds Cleanup entry C-01. A clean result covers the files at the pinned commit only.

Status: Closed

### S1-02: Collation sweep

- **Deliverables:** A grep-verified sweep on a pinned clone for the NULLIF pattern and for mixed-collation comparison patterns of the class that caused the Dec 23, 2026 login failure (MySQL error 1267), with each hit named by file and line.
- **Functionalities:** Finds any other query that can fail the way the login query did. This is ruling C9 remainder work. The `upsertMember` line-by-line read is closed by the cleanup audit and is not reopened.
- **Data structures and algorithms:** Text search over SQL and PHP sources. Each hit is read far enough to say whether it is in the failure class.
- **Testing:** Record the commit searched and the exact grep patterns, then rerun them to confirm the hit list.
- **Criteria / pass test:** Profile: Signed-in Member, because the failure class blocks member sign-in. Closes on a count of zero hits in the failure class, stated with the exact grep patterns used and every other hit named by file and line. Goes to a fix slice if any hit is in the failure class.
- **Ramifications:** A text search cannot see a collation set only in the live database; the result says so.

Status: Closed

### S1-03: Signed-out and phone-width live checks

- **Deliverables:** A record of the public home, the pieces list, one piece page and the sign-in form, checked signed out and again at phone width.
- **Functionalities:** Confirms the public surfaces work for a visitor on a desktop and on a phone.
- **Data structures and algorithms:** A table of page by width, recording overflow, blocked controls, and reduced-motion behaviour where the page gives a result. No algorithm.
- **Testing:** Use a separate window for the signed-out pass. The owner session is never signed out to make this check. Then repeat the same pages at phone width.
- **Criteria / pass test:** Profiles: Signed-out Visitor first, Signed-in Member second. Closes on a result for all four pages at both widths with no overflow or blocked control. Goes to a fix slice if a page fails to load, overflows, blocks a control, or ignores a reduced-motion setting where it animates.
- **Ramifications:** Phone width in a desktop browser is not a device test; the record names how width was set.

Status: Closed

### S1-04: ZIP download completion

- **Deliverables:** A record of one ZIP download of one piece and a list of the archive contents.
- **Functionalities:** Confirms a member can download a piece as a complete archive.
- **Data structures and algorithms:** Compare the archive entry list with the piece files the page names. No algorithm.
- **Testing:** One bounded live exercise: start one download, record whether it completes, open the file and list its contents.
- **Criteria / pass test:** Profile: Signed-in Member. Closes when the download completes, the file opens and its contents match the files the page names. Goes to a fix slice if the download does not complete, the file does not open, or a named file is missing.
- **Ramifications:** One piece is one sample; other engines or piece types are not proven by it.

Status: Closed

### S1-05: Screenshot file output

- **Deliverables:** A record of one screenshot capture on one piece: whether a file is produced, where it lands and whether the image matches the view.
- **Functionalities:** Settles the file output only. The Dec 23, 2026 live walk proved the capture control responds and proved no feedback appears on the page.
- **Data structures and algorithms:** A visual comparison of the image with the view on screen at capture time. No algorithm.
- **Testing:** One bounded live exercise: run one capture, locate the file and open it.
- **Criteria / pass test:** Profile: Signed-in Member. Closes when a file is produced, its location is recorded and the image matches the view. Goes to a fix slice if no file is produced or the image differs from the view.
- **Ramifications:** The missing on-page feedback belongs to Slice 5 and is not fixed here.

Status: Open

### S1-06: Form submissions end to end

- **Deliverables:** One test submission on the public contact form and one on one admin-managed form, with where each lands.
- **Functionalities:** Confirms each submission reaches its fixed recipient and the on-page result matches the send result.
- **Data structures and algorithms:** A record per form of the on-page result, the send result and the receipt. No algorithm.
- **Testing:** One bounded live exercise per form. Limit: test submissions are sent only to an address the owner controls; if a form's fixed recipient is not such an address, stop and do not submit it.
- **Criteria / pass test:** Profiles: Signed-out Visitor for the contact form, Admin Owner for the managed form. Closes when both submissions arrive at their recipients and each on-page result matches. Goes to a fix slice if a submission does not arrive or the page reports a result that differs from the send.
- **Ramifications:** Sending depends on the mailbox state that Cleanup entry C-07 covers.

Status: Open

### S1-07: AI generation run

- **Deliverables:** A record of one AI generation with the configured provider: result, save and cost in run count terms.
- **Functionalities:** Confirms generation works end to end. Records as a fact that no run cap exists today, per item 11 of the Dec 23, 2026 gap list.
- **Data structures and algorithms:** A single recorded run. No algorithm.
- **Testing:** One bounded live exercise: run one generation, save the result and reload to confirm it persists.
- **Criteria / pass test:** Profile: Signed-in Member. Closes when a result returns, saves and the cost of the run is recorded as a run count. Goes to a fix slice if no result returns or it does not save.
- **Ramifications:** A run cap is later fix work, not this entry.

Status: Open

### S1-08: Dashboard count reconciliation

- **Deliverables:** Four reconciled counts: media (dashboard 230, library 332); pieces (public 105, admin 108); Platform Collections (dashboard 2, 4 rows); Trash (dashboard 12, 3 visible items). The outputs are one canonical count rule for media and a named cause for each of the other three gaps.
- **Functionalities:** Lets the owner trust the dashboard numbers.
- **Data structures and algorithms:** For media, prove or disprove the two stores `MediaFile` and `MediaAsset` as the cause. For pieces, settle each of the 3 pieces as hidden, draft or trashed by record state. For all four, compare the query behind each number with the rows it reads.
- **Testing:** Read the counting queries and the stored records without changing them. Recompute each number and show that the arithmetic closes the gap.
- **Criteria / pass test:** Profile: Admin Owner. Closes on one canonical media count rule and a named cause for each of the other three gaps, with the arithmetic shown. Goes to a fix slice where a displayed number breaks the rule or its cause is a defect.
- **Ramifications:** The media rule is the input to Slice 4 and the piece totals to Slice 5.

Status: Closed

### S1-09: ROLE column cause

- **Deliverables:** A named cause for the empty ROLE column in the Users table, which is empty for both users, one of them the signed-in admin.
- **Functionalities:** Explains whether role data is missing or only missing from the screen.
- **Data structures and algorithms:** Trace from the stored field through the query to the rendered cell. The cause is one of: the value is not stored; the value is stored and not read; the value is read and not rendered.
- **Testing:** Read the code path and the stored records. Change nothing.
- **Criteria / pass test:** Profile: Admin Owner. Closes when one of the three causes is named with the file and line or record that shows it. Goes to a fix slice for any of the three causes.
- **Ramifications:** The identity model belongs to Slice 2.

Status: Closed

### S1-10: Feed Sources state

- **Deliverables:** A one-sentence statement of the Feed Sources state that a later slice can act on.
- **Functionalities:** Explains why the admin section is empty while a public Feeds page and nav item exist.
- **Data structures and algorithms:** Record what the admin section reads, what the public page reads and whether any live source feeds the public page. No algorithm.
- **Testing:** Read both code paths and the stored records, and view the two pages. Change nothing.
- **Criteria / pass test:** Profiles: Admin Owner for the section, Signed-out Visitor for the public page. Closes on the three records and the one-sentence state. Goes to a fix slice if the two sides read different data, or the public page is offered with no source behind it.
- **Ramifications:** Feeds work belongs to Slice 3.

Status: Closed

### S1-11: Host PHP version read

- **Deliverables:** The exact PHP version string from hPanel, compared with the `composer.json` floor of PHP `^8.1` and the supported lines named in the cleanup audit (8.3, 8.4, 8.5).
- **Functionalities:** Tells the owner whether the host runs a supported version.
- **Data structures and algorithms:** A version comparison. No algorithm.
- **Testing:** Read the version in hPanel and record the exact string.
- **Criteria / pass test:** Profile: Admin Owner. Closes when the exact string and both comparisons are recorded. Goes to a fix slice if the host version is below the floor or outside the supported lines.
- **Ramifications:** Feeds Cleanup entry C-10. This entry does not raise the floor.

Status: Closed

### S1-12: CRON_SECRET set check

- **Deliverables:** Two yes or no answers: whether a `CRON_SECRET` value is set on the live host, and whether the Scheduled Tasks workflow presents it.
- **Functionalities:** Shows whether scheduled calls can be accepted at all.
- **Data structures and algorithms:** Presence checks only. No algorithm.
- **Testing:** Check for presence without displaying the value. The value is never recorded or printed in a report. The cleanup audit proved the cron endpoints fail closed when no secret is set; that claim is not retested.
- **Criteria / pass test:** Profile: Admin Owner. Closes when both answers are recorded. Goes to a fix slice if either answer is no. No fix is written here.
- **Ramifications:** A secret that is present on both sides is not thereby proven to match.

Status: Closed

### S1-13: Scheduled Tasks workflow failure check

- **Deliverables:** A named cause for the failures of the three latest runs of the Scheduled Tasks workflow, all dated Sep 29, 2026 and all failed, by workflow step and error text.
- **Functionalities:** Explains why scheduled feed refresh or post publishing runs are failing.
- **Data structures and algorithms:** A comparison of the three logs: one shared cause, or causes that differ. No algorithm.
- **Testing:** Read the logs of the three runs. Do not rerun the workflow. Leave secret values and private URLs out of the report.
- **Criteria / pass test:** Profile: Admin Owner. Closes when the step, the error text and same-or-different across all three runs are recorded. A named cause that needs a change goes to a fix slice; the fix needs its own entry or its own slice ruling.
- **Ramifications:** This entry names a cause only. The cause may bear on S1-12.

Status: Closed
