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
| Cleanup | Audit cleanup | Audit items and later findings, run as Pass A and Pass B. |
| 1 | Verification and counts | Verify live behavior and reconcile disagreeing counts. |
| 1 fixes | Slice 1 fixes | Proven small fixes and bounded diagnosis for the faults the Slice 1 verification pass found. |
| 2 | C2.js piece class | A documented C2.js piece template and runtime contract, one sample piece built on the template and published, and a thumbnail for the sample piece. |
| 3 | Reference-image generation | A reference image attached at the prompt surface and kept with the prompt record. Never in the media library. Never in a piece. |
| 4 | Media helper for pieces | One named helper by which a piece loads an image or a texture from the media library. |
| 5 | Creator placement of uploaded images in pieces | A creator places an uploaded image inside a piece. |
| 6 | Auth and identity | Sign-in providers, connection status and the two identity systems. |
| 7 | Feeds and content | Atom feed content, Feed Sources and the public Feeds page. |
| 8 | Media library | One canonical media count and the Art Media taxonomy. |
| 9 | Design, glossary, and public copy | One glossary, matching labels, redirects and footer naming. |
| 10 | Platform | Profile and workspace. Groups home moves to a later unnumbered slice. |

The old Pieces and immersive scope (screenshot feedback and piece totals) has no numbered home in this map. It sits in a later unnumbered slice.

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

Entries C-01 to C-33, in dependency order. The Pass A and Pass B order is set by the note below.

Pass A / Pass B (owner ruling, Dec 25, 2026, Choice B): Cleanup runs in two passes. Pass A holds thirteen items, in this dependency order: C-21, C-22, C-10, C-12, C-04, C-23, C-24, C-25, C-26, C-05, C-16, C-09, C-27. C-14 is governed by its own supersession line. Milestone 2 (Cleanup) stays open after Pass A. Pass B is now ruled Choice A (owner ruling, Dec 25, 2026), full Pass B, in this work order: C-32, C-11, C-13, C-17, C-15, C-08, C-07, C-29, C-30, C-31, C-33. C-11 and C-13 move up because their expanded entries are public and name live gaps. Milestone 2 (Cleanup) closes when every Pass B entry is Closed. C-14 is not a Pass B entry. C-14 is governed by its supersession line: it closes when S1F-09 closes, in the deferred-proofs track. Milestone 2 does not wait for C-14, and C-14 closing later does not reopen milestone 2.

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

- **Deliverables:** A branch protection rule on `main` in the GitHub repository, set after C-12 so the rule can require the CI check, and a record in this entry of the settings applied.
- **Functionalities:** Protects `main` against unreviewed or destructive changes. Blocked: a direct push to `main`, a force push and deletion of `main`. Not blocked: the normal branch, pull request and merge flow, and the Hostinger host-pull deploy, which reads `main` and is not a push.
- **Data structures and algorithms:** A repository setting. No code, schema or algorithm.
- **Testing:** Read the applied rule back and match it to the lists above. Open one pull request and confirm the CI check is required and a passing change can merge. Confirm from the settings that direct push, force push and deletion are blocked; no destructive command is run against `main` to prove it. Confirm the next hPanel Redeploy still completes.
- **Criteria / pass test:** Profile: Admin Owner. Closes when `main` requires a pull request with a passing CI check, refuses direct push, force push and deletion, and one merge and one host-pull deploy have completed under the rule.
- **Ramifications:** Follows C-12. The history holds merge commits of the form `Merge branch '...'`, made outside a pull request; once the rule is on, a merge to `main` goes through a pull request. Must not break: the host-pull deploy.

- **Build record (Dec 25, 2026):** Owner ruling: Choice B. Applied strict required status checks with contexts `["tests"]`; administrator enforcement false; pull request reviews required with approval count 0, dismiss stale reviews false and code owner reviews false; restrictions null; force pushes false; deletions false. GET read-back matched: strict true, contexts `["tests"]` (app ID 15368), admin enforcement false, approval count 0, dismiss stale reviews false, code owner reviews false, no restrictions (field omitted), force pushes false and deletions false. This entry stays Open until one merge and one host-pull deploy complete under the rule, expected at the next item's merge.

- **Completion record:** The C-04 rule required pull requests and strict `tests` with administrator enforcement off, force pushes and deletions off. GitHub read-back confirmed those settings and zero required approvals. PR #72, merge `4e32b79`, was the first merge under the rule. The first host-pull deploy under the rule followed that merge; the 09:27:52 UTC live checks returned 200 on the home and login pages without fatal error text.

Status: Closed

### C-05: Single named deploy route in repo docs

- **Deliverables:** One named deploy route and one named `.env` place, written the same way in every repo document that names either: `README.md`, `SETUP.md`, `env.example` and any other document that does.
- **Functionalities:** Name one deploy route in the repository docs (ruling C10). The Hostinger Git host-pull route puts `public/` in `public_html`. Auto-deployment is on, so a push to `main` deploys on its own. Verify Completed and Current in hPanel → Websites → augmenthumankind.com → Git → Deployments. The FTPS workflow is a paused manual fallback only. The deployed `.env` sits one level above `public_html`, outside the document root, as recorded in C-20.
- **Data structures and algorithms:** Documentation text only. No code, schema or algorithm.
- **Testing:** Search the repo documents for `.env` and for the deploy route words and read every hit against the named place and route. Read the named place against the live host layout on record.
- **Criteria / pass test:** Profile: Admin Owner. Closes when standing guidance that names the `.env` place or deploy route names the same ones, and the FTPS workflow appears only as a paused manual fallback. Historical records retain their original wording.
- **Ramifications:** Changes documents only; no file on the host moves. Guidance for duplicate deployments must stay true on another host: the named live layout is this instance's.

- **Build record:** Scope ruling exempts dated records and all other ISSUES entries from unification. They preserve past states. The stale hand-Redeploy/no-push-deploy sentence in this entry was corrected using the programme’s subsequent merge and close-out deployments, with the Dec 25 hPanel read showing the newest close-out Completed and Current. Auto-deployment is on. The live layout in C-20 places `.env` one level above `public_html`. The README’s deployed-root instruction was stale.
- **Standing guidance sweep and edits:** `README.md` — corrected the deployed `.env` location and described host-pull, automatic deployment, verification and the paused FTPS fallback. `SETUP.md` — clarified the local parent of `public/` and deployed parent of `public_html`. `env.example` — removed the public/.env location and clarified the deployed parent. Other standing references describe local launchers, configuration or generic deployment behavior and need no change.
- **Standing sweep:** `README.md` named the deployed root and FTP metadata and described uploading `public/`; `SETUP.md` named the local repo root; `env.example` offered `public/.env`. Local launcher references in `README.md`, `SETUP.md` and `docs/api.md` describe the local root. `algorithms/PlatformUtilities.md` describes parsing without naming a location. Other guidance hits concern deployment generally and do not name a route or location.
- **Pull request:** [#77](https://github.com/cfornesa/augment-humankind/pull/77) into `main`. The Tests check is recorded on the pull request.
- **Verification:** Pin and branch runners each passed 19 suites, with 0 failed and 0 skipped. The final standing-guidance sweep confirms the deployed location, automatic host-pull route and paused manual fallback. Counts remain 66 total, 49 Closed, 17 Open.
- **Workflow evidence:** `.github/workflows/deploy.yml` has only `workflow_dispatch`. It manually syncs `public/` to `/public_html/` over FTPS, with retries. It remains the paused fallback.
- **Exempt historical hits:** The following line references are at pin `306f35ece28a01d431c1765aff8be74bf01b5c5a`. They were reviewed as records and left unchanged, including the older FTPS and hand-deploy accounts.
  - `DECISIONS.md` — lines 58.
  - `docs/ISSUES.md` — lines 102, 106, 110, 112, 121, 123, 124, 125, 127, 129, 150, 281, 283, 284, 286, 287, 288, 290, 294, 296, 297, 298, 299, 300, 301, 538, 541, 859, 910, 925, 943, 944, 948, 962, 978, 981, 1224, 1227.
  - `docs/decisions-archive.md` — lines 59, 62, 76, 84, 344, 350, 353, 1302, 1715, 4884.

- **Merge record:** Merge commit `5fc672af2d7d3559ca9c6fb87fefe994746847c9`; merged-tree runner: 19 passed, 0 failed, 0 skipped.

Status: Closed

### C-06: Delete the stale merged acceptance branch

Delete the merged acceptance branch once ancestor checks pass.

Evidence: deleted Dec 23, 2026 after ancestor checks passed; remote heads show main alone.

Note: the `chore/deploy-ftps` branch was also deleted in the same run, after the same checks.

Status: Closed

### C-07: contact@ credential rotation and Hostinger account status

- **Deliverables:** A record in this entry of the Hostinger account status, read in hPanel after the Aug 18, 2026 sending suspension, and the date the contact@ mailbox credential was rotated. No credential value is written anywhere in the repo.
- **Functionalities:** Confirm whether the account and sending for contact@ are active, limited or still suspended. Rotate the contact@ mailbox password. Put the new value wherever the old one is used, starting with the live `.env` (`SMTP_PASSWORD`, when `SMTP_USERNAME` is the contact@ mailbox).
- **Data structures and algorithms:** No code, schema or algorithm. Evidence at pin `5a6725b9`: the Email record in `DECISIONS.md` states the suspension and names the Sovereign Engine as the only observed sender. The site reads its SMTP settings from config in `public/app/helpers/mailer.php` and `public/index.php`. Whether the live site or the Sovereign Engine signs in as contact@ was not read and is checked before the rotation.
- **Testing:** Before the rotation, list each place that holds the contact@ credential. After it, confirm that each listed sender can authenticate with the new value. A test message goes only to an address the owner controls.
- **Criteria / pass test:** Profile: Admin Owner. Closes when the account status is recorded, the credential is rotated and every listed sender is updated or recorded as not needing it. What changes: the old password stops working; no page or piece changes. Must not break: sign-in links, form mail, and the Sovereign Engine's sending, as far as the account status allows. Simple to manage: the credential stays in one config value per sender.
- **Ramifications:** A sender missed in the list stops sending after the rotation. The owner types the password; an agent does not handle it. This entry does not unbench the separate Reactivate step on its own. Slice 1 entry S1-06 depends on the mailbox state this entry records.

Status: Open

### C-08: DNS hardening

- **Deliverables:** A list of every sender that sends mail for the domain; DMARC reporting turned on, a soak period with its reports recorded, then an enforcing policy; SPF moved to hard fail; the empty DKIM `hostingermail-b` record repaired. Each record's value before and after is written in this entry.
- **Functionalities:** Order: enumerate all senders; run the DMARC reporting soak; enforce DMARC; move SPF to hard fail only after the senders are enumerated; repair the empty `hostingermail-b` record. The DKIM repair may run before enforcement so aligned mail is not rejected.
- **Data structures and algorithms:** DNS TXT and CNAME records only. No code or schema. Evidence: the `DECISIONS.md` Email record reads SPF soft fail, DMARC `p=none`, one empty DKIM key, an engine subdomain that does not resolve, and the Sovereign Engine as the only observed sender. These are Dec 23, 2026 readings; read the live records again before changing any.
- **Testing:** Read the records from a public resolver before and after each change. During the soak, check the reports for a sender that is not on the list or that fails both SPF and DKIM alignment. After enforcement, send one message from each listed sender to an address the owner controls and record the authentication results. The soak length and the DMARC policy to enforce (`quarantine` or `reject`) are ruled by the owner before they are applied.
- **Criteria / pass test:** Profile: Admin Owner. Closes when the sender list and soak result are recorded, DMARC enforces, SPF ends in `-all`, `hostingermail-b` holds a valid value and each listed sender passes. What changes: mail from an unlisted sender is rejected or quarantined; no page or piece changes. Must not break: delivery from any listed sender. Simple to manage: the sender list in this entry is the one place to update when a sender is added.
- **Ramifications:** A sender missed before enforcement loses delivery. DNS changes take time to spread, and each is reversible by restoring the recorded previous value.

Status: Open

### C-09: Composer audit and gitleaks history scan

Progress: the gitleaks half is done (scan passed Dec 23, 2026; two `aframe.min.js` false positives). The locked Composer audit is recorded below. Dependency remediation remains open.

- **Deliverables:** A Composer audit of the locked dependencies, with its result recorded in this entry. The gitleaks history scan is done and is not repeated.
- **Functionalities:** Audit Composer dependencies for known vulnerabilities and scan the git history for committed secrets. Only the Composer audit half remains.
- **Data structures and algorithms:** No code, schema or algorithm. The input is `composer.lock`; the output is a list of advisories by package and version, or a clean result.
- **Testing:** Run `composer audit` against the lock file and record the command, date and output.
- **Criteria / pass test:** Profile: Admin Owner. Closes when the audit result is recorded and each reported advisory is named with a fix in this entry or a later entry ruled by the owner.
- **Ramifications:** A dependency update changes the tracked `public/vendor` files and needs the existing tests; it is not assumed by this entry.

Audit evidence (Dec 25, 2026, build branch `build/c09-composer-audit` from `cd3927686dfc96969881274f9ce21e9395242821`)

- Temporary Composer 2.11.4, PHP 8.5.5. Published and computed SHA-256 both `564e8ef1c09f08d3e3244b652e61379ee5153a8ea014debce0490ac9f81ec8de`. No system installation.
- Command: `php ../composer.phar audit --locked --no-interaction --no-plugins --no-scripts` (isolated Composer home). Exit 1. Output summary: 26 security advisories affecting 3 packages. JSON output was also read for the identifiers below.
- No dependency versions or vendor files were changed. Proposed fixes require a separately approved dependency update and tests. Versions below are candidate minimum fixes from the reported affected ranges, subject to compatibility and a fresh audit.

#### guzzlehttp/guzzle — locked 7.11.1

Candidate fix: 7.19.1 on the 7.x line.

- `PKSA-m2sm-vwsc-j9wy` — [Proxy request header used as the HTTP proxy on CLI application servers](https://github.com/guzzle/guzzle/security/advisories/GHSA-jxpx-53gf-mvvw) (affected: `>=8.0.0,<8.8.1|>=7.0.0,<7.19.1`).
- `PKSA-3vmw-783p-b41f` — [Response header lines misread as separate headers](https://github.com/guzzle/guzzle/security/advisories/GHSA-q8xj-qg45-4pvq) (affected: `>=8.0.0,<8.6.4|<7.17.4`).
- `PKSA-qbjw-g7cw-56zd` / CVE-2026-156108 — [Proxy credentials disclosed to tunneled origins by the stream handler](https://github.com/guzzle/guzzle/security/advisories/GHSA-fhrc-5gm6-wm85) (affected: `>=8.0.0,<8.6.1|>=7.3.0,<7.17.1`).
- `PKSA-3rbx-zm6m-g9fw` / CVE-2026-145603 — [Malformed proxy URL can silently bypass the configured proxy](https://github.com/guzzle/guzzle/security/advisories/GHSA-q8h8-pjjq-cq2h) (affected: `>=8.0.0,<8.5.4|<7.16.5`).
- `PKSA-w3q2-571g-f8mk` / CVE-2026-145096 — [URI fragments disclosed in stream handler request targets](https://github.com/guzzle/guzzle/security/advisories/GHSA-gqx6-m769-3x35) (affected: `>=8.0.0,<8.5.2|<7.16.3`).
- `PKSA-ts7w-qjfc-3p2g` / CVE-2026-145047 — [Malformed bracketed host can bypass host-based checks](https://github.com/guzzle/guzzle/security/advisories/GHSA-hpvq-6rrx-pc47) (affected: `<7.16.3`).
- `PKSA-cnw1-2ytm-cgr8` / CVE-2026-69245 — [Noncanonical cookie domain keeps subdomain scope](https://github.com/guzzle/guzzle/security/advisories/GHSA-f7vp-7xgx-4w4r) (affected: `>=8.0.0,<8.0.1|<7.15.2`).
- `PKSA-gcrk-3vtt-1r14` / CVE-2026-69246 — [Noncanonical host can bypass host-based checks](https://github.com/guzzle/guzzle/security/advisories/GHSA-v5mv-p594-2x33) (affected: `>=8.0.0,<8.0.1|<7.15.2`).
- `PKSA-bbs6-q5q9-f3t4` / CVE-2026-67353 — [Unbounded response cookies risk denial of service](https://github.com/guzzle/guzzle/security/advisories/GHSA-f283-ghqc-fg79) (affected: `<7.15.1`).
- `PKSA-qxvb-2bpp-dnk6` / CVE-2026-67355 — [Host-only cookie scope is not preserved](https://github.com/guzzle/guzzle/security/advisories/GHSA-wm3w-8rrp-j577) (affected: `<7.15.1`).
- `PKSA-fy2t-3c5f-827y` / CVE-2026-67354 — [URI fragments disclosed in redirect Referer headers](https://github.com/guzzle/guzzle/security/advisories/GHSA-h95v-h523-3mw8) (affected: `<7.15.1`).
- `PKSA-pwsk-hy21-4gby` / CVE-2026-67339 — [Proxy-Authorization headers can be sent to origin servers](https://github.com/guzzle/guzzle/security/advisories/GHSA-94pj-82f3-465w) (affected: `<7.14.2`).
- `PKSA-bcdd-5xc7-gwfb` / CVE-2026-59883 — [Cookie disclosure and injection via IP-address domains](https://github.com/guzzle/guzzle/security/advisories/GHSA-g446-98w2-8p5w) (affected: `<7.12.3`).
- `PKSA-93qv-9n9h-6k6p` / CVE-2026-55767 — [Dot-only cookie domains match all hosts](https://github.com/guzzle/guzzle/security/advisories/GHSA-cwxw-98qj-8qjx) (affected: `<7.12.1`).
- `PKSA-k22t-f949-t9g6` / CVE-2026-55568 — [Silent HTTPS proxy downgrade to cleartext](https://github.com/guzzle/guzzle/security/advisories/GHSA-wpwq-4j6v-78m3) (affected: `<7.12.1`).

#### guzzlehttp/psr7 — locked 2.11.0

Candidate fix: 2.13.4 on the 2.x line.

- `PKSA-hrz5-55gq-w5ft` — [Host confusion via incomplete bracketed host validation](https://github.com/guzzle/psr7/security/advisories/GHSA-jwvc-hj95-82hh) (affected: `<2.13.4`).
- `PKSA-vznr-tgp9-fd7d` / CVE-2026-59882 — [Host confusion via weak URI host validation](https://github.com/guzzle/psr7/security/advisories/GHSA-c2w2-prh8-qm98) (affected: `<2.12.3`).
- `PKSA-7qs6-zvnz-h66r` / CVE-2026-55766 — [CRLF injection in HTTP start-line serialization](https://github.com/guzzle/psr7/security/advisories/GHSA-vm85-hxw5-5432) (affected: `<2.12.1`).

#### phpmailer/phpmailer — locked 7.1.1

Candidate fix: 7.4.0.

- `PKSA-b33s-bn63-h4tb` — [The Priority property is not validated, permitting header injection](https://github.com/PHPMailer/PHPMailer/releases/tag/v7.4.0) (affected: `<7.4.0`).
- `PKSA-21th-zvqq-b2bv` — [PHPMailer will read any additional data in the input buffer after a TLS session is started with STARTTLS, which can result in the excess data appearing inside the TLS tunnel](https://github.com/PHPMailer/PHPMailer/releases/tag/v7.4.0) (affected: `<7.4.0`).
- `PKSA-51px-gtvc-vk5w` — [Possible address injection when using SMTPUTF8 with non-SMTP mailers (e.g. mail())](https://github.com/PHPMailer/PHPMailer/releases/tag/v7.4.0) (affected: `>=6.10.0,<7.4.0`).
- `PKSA-myn3-jcvj-22v7` — [Punycoded IDN addresses malformed due to using a mismatched CharSet could allow additional attacker-provided addresses to be used for sending](https://github.com/PHPMailer/PHPMailer/releases/tag/v7.4.0) (affected: `<7.4.0`).
- `PKSA-2r9k-94qj-6kdr` — [Backslashes in attachment filenames are not escaped](https://github.com/PHPMailer/PHPMailer/releases/tag/v7.4.0) (affected: `<7.4.0`).
- `PKSA-6c61-wy13-fpmh` — [The html2text() method is vulnerable to ReDoS due to possible catastrophic backtracking in the pattern used to strip HTML tags.](https://github.com/PHPMailer/PHPMailer/releases/tag/v7.4.0) (affected: `<7.4.0`).
- `PKSA-bh9d-34gq-tsdz` — [The type property is not sufficiently validated, permitting header injection in MIME sub-parts](https://github.com/PHPMailer/PHPMailer/releases/tag/v7.4.0) (affected: `<7.4.0`).
- `PKSA-56fq-xq4n-gc7r` — [The DKIM_selector, DKIM_domain, and DKIM_identity properties are not validated, permitting header injection](https://github.com/PHPMailer/PHPMailer/releases/tag/v7.4.0) (affected: `<7.4.0`).

Merge record: PR #79 merged at `0ebfb725eb672592706ff8b63bfc1a7669f9488a`, [run 51841620925](https://github.com/cfornesa/augment-humankind/actions/runs/51841620925) passed, and `65f5643` corrected the out-of-scope addition.

Status: Closed



### C-10: PHP floor raise after the host version read

- **Deliverables:** The declared PHP floor raised to 8.3 in the Composer config (`composer.json`, with `composer.lock` and the tracked `public/vendor/composer/platform_check.php` kept in step) and in the setup docs.
- **Functionalities:** Read the PHP version on the host, then raise the minimum version the project declares. The read is done: the live site runs PHP 8.3 (8.3.38, read in Slice 3).
- **Data structures and algorithms:** Declared version constraints only. No schema or algorithm.
- **Testing:** Check that no code in the repo needs a version above the floor, or below it in a way the floor would hide. Run the existing tests on PHP 8.3 and load the local app once.
- **Criteria / pass test:** Profile: Admin Owner. Closes when the Composer config, the generated platform check and the setup docs state the same floor, the code check is recorded and the existing tests pass.
- **Ramifications:** A duplicate deployment on PHP 8.1 or 8.2 would stop at the platform check. The S3-02 record shows the host's cron command line PHP as 8.5.14, above the floor. No dependency version changes.

Evidence (build record, Dec 25, 2026; not yet merged or verified):

- Branch: `build/c10-php-floor-83`, from main `062ff471e895272ac235cfd56fe6f7b35057c4e1`.
- Files changed: `composer.json`, `composer.lock`, `public/vendor/composer/platform_check.php`, `SETUP.md`, `ALGORITHMS.md` (four rows) and this entry.
- Composer route: Composer was not installed, so a temporary `composer.phar` from `https://getcomposer.org/download/latest-stable/composer.phar` was run from a scratch folder, outside the clone. Its SHA-256 matched the published checksum. Version 2.11.4 (2026-12-09). Nothing was installed system-wide.
- Commands: `php composer.phar update --lock` and `php composer.phar dump-autoload`, then both rerun with `--no-dev`, because the first run flipped the `dev` flag in `installed.json` and `installed.php`. `installed.json` then matched the pin; `installed.php` still differed by its commit reference stamp and was restored with `git checkout`. No generated file was edited by hand.
- Lock diff: content hash, platform record (`php: ^8.3`) and `plugin-api-version` 2.9.0 to 2.11.0. Criteria widened by owner ruling to allow that last line, which records the newer Composer that wrote the file. No package version, source or requirement line differs.
- Platform check after regeneration: `PHP_VERSION_ID >= 80300`, message `">= 8.3.0"`.
- Code sweep, method: `grep -E` over the `.php` and `.sh` files in `public/`, `scripts/` and `tests/` (vendor excluded) for `array_find`, `array_any`, `mb_ucfirst`, `json_validate`, `str_increment`, `str_decrement`, `mb_str_pad`, other 8.4 and 8.5 function names, readonly classes, DNF types, property hooks, asymmetric visibility, `new` without parentheses followed by access, the pipe operator and `#[Deprecated]`. The first seven names were also searched in `public/vendor`. Result: nothing needs a PHP above 8.3. The one text match, `public/app/helpers/art-piece-generation.php:1209`, is `|>` inside a regular expression, not the pipe operator.
- Code sweep, below the floor: `php -l` with `E_ALL` on 235 tracked PHP files (vendor excluded) under PHP 8.5.5 flagged none, and a grep for calls deprecated in 8.3 (`get_class()` and `get_parent_class()` with no argument, `assert_options`, `assert.*` settings, `MT_RAND_PHP`, two-argument `ldap_connect`, `NumberFormatter::TYPE_CURRENCY`) matched nothing. This is a lint and name search, not a run on PHP 8.3.
- Tests: `scripts/run-tests.sh` gave 17 suites passed, 0 failed, 0 skipped, on local PHP 8.5.5 (Node 24.15.0). That is above the floor. The exact 8.3 run is the host's own version, to be proven live after the merge deploy.
- Local app load: `php -S` against `public/`, home page fetched once, with no `.env` or database. HTTP 500 with the "This site isn't configured yet" page; the logged error is `PDOException` `SQLSTATE[HY000] [2002]`. No platform check error. `index.php` loads the autoloader, which runs the platform check, before the database call.
- History: `DECISIONS.md` and `docs/decisions-archive.md` keep their dated 8.1 lines, as records of the time.

Status: Closed

### C-11: CSRF sweep of admin POST handlers

- **Deliverables:** A table in this entry of every admin POST handler, each marked protected or not, and CSRF protection added to every one found missing it.
- **Functionalities:** An admin POST request without a valid token for the signed-in session is refused and changes nothing. Admin forms and admin script requests send the token. Admin screens otherwise behave as before.
- **Data structures and algorithms:** Evidence at pin `5a6725b9`: `public/app/router.php` holds 128 `POST` routes whose path starts `/admin/`. The only token check found in `public/app` is on the public form (`public/app/models/Form.php`, about lines 253 and 301, with `views/partials/form-section.php`); no admin controller checks one. The session cookie is `SameSite=Lax` (`public/app/bootstrap.php` and `public/index.php`), and no `Origin` or `Referer` check was found. The smallest shape is one token helper and one check applied to all admin POST routes in one place, not a check copied into each handler. `Form.php` replaces `$_SESSION['csrf_token']` after a successful public form submission, so sharing that key would expire open admin forms.
- **Testing:** Count the admin POST routes in the router and match the table row for row. Add a test that a request with no token or a wrong token is refused and a valid one passes. Exercise the admin forms and script requests locally, including uploads, reorder, inline create and AI calls. Run `scripts/run-tests.sh`.
- **Criteria / pass test:** Profile: Admin Owner. Closes when every admin POST route is in the table as protected, the refusal test passes, the admin screens work and the existing tests pass. What changes: a page left open across the deploy, or a signed-out session, must be reloaded before it can save; public pages and pieces do not change. Must not break: any admin save, upload, reorder or generate action, or the sign-in request at `/admin/auth/email`. Simple to manage: a new admin POST route is covered without extra work.
- **Ramifications:** A missed script request fails in the browser, so each admin script that posts is checked. `/user/`, `/api/` and public POST routes are outside this entry; a gap seen there is recorded as a finding, not fixed.

Status: Open

### C-12: CI gate for the existing tests

- **Deliverables:** First, `tests/magic-link-domain.php` and `tests/mail-rate-limit.php` added to the `PHP_SUITES` list in `scripts/run-tests.sh`. Then a CI workflow that runs that runner on a pull request and on a push to `main`.
- **Functionalities:** Run the existing tests in CI and block a failing change. The gate content is the existing suites the repo test runner lists. `PHP_SUITES` does not name the two suites above today, so a gate built on the runner list alone would skip the sign-in link test and the mail rate-limit test. A failing run is visible on the pull request. No new tests are built.
- **Data structures and algorithms:** A workflow file and the runner's suite list. No schema or algorithm.
- **Testing:** Run the runner locally and in CI and confirm every listed suite passes with none skipped. Confirm a failing run shows as failed on a pull request. After the build, list the files in `tests/` against the runner list and record any other unlisted suite as a named finding in this entry; the build adds only the two named suites and does not silently add others.
- **Criteria / pass test:** Profile: Admin Owner. Closes when CI runs the runner on a pull request and on a push to `main`, both named suites run in it, a failing run is visible on the pull request and the `tests/` comparison is recorded.
- **Ramifications:** C-04 follows this entry and requires this check. Blocking a failing change on `main` takes effect with C-04.
- Build record (branch `build/c12-ci-gate`, from main `d3bd0ba0a8365fb955300431a66cb9b39ab2ef81`):
  - Suites added to `PHP_SUITES`: `magic-link-domain` and `mail-rate-limit`.
  - Local runner totals (macOS, PHP 8.5.5, Node 24.15.0): 17 passed, 0 failed, 0 skipped at the pin; 19 passed, 0 failed, 0 skipped on the branch.
  - Workflow: `.github/workflows/tests.yml`, workflow `Tests`, job `tests`. It runs on `pull_request` and on push to `main`, with PHP 8.3 and Node 24. The push-to-`main` run is not yet proven; the merge step carries that check.
  - `tests/` comparison: all 19 files in `tests/` are run by the runner (16 PHP in `PHP_SUITES`, 3 Node). No unlisted suite remains.
  - Finding, not changed here: when `node` is missing, the runner's skip list names `sonic-controller-behavior` and `main-js-reorder` but not `media-registry`, so that suite would not be reported as skipped.
  - Build pull request: [#67](https://github.com/cfornesa/augment-humankind/pull/67).
  - First CI run, red: [run 51751312531](https://github.com/cfornesa/augment-humankind/actions/runs/51751312531) on `7874a5c`, 18 passed, 1 failed, 0 skipped. Both added suites passed. The failure was the large data URI case in `three-runtime-consistency`.
  - Cause: the C-28 fault. libxml 2.15.2 stopped parsing at an attribute value over 10,000,000 characters inside `piece_aframe_normalize_texture_assets()`. Diagnostic pull request [#68](https://github.com/cfornesa/augment-humankind/pull/68), closed unmerged, read this from branch `tmp/c12-diagnose`.
  - Fix dependency: C-28, merged to `main` at `20dd845` and taken into this branch by merge commit `ae0535a`. No suite was edited.
  - Local runner total after the merge-in: 19 passed, 0 failed, 0 skipped (PHP 8.5.5, Node 24.15.0).
  - CI run after the fix, green: [run 51757438372](https://github.com/cfornesa/augment-humankind/actions/runs/51757438372) on `ae0535a`, check `tests`, 19 passed, 0 failed, 0 skipped, with `three-runtime-consistency` at 149 passed. The log shows PHP 8.3.38 on image `ubuntu-26.04` 20261214.36.1. It does not print libxml; the diagnostic run on the same image read 2.15.2.
  - Failing-run proof: throwaway pull request [#71](https://github.com/cfornesa/augment-humankind/pull/71), branch `tmp/c12-fail-proof`, changed one expected value in `tests/magic-link-domain.php` (`expiry is still 900 seconds`). [Run 51757758143](https://github.com/cfornesa/augment-humankind/actions/runs/51757758143) showed `tests` failed: 18 passed, 1 failed, 0 skipped. Closed unmerged; the branch is kept.
  - Still to prove at the merge step: the run on push to `main`.
- Merge record: pull request [#67](https://github.com/cfornesa/augment-humankind/pull/67) merged to `main` by merge commit `458c4dfed8f77a7069f834347807cdd8e1a87df1`. The push to `main` triggered [run 51758663451](https://github.com/cfornesa/augment-humankind/actions/runs/51758663451), green: 19 passed, 0 failed, 0 skipped.

Status: Closed

### C-13: SSRF guarded-fetch helper

- **Deliverables:** One fetch helper that refuses private addresses, and every server-side request for a supplied URL routed through it.
- **Functionalities:** The helper accepts only `http` and `https`; resolves the host and refuses loopback, private, link-local and reserved addresses, IPv4 and IPv6; connects to the address it checked; and applies the same check to each redirect. A refusal reaches the caller as the same kind of failure a failed fetch gives today.
- **Data structures and algorithms:** Evidence at pin `5a6725b9`, supplied-URL requests: media import from URL (`Admin/MediaController::import()`, about line 176, which checks only `FILTER_VALIDATE_URL` and follows redirects); feed fetch (`helpers/feed-ingest.php` `fetch_feed()`, about line 137); the Blogger blog URL read (`Admin/PlatformConnectionsAdminController.php`, about line 853); and the syndication adapters that send to a stored site URL or fetch an image URL (`WordPressSelfAdapter`, `LinkedInAdapter`, `BlueskyAdapter`). The provider endpoints in `AiProviderClient` and the fixed OAuth provider addresses are not supplied URLs. The build repeats this search and records any site added or missed. No schema change.
- **Testing:** Test the helper with loopback, private, link-local and IPv6 addresses, a non-web scheme, a public name that resolves to a private address and a public URL that redirects to a private one: all refused. A public URL is fetched. Run `scripts/run-tests.sh`, and import one public image and one feed locally.
- **Criteria / pass test:** Profiles: Admin Owner, Curious Visitor. Closes when the helper's tests pass, every listed call site uses it and the existing tests pass. What changes: the owner can no longer fetch from a private or local address; visitors see the same feeds and media. Must not break: public image import, feed refresh including the cron run, or connected publishing. Simple to manage: one helper, with no allow list or settings screen.
- **Ramifications:** A feed or connected site that resolves to a private address stops working. A local development setup that fetches from `127.0.0.1` needs a public test URL instead.

Status: Open

### C-14: Magic-link host fix

Stop building the magic sign-in link from the request's Host header (`public/app/helpers/magic-link.php`).

Superseded by S1F-09 (Slice 1 fixes), which holds the fix and its pass test. This entry closes when S1F-09 closes. Owner ruling, Dec 24, 2026.

Status: Open

### C-15: Legacy encryption retirement

- **Deliverables:** First, a recorded count of stored values that still depend on the legacy path. Then, only if that count is zero, the path removed. If it is not zero, a diagnosis record and nothing else.
- **Functionalities:** Check first. If the count is zero, `decrypt_string()` accepts only the current format. If it is not zero, this entry's work becomes diagnosis only: record the count by table and column, change no code or row, and return to the owner.
- **Data structures and algorithms:** Evidence at pin `5a6725b9`, `public/app/helpers/encryption.php`: the current format is three base64 parts joined by dots. Any other value goes to `decrypt_legacy_php_secret()`, which reads one base64 string of colon-joined parts and, if the configured key fails, tries a SHA-256 of the raw env value. `encrypt_string()` writes only the current format. Encrypted columns found in the repo: `user_ai_vendor_keys.encrypted_api_key`, `platform_connections.encrypted_access_token` and `encrypted_refresh_token`, `platform_oauth_apps.encrypted_client_id` and `encrypted_client_secret`, and `forms.encrypted_recaptcha_secret`.
- **Testing:** Read-only: list the live `encrypted_` columns from the live schema, then count in each the non-empty values that are not in the dot format. Record counts only, never a value. If the path is removed, add a test that a current value decrypts and a legacy-shaped value is refused, and run `scripts/run-tests.sh`.
- **Criteria / pass test:** Profile: Admin Owner. Closes when the count is recorded and either it is zero and the path is removed with tests passing, or the owner has ruled on the diagnosis. What changes: nothing visible when the count is zero. Must not break: saved AI keys, platform connections, OAuth app credentials or the form reCAPTCHA secret. Simple to manage: one stored format.
- **Ramifications:** A backup restored from before the removal could hold legacy values that no longer decrypt. The `PLATFORM_AI_SETTINGS_ENCRYPTION_KEY` env name fallback concerns the key's name, not a stored value, and is not part of this entry.

Status: Open

### C-16: Root junk removal

- **Deliverables:** The tracked `.DS_Store` files removed and `.DS_Store` added to `.gitignore`. `Friendly Guide.png` removed from the repo root once the kept copy is proven.
- **Functionalities:** Remove `.DS_Store` files and add them to `.gitignore`. Relocate `Friendly Guide.png` from the repo root behind a checksum check. Each removal runs behind its own check, and nothing is deleted until its check passes.
- **Data structures and algorithms:** File removals and one ignore line. No code, schema or algorithm. The image check is a checksum compare.
- **Testing:** For each `.DS_Store`, confirm it is a Finder metadata file that nothing reads. For the image, compare the checksum of the root file with the copy kept elsewhere and search the repo for references to the root path.
- **Criteria / pass test:** Profile: Admin Owner. Closes when no `.DS_Store` file is tracked, `.gitignore` names it, and `Friendly Guide.png` has left the repo root only after the kept copy was proven byte-identical.
- **Ramifications:** A failed check leaves that file in place and is recorded. `public/assets/friendly-guide.png` is in the repo and is not removed.

Build record (C-16): At 0f1c1191cb3e18002358990f162655f3c222abdb, the baseline runner passed 19 suites, with 0 failed and 0 skipped.

- Tracked Finder files checked and removed. Each has the binary header `00 00 00 01 42 75 64 31` (Bud1). The repository search found no reader of any of these paths. The deployment sync script only excludes `.DS_Store`.
  - `.DS_Store` — 8,196 bytes, header and reference checks passed.
  - `.agents/.DS_Store` — 6,148 bytes, header and reference checks passed.
  - `.claude/.DS_Store` — 8,196 bytes, header and reference checks passed.
  - `.claude/skills/.DS_Store` — 6,148 bytes, header and reference checks passed.
- `.gitignore` did not name `.DS_Store`; added one line.
- SHA-256 of both `Friendly Guide.png` and `public/assets/friendly-guide.png`: `057838405aac765752f8572b5b55c1f1c9940dacaa32937b1cb99cdee0c3efc8`. The files matched byte for byte.
- The root-name search found tracker instructions and a historical design context note in `DESIGN.md:201`. Neither reads the root file. Runtime references use the public asset path. Removed the root image and retained `public/assets/friendly-guide.png`.

Pull request: #78.

Merged in `0f01a1b48e6dad824f94fa17257a6bef9ddc035d`; [Tests run 51835705181](https://github.com/cfornesa/augment-humankind/actions/runs/51835705181) passed.

Status: Closed

### C-17: SMTP validator collapse

- **Deliverables:** One SMTP configuration validator, used by every caller, with the duplicate removed.
- **Functionalities:** Contact page mail, admin-managed form mail, sign-in links and `scripts/verify-contact-config.php` accept and reject the same settings as before and show the same error messages.
- **Data structures and algorithms:** Evidence at pin `5a6725b9`: `app_smtp_config()` in `public/app/helpers/mailer.php` and `smtpConfiguration()` in `public/index.php` repeat the same required keys, email check, encryption list and port pairs. They differ in two ways that stay: `smtpConfiguration()` also requires a valid `CONTACT_TO_EMAIL`, and its message is "The contact form email configuration is incomplete." where the other says "The form email configuration is incomplete.". `Form::smtpTransportConfiguration()` already delegates to the shared function. The send code is not part of this entry.
- **Testing:** Before the change, record the result and message of both functions for a set of cases: each missing key, a bad from address, a bad recipient, an unknown encryption and each wrong port pair. After it, the same cases give the same results. Run `scripts/run-tests.sh`.
- **Criteria / pass test:** Profile: Admin Owner. Closes when one validator holds the shared rules, the case results match and the existing tests pass. What changes: nothing visible. Must not break: the contact page, managed forms, magic sign-in links, the verify script or any error message. Simple to manage: an SMTP rule is changed in one place.
- **Ramifications:** The failure text of `scripts/verify-contact-config.php` names rules the validator does not enforce (the `smtp.hostinger.com` host and a username matching the from address). It is recorded here and not changed.

Status: Open

### C-18: Register of record and Node future rulings

Name the tracker of record and rule on the future of the Node repository.

Evidence: this `ISSUES.md` is the register of record (ruling C2), and the Node repo is a reference rewrite, not a target (ruling C1 as amended by A2). Both are written in the `DECISIONS.md` section on this same branch.

Status: Closed

### C-19: Deploy FTPS time-out diagnosis

- **Deliverables:** One diagnosis record that names which side the deploy fault sits on — the GitHub-to-host path or the host server — built from three checks, ending in one route ruling for the owner: keep the current FTPS deploy with the rerun practice, press Hostinger to lift a limit, or change the deploy route.
- **Functionalities:** The fault on record: four "Deploy to Hostinger" runs failed on their first attempt with the same shape — every FTPS attempt in the run timed out on the control socket (about 30 seconds each), no connection was made, and no files synced; each of the four then succeeded on a rerun with no change. The runs: 51481970901 (S1-03 close-out merge), 51489974492 (S1-08 close-out merge), 51491991394 (S1-09 close-out merge), and 51508789707 (S1F-01 close-out merge), all on Dec 23, 2026. Other deploy runs in the same period passed on their first attempt, including one code-bearing run (51508077654, the S1F-01 build, which synced one file). The workflow file (`.github/workflows/deploy.yml`) already carries `workflow_dispatch`, so manual runs need no workflow edit; each run itself holds three FTPS attempts with 30-second waits. The likely cause, unproven: Hostinger throttling or limiting new FTPS connections from GitHub datacenter addresses; the S1-13 record found the same kind of host-side refusal for GitHub calls over HTTP. No host-side log has been read.
- **Data structures and algorithms:** No code and no algorithm. The record is a table: one row per check run, with the time, the side tested (GitHub run or Mac connection test), and the result.
- **Testing:** Three checks. Check one: run the deploy workflow manually five times across one day through `workflow_dispatch`; count the first-attempt passes (a run passes when its first FTPS attempt connects; the run's own later attempts do not count). Check two: at the same times as check one, test the host FTPS port from the owner's Mac — a connection test only, no login, no file moved — and record whether the door answers. Check three: send Hostinger support the four failure timestamps; ask for the host-side FTP log lines for those times and the plan's limit on FTP connections. The rerun of run 51508789707 (attempt 2, succeeded Dec 23, 2026, 10:34 PM CT, 0 files synced, server state already matched at 557 local and 557 server files) stands as the first data point for the pattern, not as one of the five check-one runs.
- **Criteria / pass test:** Profile: Admin Owner. Closes when the three checks are run, the record names the side the fault sits on under the decision lines below, and the owner rules the route. Decision lines, fixed in advance: (a) if GitHub runs fail while the same-time Mac tests pass, the path is the cause and host throttling of GitHub addresses stands proven in practice — the route ruling then asks Hostinger to lift the limit, and if it cannot, the deploy route changes to a host-pull route (the pattern cfornesa.com already uses, where the host pulls from GitHub and the blocked path is not used); (b) if both sides fail at the same times, the host server is the cause — the fix runs through Hostinger support, and a route change gains nothing; (c) if all five GitHub runs pass on the first attempt, the fault stands as rare load — the rerun practice stays, and this entry closes with that finding. Goes back to the owner without a close if the checks cannot separate the two sides.
- **Ramifications:** Until this entry closes, every merge keeps the standing practice: watch the deploy run, and on a control-socket time-out failure, rerun it once on the owner's ruling. The real risk the entry guards: a code-bearing merge whose deploy fails and waits unnoticed. Nothing in this entry changes the workflow, the host, or any live file; a route change, if ruled, is its own later entry. The Node.js 20 deprecation warnings on the workflow's actions are a separate matter and stay out of this entry.

Superseded by C-20 (Deploy route switch to host-pull). Owner ruling, Dec 25, 2026 (Choice B): the diagnosis runs do not run, because the host-pull route removed the FTPS path the diagnosis was about. This entry closes on that ruling.

Status: Closed

### C-20: Deploy route switch to host-pull

- **Deliverables:** A switch of the deploy route for augmenthumankind.com from the GitHub Actions FTPS push (`SamKirkland/FTP-Deploy-Action` in `.github/workflows/deploy.yml`) to Hostinger's Git deployment, where the host pulls the repo itself — the route the owner's cfornesa.com site already uses on the same Hostinger account, proven live through Dec 22, 2026. The switch ships with a proof record: panel setup facts, two test deploys, and a full file compare after each.
- **Functionalities:** Why now, on record: five "Deploy to Hostinger" runs failed on their first attempt on Dec 23, 2026 with the same FTPS control-socket time-out (runs 51481970901, 51489974492, 51491991394, 51508789707, 51511437650; all five passed on rerun). The diagnosis entry C-19 holds the record for the first four runs; the fifth run stands on GitHub issue #44 as a comment. The owner ruled the route change on Dec 23, 2026 without waiting for the diagnosis to finish, because the failing path leaves the chain entirely under host-pull: no GitHub job connects to the host. The planned sequence: (0) a ruled workflow edit removes the push trigger from `deploy.yml` and keeps `workflow_dispatch`, so the GitHub route stops firing on merges (in the event, that edit's merge fired no run, because the merge commit already held the edited file; the old route's last firing was the C-20 planning merge, run 51515869908, which succeeded); (1) a read-only panel pass records the site's current Git deployment state in hPanel; (2) with the owner's approval at the step, connect the repo in hPanel — branch `main`, and the deploy target mapping confirmed in the panel before any deploy: the repo's `public/` folder is what must land in `public_html`, and no repo-root file may land in the web root; (3) a documents-only merge as the first host-pull test deploy; (4) a full file compare by the S1-01 manifest method (names and hashes, both directions); (5) one small code merge as the second test deploy — the next Slice 1 fixes build may serve as this merge if it is ready in time; (6) only after both proofs pass, retire the FTPS workflow by a ruled change. The `.env` file sits one level above `public_html` and is not in the repo, so the pull route cannot touch it; the panel step must still confirm the pull leaves it in place.
- **Data structures and algorithms:** No app code and no algorithm. The compare reuses the S1-01 method: SHA-256 manifest of the repo's `public/` tree against the host state, both directions, zero mismatches to pass, with one named exception: the host-only deploy state file .ftp-deploy-sync-state-public.json, which the FTPS route keeps on the host and which has no repo counterpart. The S1-01 manifest pass found it as the only host-only file.
- **Testing:** The two test deploys above, each followed by the full compare and by fetches of https://augmenthumankind.com/ and https://augmenthumankind.com/user/login (expect 200 and 200). The panel deployment for each test must show Completed and Current, the marks the cfornesa.com route uses. If a compare shows any mismatch, stop: the FTPS route's push trigger is restored by a ruled edit and the switch pauses for a ruling. Panel actions that change state (connecting the repo, the first deploy) wait for the owner's approval at each step; read-only panel reads do not.
- **Criteria / pass test:** Profile: Admin Owner. Closes when two merges have deployed by the host-pull route, each panel deployment shows Completed and Current, each file compare matches in full, both live pages return 200 after each deploy, and the owner rules the FTPS workflow retired. The workflow file itself is removed or left disabled only under that final ruling; nothing is deleted before it.
- **Ramifications:** During the test window the GitHub route is paused, not deleted, so a failed switch rolls back by one ruled edit. C-19 keeps its record role; its five-run check is cancelled by this switch, and its Hostinger support ask stays only if the owner still wants the cause named. Every later merge in all slices deploys by the new route once this entry closes, so Wave 1 builds after the switch no longer depend on the FTPS path. The Node.js 20 deprecation warnings on the old workflow's actions lapse with the old route and need no fix.

Status: Closed

### C-21: OpenRouter unset-value crash fix

- **Deliverables:** A fix in `public/app/lib/ai/AiProviderClient.php` that turns an unset or false `PUBLIC_SITE_URL` or `SITE_TITLE` into an empty string before any use, at the OpenRouter header build in both `generate()` and `describeImage()`.
- **Functionalities:** A missing optional value sends no header instead of crashing. Behaviour does not change when both values are set.
- **Data structures and algorithms:** No data structure or schema change. Evidence: both methods read the values with a `$_ENV[...] ?? getenv(...) ?? ''` pattern (`generate()` at about lines 147 to 153, `describeImage()` at about lines 656 to 662, at pin `fa3d50c6`). When a value is unset, `getenv` returns false, false passes the not-empty-string check and `trim(false)` fails with a TypeError, because the file uses strict types. A local reproduction stands in the S3-03 entry evidence in this file (the local setup note that records the `trim()` TypeError text, with `SITE_TITLE` unset), and the S3-04 entry notes the same fault again.
- **Testing:** Value unset, value set and value empty, for both methods, at code or local test level. No live AI run is part of this entry unless a later prompt names one.
- **Criteria / pass test:** Profile: Admin Owner, because generation is an admin surface. Closes when both methods pass all three cases and the headers sent with both values set are unchanged.
- **Ramifications:** The live effect is UNCHECKED: the live site may set both values.

**Evidence (Dec 25, 2026, build record on branch `build/c21-openrouter-unset`, from pin `f2ab7182a58bb827358ead301c1bcc67e1f1f30f`; GitHub issue #60):**

- ISSUES.md rule (standing): this file is updated in the same commit as the code. The status line stays Open on this branch; the close-out that flips it to Closed rides the merge starter, after Muse verifies the build. Every later starter for this entry notes this rule in its own text.
- **Deliverables:** Files changed: `public/app/lib/ai/AiProviderClient.php`, `tests/ai-provider-client.php` and `docs/ISSUES.md`. In the two OpenRouter header blocks (`generate()` and `describeImage()`), a `PUBLIC_SITE_URL` or `SITE_TITLE` value that is not a string becomes an empty string before use. The file had no helper for this, so the one-line check is repeated at each of the four reads.
- **Functionalities:** An unset value sends no header and the request is sent. A set value is trimmed and sent as before; an empty value sends no header as before. No other header, request body or vendor path changed.
- **Data structures and algorithms:** No data structure, schema or config key change.
- **Testing:** 12 cases added to the existing suite (both methods, both values, each unset, set and empty; the other value stays set in each), captured with the suite's Guzzle mock handler, so no request left the machine. On the pinned client code: 25 passed, 4 failed, the four failures being the four unset cases, each with the `trim()` TypeError. On the branch: 29 passed, 0 failed. `scripts/run-tests.sh` on the branch: 17 suites passed, 0 failed, 0 skipped. `php -l` on the changed PHP file: no syntax errors. PHP 8.5.5.
- **Criteria / pass test:** Both methods pass all three cases for both values. The set and empty cases pass on both the pinned code and the branch.
- Live effect stays UNCHECKED: no live AI run was made.

Status: Closed

### C-22: MySQL 9.6 setup script fix

- **Deliverables:** A changed `scripts/setup-database.php` that completes on MySQL 9.6 in its default strict mode with no `sql_mode` workaround.
- **Functionalities:** A fresh setup runs to its last step. An existing database that already ran the script stays valid, and a re-run stays idempotent.
- **Data structures and algorithms:** Find every statement in the setup script that gives a TEXT or BLOB column a literal default and change its shape. Evidence: at pin `fa3d50c6` the script applies `ALTER TABLE` statements that set a TEXT column with `DEFAULT ''` (`footer_credit` at about line 802, `copyright_line` at about line 818). MySQL strict mode rejects a default value on a TEXT column (error 1101). The S3-03 entry evidence in this file records that the script stops on MySQL 9.6 in strict mode with error 1101 on the `footer_credit` default, and that the local run used `sql_mode=NO_ENGINE_SUBSTITUTION` as a workaround.
- **Testing:** One fresh database on MySQL 9.6 in strict mode, a full script run to its last step, plus one re-run on the same database.
- **Criteria / pass test:** Profile: Admin Owner. Closes when the fresh run and the re-run both reach the last step in default strict mode.
- **Ramifications:** Schema dual-ship applies to any schema change the fix makes: a dated file in `docs/migrations/` and a probe-guarded step in the script. `schema.sql` stays frozen.

Evidence (build record, Dec 25, 2026, branch `build/c22-mysql96-setup` from `53813e2`):

- Sweep at the pin: `scripts/setup-database.php` (inline SQL and every SQL file it loads: `schema.sql`, `migrations/2026-06-14-platform-assimilation.sql`, `docs/migrations/2026-06-18-operational-hardening.sql`, `docs/migrations/2026-07-13-art-piece-version-media-refs.sql`, `docs/migrations/2026-07-01-site-theme-snapshots.sql`, `docs/migrations/2026-07-01-site-theme-code.sql`, `scripts/add-post-sections-table.sql`, `seed_homepage.sql`, `seed_phase2_pages.sql`). Two statements give a TEXT or BLOB column a literal default: `scripts/setup-database.php` line 802 (`footer_credit`) and line 818 (`copyright_line`). None in the loaded SQL files.
- Same shape, outside this entry: `migrations/2026-07-06-footer-credit-text.sql` line 8 and `migrations/2026-07-06-copyright-line-text.sql` line 8. The script does not load them. Not changed; running either by hand in strict mode would meet error 1101.
- Shape chosen: `TEXT NOT NULL DEFAULT ('')`, an expression default (MySQL 8.0.13 or later). An insert that omits the column still stores an empty string. The step probe is unchanged: a column already TEXT is skipped.
- Files changed: `scripts/setup-database.php`, `docs/migrations/2026-12-25-site-settings-text-expression-defaults.sql` (new), this entry. `schema.sql` unchanged.
- Server: local MySQL 9.6.0, `--no-defaults`, loopback only. `sql_mode` (global and session): `ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION`, the 9.6 default. No run changed it.
- Databases, both new and left in place: `ah_c22_20261225012035` (branch) and `ah_c22_pin_20261225012035` (pin). No production connection.
- Run 1b, pin copy: stopped after step 35 of 37, at the `footer_credit` step, with error 1101.
- Run 1, branch, fresh: exit 0, 37 of 37 steps, last step `copyright_line VARCHAR→TEXT (2026-07-06)`.
- Columns after Run 1: both `text`, not nullable, default `''` (`DEFAULT_GENERATED`). The singleton row (id 1) reads `''` in both; it was inserted before the widening steps, so a second row (id 2) omitting both columns was also inserted in a rolled-back transaction: `''` in both, length 0.
- Run 2, re-run on the Run 1 database: exit 0, steps 36 and 37 report already applied. Run a second time with a snapshot of all 590 column definitions before and after: identical. Steps 14, 16, 19 and 21 (data backfills) report applied on each run.
- Tests: `scripts/run-tests.sh` 17 suites passed, 0 failed, 0 skipped. `php -l scripts/setup-database.php`: no syntax errors. PHP 8.5.5, Node 24.15.0.
- Not checked: a database whose columns were widened under a looser `sql_mode` (the earlier local workaround). The step skips any column already TEXT, so whether such a column has a default is not verified here.
- Algorithm impact: not applicable.

Status: Closed

### C-23: Signed-out piece routes: piece status filter

- **Deliverables:** A status filter on the public piece record route and versions route.
- **Functionalities:** The public routes return a piece and its versions only when the piece status is the public status (`active`). A draft or otherwise non-public piece answers the same as a missing piece, with no prompt, code or version data. Admin and signed-in owner surfaces do not change.
- **Data structures and algorithms:** A query or check change, no schema change. Evidence: the S3-01 evidence record in this file, item 2b, read from code at pin `080f36b8` and still standing at `fa3d50c6`: the public piece record and versions routes return non-draft version rows, `prompt` included; their piece lookup excludes deleted pieces and does not filter on piece status. Only piece 124, an active piece, was tried live.
- **Testing:** Signed out: one active piece still returns in full, and one non-public piece returns nothing. The admin view of the same non-public piece still works.
- **Criteria / pass test:** Profiles: Signed-out Visitor first, Admin Owner second. Closes when both signed-out cases and the admin view pass.
- **Ramifications:** `PlatformArtPiece::find()` may serve other callers, so the build checks them before changing it. Public URLs of active pieces must not break.

- **Build record:** `public/app/controllers/ApiController.php` checks
  `status === 'active'` in `artPiece` and `artPieceVersions`, using the
  existing 404 response for any other status. `PlatformArtPiece::find()`
  remains unchanged. Its callers include the two API routes, public piece,
  collection, immersive and embed surfaces, shared collection thumbnail
  lookup, and 15 admin calls.
- **Local HTTP proof:** A disposable MySQL database held active piece 101
  and draft piece 102, each with a version containing a prompt and code.
  Signed-out `GET /api/art-pieces/101` returned 200 with the full
  `artPiece` including its version and code. `GET /api/art-pieces/101/versions`
  returned 200 with `artPiece` and `versions`, including the seeded code.
  Both `GET /api/art-pieces/102` and
  `GET /api/art-pieces/102/versions` returned 404 with
  `{"error":"Not found"}`, byte identical to the corresponding requests
  for missing piece 999. Authenticated `GET /admin/pieces/102/versions`
  returned 200 with the draft piece and version link. The linked
  `GET /admin/pieces/102/versions/202/edit` returned 200 with the seeded
  prompt and code.
- **Runner:** Pin and branch each passed 19 suites, with 0 failed and 0 skipped.
- **Pull request:** [#72](https://github.com/cfornesa/augment-humankind/pull/72).
  [Tests](https://github.com/cfornesa/augment-humankind/actions/runs/51761545726)
  passed on commit `09ec333`.

- **Merge record:** Merge `4e32b79` passed the local runner (19/0/0) and [push Tests](https://github.com/cfornesa/augment-humankind/actions/runs/51762462297).

Status: Closed

### C-24: Generation conformance: renderer.roundRect

- **Deliverables:** A diagnosis record, an owner ruling on the shape, and then the build the ruling names.
- **Functionalities:** Step one names, from the runtime source, the full list of methods the renderer does provide, and names whether generated code is checked against that list anywhere today. Step two is a stop for an owner ruling between two shapes: (a) the runtime gains a `roundRect` method that matches the canvas meaning of the name, or (b) generation is barred from calling methods outside the provided list, by contract text plus a save-time check. The build follows the ruling; this entry does not pick the shape.
- **Data structures and algorithms:** To be named after the ruling. Evidence: the S3-06 evidence record in this file: piece 125 does not run; its generated code calls `renderer.roundRect`; the live C2.js runtime does not provide that method; the preview and the piece page show "TypeError: renderer.roundRect is not a function"; its thumbnail capture failed for the same reason. A search of the repo code at `fa3d50c6` finds no use of `roundRect`.
- **Testing:** Piece 125 is the test case. Pieces 114 and 124 still run unchanged.
- **Criteria / pass test:** Profiles: Curious Visitor first (a public piece must run), Admin Owner second. Closes when the ruling is recorded, the build follows it, and piece 125 runs or its stored code is corrected by a step named in this entry record.
- **Ramifications:** Must not break: pieces 114 and 124. The S3-06 record shows piece 125 as a draft.
- **Diagnosis record** (Dec 25, 2026, read at `44ae2db`; no code changed, nothing run in a browser, live database not read):
  - **Renderer source.** The object is `new c2.Renderer(canvas)` from the third-party library c2.js 1.0.9, not from repo-authored code. Repo copy: `public/assets/vendor/piece-runtime/c2/c2.min.js`. Live surfaces load `https://cdn.jsdelivr.net/npm/c2.js@1.0.9/dist/c2.min.js` (`public/assets/js/piece-runtime.js:2179`). The vendored copy was read; it was not byte-compared with the CDN file. No repo code adds to or patches the renderer.
  - **Method list.** 63 prototype methods plus `constructor`. The minified file is one line, so every definition is on line 1; the number after each name is its character position on that line. Read with `Object.getOwnPropertyNames(c2.Renderer.prototype)` in Node.
    constructor@58643, size@59305, background@59383, on@59428, off@59477, onMouse@59523, mouseover@60540, mouseout@60572, mousemove@60602, mousedown@60734, mouseup@60786, click@60834, dblclick@60863, draw@60898, loop@60936, animation@61008, alpha@61293, clear@61329, stroke@61591, lineWidth@61684, lineCap@61722, lineJoin@61756, lineDash@61792, dashOffset@61881, fill@61925, point@62010, line@62395, arc@62845, polyline@63264, spline@63513, sector@63620, circle@64167, ellipse@64526, triangle@64717, rect@65391, quad@65738, polygon@66335, cell@66665, quadraticBezier@67072, bezier@67327, beginPath@67539, moveTo@67576, lineTo@67613, quadraticBezierTo@67650, bezierTo@67716, endPath@67778, fontStyle@67888, fontWeight@67932, fontSize@67978, fontFamily@68020, font@68066, textAlign@68174, textBaseline@68212, measureText@68256, text@68312, save@68410, restore@68437, translate@68470, rotate@68513, scale@68546, setTransform@68581, transform@68646, image@68705, dataURL@68756.
    The instance also exposes plain properties, among them `canvas` and `context` (the raw 2D context).
  - **`roundRect`.** Absent from the list and from the vendored file. A case-insensitive search of the whole repository finds it only in `docs/ISSUES.md` (this entry and the S3-06 evidence record): no hit in code, templates, prompts or contract documents. The S3-06 record quotes the error but not the call as written.
  - **Check inventory.** No check compares generated code with the method list at any point.
    - Generation prompt: `public/app/helpers/art-piece-generation.php:508-510` (`c2`) and `:532-534` (`c2_interactive`) list renderer calls and a "NEVER use" list. Neither says only listed methods may be called, neither names `roundRect`, and nothing enforces the text. Refine reuses these rules (`art_piece_refine_system_prompt`, `:1705`).
    - Contract: `docs/c2js-runtime-contract.md` says nothing about renderer methods.
    - Save time: `art_piece_preflight_code` (`:1256`; C2 rules `:1265-1282`) is a regex denylist (easing helpers, input helpers, raw image APIs). It does not check method names. It runs from `PiecesAdminController.php` at lines 159 (templates), 187 (create), 352 (edit, only when code changed), 1353 (generate), 1514 (generate save), 1753 (regenerate) and 2406 (refine attempt).
    - Save paths with no preflight at all: `versionStore` (`:496`), `versionUpdate` (`:537`), `versionFork` (`:598`) and `refineSave` (`:2566`).
    - Publish time: none. `setStatus` (`:420`) changes the status only.
    - Run time: no conformance check. The failing call throws and the error is shown in the piece's banner (`piece-runtime.js`, `showPieceError`); contract rule E3 records that an immersive collection wall only logs it.
  - **Storage.** Code is stored in `art_piece_versions` (`html_code`, `css_code`, `generated_code`), one row per version; `art_pieces.current_version_id` names the current one. The piece page and embed load it through `EmbedController::loadPieceVersion` (`EmbedController.php:123`; current version unless a version is requested, first listed version as a fallback), and `piece_render_document` (`piece-render.php:32`) passes `generated_code` as `PIECE_CODE` to `piece-runtime.js`, which runs it (`runPieceCode`, `:1429`). The admin edit and generate previews run the code in the form's `generated_code` field through `admin-piece-capture.js` and the same runtime. So a correction to piece 125 touches `generated_code` on its current version: the edit form (`update`) makes a new version, makes it current and runs preflight; the version editor (`versionUpdate`) overwrites in place with no preflight. Its thumbnail then needs a new capture.
  - **Shape (a): add `roundRect` to the runtime.**
    - Meaning to settle with the ruling: the canvas `roundRect(x, y, w, h, radii)` only adds to the current path and paints nothing. C2's `rect` paints at once. In C2 terms the canvas meaning needs `beginPath()`, `roundRect()`, `endPath()`; `renderer.fill(color)` sets the style and does not paint. A path-only method would leave a lone `renderer.roundRect(...)` call drawing nothing. How piece 125 calls it was not read.
    - Files: a prototype addition (the library is third party), applied in `piece-runtime.js` (`bootC2`), `immersive-gallery.js` (`loadC2Runtime`, including its early return when a view has already loaded c2), and the ZIP export in `piece-render.php` (inline call at `:2998`, runtime bundle near `:6483`); the prompt lines above; the contract; a test.
    - Size: small, about 20 to 40 lines of code in three or four files, plus documents and a test.
    - Risk: a missed load site leaves one surface broken; the repo then owns an extension a library upgrade could collide with; it relies on the browser's native `roundRect`; it fixes this one name only, so the next invented method fails the same way.
    - Piece 125: the intent is that it runs as stored. Not verified, since its code was not read: a different call form or a second missing method would still fail. Pieces 114 and 124 are untouched if the addition only defines a missing method.
  - **Shape (b): bar methods outside the list, by contract text and a save-time check.**
    - Files: `art-piece-generation.php` (prompt text and a C2 allowlist check in preflight), `docs/c2js-runtime-contract.md`, `tests/art-piece-generation.php`; `PiecesAdminController.php` as well if the four unchecked save paths are to be covered.
    - Size: medium, about 60 to 100 lines of code plus tests.
    - Risk: a static text check can miss aliased, passed-along or bracket-notation calls, can reject valid code, and does not see calls made through `renderer.context`. Adding preflight to the unchecked paths can reject older code that already works (the concern noted at `PiecesAdminController.php:346-351`). Generation retries may rise.
    - Piece 125: stays broken, because its stored code still calls the barred method. It needs one extra step: rewrite that call (by hand in the edit form, or by AI Refine) to listed calls, save as the current version, and recapture the thumbnail.
  - **Shape (c), suggested by the code: add one `roundRect` rule to the existing C2 denylist** and add the name to the "NEVER use" prompt lines.
    - Files: `art-piece-generation.php`, its test. Size: very small, under 10 lines.
    - Risk: catches this one name only, not other invented methods; the same unchecked save paths and aliasing gaps as (b). It does not meet the entry's wording of (b), which bars every method outside the list.
    - Piece 125: stays broken and needs the same extra correction step as (b).
  - **Ruling received.** On Dec 25 the owner chose (a), with (a2) paint-at-once behaviour.
- **Diagnosis pull request:** [#73](https://github.com/cfornesa/augment-humankind/pull/73), merged at `a5b7f35e`.
  [Tests](https://github.com/cfornesa/augment-humankind/actions/runs/51763871938)
  passed on commit `2f08d0d`. The local runner on the pin `44ae2db` passed
  19 suites, with 0 failed and 0 skipped.

- **Build record** (Dec 25, 2026), [pull request #74](https://github.com/cfornesa/augment-humankind/pull/74):
  - The owner chose a guarded runtime method that paints immediately like C2's
    `rect`. `public/assets/js/piece-runtime-extension.js` adds it only when
    absent, using the canvas path's radius handling and the renderer's fill and
    stroke settings. The vendored library remains unchanged.
  - Load sites are `public/assets/js/piece-runtime.js` (public piece, embed,
    admin preview and thumbnail capture via `piece_render_document`),
    `public/app/views/immersive/piece.php`,
    `public/app/views/immersive/collection.php` and
    `public/assets/js/immersive-gallery.js`. The latter two templates and the
    gallery load C2 from the CDN. `public/app/helpers/piece-render.php` handles
    export imports and bundles, including the site extension alongside the
    vendored C2 copy.
  - Pin and branch runners each passed 19 suites, 0 failed, 0 skipped.
    `three-runtime-consistency` checks painting calls and preservation of an
    existing method. Existing runtime consistency cases passed. No stored
    pieces were changed, including 114 and 124.
  - Local pixel proof used a synthetic C2 version with
    `sonic_params: {"extras":{}}` and `piece_render_document`. Its sketch
    constructed `new c2.Renderer(canvas)`, set fill to red and stroke to false,
    and called `roundRect(100, 100, 200, 100, 30)`. A local PHP server served
    the generated document and the actual runtime and extension, mapping the
    C2 CDN URL to the vendored copy for the test. Headless Chromium ran with
    `--no-sandbox --disable-gpu --virtual-time-budget=8000 --dump-dom`.
    A document script sampled `getImageData` at (200,150), (130,100), and
    (100,100), and checked the error banner. The samples were respectively
    [255,0,0,255], [255,0,0,255], and [0,0,0,0], with no error banner.
  - Post-merge live check remains owed. Run piece 125 in the admin preview after
    deployment and confirm it runs cleanly. This build did not read the live
    database or run piece 125.

Merge: dbe741bd; PR Tests and push Tests (51825126775) green; runner 19/0/0; piece 125 admin preview runs clean.

Status: Closed

### C-25: Rule E3 hidden-error warning test

- **Deliverables:** A test record that states, for the piece page, the preview and the immersive wall, whether a failure to start is visible to a visitor or hidden. No fix.
- **Functionalities:** Place one piece that fails to start, by a named and reversible test setup, where the immersive collection wall shows it. Remove the test setup at the end and record the removal. A surface that hides the failure is named as a finding; any fix is a later entry ruled by the owner.
- **Data structures and algorithms:** No code or schema change. Evidence: `docs/c2js-runtime-contract.md` rule E3 says a piece must not count on its error message being seen on every surface. Slice 2 records state that the warning is untested, because piece 124 stands in no public collection and only a piece that fails to start tests it.
- **Testing:** Load the failing piece on each of the three surfaces and record what a visitor sees.
- **Criteria / pass test:** Profile: Curious Visitor. Closes when all three surfaces are recorded and the test setup is removed with the removal recorded.
- **Ramifications:** A test only entry. The setup must not alter or delete an existing piece or collection beyond what it reverses.

- **Local test record, Dec 25, 2026:** Owner chose C. Ran only on the local PHP instance at `http://127.0.0.1:38879`, pinned to `89f98dba1e2709990b6d04e06b2ca751112959d4`. No live host, session or database was used. Disposable MySQL database: `c25_e3_disposable`. Local admin created for this run. Piece ID 1, `C-25 E3 local test`; collection ID 1, `C-25 E3 local test collection`, held only that piece in a 1 × 1 wall.
- **Failing sketch:** `window.sketch = ({ c2, canvas, startFrame }) => { const renderer = new c2.Renderer(canvas); startFrame(() => { renderer.noSuchMethodE3(); }); };`
- **Piece page — pass:** Visitor sees `TypeError: renderer.noSuchMethodE3 is not a function` and a runtime stack in the piece banner. The failure is visible.
- **Admin preview — pass:** Visitor sees `TypeError: renderer.noSuchMethodE3 is not a function` and a runtime stack in the preview canvas. The failure is visible.
- **Immersive collection wall — finding:** Visitor sees a black, silent still frame in the wall slot, with no error or warning text. The real wall renderer ran; the browser console alone logged `Progressive slot 0 (C-25 E3 local test, c2) frame handler error:` with the TypeError. This confirms the E3 warning that the message may be hidden on a surface.
- **Reorder context:** The creation form calls the sort rewrite for all active rows. It renumbers when gaps or duplicates exist and may move timestamps on changed rows. Here every row was local test data and each table had only its new row. No live data was touched.
- **Removal verified:** Used the local admin delete actions, then permanently removed only the two marked test rows from the disposable database. Counts for piece ID 1, collection ID 1, its membership and the piece versions were all zero. The piece page and wall returned 404 after the admin deletes. The disposable database was discarded after this record was written. No fix was built.

- **Merge record:** `7e8de2bd5e9db8124bcd43c1489f8c4b03d4cbfd`; merged-tree run: 19 passed, 0 failed, 0 skipped.

Status: Closed

### C-26: C2 form canvas aria-label

- **Deliverables:** An accurate `aria-label` on the canvas the piece form emits for a C2.js piece.
- **Functionalities:** A screen reader names the piece canvas accurately. No other attribute changes. The template itself does not change. The label wording is ruled by the owner before the build starts: (a) one generic label for every form-published piece, candidate text "Interactive artwork canvas", or (b) a label built from the piece title. Copying the template text onto every piece is not an allowed shape, because it would describe most pieces wrongly.
- **Data structures and algorithms:** Emitted HTML only, no schema change. Evidence: the C2.js template canvas carries `aria-label` "A circle that follows the pointer" (`docs/templates/c2js-piece/piece.html`, line 4). That text describes the template sample only. The piece form stores its own canvas element for C2.js pieces in place of the template HTML (S2-04 evidence record), so form-published C2.js pieces carry no label. The same canvas element is also written by version-form.php and PiecesAdminController.php; the build covers every place that writes it.
- **Testing:** A publish-path check at code level, plus one live read of a form-published C2.js piece page (a form-published C2.js piece; an existing piece serves only after it is saved again through the form, because its stored canvas does not change on its own) that finds the ruled label in the served page.
- **Criteria / pass test:** Profiles: Curious Visitor, including screen reader users. Closes when the ruled label is emitted on the publish path and found in the live read.
- **Ramifications:** Reserved owner decision: the label wording, generic or built from the piece title. The build prompt asks for the ruling before the build starts.

- **Build record (Dec 25, 2026):** Owner chose (b): `Interactive artwork: ` followed by the piece title, or `Interactive artwork canvas` when there is no title. The template sample label is not copied. No stored piece was changed or saved in this build.
- **Writer map at pin `b11d03c2`:** `public/app/views/admin/pieces/form.php:647` writes `<canvas id="piece-canvas"></canvas>` from the C2 branch, with title in `$piece['title']`; its JS assignment at line 1291 has `titleField.value`. `public/app/views/admin/pieces/version-form.php:117` writes the same canvas with `$piece['title']`; its JS assignment at line 171 uses the existing piece title. `public/app/controllers/Admin/PiecesAdminController.php:737` returns the same canvas for managed C2 HTML; the save callers now pass the submitted or existing piece title.
- **Escaping and publish proof:** Both PHP form writers and the controller use `e()` (HTML special characters, `ENT_QUOTES`, UTF-8) for the label. The form textarea escapes the HTML again for its own context. Both JS writers set the label through `setAttribute` and serialize with `outerHTML`; the version title is safely JSON encoded for the script. The controller replaces submitted managed HTML on save, using the title for create/update and version saves. Executed the three PHP writers with a title, an empty title and a title containing quotes, markup and ampersands; parsed each result as HTML and verified the label and the two intended attributes. JS uses the same label branches and DOM serialization.
- **Runner:** Pin and branch `scripts/run-tests.sh` each returned 19 suites passed, 0 failed, 0 skipped.
- **Pull request:** [#76](https://github.com/cfornesa/augment-humankind/pull/76).
- **Merge step live read:** After deploy, save piece 124 again through the form with no field changed, then confirm its served page shows the ruled label. Stored canvases change only when their piece is saved again through the form, by design. This build does not re-save any piece.

- **Merge close-out.** Merge `a3aac4199da7d59ee97864ec78549ff430d25a87`. [PR Tests](https://github.com/cfornesa/augment-humankind/actions/runs/51829979983) and [main Tests](https://github.com/cfornesa/augment-humankind/actions/runs/51831016935) passed. Signed-out piece 124 showed `Interactive artwork: C2.js template sample`.

Status: Closed

### C-27: Hard purge of soft-deleted pieces: diagnosis only

- **Deliverables:** A diagnosis record. No build and no delete of any live row.
- **Functionalities:** The record names: (a) whether the live database carries the `art_piece_versions_piece_id_fk` constraint with its cascade, read by a read-only check of the live schema, because a migration file in the repo is not proof that the live schema matches it; (b) every other table that holds a row tied to a piece (collection membership, comments, media or thumbnail ties, audit rows and any foreign key that references `art_pieces`), and for each one whether a cascade, a SET NULL or no rule governs a hard delete; (c) the fact that `art_pieces.current_version_id` names a version row and carries no foreign key in the migration, and what that means for a purge order; (d) the exact rows, by table and count, that a purge of the pieces now marked deleted would remove, read from the live database by a read-only check; (e) a proposed purge shape that uses the existing `hardDelete()` path or names why a new path is needed, with child rows removed before or by cascade with the piece row.
- **Data structures and algorithms:** No change. Evidence: the S3-01 gap G4 line, that no `CREATE TABLE` for `art_pieces` or `art_piece_versions` is in the repo, is wrong, and the S3-05 evidence record in this file already corrected it. Both statements stand in `migrations/2026-06-14-platform-assimilation.sql` (`art_pieces` at about line 409, `art_piece_versions` at about line 428). The versions table declares `art_piece_versions_piece_id_fk`, `FOREIGN KEY (art_piece_id) REFERENCES art_pieces(id) ON DELETE CASCADE` (about line 446). Slice 3 added three reference image columns to `art_piece_versions`, so a cascade delete of version rows would remove their reference images with them. `PlatformArtPiece::hardDelete()` exists (`public/app/models/PlatformArtPiece.php`, about line 425) and deletes the piece row; a repo search finds no caller. Piece Delete today is `PlatformArtPiece::softDelete()`: it only marks the piece, its version rows and their images stay, the history no longer opens, and Trash has no purge for pieces.
- **Testing:** Read-only checks of the repo, the live schema and the live rows.
- **Criteria / pass test:** Profile: Admin Owner. Closes when the record stands and the owner rules whether a purge build follows.
- **Ramifications:** Data safety: this entry deletes nothing, and no later purge step may delete a row this diagnosis did not name. Any purge build is a later entry, and it names its exact rows before it runs.

**Diagnosis record (Dec 25, 2026).** Branch `build/c27-purge-diagnosis` from `90df8ac662fc6905a0ec3bc67b3de99643322837`. Nothing was deleted or changed. No code, migration or suite was edited. The live database received `SELECT` statements only.

**Gate 0.** Remote main was at the pin. This file counted 66 entries, 52 Closed, 14 Open, with C-27 Open. `scripts/run-tests.sh` at the pin: 19 suites passed, 0 failed, 0 skipped. The two `DECISIONS.md` REVIEW REQUIRED checkpoints (piece 122 hand acceptance; mic-sequence acceptance on pieces 122, 109, 107) are deferred for this work by the owner's Dec 24, 2026 ruling and are carried forward unchanged.

**Part 1: repo side.**

- The evidence above holds. `art_pieces` is created at line 409 and `art_piece_versions` at line 428 of `migrations/2026-06-14-platform-assimilation.sql`, and `art_piece_versions_piece_id_fk` with `ON DELETE CASCADE` is at line 446. The three reference image columns come from `docs/migrations/2026-12-24-art-piece-version-reference-image.sql`.
- `art_pieces.current_version_id` is a nullable `INT` with no foreign key. Deleting the piece row needs no prior change to it: the column goes with the row, and the database removes the versions by cascade. A purge that deleted version rows first would leave the pointer naming a missing row until the piece row went, so the piece row goes first.
- `PlatformArtPiece::hardDelete()` (line 425) runs one statement, `DELETE FROM art_pieces WHERE id = ?`. A search of the repo finds no caller. It does not check `deleted_at`, so it would delete an active piece. It runs no statement for collection membership, comments, thumbnail media or the migration map; only database cascades reach other tables.
- Also found: no admin route or controller calls `PlatformArtPiece::trashed()`, `trashedCount()` or `restore()`. A deleted piece is not listed or restorable from the admin screens.

| Table or tie | How it names a piece | Rule on a hard delete of the piece |
| --- | --- | --- |
| `art_piece_versions` | `art_piece_id` | Cascade |
| `art_piece_categories` (created by `scripts/setup-database.php`) | `art_piece_id` | Cascade |
| `art_piece_version_media_refs` | `art_piece_version_id` | Cascade, through the version row |
| `platform_collection_items` | `item_type = 'art_piece'`, `item_id` | No rule (the only foreign key is to the collection) |
| `comments` | `item_type = 'art_piece'`, `item_id` | No rule (the `post_id` foreign key is dropped) |
| `media_files` (thumbnail) | `art_pieces.thumbnail_url = '/image/{id}'` | No rule. Text tie only |
| `audit_log_events` | `target_type`, `target_id`, `metadata_json` | No rule |
| `platform_migration_map` | `target_table`, `target_id` | No rule. No code in `public/` or `scripts/` reads the table |
| Page, post and collection text | Links such as `/pieces/{id}` | No rule |
| `reactions` | `post_id` only | Not piece-tied |

**Part 2: live side.** Route: hPanel phpMyAdmin, database `u276695328_augmentart`. Every query is listed at the end of this record.

(a) The live database carries `art_piece_versions_piece_id_fk` on `art_piece_versions.art_piece_id`, referencing `art_pieces.id`, with delete rule `CASCADE`.

(b) Live foreign keys on the piece-tied tables:

- `fk_art_piece_categories_piece`: CASCADE.
- `fk_art_piece_version_media_refs_version`: CASCADE.
- `fk_art_piece_version_media_refs_media` (to `media_files`): CASCADE.
- `art_pieces_owner_user_id_fk` (to `users`): SET NULL.
- `audit_log_events_actor_admin_identity_fk`: SET NULL. It names the actor, not a piece.
- `current_version_id` has no foreign key. `comments` has no foreign key on `post_id` or `item_id`. The database has no triggers.

One difference from the repo: the collection foreign key is named `fk_platform_collection_items_collection` live and `platform_collection_items_collection_id_fk` in the 2026-06-14 migration. Its rule is CASCADE from the collection and it does not govern a piece delete. No difference in delete rules was found on the piece-tied tables.

(d) Soft-deleted pieces: **8** of 119 piece rows (111 are not deleted). Ids **47, 55, 68, 74, 101, 102, 103, 120**. Each `current_version_id` names a version of its own piece, and no other piece points at one of these versions.

| Piece id | Deleted at | Version ids | Thumbnail media id (bytes) | Other rows |
| --- | --- | --- | --- | --- |
| 47 | 2026-06-14 | 104 | 48 (35,862) | collection item (collection 3); map row 186; map row 303 (version 104) |
| 55 | 2026-06-14 | 112 | none | map row 194; map row 311 (version 112) |
| 68 | 2026-06-16 | 131 | 72 (194,576) | none |
| 74 | 2026-06-19 | 137 | 87 (172,286) | none |
| 101 | 2026-07-04 | 220 | 168 (126,156) | none |
| 102 | 2026-07-04 | 221 | 169 (125,108) | none |
| 103 | 2026-07-04 | 222 | 170 (127,233) | none |
| 120 | 2026-07-16 | 278, 279, 280, 281, 282, 283 (279 to 283 are draft attempts) | 220 (1,499) | none |

| Table | Exact rows tied to the 8 pieces | How they would go |
| --- | --- | --- |
| `art_pieces` | 8: ids 47, 55, 68, 74, 101, 102, 103, 120 | Named delete |
| `art_piece_versions` | 13: ids 104, 112, 131, 137, 220, 221, 222, 278, 279, 280, 281, 282, 283. None holds a reference image | Cascade |
| `art_piece_categories` | 0 | Cascade |
| `art_piece_version_media_refs` | 0 | Cascade |
| `platform_collection_items` | 1: `collection_id` 3, `item_type` `art_piece`, `item_id` 47 (collection 3, "Hello To Me - Mistral Vibe", is not deleted) | Named delete |
| `comments` | 0 | |
| `audit_log_events` | 0 (every row has a NULL `target_type`, and no `metadata_json` contains `piece_id`) | |
| `media_files` | 7: ids 48, 72, 87, 168, 169, 170, 220 | Named delete, owner's choice |
| `platform_migration_map` | 4: ids 186, 194, 303, 311 | Kept in the proposal |

**File facts.** The 8 pieces point to no file path on disk. Seven have a `thumbnail_url` of the form `/image/{id}`, and the bytes are in `media_files.data` (782,720 bytes in total, each stored length equal to `byte_size`). `media_files` has no path column. Piece 55 has no thumbnail. No other use of the seven media ids was found: not as a numeric media reference, a media thumbnail value, a collection media item, or an `/image/{id}` or `/media/{id}` link in the text columns scanned. Media 48 is named `thumbnail.png`; the other six are named `piece-thumbnail.png`.

The deleted pieces' code also names library media: id 82 (pieces 101, 102, 103), ids 218 and 221 (piece 120). These are library items, not rows owned by a piece, and are **not** in the purge set. None of the 8 pieces' code names `/api/media/`.

No link of the form `/pieces/{id}` to any of the 8 was found in the 187 text columns scanned (16 tables; rows belonging to the deleted pieces were left out).

Related fact outside the purge set: 136 `media_files` rows are named `piece-thumbnail.png`, and a piece row names 58 of them. The other 78 cannot be tied to a piece from the columns read. **No purge gated on this record may delete any of them.**

**NOT CHECKED.**

- Text in database tables outside the 16 scanned (for example forms and form fields).
- Any use of the 78 unnamed thumbnail rows.
- The host's file system. No row points to a file, and the server disk was not listed.
- Copies outside the live database: host backups, downloaded ZIP exports, syndicated posts, and embeds or links on other sites.
- Whether a command-line PHP script can be run on the live host.

**Part 3: proposed shape. A record, not a build.**

Proposed: a **one-time, owner-approved statement set in phpMyAdmin**, with no code. `hardDelete()` is not used. Reasons: it has no caller, it reaches neither the collection row nor the thumbnails, it has no `deleted_at` guard, and calling it on the live site means shipping a new surface. Its one statement is the same piece delete as step 2.

1. Export the named rows from phpMyAdmin first, as the only way back.
2. Re-run Q05, Q08, Q10, Q11, Q13, Q15, Q19, Q20, Q25 and Q28. Stop if any id or count differs from the tables above.
3. In one transaction, in this order:
   - `platform_collection_items`: the row with `collection_id` 3, `item_type` `art_piece`, `item_id` 47. Expect 1 row.
   - `art_pieces`: ids 47, 55, 68, 74, 101, 102, 103, 120, only where `deleted_at IS NOT NULL`. Expect 8 rows. The cascade removes the 13 versions, and `current_version_id` goes with each piece row.
   - `media_files` (if the owner includes thumbnails): ids 48, 72, 87, 168, 169, 170, 220. Expect 7 rows. `/image/{id}` then returns 404 for each, so the owner confirms this under the public URL rule.
4. Commit only if every count matches; otherwise roll back.

Rows removed: 22 without thumbnails (1 + 8 + 13), 29 with them. `platform_migration_map` rows are kept: they are an inert import ledger. No file on disk is touched.

**Price.** No build and no deploy. One short, supervised session. It cannot be undone except from the export, it is not repeatable for later deletions, and its only guards are the checks above.

**Alternative: an admin purge action.** Choose this if the owner wants to purge again later. It needs a deleted-pieces list, a confirmed `POST` route, and an extension of `hardDelete()` that runs the steps above in one transaction and refuses a piece that is not soft-deleted, plus tests. Price: a normal build slice and a permanent control that can destroy data. A script under `scripts/` is not proposed, because the deploy uploads only `public/`.

**Owner ruling (Dec 25, 2026):** a one-time, supervised SQL run in phpMyAdmin, with the 7 thumbnail rows: 29 rows (1 `platform_collection_items`, 8 `art_pieces`, 13 `art_piece_versions` by cascade, 7 `media_files`), as named above. `platform_migration_map` rows are kept. No purge build follows. Nothing is deleted yet: the run is a separate, later step.

**Pull request:** [#80](https://github.com/cfornesa/augment-humankind/pull/80), left open for the owner's ruling. [Tests](https://github.com/cfornesa/augment-humankind/actions/runs/51843406792) passed on the record commit `abe5c319dfcc0f92bc5e261875b16da24d7a9aae`.

**Queries run, word for word,** in order. Each was submitted through the phpMyAdmin SQL box. phpMyAdmin also runs its own background queries, which are not listed.

<details>
<summary>38 SELECT statements</summary>

Q01.

```sql
SELECT k.TABLE_NAME, k.CONSTRAINT_NAME, k.COLUMN_NAME, k.REFERENCED_TABLE_NAME, k.REFERENCED_COLUMN_NAME, r.DELETE_RULE FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME AND r.TABLE_NAME = k.TABLE_NAME WHERE k.CONSTRAINT_SCHEMA = DATABASE() AND k.REFERENCED_TABLE_NAME IS NOT NULL ORDER BY k.REFERENCED_TABLE_NAME, k.TABLE_NAME, k.COLUMN_NAME LIMIT 200
```

Q02. Q01 repeated to read the full rows.

```sql
SELECT k.TABLE_NAME, k.CONSTRAINT_NAME, k.COLUMN_NAME, k.REFERENCED_TABLE_NAME, k.REFERENCED_COLUMN_NAME, r.DELETE_RULE FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME AND r.TABLE_NAME = k.TABLE_NAME WHERE k.CONSTRAINT_SCHEMA = DATABASE() AND k.REFERENCED_TABLE_NAME IS NOT NULL ORDER BY k.REFERENCED_TABLE_NAME, k.TABLE_NAME, k.COLUMN_NAME LIMIT 200
```

Q03. Returned no rows although matching columns exist. Replaced by Q07.

```sql
SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE, IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND (COLUMN_NAME LIKE '%piece%' OR COLUMN_NAME IN ('item_type','item_id','target_type','target_id','target_table','entity_type','current_version_id','thumbnail_url','metadata_json')) ORDER BY TABLE_NAME, COLUMN_NAME LIMIT 200
```

Q04. Returned no rows: the database has no triggers.

```sql
SELECT TRIGGER_NAME, EVENT_OBJECT_TABLE, EVENT_MANIPULATION FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() LIMIT 50
```

Q05.

```sql
SELECT id, engine, status, current_version_id, thumbnail_url, deleted_at, title FROM art_pieces WHERE deleted_at IS NOT NULL ORDER BY id LIMIT 500
```

Q06. Repeat of Q03 to read its message. No rows again.

```sql
SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE, IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND (COLUMN_NAME LIKE '%piece%' OR COLUMN_NAME IN ('item_type','item_id','target_type','target_id','target_table','entity_type','current_version_id','thumbnail_url','metadata_json')) ORDER BY TABLE_NAME, COLUMN_NAME LIMIT 200
```

Q07.

```sql
SELECT c.TABLE_NAME, c.COLUMN_NAME, c.DATA_TYPE, c.IS_NULLABLE FROM information_schema.COLUMNS c WHERE c.TABLE_SCHEMA = 'u276695328_augmentart' AND (INSTR(c.COLUMN_NAME, 'piece') > 0 OR c.COLUMN_NAME IN ('item_type','item_id','target_type','target_id','target_table','entity_type','current_version_id','thumbnail_url','metadata_json')) ORDER BY c.TABLE_NAME, c.COLUMN_NAME LIMIT 200
```

Q08.

```sql
SELECT art_piece_id, id, version_number, is_draft_attempt, reference_image_data IS NOT NULL AS has_ref, OCTET_LENGTH(reference_image_data) AS ref_bytes FROM art_piece_versions WHERE art_piece_id IN (47,55,68,74,101,102,103,120) ORDER BY art_piece_id, id LIMIT 500
```

Q09.

```sql
SELECT p.id, p.current_version_id, v.art_piece_id, p.deleted_at FROM art_pieces p LEFT JOIN art_piece_versions v ON v.id = p.current_version_id WHERE p.deleted_at IS NOT NULL OR v.art_piece_id <> p.id ORDER BY p.id LIMIT 500
```

Q10.

```sql
SELECT art_piece_id, category_id FROM art_piece_categories WHERE art_piece_id IN (47,55,68,74,101,102,103,120) ORDER BY art_piece_id, category_id LIMIT 500
```

Q11.

```sql
SELECT m.id, m.art_piece_version_id, v.art_piece_id, m.media_file_id FROM art_piece_version_media_refs m JOIN art_piece_versions v ON v.id = m.art_piece_version_id WHERE v.art_piece_id IN (47,55,68,74,101,102,103,120) ORDER BY m.id LIMIT 500
```

Q12.

```sql
SELECT item_type, COUNT(*) FROM comments GROUP BY item_type LIMIT 50
```

Q13.

```sql
SELECT id, item_type, item_id, deleted_at FROM comments WHERE item_type IN ('art_piece','piece') AND item_id IN (47,55,68,74,101,102,103,120) ORDER BY id LIMIT 500
```

Q14.

```sql
SELECT item_type, COUNT(*) FROM platform_collection_items GROUP BY item_type LIMIT 50
```

Q15.

```sql
SELECT collection_id, item_type, item_id, sort_order FROM platform_collection_items WHERE item_type IN ('art_piece','piece') AND item_id IN (47,55,68,74,101,102,103,120) ORDER BY item_id, collection_id LIMIT 500
```

Q16.

```sql
SELECT target_type, COUNT(*) FROM audit_log_events GROUP BY target_type LIMIT 100
```

Q17.

```sql
SELECT id, event_type FROM audit_log_events WHERE INSTR(metadata_json, 'piece_id') > 0 ORDER BY id LIMIT 500
```

Q18.

```sql
SELECT entity_type, target_table, COUNT(*) FROM platform_migration_map GROUP BY entity_type, target_table LIMIT 100
```

Q19.

```sql
SELECT id, entity_type, source_id, target_table, target_id FROM platform_migration_map WHERE (target_table = 'art_pieces' AND target_id IN ('47','55','68','74','101','102','103','120')) OR (target_table = 'art_piece_versions' AND target_id IN ('104','112','131','137','220','221','222','278','279','280','281','282','283')) ORDER BY id LIMIT 500
```

Q20.

```sql
SELECT p.id AS piece_id, m.id AS media_id, m.mime_type, m.byte_size, m.original_name, m.deleted_at, m.status FROM art_pieces p JOIN media_files m ON p.thumbnail_url = CONCAT('/image/', m.id) WHERE p.deleted_at IS NOT NULL ORDER BY p.id LIMIT 500
```

Q21. The column lists came back cut short on screen. Replaced by Q23.

```sql
SELECT c.TABLE_NAME, GROUP_CONCAT(c.COLUMN_NAME ORDER BY c.ORDINAL_POSITION SEPARATOR ',') AS cols FROM information_schema.COLUMNS c WHERE c.TABLE_SCHEMA = 'u276695328_augmentart' AND c.DATA_TYPE IN ('varchar','text','mediumtext','longtext','json') AND c.TABLE_NAME IN ('art_pieces','art_piece_versions','platform_collections','collections','exhibits','exhibit_media_items','pages','page_sections','posts','post_sections','navigation_items','site_settings','categories','media_assets','users','forms','site_theme_code','media_files') GROUP BY c.TABLE_NAME ORDER BY c.TABLE_NAME LIMIT 100
```

Q22.

```sql
SELECT id, name, deleted_at FROM platform_collections WHERE id = 3
```

Q23.

```sql
SELECT c.TABLE_NAME, c.COLUMN_NAME FROM information_schema.COLUMNS c WHERE c.TABLE_SCHEMA = 'u276695328_augmentart' AND c.DATA_TYPE IN ('varchar','text','mediumtext','longtext','json') AND c.TABLE_NAME IN ('art_pieces','art_piece_versions','platform_collections','collections','exhibits','exhibit_media_items','pages','page_sections','posts','post_sections','navigation_items','site_settings','categories','media_assets','users','site_theme_code') ORDER BY c.TABLE_NAME, c.ORDINAL_POSITION LIMIT 500
```

Q24. Failed with error 1103 (incorrect table name): the column list carried one empty row from the screen read.

```sql
SELECT s.place, s.thumb_hits, s.piece_hits FROM (SELECT 'art_pieces.owner_user_id' AS place, SUM(`owner_user_id` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`owner_user_id` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_pieces` WHERE deleted_at IS NULL UNION ALL SELECT 'art_pieces.title' AS place, SUM(`title` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`title` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_pieces` WHERE deleted_at IS NULL UNION ALL SELECT 'art_pieces.prompt' AS place, SUM(`prompt` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`prompt` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_pieces` WHERE deleted_at IS NULL UNION ALL SELECT 'art_pieces.engine' AS place, SUM(`engine` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`engine` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_pieces` WHERE deleted_at IS NULL UNION ALL SELECT 'art_pieces.status' AS place, SUM(`status` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`status` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_pieces` WHERE deleted_at IS NULL UNION ALL SELECT 'art_pieces.thumbnail_url' AS place, SUM(`thumbnail_url` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`thumbnail_url` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_pieces` WHERE deleted_at IS NULL UNION ALL SELECT 'art_pieces.thumbnail_alt_text' AS place, SUM(`thumbnail_alt_text` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`thumbnail_alt_text` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_pieces` WHERE deleted_at IS NULL UNION ALL SELECT 'art_pieces.description' AS place, SUM(`description` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`description` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_pieces` WHERE deleted_at IS NULL UNION ALL SELECT 'art_piece_versions.prompt' AS place, SUM(`prompt` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`prompt` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.structured_spec' AS place, SUM(`structured_spec` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`structured_spec` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.html_code' AS place, SUM(`html_code` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`html_code` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.css_code' AS place, SUM(`css_code` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`css_code` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.generated_code' AS place, SUM(`generated_code` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`generated_code` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.engine' AS place, SUM(`engine` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`engine` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.generation_vendor' AS place, SUM(`generation_vendor` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`generation_vendor` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.generation_model' AS place, SUM(`generation_model` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`generation_model` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.generation_mode' AS place, SUM(`generation_mode` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`generation_mode` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.attempt_sequence_token' AS place, SUM(`attempt_sequence_token` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`attempt_sequence_token` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.validation_status' AS place, SUM(`validation_status` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`validation_status` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.notes' AS place, SUM(`notes` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`notes` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.sonic_params' AS place, SUM(`sonic_params` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`sonic_params` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.camera_placement' AS place, SUM(`camera_placement` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`camera_placement` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.immersive_camera_placement' AS place, SUM(`immersive_camera_placement` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`immersive_camera_placement` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.reference_image_mime' AS place, SUM(`reference_image_mime` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`reference_image_mime` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.reference_image_user_id' AS place, SUM(`reference_image_user_id` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`reference_image_user_id` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'categories.name' AS place, SUM(`name` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`name` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `categories` UNION ALL SELECT 'categories.slug' AS place, SUM(`slug` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`slug` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `categories` UNION ALL SELECT 'categories.thumbnail_value' AS place, SUM(`thumbnail_value` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`thumbnail_value` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `categories` UNION ALL SELECT 'categories.description' AS place, SUM(`description` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`description` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `categories` UNION ALL SELECT 'categories.category_scope' AS place, SUM(`category_scope` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`category_scope` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `categories` UNION ALL SELECT 'categories.platform_original_slug' AS place, SUM(`platform_original_slug` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`platform_original_slug` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `categories` UNION ALL SELECT 'collections.name' AS place, SUM(`name` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`name` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `collections` UNION ALL SELECT 'collections.slug' AS place, SUM(`slug` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`slug` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `collections` UNION ALL SELECT 'collections.description' AS place, SUM(`description` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`description` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `collections` UNION ALL SELECT 'collections.thumbnail_value' AS place, SUM(`thumbnail_value` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`thumbnail_value` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `collections` UNION ALL SELECT 'collections.status' AS place, SUM(`status` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`status` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `collections` UNION ALL SELECT 'exhibits.title' AS place, SUM(`title` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`title` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibits` UNION ALL SELECT 'exhibits.artist_name' AS place, SUM(`artist_name` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`artist_name` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibits` UNION ALL SELECT 'exhibits.slug' AS place, SUM(`slug` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`slug` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibits` UNION ALL SELECT 'exhibits.year' AS place, SUM(`year` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`year` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibits` UNION ALL SELECT 'exhibits.medium' AS place, SUM(`medium` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`medium` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibits` UNION ALL SELECT 'exhibits.dimensions' AS place, SUM(`dimensions` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`dimensions` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibits` UNION ALL SELECT 'exhibits.description' AS place, SUM(`description` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`description` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibits` UNION ALL SELECT 'exhibits.placard_notes' AS place, SUM(`placard_notes` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`placard_notes` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibits` UNION ALL SELECT 'exhibits.thumbnail_value' AS place, SUM(`thumbnail_value` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`thumbnail_value` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibits` UNION ALL SELECT 'exhibits.status' AS place, SUM(`status` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`status` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibits` UNION ALL SELECT 'exhibit_media_items.iframe_html' AS place, SUM(`iframe_html` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`iframe_html` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibit_media_items` UNION ALL SELECT 'exhibit_media_items.alt_text' AS place, SUM(`alt_text` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`alt_text` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibit_media_items` UNION ALL SELECT 'exhibit_media_items.title' AS place, SUM(`title` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`title` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibit_media_items` UNION ALL SELECT 'exhibit_media_items.caption' AS place, SUM(`caption` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`caption` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibit_media_items` UNION ALL SELECT 'exhibit_media_items.content_html' AS place, SUM(`content_html` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`content_html` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibit_media_items` UNION ALL SELECT 'exhibit_media_items.content_wrapper_class' AS place, SUM(`content_wrapper_class` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`content_wrapper_class` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibit_media_items` UNION ALL SELECT 'media_assets.url' AS place, SUM(`url` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`url` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `media_assets` UNION ALL SELECT 'media_assets.filename' AS place, SUM(`filename` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`filename` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `media_assets` UNION ALL SELECT 'media_assets.mime_type' AS place, SUM(`mime_type` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`mime_type` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `media_assets` UNION ALL SELECT 'media_assets.alt_text' AS place, SUM(`alt_text` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`alt_text` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `media_assets` UNION ALL SELECT 'media_assets.title' AS place, SUM(`title` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`title` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `media_assets` UNION ALL SELECT 'navigation_items.system_key' AS place, SUM(`system_key` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`system_key` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `navigation_items` UNION ALL SELECT 'navigation_items.label' AS place, SUM(`label` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`label` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `navigation_items` UNION ALL SELECT 'navigation_items.url' AS place, SUM(`url` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`url` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `navigation_items` UNION ALL SELECT 'navigation_items.target' AS place, SUM(`target` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`target` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `navigation_items` UNION ALL SELECT 'navigation_items.platform_original_url' AS place, SUM(`platform_original_url` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`platform_original_url` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `navigation_items` UNION ALL SELECT 'navigation_items.platform_kind' AS place, SUM(`platform_kind` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`platform_kind` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `navigation_items` UNION ALL SELECT 'pages.system_key' AS place, SUM(`system_key` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`system_key` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `pages` UNION ALL SELECT 'pages.title' AS place, SUM(`title` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`title` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `pages` UNION ALL SELECT 'pages.slug' AS place, SUM(`slug` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`slug` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `pages` UNION ALL SELECT 'pages.nav_label' AS place, SUM(`nav_label` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`nav_label` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `pages` UNION ALL SELECT 'pages.description' AS place, SUM(`description` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`description` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `pages` UNION ALL SELECT 'pages.meta_title' AS place, SUM(`meta_title` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`meta_title` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `pages` UNION ALL SELECT 'pages.meta_description' AS place, SUM(`meta_description` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`meta_description` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `pages` UNION ALL SELECT 'pages.og_title' AS place, SUM(`og_title` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`og_title` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `pages` UNION ALL SELECT 'pages.og_description' AS place, SUM(`og_description` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`og_description` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `pages` UNION ALL SELECT 'pages.og_image' AS place, SUM(`og_image` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`og_image` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `pages` UNION ALL SELECT 'pages.platform_original_slug' AS place, SUM(`platform_original_slug` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`platform_original_slug` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `pages` UNION ALL SELECT 'pages.content_format' AS place, SUM(`content_format` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`content_format` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `pages` UNION ALL SELECT 'pages.content_text' AS place, SUM(`content_text` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`content_text` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `pages` UNION ALL SELECT 'pages.author_user_id' AS place, SUM(`author_user_id` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`author_user_id` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `pages` UNION ALL SELECT 'page_sections.section_kind' AS place, SUM(`section_kind` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`section_kind` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `page_sections` UNION ALL SELECT 'page_sections.config_json' AS place, SUM(`config_json` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`config_json` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `page_sections` UNION ALL SELECT 'page_sections.heading' AS place, SUM(`heading` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`heading` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `page_sections` UNION ALL SELECT 'page_sections.content' AS place, SUM(`content` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`content` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `page_sections` UNION ALL SELECT 'page_sections.wrapper_class' AS place, SUM(`wrapper_class` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`wrapper_class` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `page_sections` UNION ALL SELECT 'platform_collections.slug' AS place, SUM(`slug` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`slug` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `platform_collections` UNION ALL SELECT 'platform_collections.name' AS place, SUM(`name` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`name` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `platform_collections` UNION ALL SELECT 'platform_collections.description' AS place, SUM(`description` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`description` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `platform_collections` UNION ALL SELECT 'platform_collections.artist_statement' AS place, SUM(`artist_statement` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`artist_statement` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `platform_collections` UNION ALL SELECT 'platform_collections.biography' AS place, SUM(`biography` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`biography` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `platform_collections` UNION ALL SELECT 'platform_collections.status' AS place, SUM(`status` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`status` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `platform_collections` UNION ALL SELECT 'platform_collections.iframe_code' AS place, SUM(`iframe_code` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`iframe_code` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `platform_collections` UNION ALL SELECT 'platform_collections.thumbnail_url' AS place, SUM(`thumbnail_url` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`thumbnail_url` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `platform_collections` UNION ALL SELECT 'posts.author_id' AS place, SUM(`author_id` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`author_id` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `posts` UNION ALL SELECT 'posts.author_user_id' AS place, SUM(`author_user_id` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`author_user_id` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `posts` UNION ALL SELECT 'posts.author_name' AS place, SUM(`author_name` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`author_name` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `posts` UNION ALL SELECT 'posts.author_image_url' AS place, SUM(`author_image_url` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`author_image_url` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `posts` UNION ALL SELECT 'posts.title' AS place, SUM(`title` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`title` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `posts` UNION ALL SELECT 'posts.content' AS place, SUM(`content` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`content` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `posts` UNION ALL SELECT 'posts.content_text' AS place, SUM(`content_text` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`content_text` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `posts` UNION ALL SELECT 'posts.content_format' AS place, SUM(`content_format` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`content_format` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `posts` UNION ALL SELECT 'posts.status' AS place, SUM(`status` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`status` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `posts` UNION ALL SELECT 'posts.source_guid' AS place, SUM(`source_guid` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`source_guid` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `posts` UNION ALL SELECT '.undefined' AS place, SUM(`undefined` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`undefined` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `` UNION ALL SELECT 'posts.source_canonical_url' AS place, SUM(`source_canonical_url` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`source_canonical_url` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `posts` UNION ALL SELECT 'posts.pending_platform_ids' AS place, SUM(`pending_platform_ids` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`pending_platform_ids` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `posts` UNION ALL SELECT 'posts.featured_image_url' AS place, SUM(`featured_image_url` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`featured_image_url` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `posts` UNION ALL SELECT 'posts.social_post_drafts' AS place, SUM(`social_post_drafts` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`social_post_drafts` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `posts` UNION ALL SELECT 'post_sections.heading' AS place, SUM(`heading` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`heading` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `post_sections` UNION ALL SELECT 'post_sections.content' AS place, SUM(`content` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`content` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `post_sections` UNION ALL SELECT 'post_sections.wrapper_class' AS place, SUM(`wrapper_class` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`wrapper_class` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `post_sections` UNION ALL SELECT 'site_settings.theme' AS place, SUM(`theme` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`theme` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.palette' AS place, SUM(`palette` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`palette` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.canonical_public_url' AS place, SUM(`canonical_public_url` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`canonical_public_url` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.admin_nav_order_json' AS place, SUM(`admin_nav_order_json` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`admin_nav_order_json` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.custom_css' AS place, SUM(`custom_css` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`custom_css` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.custom_js' AS place, SUM(`custom_js` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`custom_js` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.custom_html_body' AS place, SUM(`custom_html_body` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`custom_html_body` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.site_title' AS place, SUM(`site_title` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`site_title` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.hero_heading' AS place, SUM(`hero_heading` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`hero_heading` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.hero_subheading' AS place, SUM(`hero_subheading` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`hero_subheading` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.about_heading' AS place, SUM(`about_heading` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`about_heading` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.about_body' AS place, SUM(`about_body` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`about_body` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.copyright_line' AS place, SUM(`copyright_line` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`copyright_line` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.footer_credit' AS place, SUM(`footer_credit` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`footer_credit` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.cta_label' AS place, SUM(`cta_label` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`cta_label` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.cta_href' AS place, SUM(`cta_href` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`cta_href` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.logo_url' AS place, SUM(`logo_url` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`logo_url` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.logo_dark_url' AS place, SUM(`logo_dark_url` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`logo_dark_url` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.logo_layout' AS place, SUM(`logo_layout` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`logo_layout` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.default_theme_mode' AS place, SUM(`default_theme_mode` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`default_theme_mode` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_background' AS place, SUM(`color_background` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_background` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_foreground' AS place, SUM(`color_foreground` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_foreground` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_background_dark' AS place, SUM(`color_background_dark` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_background_dark` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_foreground_dark' AS place, SUM(`color_foreground_dark` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_foreground_dark` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_primary' AS place, SUM(`color_primary` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_primary` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_primary_foreground' AS place, SUM(`color_primary_foreground` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_primary_foreground` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_secondary' AS place, SUM(`color_secondary` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_secondary` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_secondary_foreground' AS place, SUM(`color_secondary_foreground` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_secondary_foreground` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_accent' AS place, SUM(`color_accent` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_accent` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_accent_foreground' AS place, SUM(`color_accent_foreground` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_accent_foreground` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_muted' AS place, SUM(`color_muted` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_muted` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_muted_foreground' AS place, SUM(`color_muted_foreground` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_muted_foreground` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_destructive' AS place, SUM(`color_destructive` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_destructive` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_destructive_foreground' AS place, SUM(`color_destructive_foreground` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_destructive_foreground` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_primary_dark' AS place, SUM(`color_primary_dark` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_primary_dark` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_primary_foreground_dark' AS place, SUM(`color_primary_foreground_dark` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_primary_foreground_dark` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_secondary_dark' AS place, SUM(`color_secondary_dark` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_secondary_dark` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_secondary_foreground_dark' AS place, SUM(`color_secondary_foreground_dark` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_secondary_foreground_dark` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_accent_dark' AS place, SUM(`color_accent_dark` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_accent_dark` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_accent_foreground_dark' AS place, SUM(`color_accent_foreground_dark` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_accent_foreground_dark` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_muted_dark' AS place, SUM(`color_muted_dark` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_muted_dark` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_muted_foreground_dark' AS place, SUM(`color_muted_foreground_dark` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_muted_foreground_dark` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_destructive_dark' AS place, SUM(`color_destructive_dark` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_destructive_dark` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_destructive_foreground_dark' AS place, SUM(`color_destructive_foreground_dark` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_destructive_foreground_dark` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.settings_json' AS place, SUM(`settings_json` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`settings_json` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_theme_code.theme_name' AS place, SUM(`theme_name` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`theme_name` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_theme_code` UNION ALL SELECT 'site_theme_code.label' AS place, SUM(`label` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`label` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_theme_code` UNION ALL SELECT 'site_theme_code.custom_css' AS place, SUM(`custom_css` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`custom_css` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_theme_code` UNION ALL SELECT 'site_theme_code.custom_js' AS place, SUM(`custom_js` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`custom_js` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_theme_code` UNION ALL SELECT 'site_theme_code.custom_html_body' AS place, SUM(`custom_html_body` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`custom_html_body` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_theme_code` UNION ALL SELECT 'site_theme_code.default_css' AS place, SUM(`default_css` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`default_css` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_theme_code` UNION ALL SELECT 'site_theme_code.default_js' AS place, SUM(`default_js` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`default_js` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_theme_code` UNION ALL SELECT 'site_theme_code.default_html_body' AS place, SUM(`default_html_body` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`default_html_body` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_theme_code` UNION ALL SELECT 'users.id' AS place, SUM(`id` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`id` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.platform_source_id' AS place, SUM(`platform_source_id` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`platform_source_id` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.name' AS place, SUM(`name` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`name` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.username' AS place, SUM(`username` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`username` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.email' AS place, SUM(`email` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`email` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.image' AS place, SUM(`image` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`image` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.bio' AS place, SUM(`bio` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`bio` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.website' AS place, SUM(`website` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`website` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.social_links' AS place, SUM(`social_links` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`social_links` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.role' AS place, SUM(`role` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`role` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.status' AS place, SUM(`status` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`status` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.theme' AS place, SUM(`theme` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`theme` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.palette' AS place, SUM(`palette` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`palette` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.color_background' AS place, SUM(`color_background` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_background` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.color_foreground' AS place, SUM(`color_foreground` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_foreground` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.color_background_dark' AS place, SUM(`color_background_dark` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_background_dark` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.color_foreground_dark' AS place, SUM(`color_foreground_dark` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_foreground_dark` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.color_primary' AS place, SUM(`color_primary` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_primary` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.color_primary_foreground' AS place, SUM(`color_primary_foreground` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_primary_foreground` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.color_secondary' AS place, SUM(`color_secondary` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_secondary` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.color_secondary_foreground' AS place, SUM(`color_secondary_foreground` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_secondary_foreground` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.color_accent' AS place, SUM(`color_accent` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_accent` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.color_accent_foreground' AS place, SUM(`color_accent_foreground` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_accent_foreground` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.color_muted' AS place, SUM(`color_muted` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_muted` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.color_muted_foreground' AS place, SUM(`color_muted_foreground` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_muted_foreground` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.color_destructive' AS place, SUM(`color_destructive` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_destructive` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.color_destructive_foreground' AS place, SUM(`color_destructive_foreground` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_destructive_foreground` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users`) s WHERE s.thumb_hits > 0 OR s.piece_hits > 0 LIMIT 500
```

Q25. Corrected form of Q24. Returned no rows.

```sql
SELECT s.place, s.thumb_hits, s.piece_hits FROM (SELECT 'art_pieces.owner_user_id' AS place, SUM(`owner_user_id` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`owner_user_id` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_pieces` WHERE deleted_at IS NULL UNION ALL SELECT 'art_pieces.title' AS place, SUM(`title` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`title` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_pieces` WHERE deleted_at IS NULL UNION ALL SELECT 'art_pieces.prompt' AS place, SUM(`prompt` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`prompt` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_pieces` WHERE deleted_at IS NULL UNION ALL SELECT 'art_pieces.engine' AS place, SUM(`engine` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`engine` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_pieces` WHERE deleted_at IS NULL UNION ALL SELECT 'art_pieces.status' AS place, SUM(`status` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`status` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_pieces` WHERE deleted_at IS NULL UNION ALL SELECT 'art_pieces.thumbnail_url' AS place, SUM(`thumbnail_url` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`thumbnail_url` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_pieces` WHERE deleted_at IS NULL UNION ALL SELECT 'art_pieces.thumbnail_alt_text' AS place, SUM(`thumbnail_alt_text` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`thumbnail_alt_text` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_pieces` WHERE deleted_at IS NULL UNION ALL SELECT 'art_pieces.description' AS place, SUM(`description` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`description` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_pieces` WHERE deleted_at IS NULL UNION ALL SELECT 'art_piece_versions.prompt' AS place, SUM(`prompt` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`prompt` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.structured_spec' AS place, SUM(`structured_spec` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`structured_spec` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.html_code' AS place, SUM(`html_code` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`html_code` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.css_code' AS place, SUM(`css_code` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`css_code` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.generated_code' AS place, SUM(`generated_code` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`generated_code` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.engine' AS place, SUM(`engine` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`engine` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.generation_vendor' AS place, SUM(`generation_vendor` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`generation_vendor` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.generation_model' AS place, SUM(`generation_model` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`generation_model` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.generation_mode' AS place, SUM(`generation_mode` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`generation_mode` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.attempt_sequence_token' AS place, SUM(`attempt_sequence_token` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`attempt_sequence_token` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.validation_status' AS place, SUM(`validation_status` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`validation_status` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.notes' AS place, SUM(`notes` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`notes` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.sonic_params' AS place, SUM(`sonic_params` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`sonic_params` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.camera_placement' AS place, SUM(`camera_placement` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`camera_placement` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.immersive_camera_placement' AS place, SUM(`immersive_camera_placement` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`immersive_camera_placement` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.reference_image_mime' AS place, SUM(`reference_image_mime` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`reference_image_mime` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'art_piece_versions.reference_image_user_id' AS place, SUM(`reference_image_user_id` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`reference_image_user_id` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `art_piece_versions` WHERE art_piece_id NOT IN (47,55,68,74,101,102,103,120) UNION ALL SELECT 'categories.name' AS place, SUM(`name` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`name` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `categories` UNION ALL SELECT 'categories.slug' AS place, SUM(`slug` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`slug` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `categories` UNION ALL SELECT 'categories.thumbnail_value' AS place, SUM(`thumbnail_value` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`thumbnail_value` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `categories` UNION ALL SELECT 'categories.description' AS place, SUM(`description` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`description` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `categories` UNION ALL SELECT 'categories.category_scope' AS place, SUM(`category_scope` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`category_scope` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `categories` UNION ALL SELECT 'categories.platform_original_slug' AS place, SUM(`platform_original_slug` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`platform_original_slug` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `categories` UNION ALL SELECT 'collections.name' AS place, SUM(`name` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`name` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `collections` UNION ALL SELECT 'collections.slug' AS place, SUM(`slug` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`slug` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `collections` UNION ALL SELECT 'collections.description' AS place, SUM(`description` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`description` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `collections` UNION ALL SELECT 'collections.thumbnail_value' AS place, SUM(`thumbnail_value` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`thumbnail_value` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `collections` UNION ALL SELECT 'collections.status' AS place, SUM(`status` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`status` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `collections` UNION ALL SELECT 'exhibits.title' AS place, SUM(`title` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`title` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibits` UNION ALL SELECT 'exhibits.artist_name' AS place, SUM(`artist_name` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`artist_name` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibits` UNION ALL SELECT 'exhibits.slug' AS place, SUM(`slug` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`slug` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibits` UNION ALL SELECT 'exhibits.year' AS place, SUM(`year` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`year` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibits` UNION ALL SELECT 'exhibits.medium' AS place, SUM(`medium` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`medium` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibits` UNION ALL SELECT 'exhibits.dimensions' AS place, SUM(`dimensions` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`dimensions` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibits` UNION ALL SELECT 'exhibits.description' AS place, SUM(`description` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`description` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibits` UNION ALL SELECT 'exhibits.placard_notes' AS place, SUM(`placard_notes` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`placard_notes` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibits` UNION ALL SELECT 'exhibits.thumbnail_value' AS place, SUM(`thumbnail_value` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`thumbnail_value` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibits` UNION ALL SELECT 'exhibits.status' AS place, SUM(`status` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`status` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibits` UNION ALL SELECT 'exhibit_media_items.iframe_html' AS place, SUM(`iframe_html` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`iframe_html` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibit_media_items` UNION ALL SELECT 'exhibit_media_items.alt_text' AS place, SUM(`alt_text` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`alt_text` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibit_media_items` UNION ALL SELECT 'exhibit_media_items.title' AS place, SUM(`title` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`title` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibit_media_items` UNION ALL SELECT 'exhibit_media_items.caption' AS place, SUM(`caption` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`caption` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibit_media_items` UNION ALL SELECT 'exhibit_media_items.content_html' AS place, SUM(`content_html` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`content_html` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibit_media_items` UNION ALL SELECT 'exhibit_media_items.content_wrapper_class' AS place, SUM(`content_wrapper_class` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`content_wrapper_class` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `exhibit_media_items` UNION ALL SELECT 'media_assets.url' AS place, SUM(`url` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`url` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `media_assets` UNION ALL SELECT 'media_assets.filename' AS place, SUM(`filename` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`filename` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `media_assets` UNION ALL SELECT 'media_assets.mime_type' AS place, SUM(`mime_type` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`mime_type` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `media_assets` UNION ALL SELECT 'media_assets.alt_text' AS place, SUM(`alt_text` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`alt_text` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `media_assets` UNION ALL SELECT 'media_assets.title' AS place, SUM(`title` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`title` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `media_assets` UNION ALL SELECT 'navigation_items.system_key' AS place, SUM(`system_key` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`system_key` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `navigation_items` UNION ALL SELECT 'navigation_items.label' AS place, SUM(`label` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`label` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `navigation_items` UNION ALL SELECT 'navigation_items.url' AS place, SUM(`url` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`url` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `navigation_items` UNION ALL SELECT 'navigation_items.target' AS place, SUM(`target` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`target` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `navigation_items` UNION ALL SELECT 'navigation_items.platform_original_url' AS place, SUM(`platform_original_url` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`platform_original_url` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `navigation_items` UNION ALL SELECT 'navigation_items.platform_kind' AS place, SUM(`platform_kind` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`platform_kind` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `navigation_items` UNION ALL SELECT 'pages.system_key' AS place, SUM(`system_key` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`system_key` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `pages` UNION ALL SELECT 'pages.title' AS place, SUM(`title` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`title` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `pages` UNION ALL SELECT 'pages.slug' AS place, SUM(`slug` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`slug` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `pages` UNION ALL SELECT 'pages.nav_label' AS place, SUM(`nav_label` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`nav_label` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `pages` UNION ALL SELECT 'pages.description' AS place, SUM(`description` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`description` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `pages` UNION ALL SELECT 'pages.meta_title' AS place, SUM(`meta_title` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`meta_title` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `pages` UNION ALL SELECT 'pages.meta_description' AS place, SUM(`meta_description` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`meta_description` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `pages` UNION ALL SELECT 'pages.og_title' AS place, SUM(`og_title` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`og_title` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `pages` UNION ALL SELECT 'pages.og_description' AS place, SUM(`og_description` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`og_description` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `pages` UNION ALL SELECT 'pages.og_image' AS place, SUM(`og_image` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`og_image` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `pages` UNION ALL SELECT 'pages.platform_original_slug' AS place, SUM(`platform_original_slug` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`platform_original_slug` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `pages` UNION ALL SELECT 'pages.content_format' AS place, SUM(`content_format` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`content_format` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `pages` UNION ALL SELECT 'pages.content_text' AS place, SUM(`content_text` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`content_text` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `pages` UNION ALL SELECT 'pages.author_user_id' AS place, SUM(`author_user_id` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`author_user_id` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `pages` UNION ALL SELECT 'page_sections.section_kind' AS place, SUM(`section_kind` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`section_kind` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `page_sections` UNION ALL SELECT 'page_sections.config_json' AS place, SUM(`config_json` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`config_json` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `page_sections` UNION ALL SELECT 'page_sections.heading' AS place, SUM(`heading` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`heading` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `page_sections` UNION ALL SELECT 'page_sections.content' AS place, SUM(`content` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`content` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `page_sections` UNION ALL SELECT 'page_sections.wrapper_class' AS place, SUM(`wrapper_class` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`wrapper_class` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `page_sections` UNION ALL SELECT 'platform_collections.slug' AS place, SUM(`slug` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`slug` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `platform_collections` UNION ALL SELECT 'platform_collections.name' AS place, SUM(`name` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`name` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `platform_collections` UNION ALL SELECT 'platform_collections.description' AS place, SUM(`description` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`description` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `platform_collections` UNION ALL SELECT 'platform_collections.artist_statement' AS place, SUM(`artist_statement` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`artist_statement` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `platform_collections` UNION ALL SELECT 'platform_collections.biography' AS place, SUM(`biography` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`biography` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `platform_collections` UNION ALL SELECT 'platform_collections.status' AS place, SUM(`status` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`status` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `platform_collections` UNION ALL SELECT 'platform_collections.iframe_code' AS place, SUM(`iframe_code` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`iframe_code` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `platform_collections` UNION ALL SELECT 'platform_collections.thumbnail_url' AS place, SUM(`thumbnail_url` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`thumbnail_url` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `platform_collections` UNION ALL SELECT 'posts.author_id' AS place, SUM(`author_id` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`author_id` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `posts` UNION ALL SELECT 'posts.author_user_id' AS place, SUM(`author_user_id` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`author_user_id` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `posts` UNION ALL SELECT 'posts.author_name' AS place, SUM(`author_name` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`author_name` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `posts` UNION ALL SELECT 'posts.author_image_url' AS place, SUM(`author_image_url` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`author_image_url` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `posts` UNION ALL SELECT 'posts.title' AS place, SUM(`title` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`title` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `posts` UNION ALL SELECT 'posts.content' AS place, SUM(`content` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`content` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `posts` UNION ALL SELECT 'posts.content_text' AS place, SUM(`content_text` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`content_text` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `posts` UNION ALL SELECT 'posts.content_format' AS place, SUM(`content_format` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`content_format` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `posts` UNION ALL SELECT 'posts.status' AS place, SUM(`status` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`status` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `posts` UNION ALL SELECT 'posts.source_guid' AS place, SUM(`source_guid` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`source_guid` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `posts` UNION ALL SELECT 'posts.source_canonical_url' AS place, SUM(`source_canonical_url` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`source_canonical_url` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `posts` UNION ALL SELECT 'posts.pending_platform_ids' AS place, SUM(`pending_platform_ids` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`pending_platform_ids` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `posts` UNION ALL SELECT 'posts.featured_image_url' AS place, SUM(`featured_image_url` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`featured_image_url` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `posts` UNION ALL SELECT 'posts.social_post_drafts' AS place, SUM(`social_post_drafts` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`social_post_drafts` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `posts` UNION ALL SELECT 'post_sections.heading' AS place, SUM(`heading` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`heading` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `post_sections` UNION ALL SELECT 'post_sections.content' AS place, SUM(`content` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`content` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `post_sections` UNION ALL SELECT 'post_sections.wrapper_class' AS place, SUM(`wrapper_class` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`wrapper_class` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `post_sections` UNION ALL SELECT 'site_settings.theme' AS place, SUM(`theme` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`theme` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.palette' AS place, SUM(`palette` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`palette` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.canonical_public_url' AS place, SUM(`canonical_public_url` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`canonical_public_url` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.admin_nav_order_json' AS place, SUM(`admin_nav_order_json` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`admin_nav_order_json` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.custom_css' AS place, SUM(`custom_css` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`custom_css` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.custom_js' AS place, SUM(`custom_js` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`custom_js` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.custom_html_body' AS place, SUM(`custom_html_body` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`custom_html_body` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.site_title' AS place, SUM(`site_title` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`site_title` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.hero_heading' AS place, SUM(`hero_heading` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`hero_heading` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.hero_subheading' AS place, SUM(`hero_subheading` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`hero_subheading` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.about_heading' AS place, SUM(`about_heading` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`about_heading` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.about_body' AS place, SUM(`about_body` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`about_body` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.copyright_line' AS place, SUM(`copyright_line` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`copyright_line` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.footer_credit' AS place, SUM(`footer_credit` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`footer_credit` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.cta_label' AS place, SUM(`cta_label` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`cta_label` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.cta_href' AS place, SUM(`cta_href` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`cta_href` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.logo_url' AS place, SUM(`logo_url` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`logo_url` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.logo_dark_url' AS place, SUM(`logo_dark_url` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`logo_dark_url` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.logo_layout' AS place, SUM(`logo_layout` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`logo_layout` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.default_theme_mode' AS place, SUM(`default_theme_mode` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`default_theme_mode` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_background' AS place, SUM(`color_background` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_background` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_foreground' AS place, SUM(`color_foreground` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_foreground` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_background_dark' AS place, SUM(`color_background_dark` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_background_dark` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_foreground_dark' AS place, SUM(`color_foreground_dark` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_foreground_dark` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_primary' AS place, SUM(`color_primary` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_primary` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_primary_foreground' AS place, SUM(`color_primary_foreground` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_primary_foreground` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_secondary' AS place, SUM(`color_secondary` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_secondary` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_secondary_foreground' AS place, SUM(`color_secondary_foreground` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_secondary_foreground` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_accent' AS place, SUM(`color_accent` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_accent` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_accent_foreground' AS place, SUM(`color_accent_foreground` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_accent_foreground` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_muted' AS place, SUM(`color_muted` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_muted` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_muted_foreground' AS place, SUM(`color_muted_foreground` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_muted_foreground` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_destructive' AS place, SUM(`color_destructive` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_destructive` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_destructive_foreground' AS place, SUM(`color_destructive_foreground` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_destructive_foreground` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_primary_dark' AS place, SUM(`color_primary_dark` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_primary_dark` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_primary_foreground_dark' AS place, SUM(`color_primary_foreground_dark` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_primary_foreground_dark` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_secondary_dark' AS place, SUM(`color_secondary_dark` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_secondary_dark` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_secondary_foreground_dark' AS place, SUM(`color_secondary_foreground_dark` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_secondary_foreground_dark` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_accent_dark' AS place, SUM(`color_accent_dark` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_accent_dark` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_accent_foreground_dark' AS place, SUM(`color_accent_foreground_dark` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_accent_foreground_dark` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_muted_dark' AS place, SUM(`color_muted_dark` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_muted_dark` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_muted_foreground_dark' AS place, SUM(`color_muted_foreground_dark` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_muted_foreground_dark` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_destructive_dark' AS place, SUM(`color_destructive_dark` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_destructive_dark` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.color_destructive_foreground_dark' AS place, SUM(`color_destructive_foreground_dark` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_destructive_foreground_dark` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_settings.settings_json' AS place, SUM(`settings_json` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`settings_json` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_settings` UNION ALL SELECT 'site_theme_code.theme_name' AS place, SUM(`theme_name` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`theme_name` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_theme_code` UNION ALL SELECT 'site_theme_code.label' AS place, SUM(`label` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`label` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_theme_code` UNION ALL SELECT 'site_theme_code.custom_css' AS place, SUM(`custom_css` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`custom_css` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_theme_code` UNION ALL SELECT 'site_theme_code.custom_js' AS place, SUM(`custom_js` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`custom_js` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_theme_code` UNION ALL SELECT 'site_theme_code.custom_html_body' AS place, SUM(`custom_html_body` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`custom_html_body` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_theme_code` UNION ALL SELECT 'site_theme_code.default_css' AS place, SUM(`default_css` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`default_css` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_theme_code` UNION ALL SELECT 'site_theme_code.default_js' AS place, SUM(`default_js` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`default_js` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_theme_code` UNION ALL SELECT 'site_theme_code.default_html_body' AS place, SUM(`default_html_body` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`default_html_body` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `site_theme_code` UNION ALL SELECT 'users.id' AS place, SUM(`id` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`id` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.platform_source_id' AS place, SUM(`platform_source_id` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`platform_source_id` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.name' AS place, SUM(`name` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`name` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.username' AS place, SUM(`username` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`username` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.email' AS place, SUM(`email` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`email` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.image' AS place, SUM(`image` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`image` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.bio' AS place, SUM(`bio` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`bio` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.website' AS place, SUM(`website` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`website` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.social_links' AS place, SUM(`social_links` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`social_links` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.role' AS place, SUM(`role` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`role` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.status' AS place, SUM(`status` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`status` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.theme' AS place, SUM(`theme` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`theme` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.palette' AS place, SUM(`palette` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`palette` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.color_background' AS place, SUM(`color_background` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_background` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.color_foreground' AS place, SUM(`color_foreground` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_foreground` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.color_background_dark' AS place, SUM(`color_background_dark` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_background_dark` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.color_foreground_dark' AS place, SUM(`color_foreground_dark` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_foreground_dark` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.color_primary' AS place, SUM(`color_primary` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_primary` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.color_primary_foreground' AS place, SUM(`color_primary_foreground` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_primary_foreground` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.color_secondary' AS place, SUM(`color_secondary` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_secondary` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.color_secondary_foreground' AS place, SUM(`color_secondary_foreground` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_secondary_foreground` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.color_accent' AS place, SUM(`color_accent` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_accent` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.color_accent_foreground' AS place, SUM(`color_accent_foreground` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_accent_foreground` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.color_muted' AS place, SUM(`color_muted` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_muted` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.color_muted_foreground' AS place, SUM(`color_muted_foreground` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_muted_foreground` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.color_destructive' AS place, SUM(`color_destructive` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_destructive` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users` UNION ALL SELECT 'users.color_destructive_foreground' AS place, SUM(`color_destructive_foreground` REGEXP '/(image|media)/(48|72|87|168|169|170|220)([^0-9]|$)') AS thumb_hits, SUM(`color_destructive_foreground` REGEXP '/pieces/(47|55|68|74|101|102|103|120)([^0-9]|$)') AS piece_hits FROM `users`) s WHERE s.thumb_hits > 0 OR s.piece_hits > 0 LIMIT 500
```

Q26.

```sql
SELECT COUNT(*) AS live_pieces, SUM(thumbnail_url REGEXP '/(image|media)/[0-9]+') AS live_local_thumbs, SUM(thumbnail_url REGEXP '^https?:') AS external_thumbs FROM art_pieces WHERE deleted_at IS NULL
```

Q27.

```sql
SELECT c.TABLE_NAME, c.COLUMN_NAME, c.DATA_TYPE FROM information_schema.COLUMNS c WHERE c.TABLE_SCHEMA = 'u276695328_augmentart' AND (INSTR(c.COLUMN_NAME, 'media') > 0 OR INSTR(c.COLUMN_NAME, 'asset') > 0 OR INSTR(c.COLUMN_NAME, 'thumbnail') > 0) ORDER BY c.TABLE_NAME, c.COLUMN_NAME LIMIT 200
```

Q28.

```sql
SELECT 'art_piece_version_media_refs.media_file_id' AS place, COUNT(*) AS hits FROM art_piece_version_media_refs WHERE media_file_id IN (48,72,87,168,169,170,220) UNION ALL SELECT 'exhibit_media_items.media_file_id', COUNT(*) FROM exhibit_media_items WHERE media_file_id IN (48,72,87,168,169,170,220) UNION ALL SELECT 'exhibit_media_items.poster_media_file_id', COUNT(*) FROM exhibit_media_items WHERE poster_media_file_id IN (48,72,87,168,169,170,220) UNION ALL SELECT 'media_files.poster_media_file_id', COUNT(*) FROM media_files WHERE poster_media_file_id IN (48,72,87,168,169,170,220) UNION ALL SELECT 'categories.thumbnail_value', COUNT(*) FROM categories WHERE thumbnail_value IN ('48','72','87','168','169','170','220') UNION ALL SELECT 'collections.thumbnail_value', COUNT(*) FROM collections WHERE thumbnail_value IN ('48','72','87','168','169','170','220') UNION ALL SELECT 'exhibits.thumbnail_value', COUNT(*) FROM exhibits WHERE thumbnail_value IN ('48','72','87','168','169','170','220') UNION ALL SELECT 'platform_collection_items media rows', COUNT(*) FROM platform_collection_items WHERE item_type IN ('media_asset','media_file','media') AND item_id IN (48,72,87,168,169,170,220) UNION ALL SELECT 'page_sections.config_json escaped', COUNT(*) FROM page_sections WHERE config_json REGEXP '(image|media).{1,3}(48|72|87|168|169|170|220)([^0-9]|$)'
```

Q29.

```sql
SELECT COUNT(*) AS thumb_named, SUM(EXISTS(SELECT 1 FROM art_pieces p WHERE p.thumbnail_url = CONCAT('/image/', m.id))) AS named_by_a_piece, SUM(m.byte_size) AS bytes FROM media_files m WHERE m.original_name = 'piece-thumbnail.png'
```

Q30.

```sql
SELECT art_piece_id, SUM(OCTET_LENGTH(html_code) > 0) AS html_rows, SUM(COALESCE(OCTET_LENGTH(html_code),0) + COALESCE(OCTET_LENGTH(css_code),0) + COALESCE(OCTET_LENGTH(generated_code),0)) AS code_bytes, SUM(CONCAT_WS(' ', html_code, css_code, generated_code) REGEXP '/(image|media)/[0-9]+') AS rows_naming_media FROM art_piece_versions WHERE art_piece_id IN (47,55,68,74,101,102,103,120) GROUP BY art_piece_id ORDER BY art_piece_id LIMIT 50
```

Q31.

```sql
SELECT COUNT(*) AS pieces_total, SUM(deleted_at IS NULL) AS active_rows, SUM(deleted_at IS NOT NULL) AS deleted_rows FROM art_pieces
```

Q32.

```sql
SELECT DISTINCT v.art_piece_id, f.id, f.original_name, f.byte_size FROM art_piece_versions v JOIN media_files f ON CONCAT_WS(' ', v.html_code, v.css_code, v.generated_code) REGEXP CONCAT('/(image|media)/', f.id, '([^0-9]|$)') WHERE v.art_piece_id IN (47,55,68,74,101,102,103,120) ORDER BY v.art_piece_id, f.id LIMIT 200
```

Q33.

```sql
SELECT art_piece_id, SUM(INSTR(CONCAT_WS(' ', html_code, css_code, generated_code), '/api/media/') > 0) AS rows_naming_api_media FROM art_piece_versions WHERE art_piece_id IN (47,55,68,74,101,102,103,120) GROUP BY art_piece_id ORDER BY art_piece_id LIMIT 50
```

Q34.

```sql
SELECT id, page_id, section_kind FROM page_sections WHERE INSTR(config_json, 'piece') > 0 ORDER BY id LIMIT 100
```

Q35. The result was hidden by the browser tool output filter. No version is recorded.

```sql
SELECT VERSION() AS server_version
```

Q36.

```sql
SELECT id, OCTET_LENGTH(data) AS stored_bytes FROM media_files WHERE id IN (48,72,87,168,169,170,220) ORDER BY id LIMIT 20
```

Q37.

```sql
SELECT c.COLUMN_NAME, c.DATA_TYPE FROM information_schema.COLUMNS c WHERE c.TABLE_SCHEMA = 'u276695328_augmentart' AND c.TABLE_NAME = 'media_files' ORDER BY c.ORDINAL_POSITION LIMIT 50
```

Q38.

```sql
SELECT id, deleted_at FROM art_pieces WHERE deleted_at IS NOT NULL ORDER BY id LIMIT 500
```

</details>

- **Merge close-out.** Merge `263eb3b8879667489ad41acb1142c2bfe93790c7` (pull request [#80](https://github.com/cfornesa/augment-humankind/pull/80)); [main Tests](https://github.com/cfornesa/augment-humankind/actions/runs/51846438195) passed.

Status: Closed

### C-28: A-Frame normalization: libxml large attribute values

- **Deliverables:** Add `LIBXML_PARSEHUGE` to the `loadHTML` flags in `piece_aframe_normalize_texture_assets()` in `public/app/helpers/piece-render.php`.
- **Functionalities:** Preserve the model address, entity and camera when an embedded data URI exceeds libxml's default attribute limit. CI run 51753202304 on pull request 68 showed libxml 2.15.2 stopping at the 10,000,000-character limit with error 114, "value too long". `loadHTML` still returned true, and the function cleared the errors before its fallback could run. A 26,000,251-character input returned 126 characters. A diagnostic parse with `LIBXML_PARSEHUGE` retained all 26,000,030 characters of the value without errors.
- **Data structures and algorithms:** The DOM normalization path keeps its existing wrapping, parsing and asset resolution. The one-line fix adds `LIBXML_PARSEHUGE` to `LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD`. The owner ruled Choice A on Dec 25, 2026.
- **Testing:** Run `scripts/run-tests.sh` at the pin and on the branch, and `php tests/three-runtime-consistency.php` locally. The local suite is weak proof on older libxml. If CI runs here, verify the large-data-URI three-runtime-consistency case on libxml 2.15.2. Otherwise the strong proof moves to the C-12 pull request after it takes this fix in.
- **Criteria / pass test:** All local suites pass without skips, and the large-data-URI case passes on libxml 2.15.2 in CI. C-12's green CI waits on this fix.
- **Ramifications:** The website runs PHP 8.3.38 with libxml 2.10.2 and is not exposed to this fault today. `LIBXML_PARSEHUGE` relaxes libxml's parser limits for this normalization parse.

**Build record:** `build/c28-parsehuge` from `d3bd0ba`. At `public/app/helpers/piece-render.php:2166`, add `| LIBXML_PARSEHUGE` to the flags. Pin and branch runners each passed 17 suites, with 0 failed and 0 skipped. The standalone consistency suite passed 149 checks, with 0 failed, on local libxml 2.9.13. This is weak proof. Pull request [#69](https://github.com/cfornesa/augment-humankind/pull/69) has no CI run. No Tests workflow is on main yet. Strong proof moves to the C-12 pull request after it incorporates this fix.

Status: Closed

### C-29: C-27 purge run

- **Deliverables:** One supervised SQL run in phpMyAdmin on the live database that removes exactly the 29 rows the C-27 record names, with an export of those rows taken first and the result recorded here. No code, no build and no repeatable purge control.
- **Functionalities:** Steps. (1) Export the named rows, including the 13 version rows that will go by cascade. (2) Re-run the C-27 diagnosis check queries Q05, Q08, Q10, Q11, Q13, Q15, Q19, Q20, Q25 and Q28, and stop if any id or count differs. (3) In one transaction, in this order: the `platform_collection_items` row (`collection_id` 3, `item_type` `art_piece`, `item_id` 47), expect 1; `art_pieces` ids 47, 55, 68, 74, 101, 102, 103, 120, only where `deleted_at IS NOT NULL`, expect 8, with 13 `art_piece_versions` rows removed by cascade; `media_files` ids 48, 72, 87, 168, 169, 170, 220, expect 7. Total 29 rows. Commit only if every count matches; otherwise roll back. `platform_migration_map` rows are kept.
- **Data structures and algorithms:** Existing rows and foreign keys only. The exact ids, the queries and the cascade are in the C-27 record in this file. `current_version_id` has no foreign key and goes with its piece row. Before any delete, the run confirms that phpMyAdmin can hold one transaction across the count checks, because an open transaction may not survive from one submission to the next. If it cannot be done as ruled, nothing is deleted and the run returns to the owner.
- **Testing:** Before: the check queries match the record and the export is opened and holds the 29 rows. After: the named ids return no rows, the 13 version ids are gone, the piece row count is down by exactly 8 and the `platform_migration_map` rows 186, 194, 303 and 311 remain. Open the live home page, one public piece and the "Hello To Me - Mistral Vibe" collection.
- **Criteria / pass test:** Profile: Admin Owner. Closes when the run commits with every count matching and the after checks are recorded. What changes: the 8 soft-deleted pieces and their history are gone, and `/image/{id}` returns 404 for the 7 thumbnail ids. Must not break: any piece that is not soft-deleted, any collection, library media ids 82, 218 and 221, or the other `piece-thumbnail.png` rows. Simple to manage: a one-time run that leaves no control behind.
- **Ramifications:** It cannot be undone except from the export, so the export is kept off the repo and off the host. A later deletion of pieces needs a new ruling.

Status: Open

### C-30: C-09 dependency remediation

- **Deliverables:** One combined dependency update in one branch for `guzzlehttp/guzzle`, `guzzlehttp/psr7` and `phpmailer/phpmailer`, with `composer.lock` and the tracked `public/vendor` files updated together, and a fresh audit recorded here. One read-only check line on stored data URIs.
- **Functionalities:** Candidate fixes recorded in C-09: guzzle 7.19.1 on the 7.x line, psr7 2.13.4 on the 2.x line, PHPMailer 7.4.0. At build time, check that each target is still the current fixed version; if a newer fixed version exists on the same line, record it and use it. Read-only check line: whether any stored piece holds a data URI over the C-28 libxml limit of 10,000,000 characters (live risk recorded as nil on host libxml 2.10.2).
- **Data structures and algorithms:** Declared versions and vendor files; no schema or algorithm. Evidence at pin `5a6725b9`: the lock holds guzzle 7.11.1, psr7 2.11.0 and PHPMailer v7.1.1, `composer.json` allows `^7.0` for guzzle and PHPMailer, and `vendor-dir` is `public/vendor`. For the check line, the repo migration declares `art_piece_versions.html_code` as `TEXT`, which cannot hold a value that long; read the live column types of the code columns and the longest stored length rather than assume it.
- **Testing:** Run `scripts/run-tests.sh` at the pin and on the branch. Run `composer audit --locked` and record the command, date and output. Confirm the lock and `public/vendor` agree, the platform check still states the C-10 floor and no unrelated package moved without a recorded reason. Exercise locally one mail send path and one outbound HTTP path that uses guzzle.
- **Criteria / pass test:** Profile: Admin Owner. Pass test: the audit shows zero advisories for the three packages, or each remaining advisory is named with a reason in this entry; the full runner passes and the check line is recorded. What changes: newer library code; no page or piece changes are intended. Must not break: form mail, sign-in links, AI generation, syndication or a duplicate deployment on the declared PHP floor. Simple to manage: one branch, one reviewable update.
- **Ramifications:** The deploy uploads `public/`, so the vendor change goes live on merge. Reverting the merge restores the old files. C-13 and C-17 touch the same libraries' callers and come earlier in the work order.

Status: Open

### C-31: C-25 wall finding fix

- **Deliverables:** A visible warning on the immersive collection wall for a piece that fails to start, proven with a failing test piece that is then removed, with the removal recorded.
- **Functionalities:** A wall slot whose piece fails to start shows a plain warning the visitor can read, in place of a black silent still frame, meeting rule E3 of `docs/c2js-runtime-contract.md` on that surface. The other slots keep running. The piece page and admin preview keep their current error banner.
- **Data structures and algorithms:** Evidence at pin `5a6725b9`, `public/assets/js/immersive-gallery.js`: slot failures are only written to the console (about line 5806 for p5, 5841 for SVG, 5919 for a frame handler error and 5950 for a boot failure). The C-25 record saw the c2 frame handler case as a black still frame. The warning is drawn where the visitor sees the slot; a DOM banner alone does not show inside the 3D scene. No schema change.
- **Testing:** Locally, put a failing test piece in a test collection, as in the C-25 record, and load the wall: the warning shows, is readable and is available to a screen reader, and a working piece beside it runs. Cover a failure at boot and a failure in the frame handler. Load the piece page and preview and confirm their banner is unchanged. Remove the test piece and collection and record the removal. Run `scripts/run-tests.sh`.
- **Criteria / pass test:** Profile: Curious Visitor. Closes when the warning is seen on the wall for both failure cases, the other two surfaces are unchanged, the test piece is removed with the removal recorded and the existing tests pass. What changes: a broken piece is named as broken instead of looking blank; working pieces look as before. Must not break: any working wall slot, the progressive loading, the overlay or the downloaded export. Simple to manage: one warning path for all slot failures.
- **Ramifications:** `immersive-gallery.js` also goes into downloaded ZIP bundles, so new exports carry the change and old downloads do not. The E3 basis line in the contract cites line numbers and the console-only behavior; the build updates that line.

Status: Open

### C-32: Live database external-access restriction

- **Deliverables:** A record of the hPanel remote MySQL setting for the live database; a restriction if access is unrestricted, with the new state recorded; and one read-only check line on two column defaults.
- **Functionalities:** Read-only first. Read the hPanel remote MySQL setting and record its current state. The C-27 lane reported any-IP access; verify it, and do not record that report as fact. If access is unrestricted, restrict it and record the new state. Read-only check line: the live column default state of `site_settings.footer_credit` and `site_settings.copyright_line`.
- **Data structures and algorithms:** A hosting setting; no code or schema change. The check line reads `information_schema.COLUMNS` or `SHOW COLUMNS`. The setup script declares both columns `TEXT NOT NULL DEFAULT ('')` (`scripts/setup-database.php`, about lines 802 and 818); the live state is read, not inferred from that. Before restricting, list any external client that needs access; the deployed site connects from the host itself, and its `DB_HOST` value is confirmed without printing credentials.
- **Testing:** After any change, load the live home page, the login page and one admin page. Confirm the recorded setting by reading it again.
- **Criteria / pass test:** Profile: Admin Owner. Closes when the previous state and the column default states are recorded, access is restricted or recorded as already restricted, and the three pages load after any change. What changes: an outside address can no longer connect to the database; pages and pieces do not change. Must not break: the live site, its cron tasks or a client the owner keeps. Simple to manage: the fewest allowed hosts, listed here.
- **Ramifications:** A tool or machine that connects directly from outside stops working until its address is allowed. The setting can be restored from the recorded previous state. This entry changes a security setting, so the owner confirms the change before it is made.

**Read record (Dec 25, 2026). Read lane only; the entry stays Open.** Branch `build/c32-db-access-read` from `975c998f8a3df4b9a482fa337ed1439756bbf737`. No host setting, code or database row was changed. The live database received `SELECT` statements only.

**Gate 0.** Remote main was at the pin. This file counted 71 entries, 53 Closed, 18 Open, with C-32 Open. `scripts/run-tests.sh` at the pin in a fresh clone: 19 suites passed, 0 failed, 0 skipped. The two `DECISIONS.md` REVIEW REQUIRED checkpoints (piece 122 hand acceptance; mic-sequence acceptance on pieces 122, 109, 107) are deferred by the owner's Dec 24, 2026 ruling and are carried forward unchanged.

- **Panel state, as read.** hPanel → Websites → augmenthumankind.com → Databases → `u276695328_augmentart` → External connections. One entry: "Any IP address", badge "Open to all". The panel says: "Any IP can connect to this database with its username and password." Access is **unrestricted**. The list on the Databases page shows the same ("External connections: Any IP"). This is the live database named in the C-27 record.
- **Previous state, for restoring.** The single "Any IP address" entry.
- **Panel connection facts.** External host `srv1819.hstgr.io`, port 3306. This is the address the panel gives for connections; it is not a reading of the site's `DB_HOST`.
- **External clients.** The panel lists and names none: the only entry is "Any IP address". The workflow files in `.github/workflows` contain no `DB_` or `mysql` reference. Whether the owner uses a tool or machine that connects from outside: NOT CHECKED (owner to say).
- **Deployed site `DB_HOST`: NOT CHECKED.** No route used in this run shows that one value without also showing the file's credentials, so the host's env file was not opened. It must be read before access is restricted: if the site connects by an external name and not `localhost` or `127.0.0.1`, removing "Any IP" could cut its own connection.
- **Column defaults, as read** from `information_schema.COLUMNS`:

| Column of `site_settings` | `COLUMN_TYPE` | `IS_NULLABLE` | `COLUMN_DEFAULT` | `EXTRA` |
| --- | --- | --- | --- | --- |
| `footer_credit` | `text` | `NO` | `''` (hex `2727`, length 2: the empty-string default) | empty |
| `copyright_line` | `text` | `NO` | `''` (hex `2727`, length 2: the empty-string default) | empty |

- **Page checks** (signed out, Dec 25, 2026, 21:43 UTC): `/` HTTP 200, title "Home | Augment Humankind | AI-empowered exploration"; `/admin/login` HTTP 200, title "Admin Login — Augment Humankind"; `/user/login` HTTP 200, title "Sign In — Augment Humankind". The home page also loaded in the owner's signed-in browser.
- **Admin page after change:** not applicable in this lane.

Queries run, in order. The first returned no rows, as the C-27 record saw with `DATABASE()` on this view; the second and third name the schema.

```sql
SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'site_settings' AND COLUMN_NAME IN ('footer_credit', 'copyright_line') ORDER BY COLUMN_NAME;
SELECT TABLE_SCHEMA, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'u276695328_augmentart' AND TABLE_NAME = 'site_settings' AND COLUMN_NAME IN ('footer_credit', 'copyright_line') ORDER BY COLUMN_NAME;
SELECT COLUMN_NAME, HEX(COLUMN_DEFAULT) AS default_hex, CHAR_LENGTH(COLUMN_DEFAULT) AS default_len FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'u276695328_augmentart' AND TABLE_NAME = 'site_settings' AND COLUMN_NAME IN ('footer_credit', 'copyright_line') ORDER BY COLUMN_NAME;
```

**Next step, not done here:** read `DB_HOST`, have the owner confirm the change, restrict access, then load the home, login and one admin page and read the setting back.

Status: Open

### C-33: Root migration files TEXT DEFAULT fix

- **Deliverables:** The two root migration files corrected so they run in MySQL strict mode: `migrations/2026-07-06-footer-credit-text.sql` and `migrations/2026-07-06-copyright-line-text.sql`.
- **Functionalities:** Each file, run by hand in strict mode, widens its column to `TEXT NOT NULL` without error 1101. No other migration file changes.
- **Data structures and algorithms:** Evidence at pin `5a6725b9`: line 8 of each file reads `MODIFY COLUMN ... TEXT NOT NULL DEFAULT ''`, a literal default that MySQL strict mode rejects on a TEXT column. The setup script's own steps use the expression default `DEFAULT ('')` (about lines 802 and 818), which needs MySQL 8.0.13 or later; the files take the same shape. The setup script does not load these two files.
- **Testing:** On a disposable MySQL database in strict mode, run each file against a `VARCHAR(255)` column holding a value: it completes, the value is unchanged and the column is `TEXT` with an empty-string default. Confirm the diff touches only these two files and this entry, and run `scripts/run-tests.sh`.
- **Criteria / pass test:** Profile: Admin Owner. Closes when both files run clean in strict mode and the existing tests pass. What changes: the files can be run by hand; the live database and site do not change. Must not break: `scripts/setup-database.php`, which stays the mechanism for schema changes. Simple to manage: the record files match the shape the script uses.
- **Ramifications:** The files block nothing today. They are not run against the live database by this entry.

Status: Open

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
- **Ramifications:** The missing on-page feedback belongs to a later unnumbered slice and is not fixed here.

Status: Closed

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
- **Ramifications:** The media rule is the input to Slice 8 and the piece totals to a later unnumbered slice.

Status: Closed

### S1-09: ROLE column cause

- **Deliverables:** A named cause for the empty ROLE column in the Users table, which is empty for both users, one of them the signed-in admin.
- **Functionalities:** Explains whether role data is missing or only missing from the screen.
- **Data structures and algorithms:** Trace from the stored field through the query to the rendered cell. The cause is one of: the value is not stored; the value is stored and not read; the value is read and not rendered.
- **Testing:** Read the code path and the stored records. Change nothing.
- **Criteria / pass test:** Profile: Admin Owner. Closes when one of the three causes is named with the file and line or record that shows it. Goes to a fix slice for any of the three causes.
- **Ramifications:** The identity model belongs to Slice 6.

Status: Closed

### S1-10: Feed Sources state

- **Deliverables:** A one-sentence statement of the Feed Sources state that a later slice can act on.
- **Functionalities:** Explains why the admin section is empty while a public Feeds page and nav item exist.
- **Data structures and algorithms:** Record what the admin section reads, what the public page reads and whether any live source feeds the public page. No algorithm.
- **Testing:** Read both code paths and the stored records, and view the two pages. Change nothing.
- **Criteria / pass test:** Profiles: Admin Owner for the section, Signed-out Visitor for the public page. Closes on the three records and the one-sentence state. Goes to a fix slice if the two sides read different data, or the public page is offered with no source behind it.
- **Ramifications:** Feeds work belongs to Slice 7.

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

## Slice 1 fixes

Nine entries. Seven came from the Slice 1 verification pass, in two waves: Wave 1, S1F-01 to S1F-04, holds proven small fixes; Wave 2, S1F-05 to S1F-07, is diagnosis first, then a bounded fix, then a retest. The owner ruled Choice B on Dec 23, 2026 for this insert slice. Two more, S1F-08 and S1F-09, came from the mail-code sweep of Dec 24, 2026; the owner ruled the same day that their fixes land before the mailbox sending restriction is lifted.

### S1F-01: ROLE column select fix

- **Deliverables:** Add `role` to the one select list in `UserProfilesAdminController::allUsers()` (`public/app/controllers/Admin/UserProfilesAdminController.php`), which selects `id, name, email` today.
- **Functionalities:** Source: S1-09, GitHub issue #32, whose record names the cause: the value is stored and not read. The ROLE cell in the Users list shows the stored role. Existing users see a filled cell where it is blank today.
- **Data structures and algorithms:** One column added to one query. The list view already prints the `role` key. No algorithm and no schema change.
- **Testing:** Read the stored role for each user, deploy, open the Users list and compare. Confirm the same rows appear in the same name order, and that the user forms which re-render the list still show it.
- **Criteria / pass test:** Profile: Admin Owner. Closes when the Users list shows each user's stored role value after deploy.
- **Ramifications:** Must not break: the list itself. `allUsers()` returns an empty list on any query error, so a bad column name would blank the whole table. The separate `allUsers()` in the platform connections controller is not touched. Role editing and the identity model belong to Slice 6.

Status: Closed

### S1F-02: Platform Collections dashboard card fix

- **Deliverables:** Feed the Platform Collections dashboard card from a count of the platform collections. The count is taken in `public/app/controllers/Admin/AuthController.php` and used in `public/app/views/admin/dashboard.php`.
- **Functionalities:** Source: S1-08, GitHub issue #31. Both collection cards are fed from one variable, the exhibit collections count, so the Platform Collections card shows 2 while the platform list holds 4. Existing users see the Platform Collections number change. The Exhibit Collections card does not change.
- **Data structures and algorithms:** A second count over `platform_collections`, over the same rows the platform list reads. No algorithm and no schema change.
- **Testing:** On the same day, read each collections list and count its rows, then read both cards.
- **Criteria / pass test:** Profile: Admin Owner. Closes when each collection card matches its own list count on the same day.
- **Ramifications:** Must not break: the Exhibit Collections card, the other cards and the dashboard load on a database with no platform collections.

Status: Closed

### S1F-03: Media dashboard card two-store rule

- **Deliverables:** Make the Media dashboard card count both media stores together: live `media_files` plus live `media_assets`.
- **Functionalities:** Source: S1-08, GitHub issue #31. The card counts live `media_files` only (230) while the media library totals both stores (332). The canonical rule from S1-08: the site media count is both stores together, and a single-store number must name its store. Existing users see the Media card rise.
- **Data structures and algorithms:** A sum of two counts the dashboard already takes. No algorithm and no schema change.
- **Testing:** On the same day, read the Media card and the media library total.
- **Criteria / pass test:** Profile: Admin Owner. Closes when the Media card and the media library total match on the same day.
- **Ramifications:** Must not break: the Identity Assets card, which stays a single-store count of `media_assets` under its own name, and the Trash count. The one canonical media count work and the Art Media taxonomy stay with Slice 8.

Status: Closed

### S1F-04: Full ZIP size label fix

- **Deliverables:** Fix the ZIP size label so that it states the real archive size. The number comes from `piece_export_estimated_zip_bytes()` in `public/app/helpers/piece-render.php`: it adds the uncompressed byte sizes of the piece code, the referenced media, the runtime files, the hand-tracking files with their base64 copies and the local server files, plus fixed allowances of 512 KiB and 64 KiB. `piece_export_format_estimated_size()` rounds that sum to MiB and prints it with the unit MB. The label is printed in `public/app/views/partials/piece-stage.php` and `public/app/views/immersive/piece.php`, and recomputed on option changes in `public/assets/js/piece-fullscreen.js` and `public/assets/js/immersive-gallery.js`.
- **Functionalities:** Source: S1-04, GitHub issue #27. The piece page labels the Full ZIP at about 58 MB; the archive delivered in the S1-04 check was 29.7 MiB (31,162,440 bytes). The label counts uncompressed bytes and the archive is compressed. Existing users see a different size on the label.
- **Data structures and algorithms:** The replacement figure must account for compression and use a unit that matches the number. The method is chosen at implementation, within the existing limit that a page render never loads media blobs or builds the archive.
- **Testing:** Download the Full ZIP of piece 123 with both inclusions checked and compare the file size with the label. Check the label again after unchecking an inclusion, and the Non-Camera label against its own download.
- **Criteria / pass test:** Profile: Curious Visitor. Closes when the label and the delivered archive size agree within 10 percent.
- **Ramifications:** Must not break: the download itself, the archive contents, the option checkboxes and page render memory use. One piece is one sample; other engines are not proven by it.

Status: Closed

### S1F-05: Screenshot PNG diagnosis and bounded fix

- **Deliverables:** A named cause for the missing PNG. A fix inside this entry only if the cause proves small. If it does not, stop and report back for a ruling.
- **Functionalities:** Source: S1-05, GitHub issue #28. On piece 123 the Take screenshot action showed Preparing PNG for over 30 seconds and produced no file. Existing users get a PNG file from the control.
- **Data structures and algorithms:** Trace the capture path from the button to the file download. Start at `public/assets/js/public-piece-download.js` for the regular piece page and at the screenshot handler in `public/app/views/immersive/piece.php` for the immersive view. The cause is not known.
- **Testing:** Diagnose from the code and one bounded live exercise. After a fix, retest with the S1-05 pass test: one capture, locate the PNG file, open it and compare it with the view.
- **Criteria / pass test:** Profile: Aspiring Creator. Closes when one capture on piece 123 produces a PNG file, its location is recorded and the image matches the view. S1-05 closes only when that retest passes.
- **Ramifications:** Must not break: capture on other engines and on the immersive view, and the ZIP downloads that share the script. The missing on-page feedback belongs to a later unnumbered slice and is not fixed here.

Status: Closed

### S1F-06: Contact form server error diagnosis and bounded fix

- **Deliverables:** A named cause for the Server error page on submit, and for the verification step that did not complete on the owner's phone. A fix inside this entry only if the cause proves small. If it does not, stop and report back for a ruling.
- **Functionalities:** Source: S1-06, GitHub issue #29. One live submission ended on a Server error page, with no success response and no record. The mail send path is the named suspect, and the finding ties to Cleanup entry C-07. Existing visitors get a success response and their message arrives.
- **Data structures and algorithms:** Trace the live path: `PageController::show()` to `Form::handlePageSubmission()` in `public/app/models/Form.php`, then the verification check and `sendEmailSubmission()`. The Server error page is printed by the exception handler in `public/index.php`, which writes the error to the log. No submission record is stored for email forms.
- **Testing:** Diagnose from the code and the records available, including the host error log. After a fix, retest with one submission, sent only to an address the owner controls.
- **Criteria / pass test:** Profile: Curious Visitor. Closes when one submission completes with a success response and the message arrives at the form recipient. The contact part of S1-06 closes only when that retest passes.
- **Ramifications:** Must not break: the rate limit, the CSRF and verification checks and newsletter signup storage. Weakening verification, such as lowering the minimum score, needs an owner ruling. Out of scope: the newsletter form placement, which belongs to Slice 7. Stored email submissions and an admin record are later work outside this slice (owner ruling, Dec 23, 2026); they need a schema change.

#### Prompt record: S1F-06 diagnosis and fix (Dec 24, 2026)

- **Deliverables:** Named cause of the Server error page: `Form::smtpTransportConfiguration()` calls `app_smtp_config()`, which is defined only in `public/app/helpers/mailer.php`. Only `public/app/router.php` loaded that file, and managed page routes such as `/contact` do not pass through the router, so every email form submission that passed verification threw `Error: Call to undefined function app_smtp_config()`. Introduced by commit 30b05f6. Fix: one `require_once` in `public/app/models/Form.php`. The phone verification fault is a separate fault; its cause is not proven and it is not fixed.
- **Functionalities:** An email form submission now reaches the SMTP send. A send failure shows the existing on-page message in place of the Server error page. Rate limit, CSRF, verification rules and newsletter storage are unchanged.
- **Data structures and algorithms:** No data structure or algorithm change. Path: `PageController::show()` to `Form::handlePageSubmission()` to `verifyRecaptchaForForm()` to `sendEmailSubmission()` to `smtpTransportConfiguration()` to `app_smtp_config()`.
- **Testing:** A local harness loaded the files that `public/index.php` loads for a managed page and called `sendEmailSubmission()` with SMTP pointed at a closed local port. Before the fix: the undefined function Error at `Form.php:494`. After the fix: the on-page send failure message. `php -l` passed. No live submission was made and the host error log was not read.
- **Criteria / pass test:** Unchanged from the entry. Open until one live submission returns a success response and the message arrives at the form recipient. If the host log for Dec 24, 2026, about 01:49 UTC shows a different exception, this cause is wrong for that submission.
- **Ramifications:** The live send itself is unproven: mailbox credentials and account status (C-07) can still make it fail. The phone fault stays open: `public/app/views/partials/form-section.php` attaches the token handler on `DOMContentLoaded` only if the `async` reCAPTCHA script has already loaded, which is a suspected cause and needs the on-screen message from the phone to confirm.

Status: Open

### S1F-07: AI generation session header diagnosis and bounded fix

- **Deliverables:** A named cause for the failed generation run, from the request path and the profile configuration. A fix inside this entry only if the cause proves small (send the header, or correct the profile). If it does not, stop and report back for a ruling.
- **Functionalities:** Source: S1-07, GitHub issue #30. One generation run on the default profile failed within seconds with the error "Request is missing x-opencode-session and cannot be routed efficiently"; nothing was saved. Existing users on that profile get a result from a generation run.
- **Data structures and algorithms:** Trace from `public/app/controllers/Admin/PiecesAdminController.php` to the request headers built in `public/app/lib/ai/AiProviderClient.php`, and read the stored profile. No file under `public/app` names `x-opencode-session`.
- **Testing:** Diagnose from the code and the provider documentation. After a fix, retest with one generation run.
- **Criteria / pass test:** Profile: Aspiring Creator. Closes when one generation run completes: a result returns, saves and the cost of the run is recorded as a run count. S1-07 closes only when that retest passes.
- **Ramifications:** Must not break: generation and refinement with other providers and profiles. A session header sends a new value to an external service, so the value carries no personal data and `docs/dependencies.md` is updated first. A run cap is later fix work, not this entry.

#### Prompt record: S1F-07 diagnosis and fix (Dec 24, 2026)

- **Deliverables:** Named cause: the OpenCode Go gateway requires an `x-opencode-session` header and `AiProviderClient` never set it. The stored profile is not at fault. Provider documentation, read Dec 24, 2026 (https://opencode.ai/docs/go/ and https://opencode.ai/docs/console/gateways/): a client sends a stable session ID, one per conversation, not new on every request and not shared across conversations (CONFIRMED). Fix: the client sends a server-made random ID on OpenCode Go requests. `docs/dependencies.md` updated in the same commit.
- **Functionalities:** Generation, refinement and image description on an OpenCode Go profile now send the header. Other providers, OpenCode Zen included, send the same headers as before.
- **Data structures and algorithms:** Path: `PiecesAdminController::generate()` to `UserAiVendorSettings::find()` (table `user_ai_vendor_settings`: `user_id`, `vendor`, `profile_name`, `endpoint_kind`, `enabled`, `capabilities`, `model`; no session field) to `new AiProviderClient(vendor, model, endpoint_kind, key)` to `generate()`, which posted only `Content-Type` and `Authorization` for this profile. One private property holding `ses_` plus 32 hex characters, made in the constructor. No stored field, schema change or config key.
- **Testing:** A local mock-transport check of the built requests: header present on OpenCode Go (both transports, generation and image), absent on every other provider, unchanged across a truncation retry, different between clients. Against the pin the OpenCode Go header checks failed. `php tests/ai-provider-client.php`: 17 of 17 pass. `php -l` passed. No live generation was run.
- **Criteria / pass test:** Unchanged from the entry. Open until one live generation run completes.
- **Ramifications:** The ID lasts one client instance, so each attempt or refinement request is sent as its own conversation. Each is a single-turn request today, but prompt caching does not carry across attempts. The same provider page says Go is designed for coding agents and asks clients to send their own user agent; this fix does not change the user agent, and whether the live gateway accepts the request without that is unproven.

Status: Open

### S1F-08: Sign-in and form mail: recipient and rate-limit hardening

- **Deliverables:** Harden the rate limit on the anonymous mail paths and add guards to the email sign-in route. Files in scope: the visitor key in `public/app/helpers/audit-log.php`, the limit check in `public/app/helpers/rate-limit.php`, the sign-in mail path in `public/app/helpers/mailer.php` and `public/app/helpers/magic-link.php`, the member and admin email sign-in routes (`public/app/controllers/UserAuthController.php`, `public/app/controllers/Admin/AuthController.php`) and their request forms, and the contact form paths (`public/app/models/Form.php`, `public/index.php`) for the visitor key.
- **Functionalities:** Source: mail-code sweep of Dec 24, 2026. The anonymous sign-in mail path lets the request choose the recipient. The limits on the anonymous mail paths have two faults: the per-visitor cap does not hold against a requester who means to reset it, and the check lets the request through when it cannot run. The contact form paths share the first fault. Real members, admins and visitors see no change on normal use. Owner ruling, Dec 24, 2026: the fix lands before the mailbox sending restriction is lifted.
- **Data structures and algorithms:** The existing `request_rate_limits` buckets and fixed-window count. No schema change. Candidate shapes, chosen at implementation inside the criteria: key the limit on the network address alone; fail closed when the limit check cannot run; add the site's existing form token check to the sign-in mail route.
- **Testing:** A local or code-level test of the cap and of the failure behaviour before deploy. After the fix, Muse runs bounded live checks: repeat requests past the cap from one client, and one true sign-in mail to the owner's own address once sending works again. The live mail half of this retest waits on the mailbox sending restriction lifting; the fix still lands first.
- **Criteria / pass test:** Profiles: Admin Owner, Member, Curious Visitor (contact form paths). Closes when all of these hold: a script can no longer send sign-in mail to an open-ended list of addresses; a real member or admin still gets a sign-in mail on the first try; the per-address cap stays; a visitor past the contact form cap stays capped; sign-in by password or OAuth is untouched; who may sign in is unchanged; both halves of the retest pass.
- **Ramifications:** Must not break: the admin address allowlist, the neutral confirmation on the sign-in request pages, and contact form delivery and newsletter signup. The limiter and its visitor key are shared with admin OAuth sign-in and the AI actions, and the admin email route shares a limit scope with OAuth start, so any change to the key or to failure behaviour is bounded to leave OAuth sign-in as it is. A cap keyed on the network address is shared by everyone behind that address. Failing closed stops sign-in and form mail while the rate-limit store is unavailable, including on a deployment that has not yet created its table.

#### Prompt record: S1F-08 build (Dec 24, 2026)

- **Deliverables:** A network-address visitor key, `operational_network_subject_hash()` in `public/app/helpers/audit-log.php`. An opt-in `$failClosed` argument on `rate_limit_consume()` in `public/app/helpers/rate-limit.php`. Both used by `magic_link_rate_limited()` in `public/app/helpers/magic-link.php`, by `Form::handlePageSubmission()` and by the legacy contact handler in `public/index.php`. A test, `tests/mail-rate-limit.php`. The controllers, the request forms and `public/app/helpers/mailer.php` needed no change. The form token check was not added: the key and failure changes meet the criteria without it, and it would add a way for a real first sign-in request to fail.
- **Functionalities:** Sign-in mail is capped at 10 requests per network address per hour, whatever else the request carries, and stays at 3 per email address per 15 minutes. When the limit cannot be checked, the sign-in routes show the usual confirmation and send nothing, and email forms show the existing "Too many" refusal with status 429. Newsletter signup still goes through in that case. Contact and newsletter share the 5 per hour bucket as before, now keyed on the network address.
- **Data structures and algorithms:** The same `request_rate_limits` buckets and fixed-window count. No schema change. The shared visitor key and the default fail-open behaviour are unchanged, so OAuth sign-in and the AI actions behave as before. The admin email route keeps its first check in the `admin_oauth_start` scope it shares with OAuth, on the shared key and failing open; the send itself is gated by the network-address check.
- **Testing:** `php tests/mail-rate-limit.php`: 7 of 7 pass; against the pin it failed on the per-visitor cap and on both unavailable-store cases. `php tests/rate-limit.php`: 14 of 14 pass. `php -l` passed on every changed PHP file. A local run of the real routes on a temporary MySQL database: 25 varied member requests from one address reached the send step 10 times (25 at the pin); with the limit table renamed away, member and admin requests reached it 0 times (1 each at the pin), the email form and the legacy contact page answered 429, and newsletter signup succeeded. No mail was sent and no live check was made.
- **Criteria / pass test:** Unchanged from the entry. Open until both halves of the retest pass; the live mail half waits on the mailbox sending restriction lifting.
- **Ramifications:** Everyone behind one network address now shares each cap. A requester who can change network address, including within an IPv6 range, gets a fresh per-visitor bucket. A deployment without the limit table sends no sign-in or form mail until `scripts/setup-database.php` creates it.

Status: Open

### S1F-09: Sign-in link domain validation

- **Deliverables:** Make the sign-in link's base come from the site's own configured address, or check the request's domain against an allowed value and fall back to the configured one. File in scope: `public/app/helpers/magic-link.php`.
- **Functionalities:** Source: mail-code sweep of Dec 24, 2026. The link's domain is built from the incoming request with no check against an allowed domain, so a real sign-in mail could carry a foreign domain, and the token in such a link would open a session for whoever holds it. Members and admins see no change on the real domain. Owner ruling, Dec 24, 2026: the fix lands before the mailbox sending restriction is lifted.
- **Data structures and algorithms:** No data structure or schema change. The configured address already has two sources, the Canonical Public URL field in Site Identity and `PUBLIC_SITE_URL`. No new config key unless the build shows one is needed; if one is needed, stop at build time, name it here and ask for a ruling. The existing `seo_origin()` helper is not enough as it stands, because it can still take the domain from the request.
- **Testing:** A bounded request with a foreign domain value, run locally or as a code-level test, showing that the produced link still names the site's domain. Then one true sign-in mail check once sending works again.
- **Criteria / pass test:** Profiles: Admin Owner, Member. Closes when a sign-in mail's link always names the site's own domain, whatever the request carries, and normal sign-in on the real domain works unchanged, proven by both checks above.
- **Ramifications:** Must not break: member and admin email sign-in, the single use and expiry of the token, local development on a loopback address, and duplicated deployments, each of which must get its own domain from its own settings, never one written into code. What happens when neither configured address is set is a build-time stop for a ruling. A wrong configured address would send every sign-in link to the wrong place, so the live value is checked before deploy.

#### Prompt record: S1F-09 build (Dec 24, 2026)

- **Deliverables:** `magic_link_origin()` in `public/app/helpers/magic-link.php`, used by `magic_link_issue()` for the sign-in link's base. A test, `tests/magic-link-domain.php`. One line in `tests/mail-rate-limit.php`, which now sets a site address so that its sends still happen. No new config key.
- **Functionalities:** The link's base is the Canonical Public URL from Site Identity, then `PUBLIC_SITE_URL`. The request's domain and scheme are no longer read. Owner ruling, Dec 24, 2026, at build time: when neither is set, or neither is a valid http or https URL, no sign-in mail is sent, the reason is written to the error log and the page shows the usual confirmation. A configured address that differs from the address a person is browsing (for example `www` against the bare domain) now wins.
- **Data structures and algorithms:** No data structure or schema change. An ordered list of the two sources; the first that parses as http or https is reduced to scheme, host and port, so a trailing slash or path is dropped. The check runs before any token row is deleted or written. Token value, hash, single use and 900 second expiry are unchanged.
- **Testing:** `php tests/magic-link-domain.php`: 14 of 14 pass; against the pin 4 of 14 passed, with the foreign-domain cases failing. `php tests/mail-rate-limit.php`: 7 of 7 pass. `php tests/rate-limit.php`: 14 of 14 pass. `php -l` passed on every changed PHP file. Code-level only: no mail was sent, no live check was made and the live configured value was not read.
- **Criteria / pass test:** Unchanged from the entry. Open until the true sign-in mail check passes once sending works again. The live configured address is checked before deploy.
- **Ramifications:** A deployment with no usable configured address, local installs included, now has no email sign-in until one is set. `SETUP.md` and `env.example` state that sign-in mail needs a configured address (notes updated after the build). `seo_origin()` and its other callers are unchanged.

Status: Open

## Slice 2: C2.js piece class

Six entries. Slice 2 is planned Dec 24, 2026 under the owner-approved parity re-map. Piece 114 (2D C2.js) is the reference case, and existing pieces must not change or break. Each entry defines build or proof work for a later prompt and authorises nothing beyond its own named scope. No entry in this slice uses an AI generation run or sends mail.

The six deferred proofs in the floating slice (milestone 5: S1-06, S1-07, S1F-06, S1F-07, S1F-08 and S1F-09; issues #29, #30, #42, #43, #46 and #47) do not gate Slice 2, because the C2.js work uses no AI generation run and no mail.

### S2-01: Piece 114 reference-case read

- **Deliverables:** A read record of live piece 114 (2D C2.js), its stored piece record and its code, taken as the reference case. It records, by file and surface where the code gives it, how the piece sets its canvas size, takes pointer input, takes keyboard input, works in fullscreen and handles resize. It separates what is common to C2.js pieces from what is specific to piece 114, and lists each gap where piece 114 gives no answer.
- **Functionalities:** Gives the contract and the template a proven starting point. Existing pieces: nothing changes.
- **Data structures and algorithms:** A table of behaviour by surface, each row citing a file or a stored field and marked common or specific to piece 114, plus a gap list. Sources are the stored piece record and version code, and the C2.js runtime the site wraps around them (`public/app/helpers/piece-render.php`). No algorithm.
- **Testing:** View the live piece and read its record and code. Change nothing. Check each of the five behaviours has either a cited answer or a line in the gap list.
- **Criteria / pass test:** Profiles: Signed-in Member first, Signed-out Visitor second, because a visitor runs the piece and a member builds on it. Closes when all five behaviours are recorded or listed as gaps, and each recorded item is marked common or specific.
- **Ramifications:** A read only; it changes no code and no piece. Must not break: piece 114 and its record. One piece is one sample, so what reads as common is confirmed against the shared runtime code or marked unproven.

Evidence: read on Dec 24, 2026, at pin `df6d8a37`. Sources: a signed-out fetch of `/pieces/114`, `/embed/pieces/114` and the public record `GET /api/art-pieces/114` (engine `c2`, version 260, `generation_mode` `c2_interactive`, `sonic_params` enabled); "record line" below means a line of that version's `generated_code` field. `piece-render.php` wraps the record in an iframe document that loads `public/assets/js/piece-runtime.js`, which holds most of the shared behaviour; the live copies of it and of `piece-fullscreen.js` match the pin byte for byte. (1) Canvas sizing. Common to C2.js pieces: a fixed 1280×720 bitmap (`piece-runtime.js:1446-1459`), scaled to fit its container at that aspect ratio and centred (`piece-runtime.js:1478-1486`, `1942-1954`), which overrides the 100vw by 100vh size in the record's `css_code`; the public page gives the iframe a 560px height (`public/app/views/partials/piece-stage.php:95`). Specific to piece 114: it lays out from `canvas.width` and `canvas.height` on each frame (record lines 12-13, 91-93). (2) Pointer input. Common to C2.js pieces: `touch-action:none` and a canvas box equal to the visible bitmap, so pointer coordinates map correctly (`piece-runtime.js:1943`, `1471-1486`). Common to `c2_interactive` pieces with sound, camera or hand control, not to all C2.js pieces: a pointer-position feed for sound and a synthetic hand pointer (`piece-runtime.js:1959-2034`). Specific to piece 114: its own `pointerdown`, `pointermove`, `pointerup`, `pointercancel` and `pointerleave` handlers, which seed particles and bursts (record lines 52-82). (3) Keyboard input. Gap: the record's code has no key listener, and the runtime hands the sketch no keyboard input (`piece-runtime.js:2138`), so neither source says how a C2.js piece takes keys. The page's "Play notes" toggle sends physical keys to the sound engine only, not to the sketch (`public/assets/js/piece-fullscreen.js:266-300`). (4) Fullscreen. Common to C2.js pieces (the public page and embed code is shared by pieces): a button puts the stage in fullscreen, with a CSS overlay where the Fullscreen API is unavailable and Escape to leave (`public/assets/js/piece-fullscreen.js:25-84`; `public/app/controllers/EmbedController.php:77`, `97`), and the iframe grows to the full stage (`public/app/helpers/immersive-chrome.php:1301-1321`). Piece 114 has no fullscreen code of its own. (5) Resize. Common to C2.js pieces: the runtime's window `resize` listener sets the bitmap to 1280×720 again and refits the canvas box (`piece-runtime.js:1955-1958`). Specific to piece 114: no resize handler; its frame loop redraws from the current canvas size (record lines 89-94). Limits: read from source and fetched files, with nothing run in a browser. On the immersive surface only canvas sizing was read (a 1280×720 off-screen canvas, `public/assets/js/immersive-gallery.js:5030-5033`); the ZIP export was not read.

Status: Closed

### S2-02: C2.js runtime contract

- **Deliverables:** One contract document for C2.js pieces at `docs/c2js-runtime-contract.md`, beside the programme documents in `docs/`.
- **Functionalities:** Gives a template user rules to follow for canvas sizing, pointer input, keyboard input, fullscreen, resize, start and stop behaviour, and what a piece must show when it cannot start. Existing pieces: nothing changes, and none is required to meet the contract by this entry.
- **Data structures and algorithms:** A Markdown list of rules. Each rule cites the S2-01 finding it rests on, or is marked as a new rule with its reason. No algorithm.
- **Testing:** Check that each named topic has a rule, and that each rule has a citation or a new-rule mark with a reason. Compare each cited rule with its S2-01 finding.
- **Criteria / pass test:** Profile: Signed-in Member. Closes when every named topic has at least one rule a template user can follow and every rule is cited or marked new with its reason.
- **Ramifications:** No code in this entry. Must not break: existing pieces and `docs/piece-surface-parity.md`, which stays the surface capability matrix; a conflict with it stops the entry for a ruling.

Evidence: written on Dec 24, 2026, from pin `72640b8f`. Contract file: `docs/c2js-runtime-contract.md`. Topics, each with at least one rule: canvas sizing (C1-C3), pointer input (P1-P4), keyboard input (K1-K2), fullscreen (F1-F2), resize (R1-R2), start and stop behaviour (S1-S4), and what a piece must show when it cannot start (E1-E3). Of 20 rules, 11 rest on S2-01 findings (C1, C2, P1-P3, K1, K2, F1, F2, R1, R2) and 9 are new: C3 (lay out from the canvas size, not fixed numbers), P4 (show the picture with no pointer input), S1 (define `window.sketch`), S2 (one `startFrame` loop, no reliance on a stop handle), S3 (promise no start, stop or pause), S4 (a returned cleanup also stops the loop), E1 (always define `window.sketch`), E2 (throw a plain error rather than leave a blank canvas) and E3 (do not count on the message on every surface). Parity check against `docs/piece-surface-parity.md`: no conflict found. Limits: read from source, with nothing run in a browser; no template or piece was built against the rules. The ZIP export's C2.js bootstrap, which S2-01 did not read, sizes the bitmap from the element box, not 1280×720 (`public/app/helpers/piece-render.php:2890-2894`), so C1, F2 and R1 describe the public page and embed rather than the ZIP; C3 covers layout there. The immersive and ZIP code was read only where the rules cite it.

Status: Closed

### S2-03: C2.js piece template

- **Deliverables:** One documented template piece file set that follows the S2-02 contract: a minimal C2.js piece with canvas sizing, pointer input, keyboard input, fullscreen and resize in place, with each contract rule marked in the template where a creator changes it.
- **Functionalities:** A member can start a C2.js piece from the template. Existing pieces: nothing changes; the template is additive.
- **Data structures and algorithms:** Piece code in the HTML, CSS and JavaScript parts a piece version already holds. The repo already holds starter templates (`ArtPieceStarterTemplate`); this entry does not edit or replace them. Where the file set sits is chosen at implementation; if it needs a schema change or a change to an existing starter template, stop and ask for a ruling. Resize recomputes the canvas size from its container; no other algorithm.
- **Testing:** Before the build, record how piece 114 and piece 123 render. Run the template locally and check each contract rule. Check piece 114 and piece 123 again after the change.
- **Criteria / pass test:** Profile: Signed-in Member. Closes when the template runs, meets every contract rule, carries a mark for each rule, and piece 114 and piece 123 render as before.
- **Ramifications:** Must not break: piece 114, piece 123, other engines, existing starter templates and the piece surfaces. No site-specific content goes into the template.

Evidence: built on Dec 24, 2026, from pin `f946bbd1`. Location: `docs/templates/c2js-piece/` (`piece.html`, `piece.css`, `piece.js`), beside the contract, because `docs/` is not web-served (the deploy workflow uploads `public/` only) and the choice needs no schema change and no change to `ArtPieceStarterTemplate`. All 20 contract rule IDs are named in at least one mark. Before record, from signed-out `GET /api/art-pieces/<id>` reads and the pin's code: piece 114 is engine `c2`, version 260, `c2_interactive`; canvas: fixed 1280×720 bitmap scaled to fit and centred by the runtime, redrawn each frame from `canvas.width` and `canvas.height`; input: its own `pointerdown`, `pointermove`, `pointerup`, `pointercancel` and `pointerleave` handlers that seed particles and bursts, and no key listener. Piece 123 is engine `aframe`, not C2.js, version 288, mode `aframe`; canvas: the A-Frame scene and canvas fill the iframe (`public/app/helpers/piece-render.php:141-143`), showing a background plane, a rotating and pulsing GLB heart, 2400 orbiting cells and a pink haze; input: its own code has no pointer or key listener, the runtime adds tap or click to move the view (`public/assets/js/piece-runtime.js:2381`, `2433`) and ignores W, A, S and D (`piece-runtime.js:1-17`). Local run: the three files rendered through `piece_render_document()` in an iframe with the public stage's fullscreen button (stage markup reproduced by hand, no database), with the pin's `piece-runtime.js` and `piece-fullscreen.js` and c2.js 1.0.9 from its CDN, in headless Chromium 159 through Playwright, in both `c2` and `c2_interactive` mode; the save-time checks (`art_piece_preflight_code`, `art_piece_preflight_document`) accept the files in both modes. Results: canvas sizing passed (1280×720, fitted and centred; a forced 400×600 bitmap still laid out correctly); pointer input passed (mouse move, click, mapping after resize, emulated touch drag, picture shown with no input); keyboard input passed (arrow keys, W, Space and Enter changed nothing); fullscreen passed (native and the CSS overlay, same picture larger; Escape left the overlay, while headless Chromium did not leave native fullscreen on Escape and the button was used); resize passed (refit and redrawn at narrow and wide widths); start and stop passed (`window.sketch` defined, one `startFrame` call, nothing returned); cannot start passed (with c2 absent the template's plain error shows in the banner; with the CDN blocked the runtime's own message shows). Not exercised: E3, because it concerns the immersive collection wall, which was not run; S3's promise and no-saved-state part, F1 and K2 were checked by reading the template only. After check: the `GET /api/art-pieces/114` and `/123` responses are byte-identical to the before reads, and the live `piece-runtime.js` and `piece-fullscreen.js` match the pin. Limits: piece 114 and piece 123 were recorded from records and code, not viewed running; the immersive view, the ZIP export, Safari, Firefox and a real phone were not run; the template was not saved as a piece on any site.

Status: Closed

### S2-04: Sample piece built on the template

- **Deliverables:** One new sample piece built from the S2-03 template only, published through the normal piece path without AI generation.
- **Functionalities:** A visitor can run the sample piece from its public page, and a member can see what the template produces. Existing pieces: nothing changes; the public pieces list gains one piece.
- **Data structures and algorithms:** One new piece record and version, made through the manual piece form. No schema change and no new algorithm.
- **Testing:** Compare the sample code with the template to show it started there. Publish it, then open its public page signed out and run it.
- **Criteria / pass test:** Profiles: Signed-out Visitor first, Signed-in Member second. Closes when the sample piece is published and runs from its public page.
- **Ramifications:** No template change is folded into this entry; a template fault found here goes back to S2-03 as its own fix. Must not break: existing pieces, their order in the list and their public addresses.

Evidence: built and published on Dec 24, 2026, from pin `9c04b935`. Changes to the template, each inside a creator mark: page colour `#101820` to `#1b1035` in `piece.css` (the "change the page colour here" mark); in `piece.js`, under the "change the drawing here" mark, the canvas clear colour `#101820` to `#1b1035`, the circle colour `#f2b134` to `#4fd1c5` and the circle radius factor `0.1` to `0.15`. No other edit; all 20 contract rule IDs are in the stored CSS and JavaScript, which match the edited files. New piece: ID 124, version 289, engine `c2`, at `/pieces/124` (`https://augmenthumankind.com/pieces/124`). Publish path: the manual piece form `/admin/pieces/create` in an existing admin session, status Active, submitted with Create Piece; no AI generation (no vendor or model on the version, attempt count 0). Signed-out run in a browser with no admin session: the canvas shows the circle, pass; the pointer moves it, pass; the page shows no error (error banner hidden, no console errors), pass. Public pieces list, signed out: 105 before and 106 after; 124 is first; before the publish the first three were 123, 122, 121 and the last three 65, 66, 67; the order of the 105 existing pieces matches the before record, pass. `GET /api/art-pieces/114`: engine `c2` and version 260, unchanged. Limits of this pass: the form stores its own `<canvas id="piece-canvas"></canvas>` for C2.js in place of `piece.html`, so the template's canvas `aria-label` and HTML comment are not in the sample; publishing at the form's default position 0 raised `sort_order` by one and reset `updated_at` on all 105 existing pieces, piece 114 included, with no other public field changed; a thumbnail (`/image/237`, no alt text) was captured on save and is not judged here (S2-05); the run used mouse movement in a desktop app's browser at a 351px-wide viewport, where the pointer moves the circle only over the 320×180 canvas, not the rest of the 560px stage; touch, fullscreen, resize and a desktop width were not run (S2-06).

Status: Closed

### S2-05: Sample piece thumbnail

- **Deliverables:** A thumbnail for the published sample piece, made from the sample piece itself, as AugmentrART requires for every published piece.
- **Functionalities:** The thumbnail shows in the pieces list next to the sample piece. Existing pieces: nothing changes; no other piece gains or loses a thumbnail.
- **Data structures and algorithms:** The existing piece thumbnail path: a PNG captured from the running piece, stored as other piece thumbnails are, and named by the piece's `thumbnail_url`, with alt text. No schema change and no new algorithm. A thumbnail captured when the piece was saved counts if it meets the pass test.
- **Testing:** Open the pieces list signed out and compare the thumbnail with the running piece. Read the piece's thumbnail field in the admin.
- **Criteria / pass test:** Profiles: Signed-out Visitor first, Admin Owner second. Closes when the thumbnail comes from the sample piece, sits where piece thumbnails sit and shows in the pieces list next to it with alt text.
- **Ramifications:** A captured thumbnail adds one stored media file, so media counts rise by one. Must not break: the other thumbnails and the pieces list.
- **Build note:** Owner ruling, choice A (Dec 24, 2026), widened this entry: the pass test needs alt text on piece 124, and no admin field wrote `thumbnail_alt_text`. Files changed: `public/app/views/admin/pieces/form.php`, `public/app/controllers/Admin/PiecesAdminController.php` and `docs/ISSUES.md`. Save order: a submitted non-empty value wins and is stored (trimmed, at most 500 characters) on create, edit and thumbnail capture; an empty value writes nothing, so it never erases existing alt text, and only thumbnail capture then auto-sets it from the piece's prompt, as before. The AI generate-preview page has no field and still auto-sets from the prompt. Setting the alt text on piece 124 follows in the completion prompt after this build merges and deploys.

Evidence: completed on Dec 24, 2026, from pin `a2009f07`. First pass: the thumbnail passed (`/image/237`, a PNG of 2,797 bytes at 320×180, one teal circle centred on a dark purple field, matching the running piece and shown beside it in the signed-out list) and the alt text was blocked, because no admin field wrote it; that record stays on branch `docs/s2-05-sample-thumbnail` at `36660d51517c98c795647c10639722d001a69923`, left unmerged, and this paragraph supersedes it. The thumbnail judgment stands; the image was not recaptured or judged again. Field build: merged as `a2009f07a777af87fa6811640196b91655a631fc` (see the Build note). Deploy proof: the live edit form `/admin/pieces/124/edit`, opened in an existing admin session, showed the "Thumbnail alt text" field, empty. Alt text set with that field and Update Piece, with no other field changed and the capture control not used: "Teal circle on a dark purple field, from the C2.js template sample piece." `GET /api/art-pieces/124` before: engine `c2`, version 289, status `active`, `thumbnail_url` `/image/237`, `thumbnail_alt_text` null. After: engine `c2`, version 289, status `active`, `thumbnail_url` `/image/237`, `thumbnail_alt_text` the text above, word for word; the only other field that differs is `updated_at` (`2026-12-24 23:10:42.000` to `2026-12-24 23:27:15.836`), and the version count stays 1. List proof: the public pieces list `/pieces`, opened in a browser with no admin session, shows the sample piece first with `/image/237` beside it, and the image's `alt` attribute is the set text, not the title, pass. Pieces 114 (`/image/197`) and 123 (`/image/236`) keep their thumbnails and alt text: their public records are identical before and after the save, and the list shows each with its stored alt text, pass. Limits of this pass: the before records were read just before the save, with no session cookie; the list was read at one desktop-app browser size; of the other pieces only 114 and 123 were checked; no screen reader, phone, piece detail page or immersive view was run.

Status: Closed

### S2-06: Live proof, desktop and phone

- **Deliverables:** A record of the sample piece on the live site after its deploy, at a desktop width and a phone width, and of piece 114 and piece 123 in the same pass, with each check marked pass or fail and the page and width named.
- **Functionalities:** Proves end to end that the sample piece loads signed out, its canvas sizes right, pointer input works, keyboard input works, fullscreen works and resize keeps the piece running. Existing pieces: nothing changes; piece 114 and piece 123 render as before.
- **Data structures and algorithms:** A table of check by page by width. No algorithm.
- **Testing:** Use a separate signed-out window; the owner session is not signed out. Run every check at both widths and record how the width was set. Compare piece 114 and piece 123 with the S2-03 before record.
- **Criteria / pass test:** Profile: Signed-out Visitor. Closes when every check passes at both widths and piece 114 and piece 123 render as before. A fail in the sample piece returns to its own entry. A fail in an existing piece stops the slice and is reported before any fix.
- **Ramifications:** A proof only; it changes no code and no piece. Phone width in a desktop browser is not a device test, so the record says which was used.

Evidence: run on Dec 24, 2026, from pin `952f30a0`, signed out, against the live site. Browser and widths: Chromium 156.0.8078.4 driven by Playwright, each check in a new, empty profile with no admin session; desktop is an emulated 1280×800 viewport with mouse; phone is an emulated 390×844 viewport with mobile and touch emulation (device pixel ratio 3); neither is a resized window or a real device. Piece 124 (`/pieces/124`): (1) Load: desktop pass, phone pass; the canvas shows the teal circle on the dark purple field and the error banner is hidden. (2) Canvas size: desktop pass (1280×720 bitmap shown at about 996×560, centred in a 1180×560 frame); phone pass (1280×720 shown at 374×210, centred in a 374×560 frame); no horizontal scroll at either width. (3) Pointer: desktop pass by mouse, phone pass by emulated touch drag; the circle moved to each of three points. (4) Keyboard: desktop pass, phone pass; with focus in the piece, A, W, S, D, Q, Z and the four arrow keys reached the piece's frame, no error showed and the circle still followed the pointer (the first phone run measured the circle away from the touch point right after the keys; two repeat runs with a 2-second wait passed). (5) Fullscreen: entering with the page's button, filling the screen, staying running, leaving with the button and running on the page afterwards passed at both widths; leaving by Escape could not be proven by script, because a scripted Escape key did not end the browser's native fullscreen, in headless or headed Chromium; the owner then pressed Escape by hand in a desktop browser and reported that it works, and the owner also pressed Escape in a signed-out headed Chromium window opened at the emulated 390×844 phone viewport, where the page left native fullscreen without the exit button, the circle still followed the pointer and no error showed, so check 5 is desktop pass, phone pass (the browser of the desktop hand test was not stated; the phone-width test was not on a phone). Separately, at phone width with an iPhone user agent, where the page uses its CSS overlay instead of native fullscreen, the scripted Escape closed the overlay and the piece kept running. (6) Resize: desktop pass (1600×900, 1280×800, 1440×900), phone pass (360×800, 430×932, 390×844), by changing the emulated viewport while the piece ran; the canvas refitted, the circle still followed the pointer and no error showed. (7) Immersive collection wall (rule E3): not applicable at either width, because piece 124 stands in none of the four public collections (Apocalyptic, Asian Representation, Hello To Me, Painful Growth); no collection was created or changed, so E3 stays unexercised. Not part of check 7: the single-piece view `/immersive/pieces/124` opened at both widths and logged no console error; leaving it was not tested. Existing pieces (8): `/pieces/114` pass at both widths (canvas shows, no error banner); `/pieces/123` pass at both widths (A-Frame scene loaded and shows the heart, orbiting cells and background, no error banner); both match the S2-03 before record, compared by eye from screenshots. Public records: piece 114 is `c2`, version 260, `active`, `/image/197`; piece 123 is `aframe`, version 288, `active`, `/image/236`; engine, version and thumbnail match the S2-05 record. No fail was found in piece 124, 114 or 123. Limits of this pass: the hosting CDN's "Checking your browser" page (HTTP 403) answered some first loads, including those of the main run, and cleared by itself with no interaction before the checks ran; the only console errors were that 403 and a 404 for `/favicon.ico`; sound, camera, hand control, the ZIP export, Safari, Firefox and a real phone were not run. Nothing on the site was changed.
Substituted run (not check 7): run on Dec 24, 2026, signed out, on the live immersive wall of the Apocalyptic collection (`/immersive/collections/apocalyptic`). Piece 124's data ran in place of one work's data (the second work of the lower row, piece 11) in the test browser only, by rewriting the page as it arrived; nothing on the site was created, changed or deleted. Same headless Chromium and emulated 1280×800 and 390×844 viewports as above. Desktop: started pass, ran pass (its circle kept drawing), stopped on leaving by the wall's Back link pass (no further drawing, on the collection page). Phone: started pass, ran pass, stopped on leaving pass. No error at either width; the one console warning on the desktop wall was a three.js material notice, not from piece 124. Leaving is a page navigation, so the stop follows from the page unloading. Limits: the wall runs only the works nearest the camera live (three at desktop, one at phone width) and shows thumbnails for the rest, and only that live placement was tested. This proves the live wall code runs piece 124 and stops it on leaving; it does not prove piece 124 stands in a saved collection. Only a piece that fails to boot would test rule E3's warning about hidden errors, so that was not tested.

Status: Closed

## Slice 3: Reference-image generation

Six entries. Slice 3 is planned Dec 24, 2026 under the owner-approved parity re-map. The scope is reference-image generation: one image, at most 2 MB, attached at the prompt surface for an initial request or for a specific change. The image informs a vision-capable model. The image does not bind the output. The build extends the one AI request shape at the one AI door and adds no second AI door and no second request shape. Retention is the owner's Choice 2 ruling (Dec 24, 2026, made in the AugmentrART slice 17 framework and applied here under the owner's parity rule): the reference is kept with the prompt record. It is stored as part of that run record. It is private to the user. It is shown only in that user's run history. It is deleted when the record is deleted. It never enters the media library. It never enters a piece.

The probe run comes first. The probe proves the configured model accepts image input before the feature counts as working. It waits on two things: the OpenCode Go weekly reset (Dec 27, 2026, 6:00 PM CT) and the stored-key check in floating issues #30 (S1-07) and #43 (S1F-07). Planning itself is not gated. No Slice 3 build entry counts as working before the probe passes. If the probe shows the configured model does not accept image input, the slice stops at the probe and is reported. No build entry works around that result.

The test target is piece 124, which stands live as the proven C2.js sample, with an engine field and a version field on its piece record. The probe run and the first reference run target the C2.js contract Slice 2 proved (`docs/c2js-runtime-contract.md`). Every piece now carries an alt text field (owner ruling inside S2-05), so alt text is part of the generation output: a generated piece must arrive with alt text. Deploy is manual only: a push to main starts no deploy, proven twice in Slice 2, so the proof path carries the hand deploy as a named step.

Out of scope for this slice: rule E3's hidden-error warning (untested in Slice 2), and the C2 form canvas aria-label gap (awaits an owner ruling). Neither is a Slice 3 entry, check or fix.

Existing pieces must not change or break. Each entry defines build or proof work for a later prompt and authorises nothing beyond its own named scope.

### S3-01: Current AI door and run record read

- **Deliverables:** A read record of the one AI request shape at the one AI door, the prompt surface, the run record storage and the piece record. It records: where a prompt is entered for an initial request and for a specific change; what one generation run sends today and in what shape, including whether that shape can already carry an image; where a run record is stored, who can see it and what deletes it; and the piece record fields the Slice 2 outcome proved, namely the engine field, the version field and the alt text field on piece 124. It names, by file and field where the code gives it, the one place a reference image would attach, the one place it would travel in the request shape and the one place it would be stored with the run record. It lists each gap where the code gives no answer. For the S3-02 probe harness it also names: the harness file; the exact host place, in a place that is not web-served; the exact invocation or run command; the removal step for the harness after the probe; and whether the harness stays as a test file or is removed after the probe. Each of these items is recorded with its source, or the record carries the definite finding that no non-web-served runnable place on the host exists. A gap list line that leaves the host place undecided does not settle these items.
- **Functionalities:** Gives the later entries named places to build in. Existing pieces: nothing changes.
- **Data structures and algorithms:** A table of item by file and stored field, plus a gap list. Sources are code, stored fields and one named read-only host place check. That check establishes, from the host's own structure and settings read without change: whether a place on the host is not web-served (outside the deployed public folder and outside the deploy source); whether server PHP can run a script in that place, and by what invocation; and whether that place can load the app's own configuration and environment without copying any value out. No algorithm.
- **Testing:** Read the code and the stored fields. Change no code, no record and no piece. Run no AI generation. The host place check is read-only: it places no file on the host, changes no host setting, runs no harness and no probe, and copies no value out. Check that each named item has a cited answer or a line in the gap list, and that the harness and host items are settled as Deliverables states.
- **Criteria / pass test:** Profiles: Admin Owner first, Signed-in Member second, because the proven generation surface is the admin surface and the run history is the user's own. Closes when every item and all three places are recorded or listed as gaps, and only when the harness and host items are each named with a source or the definite no-place finding is recorded. The no-place finding triggers the S3-02 run place stop line.
- **Ramifications:** A read only; it changes no code, no record and no piece. The host place check is part of this read, and this read is the one place the host place is established: a wrong place named here sends the probe to the wrong environment. Must not break: piece 124 and the stored records read.

Evidence: read on Dec 24, 2026, at pin `080f36b8918d1f51dea86f64b4aa59a6bcaaa6ab`, plus one signed-out fetch of the public record `GET /api/art-pieces/124`. No AI run, probe, sign-in, `.env` read, host change or mail send. Result: items 1 to 7 are recorded, with gaps G1 to G5; the host items H1 to H7 are settled by the hPanel check recorded in rows 6a to 7c. Short names: PAC is `public/app/controllers/Admin/PiecesAdminController.php`; APC is `public/app/lib/ai/AiProviderClient.php`; views are under `public/app/views/admin/pieces/`.

| Item | Answer | Source |
|---|---|---|
| 1a. Prompt, initial request | Field `prompt` (textarea `#prompt`) in form `#generate-form`, sent as form data to `POST /admin/pieces/generate`. | `generate-form.php` lines 79, 138, 429; `public/app/router.php` line 340; PAC line 1176 |
| 1b. Prompt, specific change | Textarea `#ai_refine_prompt`, sent as JSON field `prompt` to `POST /admin/pieces/refine-ai`. The preview page's regenerate (`POST /admin/pieces/generate/regenerate`) takes no new prompt; it sends the original one. | `form.php` lines 707, 1581, 1660; `public/app/router.php` lines 342, 344; PAC lines 1553, 2060 |
| 1c. What one run sends today | One `AiProviderClient::generate($systemPrompt, $userPrompt)` call, both text strings. One JSON body per transport: chat completions (`messages`, system and user), Google (`systemInstruction`, `contents[].parts[].text`), OpenAI responses (`instructions`, `input`), Anthropic (`system`, `messages`). A reply cut off at the output limit is sent once more. | APC lines 100, 132-208, 218-264; callers PAC lines 1296 (initial), 1648 (regenerate), 2234 (change) |
| 1d. Can that shape carry an image | No. The method takes two strings and every user-content value it builds is text only. | APC lines 100, 159, 177, 189, 205 |
| 2a. Where a run record is stored | A saved run is a row in table `art_piece_versions` (`prompt`, code fields, `generation_vendor`, `generation_model`, attempt and profile fields). An initial result not yet saved is held only in the PHP session key `pending_generation`. A change attempt that yields code is saved at once as a draft row. Separately, `audit_log_events` rows note AI requests without the prompt. | `public/app/helpers/art-piece-generation.php` line 171; PAC lines 1505, 2316, 2446, 2680; `public/app/helpers/audit-log.php` lines 81, 132 |
| 2b. Who can see it | Any signed-in admin identity, with no per-user filter. Signed out: the public piece record and versions routes return non-draft version rows, `prompt` included; their piece lookup excludes deleted pieces and does not filter on piece status (read from code, tried live on piece 124 only). No reader of `audit_log_events` was found in the app code. | `public/app/helpers/auth.php` lines 5-11; `public/app/controllers/ApiController.php` lines 155-168; `public/app/models/PlatformArtPiece.php` lines 324-337, 526-531; `public/app/helpers/art-piece-generation.php` line 109 |
| 2c. What deletes it | Admin version delete removes the row. Accepting a change removes the other drafts of that attempt sequence. Deleting a piece only marks it deleted; its version rows stay, and Trash has no purge for pieces. A session record is cleared on save or ends with the session. No delete of `audit_log_events` was found. | PAC lines 415, 539, 2633; `public/app/models/PlatformArtPieceVersion.php` lines 168-200; `public/app/models/PlatformArtPiece.php` line 413; `public/app/controllers/Admin/TrashController.php` lines 56-75 |
| 3a. Piece 124 engine field | `engine` = `c2` (version row 289 also reads `c2`, with `generation_mode` `c2`). | public record, fields `engine`, `current_version` |
| 3b. Piece 124 version field | `current_version_id` = 289; that row's `version_number` = 1; `version_count` = 1. | public record |
| 3c. Piece 124 alt text field | `thumbnail_alt_text` = "Teal circle on a dark purple field, from the C2.js template sample piece." (column on `art_pieces`). | public record; PAC line 623 |
| 4a. Place a reference image would attach | The prompt surface, at its two prompt fields: beside `#prompt` in `#generate-form` (already sent as form data) and beside `#ai_refine_prompt` (sent as JSON today). The code gives no single shared place (G1). | `generate-form.php` lines 79, 138, 429; `form.php` lines 707, 1660 |
| 4b. Place it would travel | The user message built inside `AiProviderClient::generate()`, the one point where all three run callers meet. Image part shapes for all four transports already exist in `describeImage()`. | APC lines 100, 157-206; 656, 673, 692, 705 |
| 4c. Place it would be stored with the run record | The `art_piece_versions` row of that run. It has no image field today (G2). | `public/app/helpers/art-piece-generation.php` line 171; PAC lines 1505, 2446 |
| 5. Image description request | Confirmed: it exists today and carries an image. Client method `AiProviderClient::describeImage($base64Image, $mimeType, $systemPrompt)`; its one caller is `PiecesAdminController::aiDescribeImage()` (`POST /admin/ai/describe-image`), which accepts stored-media image URLs. The user text on every transport is "What is in this image?". | APC line 607, image parts at lines 656, 673, 692, 705, user text at lines 657, 674, 693, 706; PAC lines 1844, 1958; `public/app/router.php` line 443 |
| 6a. Harness file | Settled (H1). `image-probe.php` in a folder named `ah-probe` in the account home, one PHP file, written and placed under the S3-02 prompt (no entry assigns that step; the note on issue #55 already states the S3-02 prompt must name it, and this record names the file it will place). No probe harness exists at the pin; `tests/` holds PHP suites outside the deploy source, and the test runner runs only a named list. | `scripts/run-tests.sh` `PHP_SUITES`; `.github/workflows/deploy.yml` `local-dir`; Muse read-only hPanel check, Dec 24, 2026, File Manager and Cron Jobs pages; Muse ruling |
| 6b. Exact host place, not web-served | Settled (H2). A new folder at the account home level: a folder named `ah-probe` in the account home. The top level ("All hosting files", path `/`) is reachable and lists folders including `public_html`, `domains`, `.config`, `.git_clones`, `.logs`, `.ssh`, and the account home path is the account home folder under `/home/`. The folder sits above `public_html`, outside the deployed public folder and outside the deploy source (the deploy puts `public/` into `public_html` only). It is not web-served: only `public_html` is the web root. | Muse read-only hPanel check, Dec 24, 2026, File Manager top level and Cron Jobs page (prefilled PHP command); `.github/workflows/deploy.yml` `local-dir`, `server-dir`; Muse ruling |
| 6c. Invocation or run command | Settled (H3). Run over the account's active SSH access, as `/usr/bin/php` followed by the account home path to `ah-probe/image-probe.php`. SSH access is Active for this account, and the SSH Access page shows a username and port. Named fallback if SSH cannot be used at probe time: the Cron Jobs PHP command type (no cron job is listed today); a cron job used that way is created for the one run and deleted in the same run. | Muse read-only hPanel check, Dec 24, 2026, SSH Access page and Cron Jobs page (both under Advanced); Muse ruling |
| 6d. Removal step after the probe | Settled (H4). After the probe, delete the harness file and then the `ah-probe` folder, by the same access that placed them (SSH or File Manager), in the same S3-02 run, and record the deletion in the probe record. | Muse read-only hPanel check, Dec 24, 2026, SSH Access page and File Manager; Muse ruling |
| 6e. Harness stays or is removed | Settled (H5). Removed after the probe, per H4. The harness does not stay as a test file. It is host-side probe tooling with access to the app's configuration path, so it does not remain on the host. | Muse read-only hPanel check, Dec 24, 2026, File Manager; Muse ruling |
| 7a. A place outside the deployed public folder and the deploy source | Settled (H2). The level above `public_html` is reachable on this account, and a folder named `ah-probe` in the account home there is outside the deployed public folder and the deploy source and is not web-served. | Muse read-only hPanel check, Dec 24, 2026, File Manager top level; `.github/workflows/deploy.yml` `local-dir`, `server-dir`; Muse ruling |
| 7b. Server PHP can run a script there, and how | Settled (H6): yes. Command-line PHP exists on this account (SSH active; the cron PHP command type is offered), and the site runs PHP 8.3.38. Invocation as in 6c. | Muse read-only hPanel check, Dec 24, 2026, SSH Access, Cron Jobs and PHP Info pages (all under Advanced); Muse ruling |
| 7c. That place can load the app's configuration without copying a value out | Settled (H7): yes, by code and by the PHP Info reading. A script there can require the deployed loader, database and encryption files and read the env file where it sits, as the app itself does. `open_basedir` has no value, so no base-directory limit bars a script in the home-level folder from reading them in place. No value is copied out. | `public/app/helpers/env.php` `ah_load_env_file`; `public/app/config/database.php` `db()`; `public/app/helpers/encryption.php` `ai_encryption_key`; Muse read-only hPanel check, Dec 24, 2026, PHP Info page; Muse ruling |

The place is found and named (a folder named `ah-probe` in the account home, on the Muse read-only hPanel check, Dec 24, 2026), so no no-place finding applies and the S3-02 run place stop line is not triggered.

Gap list:

- G1. The two prompt fields are separate forms with different request encodings.
- G2. No stored field holds a run's image. The unsaved session record would need to hold it too, and a schema change needs sign-off.
- G3. No run history per user exists: the version row carries no user column, versions are listed per piece, and the generation routes are admin only, so a Signed-in Member has no surface or history today. The retention wording "private to the user" has no existing place.
- G4. No `CREATE TABLE` for `art_pieces` or `art_piece_versions` is in the repo, so what a hard delete of a piece would do to its version rows is not given.
- G5. `docs/ISSUES.md` records no Evidence for C-20, and the repo does not say whether or where the host holds a pulled copy of the repo.

Host items H1 to H7 are settled by the Muse read-only hPanel check, Dec 24, 2026, and the rulings recorded here; no host item stays open. Two checks ride into the S3-02 run as its first steps, before the probe: confirm the live app's absolute path on the host (the record names public_html as the web root but the account also holds a domains folder), and confirm the command-line PHP version and open_basedir over SSH, because the 8.3.38 version and the empty open_basedir were read from the site's PHP Info page and the command line may differ.

Status: Closed

### S3-02: Probe run, image input

- **Deliverables:** A record of one probe run: whether the configured model accepts image input, what came back, whether any piece record was created or changed. No app run record holds the probe, because the AI client writes no record and the probe skips the admin controller and its audit logging. The probe record is the run record: the evidence record written under this entry when the probe runs, with its copy on this entry's GitHub issue. The harness creates no app run record, writes nothing to the app database and adds no audit row. The probe route is the existing image description request at the one AI door, and the record cites the S3-01 finding that confirms it.
- **Functionalities:** Settles whether the configured model accepts image input before any build counts as working. Existing pieces: nothing is meant to change; any piece record created or changed is recorded.
- **Data structures and algorithms:** One reference image, at most 2 MB, with one text prompt that names piece 124 and the C2.js contract Slice 2 proved as its subject, sent through the existing image description request at the one AI door (the request kind named in the S1F-07 record), with piece 124 as the test target record. The probe uses that existing request. It builds no extension to the generation request shape; that extension stays in S3-04. The probe runs at the client level, through `AiProviderClient::describeImage()`, called by a probe harness and not through the admin screen. The harness is probe tooling only: it is not app feature code, and it adds no route, no screen and no caller to the live app. The text that names piece 124 and the C2.js contract travels as the system prompt argument of `describeImage()`. The code sends "What is in this image?" as the user text on every transport, so the probe is judged on the model accepting the image and returning text, not on prompt fidelity. The probe image is a local image file, at most 2 MB, read and encoded by the harness. It is never uploaded to the media library and never stored in a piece. It is not feature data, and the retention build in S3-05 does not apply to it. The harness runs in the live app's server environment on the host, in a place that is not web-served. It loads the app's own configuration, profile lookup and decryption path, the same path the admin caller uses. The decryption key derives from the `AI_SETTINGS_ENCRYPTION_KEY` environment value, which stays on the host. No key value and no database material is copied off the host, and no key value is printed or recorded. No algorithm.
- **Testing:** Run one probe only, after both waits clear: the OpenCode Go weekly reset (Dec 27, 2026, 6:00 PM CT) has passed, and the stored-key check in floating issues #30 and #43 is settled. The probe runs only if the S3-01 read confirms, by file and field, that the image description request exists today and carries an image; the probe record cites that finding. The probe proves image input only. It builds no attach control, no storage change and no piece. The probe runs through the door itself at the client level: the harness calls `AiProviderClient::describeImage()`. S3-01 names the harness file and its run command, and records whether the harness stays as a test file or is removed after the probe; the probe record cites that naming. The probe image is the local file the harness reads; the probe record names the file, its size in megabytes and its image type only. Named exclusion: the probe does not run through `PiecesAdminController::aiDescribeImage()`. That caller accepts only stored-media image URLs and builds a fixed alt-text system prompt, so using it would force a media library upload that this slice forbids for the reference path, and it could not carry the probe system prompt. Code citations, both at main pin `6098ee4591dab6069bcbe450a8b08f64652e14b7`: `public/app/lib/ai/AiProviderClient.php` line 607 for `describeImage()`, and `public/app/controllers/Admin/PiecesAdminController.php` line 1844 for `aiDescribeImage()`. The harness uses the same configured AI profile and the same stored key as the one AI door. No key value is recorded in the probe record, in any file or in any report. The harness runs on the host, in the live app's server environment, in a place that is not web-served, and loads the app's own configuration, profile lookup and decryption path, the same path the admin caller uses, with no key value or database material copied off the host and no key value printed or recorded. S3-01 names the exact host place, the exact invocation and the removal step for the harness after the probe, and the probe record cites that naming.
- **Criteria / pass test:** Profiles: Admin Owner first, Signed-in Member second. Starts only on the S3-01 confirmation that the image description request exists today and carries an image. Stop line: if S3-01 finds no image-carrying request exists today, this entry does not run as written; the slice stops at that finding and is reported for an owner ruling before any later entry starts. No entry moves earlier on its own, no probe runs by a direct provider call outside the one AI door, and no second door is built for the probe. Run place stop line: if S3-01 finds no non-web-served runnable place on the host, this entry does not run as written; the slice stops at that finding and is reported for an owner ruling before any later entry starts. No local run with extracted key material stands in for it. Closes when the model accepts the image input and every item in the record is filled. If the model rejects image input, or the run fails before the model sees the image, this entry does not pass, the slice stops here, and the result is reported before any later entry starts.
- **Ramifications:** Every later build entry rests on this result. One probe shows that the configured model accepts image input; it says nothing about another model or about how closely output follows an image. Must not break: piece 124, other existing pieces and the media library.

**Evidence (Dec 24, 2026, probe run on the host):**

- Ruling applied: the owner ruled on Dec 24, 2026 that the OpenCode Go weekly reset does not gate this probe. The probe ran before the reset under that ruling. The entry text above is unchanged.
- Harness: `image-probe.php`, source in this branch at `scripts/probe/image-probe.php` (branch tip `d92016341b8598130306412b3ff101f864d36e47`; SHA-256 `c36ff9f0718e5488be9c7d9ef2aa447a5fcbb3c163442f808016cafbca068eae`). Placed by Muse through the hosting panel File Manager, in a folder named `ah-probe` in the account home, above public_html, not web-served. No SSH route exists on the owner's machine. No SSH was used.
- Probe image: the repo file `public/assets/friendly-guide.png`, copied to the host as `probe-image.png` beside the harness. PNG, 0.99 MB (992,762 bytes). Not uploaded to the media library. Not stored in any piece.
- Invocation: `/usr/bin/php` on the harness file, run once by a one-time cron job. The first job was set in local time and never fired, because the panel reads cron schedules in UTC. That job was deleted unfired. A replacement job set in UTC fired once, at 21:12 CT on Dec 24, 2026. Both jobs are deleted.
- Preflight lines from the run: PHP version 8.5.14 (the cron command line binary; the panel PHP Info page showed 8.3.38 for the web site on the same day). open_basedir empty. App path found in the account home's domains folder for augmenthumankind.com, in its public_html.
- Profile: the owner's Alt Text Generation preference profile, read through the app's own profile lookup and decryption path. The harness prints no model name, and none is recorded here.
- Run result: success. The one `describeImage()` call returned this text: "The image depicts a cartoon-style illustration of a green robot with a friendly face. The robot has a large, rounded body, two arms, and two legs. It has a single large eye in the center of its head, a small antenna on top, and a broad, cheerful smile. The robot's body is primarily green with blue limbs and a blue head. The robot appears to be in a relaxed pose, with its arms resting at its sides. To the right of the robot, there is a lightbulb with a thought bubble containing a lightbulb icon, suggesting an idea or inspiration. Regarding whether this image could inform a C2.js piece, the answer is yes. C2.js is a JavaScript framework for creating interactive data visualizations and art pieces that often involve dynamic and generative graphics. The playful and abstract nature of the robot and the lightbulb could inspire a C2.js piece that explores themes of creativity, automation, or artificial intelligence. The visual elements could be translated into code to create animations or interactive features, such as making the robot move or change expressions based on user input or data. The lightbulb could be used to trigger events or highlight areas of interest within the visualization. Thus, the image could serve as conceptual inspiration for a C2.js artwork."
- Stored-key check: the provider accepted the stored key for that profile and returned text. No key rejection. No usage-limit error.
- Records: the harness created no app run record, wrote nothing to the app database, and added no audit row. No piece record was created or changed. Its only write was `result.txt` in its own folder.
- Removal: after the run, the replacement cron job was deleted first. Then `result.txt`, `image-probe.php`, and `probe-image.png` were deleted. Then the `ah-probe` folder was deleted. Verified after removal: the account home listing shows no `ah-probe` folder, and the cron list shows only the three jobs that stood before the probe.
- Pass: PASS. The model accepted image input through the existing image description request at the one AI door and returned text about the image and the C2.js question.
- Accuracy note (Dec 24, 2026): the returned text is not a faithful read of the image. It reports one large eye where the image shows two, and a thought bubble that is not in the image. The pass line above rests on image acceptance and returned text only. This run is not evidence that the model reads a reference image accurately. Later Slice 3 proof runs must judge generated output on its own terms, not on description accuracy.

Status: Closed

### S3-03: Prompt surface attach build

- **Deliverables:** An attach control at the existing prompt surface, for an initial request and for a specific change, with its checks.
- **Functionalities:** A user can attach one image of at most 2 MB, with the limit stated to the user in megabytes. The surface shows the attached image and lets the user remove it before the run. It rejects a second image, a file over 2 MB and a file that is not an image, each with a plain message on the surface and no run started. The image is attached at the surface. It is not picked from the media library, and attaching it adds nothing to the media library. Prompts with no image attached work exactly as before. Existing pieces: nothing changes.
- **Data structures and algorithms:** One held image per request on the existing prompt surface, with a count check, a size check and an image-type check before any run. No image is sent to a model by this entry; that travel is S3-04.
- **Testing:** For an initial request and for a specific change: attach a valid image and see it shown, remove it, try a second image, try a file over 2 MB and try a file that is not an image; confirm each message and that no run starts. Run a text-only prompt. Confirm the media library is unchanged.
- **Criteria / pass test:** Profiles: Admin Owner first, Signed-in Member second. Closes when every check above passes on both request kinds. It does not count as working before the S3-02 probe passes.
- **Ramifications:** Extends the existing prompt surface only, and builds the surface and its checks only. Semantic HTML, a label, keyboard operation and sufficient contrast apply to the control and its messages. Must not break: text-only generation, existing pieces and the media library.

**Evidence (Dec 24, 2026, build record on branch `build/s3-03-attach`, from pin `9dfc63c7be8f1f84c173845ee2faa4829c3c3f7f`):**

- ISSUES.md rule (standing, owner): ISSUES.md is updated in the same commit set as the work it records. The status line stays Open on this branch; the close-out that flips it rides the merge starter. Every later starter for this entry notes this rule in its own text.
- Built: one shared control, `public/app/views/admin/pieces/reference-image-control.php`, included once beside `#prompt` in `generate-form.php` and once beside `#ai_refine_prompt` in `form.php`. The image is held in the browser only. The file input has no `name`, so no form submission or generation request carries it. No route, controller, database, storage or media library change.
- Choices made in this build, for review: 2 MB is read as 2 x 1024 x 1024 bytes (2,097,152), the convention of the app's other upload limits. "An image" is PNG, JPEG, WebP or GIF, the types the vision transports take, checked by type and by decoding the content; SVG and other formats are rejected. The input accepts a multiple selection only so that choosing two files shows a message; the browser therefore labels its button "Choose Files", and shows "No file chosen" beside an attached image.
- How checked: the app served locally from the branch (`php -S`), headless Chromium driven by Playwright, on fresh disposable local databases (MySQL 9.6). A local stand-in answered in place of the AI provider, so no request left the machine and no real model ran. The same run steps were repeated on a copy at the pin. The harness is not committed.
- Local setup needs, both also true at the pin and outside this entry: `scripts/setup-database.php` stops on MySQL 9.6 in strict mode (error 1101, `footer_credit` default), so the disposable server ran with `sql_mode=NO_ENGINE_SUBSTITUTION`; and with an OpenRouter profile and `SITE_TITLE` unset, every generation fails with `trim(): Argument #1 ($string) must be of type string, false given` (`AiProviderClient::generate()`), so the local `.env` set `SITE_TITLE`.

Checks (Admin Owner):

| Check | Initial request | Specific change |
|---|---|---|
| Attach a valid image and see it shown | PASS | PASS |
| Remove it | PASS | PASS |
| Second image: message, first image kept | PASS | PASS |
| Two files in one selection: message | PASS | PASS |
| File over 2 MB (2 MB + 1 byte): message; exactly 2 MB accepted | PASS | PASS |
| Not an image (text file, text renamed `.png`, SVG): message | PASS | PASS |
| No run starts on any attach, remove or rejection (no run request sent) | PASS | PASS |
| Limit stated in MB; control has a label | PASS | PASS |
| Keyboard: Tab from the prompt, Enter opens the chooser, Enter removes, focus returns | PASS | PASS |
| Text contrast at least 4.5:1, light and dark (message, label, hint) | PASS | PASS |
| Text-only run: request fields and values equal the pin's (sequence token aside) | PASS | PASS |
| Run with an image held: same request as text-only, no image in it | PASS | PASS |

- Media library unchanged after the attaches, removes and runs (`media_files`, `media_assets` and the uploads folder all empty before and after): PASS.
- Existing pieces: the change adds one control to two admin views and touches no stored data or public view. Not separately rendered.
- Signed-in Member, all attach and run checks: NOT RUN. A member has no prompt surface (S3-01 gap G3: the generation routes are admin only). Checked instead: a signed-in member opening the generate page and a piece edit page lands on `/admin/login` with no attach control: PASS.
- Screen reader announcement, Safari and Firefox: NOT RUN. Only headless Chromium was driven.

Test suites (`scripts/run-tests.sh`), at the pin and on the branch:

| Suite | At the pin | On the branch |
|---|---|---|
| ai-provider-client | PASS (17) | PASS (17) |
| art-piece-generation | PASS (167) | PASS (167) |
| art-piece-ordering | PASS (4) | PASS (4) |
| env | PASS (2) | PASS (2) |
| feature-flags | PASS (20) | PASS (20) |
| media-kind | PASS (8) | PASS (8) |
| rate-limit | PASS (14) | PASS (14) |
| reorder | PASS (9) | PASS (9) |
| search | PASS (20) | PASS (20) |
| serve-local | PASS (20) | PASS (20) |
| system-page-identity | PASS | PASS |
| system-page-navigation | PASS | PASS |
| three-runtime-consistency | PASS (149) | PASS (149) |
| mediapipe-offline-export | PASS (10) | PASS (10) |
| sonic-controller-behavior | PASS (14) | PASS (14) |
| main-js-reorder | PASS (17) | PASS (17) |
| media-registry | PASS (18) | PASS (18) |
- Review rulings (Dec 24, 2026): 2 MB reads as 2,097,152 bytes, the app upload convention. Accepted image types are PNG, JPEG, WebP and GIF, checked by content; SVG is rejected. The native file button text (Choose Files, and No file chosen beside an attached image) is accepted as it stands; the attached image preview is the surface's own display. The Signed-in Member checks are settled by the build record's finding: no member prompt surface exists, and the member redirect check passed.

Status: Closed

### S3-04: AI door extension build

- **Deliverables:** An extension of the one AI request shape at the one AI door so that one attached reference image travels with the prompt to the configured vision-capable model, for an initial request and for a specific change.
- **Functionalities:** The image informs the model. The image does not bind the output, and nothing here promises the output will match the image. The generation output includes the piece and its alt text: a generated piece must arrive with alt text in its alt text field (owner ruling inside S2-05). Existing pieces: nothing changes.
- **Data structures and algorithms:** One optional image on the existing request shape. No second AI door, no second request shape, no model change and no fallback model.
- **Testing:** This entry depends on S3-02 passing; if S3-02 has not passed, this entry does not start. The first reference run targets the C2.js contract Slice 2 proved, with piece 124 as the test target record. Run an initial request and a specific change with an image, confirm the generated piece arrives with alt text, and run a text-only generation through the same door.
- **Criteria / pass test:** Profiles: Admin Owner first, Signed-in Member second. Closes when the image travels with the prompt on both request kinds, the generated piece arrives with alt text and text-only generation works as before.
- **Ramifications:** An image sent to the model is data sent to an external service, so it is disclosed and `docs/dependencies.md` is updated first. Must not break: text-only generation through the same door, existing pieces and piece 124.

**Evidence (Dec 24, 2026, build record on branch `build/s3-04-ai-door`, from pin `f8154bf5a42ac1c4074c5e262467f3b92f17ed9e`):**

- ISSUES.md rule (standing, owner): ISSUES.md is updated in the same commit set as the work it records. The status line stays Open on this branch; the close-out that flips it rides the merge starter. Every later starter for this entry notes this rule in its own text.
- Alt text ruling (Muse, relayed by the owner, Dec 24, 2026): the model writes the alt text inside the same generation reply. Reasons: the entry says the generation output includes the piece and its alt text, and one reply carrying both is the plain reading; a follow-up call would double the provider calls and add a failure mode the entry never asked for; the payload check was written for the image travel, not to block the alt text. Conditions: (1) initial generation only, the change path is untouched; (2) the generation system prompt gains one alt-text block and the parser strips the reply block before the piece is stored; (3) a missing or unreadable block never fails a run, and the piece gets the prompt copy as before; (4) the check now reads: the text-only generation payload equals the pin's field for field, except the system prompt, which gains only the alt-text block; the with-image payload equals the text-only payload plus the image, on both request kinds; (5) both alt text paths are shown here.
- Added system prompt block, exact text (preceded by a blank line, appended in `PiecesAdminController::generate()` only): `ALT TEXT (required, and the one exception to the output rules above): end your reply with one <alt_text>...</alt_text> block, placed after the last code block. Inside it, write one plain sentence, under 200 characters, describing what the finished piece shows, for someone who cannot see it.` The reply block is read only when it closes the reply.
- Built: `AiProviderClient::generate()` takes one optional image in the `describeImage()` shapes. The initial form sends the file in its form data (`reference_image`); the change request sends `reference_image: {data, mime_type}` in its JSON body. The server checks the image again (one image, at most 2,097,152 bytes, PNG, JPEG, WebP or GIF by content, the claimed type ignored) and, when an image is present, the profile through `UserAiVendorSettings::visionSupportStatus`. A failed check answers 422 and the surface shows the message beside the attach control. `docs/dependencies.md` states the disclosure, and the attach control's hint now says the image is sent to the AI provider. No schema, table, column, route, model or storage change.
- Choices made in this build, for review: the preview page shows the drafted alt text in an editable field, so a person sees it before saving; an empty field saves the prompt copy. The preview page's Regenerate sends no image (the image is held only on the page it was attached on) and leaves the drafted alt text as it was. The server's content check reads the image header (`getimagesizefromstring`); it does not decode the whole image.
- How checked: the app served with `php -S` from this branch and from a copy at the pin, each on a fresh disposable database (MySQL 9.6, `sql_mode=NO_ENGINE_SUBSTITUTION`), headless Chromium driven by Playwright, `SITE_TITLE` and `PUBLIC_SITE_URL` set. A local proxy stood in for the provider and recorded each request; the app process ran under `sandbox-exec` with all non-local outbound traffic denied, and the browser aborted non-local requests. No real model ran. The harness is not committed. The piece 124 copy came from one signed-out GET of the public record `/api/art-pieces/124`, made before the runs.
- Profiles used: A, OpenRouter `openai/gpt-4o-mini` (chat completions, vision); B, DeepSeek `deepseek-chat` (not vision-capable); C, OpenCode Go `claude-sonnet-4` (Anthropic messages, vision; a stand-in profile name, not a claim the gateway serves it).

Checks (Admin Owner):

| Check | Result |
|---|---|
| Initial request with an image: stand-in receives the image (bytes equal the attached file) with the prompt, profiles A and C | PASS |
| Change request with an image: the same, profiles A and C | PASS |
| Text-only initial payload equals the pin's field for field except the system prompt, which gains only the alt-text block, profiles A and C | PASS |
| Text-only change payload equals the pin's field for field, profiles A and C | PASS |
| With-image payload equals the text-only payload plus the image, both kinds, profiles A and C (C's change compared against a text-only change on the same piece code) | PASS |
| Client level, 11 vendor and transport cases (all four transports): text-only body and header names equal the pin's; with an image, the image and prompt travel and every other body field is unchanged | PASS |
| Initial generation with an image (C2.js): saved piece carries the model-written alt text, not the prompt | PASS |
| Text-only initial generation: the same | PASS |
| Fallback, reply with no alt block: the run succeeds, the piece gets the prompt copy (as at the pin), no `alt_text` text in the stored code | PASS |
| Change run with an image on the piece 124 copy: completes; alt text unchanged after the run, and after Accept (profile A) | PASS |
| Image of exactly 2,097,152 bytes: accepted, run starts | PASS |
| Profile B with an image, both kinds: no provider request, plain message, button usable again | PASS |
| Server check, sent past the control, both kinds: 2,097,153 bytes, text renamed `.png`, SVG, two images: 422 with a plain message, no provider request | PASS |
| A failed attempt, then Try Again, initial request: both requests carry the image | PASS |
| Media library: `media_files`, `media_assets` and the uploads folder empty before and after all runs (pieces were saved without a thumbnail) | PASS |
| No image in any table: a full dump of all 49 tables (`art_pieces`, `art_piece_versions`, `media_files`, `media_assets`, `audit_log_events`, `sessions` and the rest) holds no base64, hex or data-URL copy; nor do the PHP session files | PASS |
| Existing pieces: piece 124 alt text unchanged; no stored data or public view changed by the build. Its accepted change added versions to the disposable copy only | PASS |

- Signed-in Member: NOT RUN. A member has no prompt surface (S3-01 gap G3), settled at S3-03; the routes' `admin_check()` is unchanged.
- A real model, including whether it reliably sends the alt block: NOT RUN. No request leaves the machine in this lane. Note for the live proof: for OpenCode and DeepSeek chat-completions requests, and for Anthropic messages requests, the client appends its own "output only the code blocks" sentence after the alt-text block (unchanged from the pin). A model may follow that and omit the block, which lands on the fallback.
- Thumbnail capture on save: NOT RUN. The c2.js runtime did not load with non-local requests aborted, so pieces were saved with Save Without Thumbnail.
- Safari, Firefox, screen reader announcement, phone width, live host (including its `upload_max_filesize`): NOT RUN. Only headless Chromium was driven locally.
- Pre-existing, seen again, not fixed: `AiProviderClient` calls `trim()` on an unset `SITE_TITLE`, and the same pattern applies to an unset `PUBLIC_SITE_URL` (OpenRouter).

Test suites (`scripts/run-tests.sh`), at the pin and on the branch:

| Suite | At the pin | On the branch |
|---|---|---|
| ai-provider-client | PASS (17) | PASS (17) |
| art-piece-generation | PASS (167) | PASS (167) |
| art-piece-ordering | PASS (4) | PASS (4) |
| env | PASS (2) | PASS (2) |
| feature-flags | PASS (20) | PASS (20) |
| media-kind | PASS (8) | PASS (8) |
| rate-limit | PASS (14) | PASS (14) |
| reorder | PASS (9) | PASS (9) |
| search | PASS (20) | PASS (20) |
| serve-local | PASS (20) | PASS (20) |
| system-page-identity | PASS | PASS |
| system-page-navigation | PASS | PASS |
| three-runtime-consistency | PASS (149) | PASS (149) |
| mediapipe-offline-export | PASS (10) | PASS (10) |
| sonic-controller-behavior | PASS (14) | PASS (14) |
| main-js-reorder | PASS (17) | PASS (17) |
| media-registry | PASS (18) | PASS (18) |
- Review rulings (Dec 24, 2026): the preview page regenerate sends no image and keeps the first alt text draft; accepted as it stands for this slice. The alt block can be skipped by a model that follows the code-only instruction the client adds after the system prompt; the prompt-copy fallback covers that case, and the S3-06 live proof must report whether the first live generation saved model-written alt text or the fallback.


Status: Closed

### S3-05: Run record retention build

- **Deliverables:** The Choice 2 retention for the reference image, with its checks.
- **Functionalities:** The reference is stored as part of that run's prompt record. It is private to the user who ran it. It is shown only in that user's run history. It is deleted when the record is deleted, and the deletion removes the image with the record. It never enters the media library. It never enters a piece, not as the piece image, not as a thumbnail and not as piece media. Existing pieces: nothing changes.
- **Data structures and algorithms:** The image is held with the run record, not in a media store. Reads of it are limited to the user who ran it, and record deletion removes it. Where the run record is stored comes from S3-01; if a schema change is needed, it ships as a dated migration file and a probe-guarded setup step, after sign-off.
- **Testing:** Prove each point: the image stands in the run history of the user who ran it; it does not stand in another user's run history; it does not stand in the media library; it does not stand in the generated piece; and after the record is deleted, it does not stand in the run history.
- **Criteria / pass test:** Profiles: Admin Owner first, Signed-in Member second, because privacy is judged per user. Closes when all five checks pass. It does not count as working before the S3-02 probe passes.
- **Ramifications:** A deleted record takes its image with it, with no other copy kept by this feature. Must not break: existing run records, existing pieces and the media library.

**Evidence (Dec 24, 2026, build record on branch `build/s3-05-retention`, from pin `39ddd8af62ac0e1299476bebe6c6458d7033dfbc`):**

- ISSUES.md rule (standing, owner): ISSUES.md is updated in the same commit set as the work it records. The status line stays Open on this branch; the close-out that flips it rides the merge starter. Every later starter for this entry notes this rule in its own text.
- Ruling applied: Choice A, owner, Dec 24, 2026, GitHub issue #58. Three additive columns on `art_piece_versions`; no new page and no second store.
- Columns, names as ruled: `reference_image_data` MEDIUMBLOB NULL, `reference_image_mime` VARCHAR(64) NULL, `reference_image_user_id` VARCHAR(191) NULL.
- Migration file: `docs/migrations/2026-12-24-art-piece-version-reference-image.sql` (repo convention, dated). It adds the three columns and nothing else.
- Setup step: `scripts/apply-art-piece-version-reference-image-schema.php`. It probes each column and adds only the missing ones, and prints no connection value (a failure prints the database error code only). `scripts/setup-database.php` and `schema.sql` are untouched, as the lane requires. This departs from the schema dual-ship rule in `CLAUDE.md`: `setup-database.php` alone does not add these columns on any deployment.
- For S3-06: the deploy uploads `public/` only, so the setup step must be placed on the host by hand. It loads `public/app/helpers/env.php` relative to itself and takes the `.env` path as an optional first argument. Placing it was not rehearsed. Until it runs, the app works as before and stores no image (checked below).
- Built: the initial run holds the image on the unsaved run record (PHP session `pending_generation`) and the save writes it to version 1; a change run writes it to its draft version row, which Accept promotes. The history shows a thumbnail under the version number, linked to `GET /admin/pieces/{id}/versions/{vid}/reference-image`. The route sends bytes only when the version belongs to that piece, the piece is not deleted and the signed-in user is the recorded runner; otherwise it answers 404 "Not found."; a signed-out or member request is redirected to `/admin/login`. `docs/dependencies.md` no longer says the app does not store the image.
- Runner id, for review: the recorded id is `users.id` (the app's user id, as in the other `*_user_id` columns), taken from `current_user()`, not the admin sign-in identity id. Two admin sign-ins that the app joins to one user row count as one user. The app joins them by linked account, then email, then username made from the display name (existing behaviour of `PlatformUser::upsertOwnerFromAdminProfile()`), so two different admins with the same display name and no matching email would share that row, and each would see the other's images.
- Other choices, for review: a preview Regenerate sends no image, and the saved version 1 keeps the image of the run that started it. The preview page carries a hidden `reference_image_token`, so an older preview tab never receives a newer run's image; that older save stores no image. An unsaved image stays in the session file until a save, the next generation or the end of the session. A failed image write is logged and does not fail the run or the save.
- A run that stores nothing: a change request on a piece not yet saved (no version row is written for it, as before), and an Accept that finds no draft row and inserts a new one.
- Queries touched for the blob: `allForPieceIncludingDrafts()` (history list) adds only a `has_reference_image` flag for the viewer's own rows; new `referenceImage()` is the one read of the bytes, one row; new `storeReferenceImage()` writes them. `allForPiece()`, `find()` and `PlatformArtPiece::attachCurrentVersion()` are unchanged and already name their columns. The local MySQL query log shows no other app query selecting `reference_image_data`.
- Deletion paths found: (1) version Delete (`versionDelete()`), removes the row and the image; (2) Accept removing failed sibling drafts (`refineSave()`, `deleteBySequenceToken()`), removes those rows and images; (3) piece Delete (`PlatformArtPiece::softDelete()`) only marks the piece: **its version rows and their images stay in the database**, the history no longer opens and the route answers 404. Trash has no purge for pieces. (4) `PlatformArtPiece::hardDelete()` exists with no caller; `migrations/2026-06-14-platform-assimilation.sql` declares the version rows `ON DELETE CASCADE` to their piece (the S3-01 gap G4 line that no `CREATE TABLE` is in the repo does not match that file). Whether piece Delete should also drop the images needs a ruling.
- How checked: the app served with `php -S` from this branch, and from a copy at the pin for the pre-migration row, on a fresh disposable database built at the pin's schema by the pin's `setup-database.php` (MySQL 9.6, `sql_mode=NO_ENGINE_SUBSTITUTION`), headless Chromium driven by Playwright, `SITE_TITLE` and `PUBLIC_SITE_URL` set. A local TLS stand-in answered as OpenRouter `openai/gpt-4o-mini`; the app process ran under `sandbox-exec` with non-local outbound traffic denied, and the browser aborted non-local requests. No real model ran. The harness is not committed. The generation rate-limit table was cleared between runs.
- Accounts (local test accounts): the runner and a second admin, each its own user row. Both signed in to the admin and opened the same piece version history. A third, member-role account was checked against the image route only, and was redirected.

Setup:

| Check | Result |
|---|---|
| Setup step on the pin's schema adds the three columns | PASS |
| Second run adds nothing | PASS |
| With one column removed, the step adds that one only | PASS |
| The migration file itself runs and adds the same three columns | PASS (on a copy of the table) |
| A version row written by the pin app is unchanged, and its history reads and displays with no image | PASS |
| Branch code with the columns absent: run, save and history work, no image, route 404 | PASS (initial run) |

The entry's five checks:

| Check | Result |
|---|---|
| 1. After a run with an image, it stands in the runner's history (both run kinds; bytes equal the attached file; thumbnails load; link takes keyboard focus) | PASS |
| 2. The second account opens the same history: no image, link or column; the route answers 404 with no image bytes. Signed out (history and image route) and member (image route): redirect, no bytes | PASS |
| 3. Not in the media library: `media_files`, `media_assets`, `art_piece_version_media_refs` empty, `public/uploads` absent | PASS |
| 4. Not in the piece: `thumbnail_url` empty; no field, link or bytes on the piece page, embed, embed data, immersive view, download, or the three public API reads | PASS |
| 5. After Delete on each version row in the history: no image there, route 404, and no copy in a dump of all 49 tables or in the session files (the same search found each image once before) | PASS |

Run kinds and limits:

| Check | Result |
|---|---|
| Initial run with an image: row holds bytes, type and runner id | PASS |
| Change run with an image of exactly 2,097,152 bytes: the same, and Accept keeps it | PASS |
| Text-only initial run (after an abandoned image run) and text-only change run: the three columns are empty | PASS |
| Older preview tab saved after a newer image run: no image on its row | PASS |
| Accept removes a failed sibling draft and its image | PASS |
| Piece Delete: history closed, route 404; the image stays in the row | PASS as described above |

- Signed-in Member, own run history: NOT RUN. A member has no prompt surface (S3-01 gap G3).
- A real model, the live host, real OAuth sign-ins: NOT RUN. No request leaves the machine in this lane.
- Safari, Firefox, screen reader announcement, phone width: NOT RUN. Only headless Chromium at desktop width was driven.
- Database files, logs and backups: NOT RUN. The search read table contents and session files only.
- Algorithm impact: not applicable. `BACKLOG.md` is not updated, as the lane limits the files touched.

Test suites (`scripts/run-tests.sh`), at the pin and on the branch: 17 passed, 0 failed, on both.

| Suite | At the pin | On the branch |
|---|---|---|
| ai-provider-client | PASS (17) | PASS (17) |
| art-piece-generation | PASS (167) | PASS (167) |
| art-piece-ordering | PASS (4) | PASS (4) |
| env | PASS (2) | PASS (2) |
| feature-flags | PASS (20) | PASS (20) |
| media-kind | PASS (8) | PASS (8) |
| rate-limit | PASS (14) | PASS (14) |
| reorder | PASS (9) | PASS (9) |
| search | PASS (20) | PASS (20) |
| serve-local | PASS (20) | PASS (20) |
| system-page-identity | PASS | PASS |
| system-page-navigation | PASS | PASS |
| three-runtime-consistency | PASS (149) | PASS (149) |
| mediapipe-offline-export | PASS (10) | PASS (10) |
| sonic-controller-behavior | PASS (14) | PASS (14) |
| main-js-reorder | PASS (17) | PASS (17) |
| media-registry | PASS (18) | PASS (18) |

- Review rulings (Dec 24, 2026): piece deletion in this app is a soft mark, so a deleted piece's version rows and their images stay in the database with no view path; accepted as it stands for this slice, and a hard purge of soft-deleted pieces is a Cleanup candidate, not Slice 3 scope. The runner is recorded as users.id, the app's own identity, and the merged-sign-in edge follows the app's account model. Until the S3-06 setup step runs on the live host, the app works and stores no image.

Status: Closed

### S3-06: Hand deploy and live proof, desktop and phone

- **Deliverables:** A record of the hand deploy (that it was done and how it was checked) and a pass or fail record of one reference run and the existing-piece checks on the live site at a desktop width and a phone width, with the page named for each check.
- **Functionalities:** Proves the feature end to end on the live site. Existing pieces: nothing changes; pieces 114, 123 and 124 render as before.
- **Data structures and algorithms:** A table of check by page by width. No algorithm.
- **Testing:** First, deploy by hand as a named step: a push to main starts no deploy, proven twice in Slice 2. State that the deploy was done and record how it was checked before any live proof counts. Then make one reference run, with one image of at most 2 MB attached at the prompt surface, targeted at the C2.js contract, with piece 124 as the test target record. Check that the run returns a piece; the piece arrives with alt text; the reference stands only in the run history of the user who ran it; the reference stands in no media library view and in no piece; a text-only run still works; and pieces 114, 123 and 124 render as before. Run the live checks at a desktop width and a phone width, and record how each width was set.
- **Criteria / pass test:** Profiles: Admin Owner first for the run and its history, Signed-out Visitor second for the existing pieces. Closes when the hand deploy is recorded and every check passes at both widths. A fail in the new feature returns to its own entry. A fail in an existing piece stops the slice and is reported before any fix.
- **Ramifications:** A proof only; it changes no code. Phone width in a desktop browser is not a device test, so the record says which was used. Must not break: pieces 114, 123 and 124, text-only generation and the media library.
- **Evidence:** Hand deploy, Dec 24, 2026: the Hostinger panel Redeploy action ran for augmenthumankind.com at 23:12 CT and showed Completed and Current, on commit d1d07b3. A push alone starts no deploy on this site; the panel action is the deploy. The deployed public/app/views/admin/pieces/versions.php was read in the File Manager and holds the S3-05 reference code (six matches, including has_reference_image and the /reference-image route). Setup step, Dec 25, 2026: the deploy syncs public/ only, so the S3-05 setup script was placed by hand in a scripts folder under the site's domain folder, outside the web root, as a host copy whose one require line reads public_html in place of public (the host layout); every other line is the repo script unchanged. It ran twice by one-time cron, set in UTC (05:20 and 05:27 UTC, Dec 25, 2026). First output: "Added to art_piece_versions: reference_image_data, reference_image_mime, reference_image_user_id". Second output: "Nothing needed: the reference image columns are already present." Both outputs were read in the panel's Cron Output view; the redirect file beside the script stayed empty, because the panel's PHP cron type holds output in its own view. Both one-time jobs were then deleted; the three pre-existing cron jobs stand untouched. First proof attempt: with the image attached, the generate form refused all five enabled profiles with "This AI profile is not recorded as vision-capable, so it cannot take an image." A read of the server's own profile diagnostics (GET /admin/ai/profiles) then showed the mistral - mistral-small-latest profile with capabilities text,code,vision and vision_inferred true. The rerun, with the profile control read back as showing mistral selected before the submit, started with no refusal. The record states this as consistent with the first attempt's profile selection not taking effect; the cause is not proven. Reference run, live, Dec 25, 2026: profile mistral - mistral-small-latest, engine C2.js Interactive, image probe-image.png (0.99 MB, the green robot) attached at the generate surface, prompt "Create a small calm interactive piece in the C2.js style: a friendly green robot guide whose eyes follow the visitor's pointer, with a soft glow around it. One scene only." The run returned piece 125 (draft). Its alt text is model-written, not the prompt-copy fallback: "A friendly green robot with glowing edges whose eyes follow the viewer's pointer across a dark background." The S3-04 close-out duty is answered: the first live generation saved model-written alt text. Retention, live: the version history of piece 125 shows the reference image in version 1 as the link "Reference image for version 1"; the media library holds no such item (a search for probe-image returned 0 of 333); the piece page does not hold the image. Text-only run, live: piece 126 (draft), same profile and engine, no image; alt text model-written ("A calm pond with gentle white raindrops falling and spreading white ripples where the visitor clicks"); thumbnail captured; its version history holds no reference image. Existing pieces at desktop width: 114, 123 and 124 render as before, checked in two independent browser runs that agree; piece 126 renders; the new pieces' pages load signed out with their draft notice. Phone width: checked by the owner on his own phone, Dec 25, 2026, all pass: pieces 124, 114 and 123 render as before; piece 126 renders; the piece 125 page holds with its draft notice and the error below; the version history of piece 125 shows the reference image, and the version history of piece 126 shows none. An emulated phone width was NOT RUN in either browser, because neither browser exposes a viewport control; the owner's device checks stand in its place, and the entry's own note applies: a phone width in a desktop browser is not a device test. Finding, recorded in full: piece 125 does not run. Its generated code calls renderer.roundRect, which the live runtime does not provide; the preview and the piece page show "TypeError: renderer.roundRect is not a function [runtime] at eval (piece-runtime.js:58:14)", and its thumbnail capture failed for the same reason, so it was saved without a thumbnail. The entry's checks do not require the new piece's code to run; they require the run to return a piece with alt text, which stands. This is a generation-quality finding about contract conformance of generated code, not a reference-image failure. It is carried as a candidate for a future slice; no ruling is recorded here. Profiles: Admin Owner first (the runs and their history), Signed-out Visitor second (the existing pieces).

Status: Closed
