*One section of the [ALGORITHMS.md](../ALGORITHMS.md) catalog. That file holds
the conventions used here, the [data structure vocabulary](../ALGORITHMS.md#data-structures),
and the [library inventory](../ALGORITHMS.md#libraries).*

---

<a id="s9"></a>

## 9. Security & Infrastructure (supports every function above)

<a id="s9-1"></a>

### 9.1 Authenticated encryption — `encrypt_string()` / `decrypt_string()` ([encryption.php](../public/app/helpers/encryption.php))

- **Role:** Core — backs the Secret storage pipeline recipe.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Authenticated encryption (project-specific).
- **Language:** PHP
- **What it does:** Encrypts the secrets this site stores, such as AI vendor
  keys and OAuth tokens, so that reading the database is not enough to use
  them.
- **Logic — encrypting:**
  - Generate a fresh random 12-byte starting value (the IV) for every
    encryption.
  - Encrypt with an authenticated cipher, which also produces a 16-byte tag.
  - Store the result as `base64(iv).base64(tag).base64(ciphertext)`.
- **Logic — decrypting:**
  - Look at the format: two dots means the current format.
  - Anything else is the older colon-separated format.
  - For those older secrets, try a second key derivation — SHA-256 of the raw
    environment value — since that is how they were written.
- **Characteristics:**
  - The random IV means the same secret encrypts differently every time,
    while still decrypting back to exactly the original.
  - The tag is checked on decryption, so tampering is detected and refused
    rather than silently producing corrupted output.
  - Handling the legacy format is what lets already-deployed sites keep
    working.
- **Data Structures:**
  - Data Structure: **Array**
  - Language: PHP
  - *(the byte sequences being encrypted and encoded)*
- **Libraries:**
  - **`openssl_encrypt` / `openssl_decrypt`** (built into PHP): the cipher
    itself.
  - **`hash`** (built into PHP): the SHA-256 derivation for legacy secrets.
- **Complexity:**
  - Time — Total: O(n) for n = length of the text being encrypted or
    decrypted — AES-GCM is one linear pass with a fixed cost per block.
    Simplified: **O(n)**.
  - Space — Total: O(n) for the output; the IV and tag are fixed sizes added
    to it. Simplified: **O(n)**.

<a id="s9-2"></a>

### 9.2 Fixed-window rate limiting — `rate_limit_consume()` ([rate-limit.php](../public/app/helpers/rate-limit.php))

- **Role:** Core — backs the Rate-limit gate pipeline recipe, and guards
  every paid AI call ([§3.1](ArtPieces.md#s3-1), [§3.2](ArtPieces.md#s3-2), [§10](SiteThemeGeneration.md#s10)) before any money is spent.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Fixed-window counting (project-specific).
- **Language:** PHP
- **What it does:** Stops one person from making too many expensive requests
  in a short time.
- **Logic:**
  - Work out which window this request falls in:
    `floor(now / windowSeconds) × windowSeconds`. Every request in the same
    window gets the same bucket key.
  - Increment that bucket with a single atomic
    `INSERT … ON DUPLICATE KEY UPDATE`, which also reports the resulting
    count, so one statement both records and answers.
  - Allow the request if the count is still within that scope's limit.
  - When refusing, report `retry_after` as the time until the window ends.
  - Expired buckets are collected separately, on a schedule — not on the
    visitor's request. See `rate_limit_prune_expired()` under Efficiency.
- **Logic — the configured limits:**
  - `ai_generate_piece`: 4 per 15 minutes.
  - `ai_refine_piece`: 6 per 15 minutes.
  - `ai_process_text`: 12 per 15 minutes.
  - `ai_describe_image`: 12 per 15 minutes.
  - The OAuth scopes listed in [§9.5](#s9-5).
  - Anything unrecognised: 10 per 5 minutes.
- **Characteristics:**
  - The atomic upsert removes the read-then-write race, which is what makes
    the count correct when requests arrive at the same moment.
  - It fails **open**: if the table is missing or errors, requests are
    allowed. Availability is chosen over strictness, because this guards cost
    rather than correctness.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: PHP
  - *(the bucket table, keyed by scope and hashed subject and window — note
    that this is a stored counter, not an in-memory **Queue** of timestamps;
    see [Data Structures § Queue](../ALGORITHMS.md#queue))*
- **Libraries:**
  - **PDO** (built into PHP): the atomic upsert.
- **Complexity:**
  - Time — Total: O(1) — computing one bucket key, then one atomic upsert and
    read. It does not depend on how many requests the window already holds.
    Simplified: **O(1)**.
  - Space — Total: O(1) per active bucket — one counter row per scope,
    subject and window, cleaned up after it expires. Simplified: **O(1)**.

<a id="s9-3"></a>

### 9.3 Privacy-preserving subject hashing — `operational_subject_hash()` ([audit-log.php](../public/app/helpers/audit-log.php))

- **Role:** Helper — supports [§9.2](#s9-2) "Fixed-window rate limiting" and the audit
  log, letting both identify a repeat subject without storing who they are.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Keyed hashing (project-specific).
- **Language:** PHP
- **What it does:** Turns someone's identity into a fingerprint, so rate
  limits and audit trails can recognise the same person twice without ever
  recording their IP address or account.
- **Logic:**
  - Combine the scope and the subject.
  - Hash them together with a secret seed held on the server.
  - Use the result wherever the subject would otherwise be stored.
- **Characteristics:**
  - One-way: the fingerprint cannot be turned back into the identity.
  - The same subject always produces the same fingerprint, for a given seed —
    which is what makes correlation across requests possible at all.
- **Data Structures:**
  - Data Structure: **None** — one fixed-length digest string
    (**primitive**).
- **Libraries:**
  - **`hash`** (built into PHP): the keyed digest.
- **Complexity:**
  - Time — Total: O(n) for n = length of the combined scope and subject, a
    single pass. Simplified: **O(n)**, and effectively **O(1)**, since n is a
    short fixed-format string.
  - Space — Total: O(1) — a fixed-size digest. Simplified: **O(1)**.

<a id="s9-4"></a>

### 9.4 Audit-log redaction — `audit_log_redact_value()` / `audit_log_redact_array()`

- **Role:** Core — the last gate before anything is written to the audit log.
- **Taxonomy:** Recursive.
- **Supplementary classification:** Audit redaction (project-specific).
- **Language:** PHP
- **What it does:** Strips secrets out of audit-log metadata before it is
  stored, so a token cannot end up sitting in the log.
- **Logic:**
  - Walk the metadata structure recursively.
  - Where a key matches a sensitive pattern — tokens, secrets, passwords —
    replace its value with a placeholder.
  - Store the redacted copy, never the original.
- **Characteristics:**
  - Always finishes, because the metadata is finite and has no loops back
    into itself.
  - Redacting by key pattern means a new secret-bearing field is covered as
    long as it is named consistently.
- **Data Structures:**
  - Data Structure: **Tree**
  - Language: PHP
  - *(the nested metadata, walked recursively — the recursion uses the
    language's own call stack, not a **Stack** of its own)*
- **Libraries:**
  - **None — vanilla PHP**.
- **Complexity:**
  - Time — Total: O(m) for m = total metadata nodes — one traversal with a
    constant-time key check per node. Simplified: **O(m)**.
  - Space — Total: O(d) for the recursion depth d, plus O(m) for the redacted
    copy. Simplified: **O(m)**.

<a id="s9-5"></a>

### 9.5 OAuth authorization-code flow — [oauth.php](../public/app/helpers/oauth.php), [SharedAuthController.php](../public/app/controllers/SharedAuthController.php)

- **Role:** Core — backs the OAuth login pipeline recipe.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** OAuth protocol / state machine (project-specific).
- **Language:** PHP
- **What it does:** Signs someone in through GitHub, Google, Microsoft, or
  Facebook, without this site ever handling their password.
- **Logic:**
  - Generate an anti-forgery `state` value and remember it.
  - Redirect the visitor to the provider.
  - When they come back, check the returned `state` matches exactly.
  - Exchange the returned code for an access token.
  - Fetch the profile that token represents.
  - Check the identity against `oauth_allowed_identity()`.
  - Establish the session.
  - Every step validates its input before the next one runs.
- **Characteristics:**
  - Both login surfaces share one callback address per provider. This site
    holds only two OAuth apps, and splitting the callback per surface would
    require four registered addresses instead of two.
  - Sign-in is site-wide: an admin session satisfies the member check and
    vice versa, so moving between `/admin` and public pages never asks for a
    second login.
  - The allowlist is checked with a linear scan (`in_array`), not a keyed
    lookup — see [Data Structures § Hash Table](../ALGORITHMS.md#hash-table).
- **Data Structures:**
  - Data Structure: **List**
  - Language: PHP
  - *(the allowed-identity allowlist, scanned in order)*
  - Data Structure: **Hash Table**
  - Language: PHP
  - *(the provider registry, and the session)*
- **Libraries:**
  - **`guzzlehttp/guzzle`**: the token exchange and profile fetch.
- **Complexity:**
  - Time — Total: O(1) for this algorithm's own work per step — generating
    and comparing the state, checking the allowlist. The network round trips
    to the provider dominate the wall time, but that is external I/O rather
    than this algorithm's cost. Simplified: **O(1)**.
  - Space — Total: O(1) — one state value and one profile record per
    in-flight login. Simplified: **O(1)**.

<a id="s9-6"></a>

### 9.6 Schema convergence probing — [setup-database.php](../scripts/setup-database.php), `*_table_exists()` helpers

- **Role:** Core — the mechanism that lets this codebase be duplicated to a
  new deployment and brought to the same schema.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Idempotent schema convergence (project-specific).
- **Language:** PHP
- **What it does:** Brings any deployment's database up to the current schema,
  whatever state it started in, without ever redoing work already done.
- **Logic:**
  - For each step in the manifest, probe the current schema through
    `INFORMATION_SCHEMA`.
  - Apply the step only if it is not already there.
  - The result: `git pull && php scripts/setup-database.php --yes` converges
    any deployment to the same schema, from any starting point.
  - Runtime helpers use the same probing pattern, memoized per request, so a
    feature whose table does not exist yet degrades quietly instead of
    crashing.
- **Logic — the probe family:**
  - `ensureColumn` and `ensureIndex` probe whether something exists.
  - `ensureEnumValue()` probes *content* instead: it reads the column's
    current `COLUMN_TYPE`, scans it for each required value, and runs a
    single `MODIFY` to the full target definition only when one is missing.
  - Like its siblings, it never touches a column that already agrees.
  - A caveat comes with that design: the `MODIFY` rewrites the whole ENUM
    list, so the manifest's `$fullDefinition` is the single source of truth
    for the order of values.
- **Characteristics:**
  - What is guaranteed is the *final state*, not which actions were taken —
    which is what makes it safe to run repeatedly.
  - Always finishes, because the manifest is a fixed list.
  - Every schema change must ship both ways: a dated file in
    `docs/migrations/` as the record, and a probe-guarded manifest step here
    as the mechanism.
- **Data Structures:**
  - Data Structure: **List**
  - Language: PHP
  - *(the manifest steps, applied in order)*
  - Data Structure: **Hash Table**
  - Language: PHP
  - *(the memoized probe results, one per thing asked about)*
- **Libraries:**
  - **PDO** (built into PHP): the `INFORMATION_SCHEMA` probes and the applied
    statements.
- **Complexity:**
  - Time — Total: O(S) for S = number of manifest steps — one catalog probe
    each, each O(1) against the database's own metadata, plus O(1) to apply
    each of the few that are missing. Simplified: **O(S)**, where S is a
    small fixed number that does not vary by deployment.
  - Space — Total: O(1) beyond the manifest itself; nothing accumulates
    across steps. Simplified: **O(1)**.

### Recipe Overview — Secret storage pipeline (encryption)

This recipe protects the sensitive credentials the site depends on — AI keys
and platform login tokens — so they are never exposed even if the database is
read. It exists to keep those secrets usable but unreadable at rest: it
scrambles each one with strong encryption and a fresh random value, verifies a
secret hasn't been tampered with before ever handing it back, and refuses
rather than returning anything corrupted.

### Recipe Pseudocode — Secret storage pipeline (encryption)

```
RECIPE Security.Secrets
INPUT   the plaintext secret (an AI vendor key, an OAuth token) and the
        AI_SETTINGS_ENCRYPTION_KEY environment value
OUTPUT  ciphertext at rest that always decrypts back to the original; the
        plaintext exists only in memory, at the point it is used

STEP 1 — DERIVE-KEY             // accept the key in any of three encodings
  Uses:   the environment value (falling back to the older PLATFORM_ name)
  // try each encoding in turn; the first that yields 32 bytes wins
  IF the value is 64 hex characters THEN     key ← hex2bin(value)
  ELSE IF base64(value) is 32 bytes THEN     key ← base64_decode(value)
  ELSE IF the value is 32 characters THEN    key ← value
  ELSE
     STOP: "must decode to exactly 32 bytes"
           // refuses before anything is written, not after
  END IF
  NEXT: STEP 2 (writing) OR STEP 3 (reading), passing key

STEP 2 — ENCRYPT                // the write path
  Uses:   the plaintext (from the caller), key (from STEP 1)
  iv ← random_bytes(12)         // fresh every time, so the same secret
                                // never produces the same ciphertext twice
  (ciphertext, tag) ← AES-256-GCM(plaintext, key, iv)     // tag is 16 bytes
  RETURN base64(iv) + '.' + base64(tag) + '.' + base64(ciphertext)

STEP 3 — DECRYPT                // the read path, including older secrets
  Uses:   the stored ciphertext, key (from STEP 1)
  IF it contains exactly 2 dots THEN                      // current format
     (iv, tag, ct) ← base64_decode(the three parts)
     plaintext ← AES-256-GCM-decrypt(ct, key, iv, tag)    // tag checked first
     IF the tag was valid THEN
        RETURN plaintext
     ELSE
        STOP: "tampered ciphertext"
     END IF
  ELSE                                                    // legacy format
     plaintext ← try_decrypt(with the current key)
     IF the tag was valid THEN
        RETURN plaintext
     ELSE
        plaintext ← try_decrypt( sha256(the raw environment value) )
                                                          // the legacy key
        IF the tag was valid THEN
           RETURN plaintext
        ELSE
           STOP: "decryption failed"
        END IF
     END IF
  END IF
```

### Recipe Instructions — Secret storage pipeline (encryption)

1. When a secret (such as an AI key or a platform login token) needs to be
   stored, the system first prepares the encryption key from a setting,
   accepting a few common formats. If the setting is missing or malformed, it
   stops before storing anything.
2. To store a secret, it scrambles it with strong encryption, using a fresh
   random value each time, so the stored form is unreadable and looks
   different every time.
3. To read a secret back, it unscrambles the stored value, verifying it has
   not been tampered with before handing it over; older-format secrets are
   handled by a fallback. If verification fails, it refuses rather than
   returning corrupted data.
4. Note: if the encryption key is ever changed without re-scrambling the
   existing secrets, those secrets can no longer be recovered.

### Recipe Diagram — Secret storage pipeline (encryption)

![Secret Storage Pipeline Diagram](../diagrams/secret_storage_pipeline.png)

### Analysis — Secret storage pipeline (encryption)

**Edge cases**
- Secrets in the older format decrypt through the fallback chain, so no
  migration step was ever needed.
- The key is accepted in three encodings — hex, base64, or raw 32 bytes —
  tried in a fixed order, so a deployment can configure it whichever way its
  tooling prefers.

**Failure points**
- *Fail-closed* (it stops rather than guessing): a missing or malformed
  environment key throws before any secret is written, and a tampered or
  truncated ciphertext fails its tag check and throws. Garbage is never
  returned.
- *Undetectable:* changing the environment key without re-encrypting the
  stored secrets makes them permanently unreadable. That is the one
  operational hazard this design cannot detect for you.

**Efficiency**
- O(n) for n = secret length. The cipher is hardware-accelerated on modern
  processors, and the key derivation can be memoized per request.

**Potential improvements**
- Key versioning: prefix ciphertexts with a key id so rotation becomes
  decrypt-with-old / re-encrypt-with-new instead of unrecoverable loss — the
  highest-value upgrade here.
- A one-time migration re-encrypting legacy-format secrets would let the
  legacy branch (and its extra failed-decrypt attempt on every legacy read)
  be deleted.

### Recipe Overview — Rate-limit gate pipeline

This recipe protects costly or abusable actions — AI requests, login attempts,
contact-form submissions — from being overused. It exists to cap spending and
deter abuse while respecting privacy: it counts how often each subject performs
an action within a time window (using a one-way identifier rather than raw
identities) and turns them away with a "try again later" once they exceed the
limit for that action.

### Recipe Pseudocode — Rate-limit gate pipeline

```
RECIPE Security.RateGate
INPUT   the scope name (for example 'ai_generate_piece') and the subject —
        the admin identity id when signed in, otherwise a request
        fingerprint. Both are reduced to a KEYED HASH, so no raw IP address
        or identity is ever stored (§9.3)
OUTPUT  allow or deny, plus retry_after. Used by the AI endpoints, OAuth
        starts, and the contact form

STEP 1 — RULE                   // what is the limit for this scope?
  IF the scope is known THEN rule ← its configuration (e.g. 4 per 900 s)
  ELSE                       rule ← the default, 10 per 300 s
  END IF
  NEXT: STEP 2 (passing rule)

STEP 2 — BUCKET                 // which time window are we in?
  Uses:   rule.window (from STEP 1), the current time
  window_start ← floor(now / window) × window
                 // every request in one window shares a bucket key
  NEXT: STEP 3 (passing window_start)

STEP 3 — GC + COUNT             // count this request, atomically
  Uses:   scope, subject_hash, window_start (from STEP 2)
  TRY
     DELETE buckets older than 2 days     // opportunistic cleanup
     atomic INSERT … ON DUPLICATE KEY UPDATE count + 1
                                          // one statement, so simultaneous
                                          // requests cannot lose a count
     count ← read the count back
  CATCH the table is missing, OR any database error
     RETURN allowed = true                // deliberately fail-OPEN: this
                                          // guards cost, not correctness
  END TRY
  NEXT: STEP 4 (passing count)

STEP 4 — DECIDE                 // allow, or say when to come back
  Uses:   count (from STEP 3), rule.max (from STEP 1)
  IF count ≤ max THEN
     RETURN allowed
  ELSE
     RETURN denied, retry_after = window_end − now
  END IF
```

### Recipe Instructions — Rate-limit gate pipeline

1. Before allowing a sensitive action, the system looks up how many times it
   is allowed within a set time window (with a default for anything unlisted).
2. It groups the current moment into a fixed time window.
3. It counts how many times this person has done this action within that
   window, clearing out old records as it goes.
4. If the count is within the limit, the action is allowed; otherwise it is
   denied with a "try again later" time.
5. Note: if the counting system is unavailable, the gate deliberately allows
   the action rather than blocking people — availability is chosen over strict
   enforcement.

### Recipe Diagram — Rate-limit gate pipeline

![Rate-Limit Gate Pipeline Diagram](../diagrams/rate-limit_gate_pipeline.png)

### Analysis — Rate-limit gate pipeline

**Edge cases**
- At the seam between two windows, someone can send up to twice the nominal
  rate — a burst at the end of one window plus another at the start of the
  next. This is the standard trade-off accepted in exchange for O(1)
  bookkeeping.

**Failure points**
- *Fail-open, deliberately* (it degrades and keeps going): STEP 3's catch
  returns *allowed* if the table is missing or the database errors. A
  half-migrated deployment loses its throttling, not its functionality, and
  the schema-convergence script ([§9.6](#s9-6)) closes that gap.

**Efficiency**
- O(1) per request: a **single** statement. The upsert reports the bucket count
  itself via `LAST_INSERT_ID(request_count + 1)`, so no follow-up read is
  needed. On the insert branch the count is 1 by construction — the insert id
  there is the new row's auto-increment value, not the count, which is why the
  branch is distinguished by affected-row count. Nothing scans a table.
- Expired buckets are collected by `rate_limit_prune_expired()`, which runs
  from the scheduled publish job rather than from the request path. Retention
  is 2 days; the job runs every 30 minutes. The prune fails open on its own,
  so a collection problem cannot fail the job it rides on.

**Potential improvements**
- Sliding window (store the previous window's count and interpolate) to kill
  the 2× boundary burst — one extra column, same O(1).

### Recipe Overview — OAuth login pipeline

This recipe empowers admins and users to sign in through an outside provider
(such as Google) instead of managing another password. It exists to make
sign-in both convenient and safe: it guards each step against forged logins,
confirms the returned identity is on the allowed list before creating a
session, and — because admin and public access are unified — grants access to
both sides of the site with one login.

### Recipe Pseudocode — OAuth login pipeline

```
RECIPE Security.OAuth
INPUT   the visitor's click on a provider login; that provider's configured
        client id, secret and redirect address; and later, the parameters
        the provider sends back (code, state)
OUTPUT  an authenticated session — or a specific refusal at whichever step
        failed. Every transition here is fail-CLOSED

STEP 1 — START                  // send them to the provider, with a token
                                // that proves they came back from us
  Uses:   the chosen provider (from INPUT)
  IF RECIPE Security.RateGate('admin_oauth_start', 8 per 5 min) = denied THEN
     STOP: "rate limited"
  END IF
  state ← an anti-forgery token
  session.state ← state
  redirect the visitor to the provider's authorize address
  NEXT: STEP 2                  // when the provider calls back. Control
                                // leaves this system in between; the session
                                // is what carries the state across

STEP 2 — CALLBACK               // check they really came back from us
  Uses:   the code and state returned by the provider, and session.state
  IF RECIPE Security.RateGate('admin_oauth_callback', 12 per 5 min) = denied
  THEN
     STOP: "rate limited"
  END IF
  IF the returned state ≠ session.state THEN
     STOP: "no session"         // either a forgery attempt, or a stale tab
  END IF
  token ← exchange(code)
  IF the exchange failed THEN
     STOP: "no session"
  END IF
  profile ← fetch_identity(token)
  NEXT: STEP 3 (passing profile)

STEP 3 — ALLOWLIST              // a valid login is not the same as
                                // permission to be here
  Uses:   profile (from STEP 2)
  IF the profile is not among the configured identities THEN
     STOP: "no session"         // signing in successfully is NOT sufficient
  ELSE
     NEXT: STEP 4 (passing profile)
  END IF

STEP 4 — SESSION                // sign in, on both surfaces at once
  Uses:   the verified identity (from STEP 3)
  admin_login_identity() / user_login()
     // sign-in is site-wide: an admin session also satisfies the public
     // member check, and vice versa, so no second login is ever required
  RETURN the authenticated session
```

### Recipe Instructions — OAuth login pipeline

1. A visitor clicks to log in with an outside provider (for example, Google).
2. After a quick abuse check, the system creates a one-time security token and
   sends the visitor to the provider.
3. When the provider sends them back, the system verifies that the security
   token matches (guarding against forged logins), then exchanges the
   provider's code for an access token and fetches the person's profile.
4. It checks that the profile is on the list of allowed identities — a valid
   outside login on its own is not enough.
5. If allowed, it logs them in; a single login covers both the admin and
   public sides of the site.
6. Any failed step simply stops with no login created.

### Recipe Diagram — OAuth login pipeline

![OAuth Login Pipeline Diagram](../diagrams/oauth_login_pipeline.png)

### Analysis — OAuth login pipeline

**Edge cases**
- For local development, `oauth_is_local_request()` permits localhost
  redirect addresses, and `oauth_debug_detail()` shows the provider's error
  detail *only* in that local context.

**Failure points**
- *Fail-closed at every transition* (it stops rather than guessing): a
  mismatched state — whether a forgery attempt or just a stale tab — a failed
  token exchange, or an identity that is not on the allowlist each end the
  flow with no session created.
- *External:* a configuration change on the provider's side shows up as a
  token-exchange failure at STEP 2.

**Efficiency**
- The two round trips to the provider — exchanging the token and fetching the
  profile — dominate. Everything done locally is O(1).

**Potential improvements**
- PKCE (code_verifier/challenge) alongside `state` — hardens the code
  exchange at negligible cost; providers widely support it.
- Combine token + profile into one round trip where the provider returns an
  id_token (OIDC) — halves external latency.

---

[← §8 Syndication](Syndication.md) · [↑ Algorithm catalog](../ALGORITHMS.md#table-of-contents) · [§10 Site Theme AI Generation →](SiteThemeGeneration.md)
