*One section of the [ALGORITHMS.md](../ALGORITHMS.md) catalog. That file holds
the conventions used here, the [data structure vocabulary](../ALGORITHMS.md#data-structures),
and the [library inventory](../ALGORITHMS.md#libraries).*

---

<a id="s11"></a>

## 11. AI Provider Client ([AiProviderClient.php](../public/app/lib/ai/AiProviderClient.php))

The transport layer underneath every AI pipeline in this document — [§3](ArtPieces.md#s3), [§10](SiteThemeGeneration.md#s10),
and the text and image helpers. It turns "call the configured model" into one
predictable operation across six vendors and four incompatible API shapes.

<a id="s11-1"></a>

### 11.1 Transport/endpoint selection — `getTransportAttempt()` and the OpenCode variants

- **Role:** Core — backs STEP 1 of the AI provider call pipeline recipe.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Strategy dispatch (project-specific).
- **Language:** PHP
- **What it does:** Works out which API address to call, and in which format,
  for whichever model the admin configured.
- **Logic:**
  - For vendors with a single API, map straight to it: OpenRouter, DeepSeek
    and Mistral to chat-completions; Google to generateContent.
  - The OpenCode gateways are different — several API families sit behind one
    host — so their branch dispatches in order:
    - First on an explicit `endpointKind` override, if one was given.
    - Otherwise on the model slug's prefix: `gpt-` to OpenAI responses,
      `claude-` to Anthropic messages, `gemini-` to Google, and a set of
      known prefixes to chat-completions.
  - A slug matching none of those throws, rather than guessing an endpoint.
- **Characteristics:**
  - Every input either routes somewhere definite or fails loudly. There is no
    silent guess.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: PHP
  - *(the vendor-to-endpoint table, and the known prefix sets)*
- **Libraries:**
  - **None — vanilla PHP**: table lookup and prefix comparison.
- **Complexity:**
  - Time — Total: O(1) — one vendor lookup, then at most one membership check
    against a fixed small set of slug conventions. Simplified: **O(1)**.
  - Space — Total: O(1). Simplified: **O(1)**.

<a id="s11-2"></a>

### 11.2 Model-id normalization — `normalizeModelForProvider()`, `isPrefixOf()`

- **Role:** Helper — supports [§11.1](#s11-1) "Transport/endpoint selection", which
  builds its prefix routing on `isPrefixOf()`.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Model-id normalization (project-specific).
- **Language:** PHP
- **What it does:** Removes this system's own namespace from a model id
  before it is sent on, so the provider sees the name it expects.
- **Logic:**
  - Strip the `opencode-go/` prefix from the id before sending it.
  - Expose `isPrefixOf()` as the shared prefix test that [§11.1](#s11-1)'s routing
    uses.
- **Characteristics:**
  - Keeping one prefix test shared is what stops the routing rules drifting
    apart from the normalisation rules.
- **Data Structures:**
  - Data Structure: **Array**
  - Language: PHP
  - *(the id string being trimmed)*
- **Libraries:**
  - **None — vanilla PHP**: `str_starts_with` and `substr`.
- **Complexity:**
  - Time — Total: O(k) for k = the fixed prefix length — one comparison and
    one strip. Simplified: **O(1)**.
  - Space — Total: O(1) beyond the resulting substring. Simplified: **O(1)**.

<a id="s11-3"></a>

### 11.3 Per-vendor response-shape extraction — `extractChatCompletionText()` / `extractGoogleText()` / `extractOpenAiResponsesText()` / `extractAnthropicText()`

- **Role:** Core — backs STEP 3 of the AI provider call pipeline recipe.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Response-shape extraction (project-specific).
- **Language:** PHP
- **What it does:** Digs the actual generated text out of whatever shape of
  reply each vendor happens to send back.
- **Logic:**
  - Use one extractor per API family, each walking that family's own shape:
    - chat-completions: choices → message → content.
    - Google: candidates → content → parts.
    - OpenAI responses: output → content → output_text items.
    - Anthropic: content → text items.
  - Accept content given either as a plain string or as a list of parts.
  - Join the text parts together.
  - Return `null` when the shape does not match — never an invented string.
- **Characteristics:**
  - The caller gets either real model text or an explicit "nothing here".
    There is no third, ambiguous case.
- **Data Structures:**
  - Data Structure: **Tree**
  - Language: PHP
  - *(the decoded reply, walked down a fixed, shallow path)*
- **Libraries:**
  - **None — vanilla PHP**: `json_decode` and array traversal.
- **Complexity:**
  - Time — Total: O(r) for r = reply size — one walk of a shallow,
    fixed-depth structure, joining the text parts. Simplified: **O(r)**.
  - Space — Total: O(r) for the joined text, which is bounded by the reply
    it came from. Simplified: **O(r)**.

<a id="s11-4"></a>

### 11.4 Truncation detection — `extractFinishReason()` + `finishReasonMeansTruncated()`

- **Role:** Helper — supports [§11.3](#s11-3), telling callers whether a reply was cut
  short rather than simply wrong.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Finish-reason classification (project-specific).
- **Language:** PHP
- **What it does:** Works out whether the model stopped because it ran out of
  room, rather than because it had finished.
- **Logic:**
  - Read whichever field that vendor uses: `finish_reason`, `stop_reason`,
    `finishReason`, or `incomplete_details.reason` / `status`.
  - Map the vendor's vocabulary — `length`, `max_tokens`,
    `max_output_tokens`, `incomplete` — onto the single meaning "cut off by
    the output limit".
  - Let callers use that to tell a truncated reply apart from a wrong one.
- **Logic — avoiding it in the first place:** output budgets are set per
  vendor — 16384 tokens for DeepSeek and OpenCode, 8192 otherwise — so that
  truncation is rare to begin with.
- **Characteristics:**
  - Four different vendor vocabularies collapse to one boolean, so callers
    never have to know which vendor answered.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: PHP
  - *(the set of vendor words that mean "cut off")*
- **Libraries:**
  - **None — vanilla PHP**.
- **Complexity:**
  - Time — Total: O(1) — one field read for that vendor's shape, then one
    membership check against a fixed vocabulary. Simplified: **O(1)**.
  - Space — Total: O(1). Simplified: **O(1)**.

### Recipe Overview — AI provider call pipeline

This recipe underpins every AI feature on the site — art generation, theme
generation, text processing, image description. It exists so those features
can treat "ask the model" as one dependable operation even though each vendor
speaks a different protocol: it routes the request to the right endpoint for
the configured vendor and model, translates the reply's vendor-specific shape
into plain text, and reports precisely how the call ended — including whether
the reply was cut short — so the calling pipeline can retry intelligently.

### Recipe Pseudocode — AI provider call pipeline

```
RECIPE AiProvider.Call
INPUT   the system and user prompts; the configured vendor, model and
        endpoint kind; and the decrypted vendor key (from RECIPE
        Security.Secrets)
OUTPUT  {ok, text, error, finishReason} — where text is either real model
        output or absent, and is never invented

STEP 1 — ROUTE                  // which address, in which format
  Uses:   vendor, model, endpointKind (from INPUT)
  CASE vendor OF
     a single-API vendor:  transport ← its one fixed endpoint
     an opencode gateway:  IF endpointKind was given THEN
                              transport ← that family
                           ELSE
                              transport ← chosen by the model slug's prefix
                                (gpt- → responses, claude- → messages,
                                 gemini- → generate-content,
                                 a known set → chat-completions)
                           END IF
                           IF the slug matches none of them THEN
                              STOP: "unknown model"
                           END IF
  END CASE
  NEXT: STEP 2 (passing transport)

STEP 2 — REQUEST                // the call itself; may answer differently
                                // each time
  Uses:   transport (from STEP 1), the prompts and key (from INPUT)
  model ← normalizeModelForProvider()   // strip this system's own namespace
  body  ← the prompts formatted for transport.kind, with max_tokens set per
          vendor (16384 for deepseek and opencode, 8192 otherwise)
  response ← http_post(transport.url, body, key)
  IF the request failed THEN
     RETURN {ok: false, error, finishReason: null}
            // a transport failure is never retried here — it returns before
            // the finish reason is read, so it cannot reach STEP 4's retry
  ELSE
     NEXT: STEP 3 (passing response)
  END IF

STEP 3 — EXTRACT                // find the text in this vendor's shape
  Uses:   response, transport.kind (from STEP 2)
  text ← walk the response along that kind's shape, joining the text parts
  IF the shape does not match THEN
     text ← null                // an explicit absence, never an invention
  END IF
  finishReason ← that kind's own stop-reason field
  NEXT: STEP 4 (passing text, finishReason)

STEP 4 — CLASSIFY-END           // was it cut off, or did it finish?
  Uses:   text, finishReason (from STEP 3)
  truncated ← finishReason is one of {length, max_tokens,
                                      max_output_tokens, incomplete}

  IF truncated AND this is the first pass THEN
     NEXT: STEP 2 (re-issue once)   // cut off is not the same as wrong
  END IF

  RETURN {ok: text is present, text, finishReason, truncated,
          retriedTruncation}
         // the callers (§3, §10) fold this into their own repair loops
```

The one retry above is the **only** thing this layer retries. A transport
error or an error status returns before the finish reason is even read, so it
can never reach the retry — that is structural, not a rule to remember. The
retry is reported back as `retriedTruncation` so a caller can surface it in
audit metadata instead of paying for an invisible second call.

### Recipe Instructions — AI provider call pipeline

1. A feature (art generation, theme generation, and so on) asks for an AI
   response, naming the configured provider and model.
2. The system works out which of the provider's service addresses to call —
   directly for simple providers, or by recognizing the model's name family
   for gateway providers that host many kinds of models. An unrecognizable
   model name stops the call rather than guessing.
3. It formats the request the way that service expects, unlocks the stored
   provider key, and sends it.
4. It reads the reply using the matching format rules and pulls out the text.
   If the reply doesn't look as expected, it reports "no text" rather than
   inventing something.
5. It also reads how the reply ended — in particular whether the provider cut
   it off for being too long — and passes that along, so the calling feature
   knows whether to retry, repair, or give up.

### Recipe Diagram — AI provider call pipeline

*A diagram for this pipeline has not been published yet. The recipe pseudocode
and instructions above are the current visual-free reference.*

### Analysis — AI provider call pipeline

**Edge cases**
- Array-form message content (some chat-completions providers) is joined
  part-by-part, same as string content.
- A gateway model slug with an explicit `endpointKind` override skips prefix
  guessing entirely — the escape hatch for new model families.
- An empty-but-well-formed reply returns `ok: false` with no text, which the
  [§3](ArtPieces.md#s3)/[§10](SiteThemeGeneration.md#s10) repair loops treat like any other failed attempt.

**Failure points**
- *Fail-closed* (it stops rather than guessing): an unknown vendor, or a
  gateway slug matching no known prefix, throws before any network call is
  made.
- *Fail-open to the caller* (it degrades and keeps going): HTTP and
  unexpected errors come back as a structured `{ok: false, error}` rather
  than throwing. The calling pipeline's bounded retry loop ([§3.1](ArtPieces.md#s3-1)) is what
  recovers.
- *Vendor dependency:* a provider changing its reply shape breaks only its
  own extractor. The others are untouched — the same containment argument as
  [§8](Syndication.md#s8)'s adapters.

**Efficiency**
- The network round trip dominates. Routing is O(1) and extraction is O(r)
  for r = reply size.
- Exactly one thing retries at this layer: a reply the provider cut off at the
  output limit, re-issued once. Everything else — transport failures, error
  statuses, wrong-shape and empty replies — returns straight to the caller, so
  retry cost stays owned and bounded by the callers. Worst case a truncated
  refine doubles wall time against the 120 s client timeout, which is the cost
  the `retriedTruncation` flag exists to make visible.

**Potential improvements**
- Raise the output budget on the truncation retry rather than re-issuing the
  same request. Today the retry is identical, so a deterministic model may
  well truncate at the same point and spend the extra call for nothing.
- Provider fallback chains (try a configured secondary vendor when the
  primary errors) — availability win; adds configuration surface and
  divergent-model-behavior risk.
- Cache identical (system, user, model) calls briefly for idempotent helper
  uses like image description; inapplicable to creative generation where
  fresh sampling is the point.

---

[← §10 Site Theme AI Generation](SiteThemeGeneration.md) · [↑ Algorithm catalog](../ALGORITHMS.md#table-of-contents) · [§12 Movement Sonification →](MovementSonification.md)
