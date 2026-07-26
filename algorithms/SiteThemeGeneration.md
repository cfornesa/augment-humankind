*One section of the [ALGORITHMS.md](../ALGORITHMS.md) catalog. That file holds
the conventions used here, the [data structure vocabulary](../ALGORITHMS.md#data-structures),
and the [library inventory](../ALGORITHMS.md#libraries).*

---

## 10. Site Theme AI Generation ([site-theme-generation.php](../public/app/helpers/site-theme-generation.php))

### 10.1 Theme generation and refinement — `site_theme_preflight()`, `site_theme_find_patch_match()`

- **Role:** Core — backs the AI Site theme generation pipeline recipe. It is
  the same algorithm family as [§3.1](ArtPieces.md#31-bounded-generate-validate-repair-loop-piecesadmincontrollerphp-art-piece-generationphp) and [§3.2](ArtPieces.md#32-refinement-patch-application-artpieceapplyrefinepatches-artpiecefindpatchmatch), applied to the site's own
  appearance instead of to an artwork.
- **Taxonomy:** Randomized.
- **Supplementary classification:** Bounded generation and refinement (project-specific).
- **Language:** PHP
- **What it does:** Lets an admin describe how the site should look and have
  the AI write the CSS, JavaScript, and HTML for it — checked before anything
  is applied.
- **Logic:**
  - Generate, check, and repair exactly as [§3.1](ArtPieces.md#31-bounded-generate-validate-repair-loop-piecesadmincontrollerphp-art-piece-generationphp) does, with the same attempt
    cap and the same rule that nothing is stored unless it passes.
  - Refine through the same SEARCH/REPLACE matcher as [§3.2](ArtPieces.md#32-refinement-patch-application-artpieceapplyrefinepatches-artpiecefindpatchmatch) —
    `site_theme_find_patch_match()` mirrors it — so an edit is applied in
    full or not at all.
  - Check the result with `site_theme_preflight()`.
- **Logic — how the check differs from [§3.1](ArtPieces.md#31-bounded-generate-validate-repair-loop-piecesadmincontrollerphp-art-piece-generationphp):**
  - An artwork runs inside a sandboxed frame. A theme does not: its CSS,
    JavaScript, and HTML apply to the whole site.
  - So this check is stricter about anything with a site-wide effect, since
    there is no sandbox to contain a mistake.
- **Characteristics:**
  - Sharing the algorithm with [§3](ArtPieces.md#3-art-pieces-ai-art-pipelines) means a fix to the loop benefits both.
  - The stricter check is the one deliberate difference, and it exists
    because the blast radius is larger.
- **Data Structures:**
  - Data Structure: **Array**
  - Language: PHP
  - *(the attempts kept for the repair prompt, and the proposed edits)*
- **Libraries:**
  - **`guzzlehttp/guzzle`**: the AI request, through `AiProviderClient`
    ([§11](AiProviderClient.md#11-ai-provider-client-aiproviderclientphp)).
  - **None — vanilla PHP**: the checking and the patch matching.
- **Complexity:** The same profile as [§3.1](ArtPieces.md#31-bounded-generate-validate-repair-loop-piecesadmincontrollerphp-art-piece-generationphp) and [§3.2](ArtPieces.md#32-refinement-patch-application-artpieceapplyrefinepatches-artpiecefindpatchmatch), being the same family.
  - Time — Total: O(A·(L + c)) for A attempts up to the cap, each an AI call
    costing L — external, and treated as a black box — plus O(c) to check the
    CSS, JavaScript, and HTML of combined length c.
    Simplified: **O(A)** calls to a slow black box.
  - Space — Total: O(c) for the current attempt's code, plus O(c) for the
    previous attempt kept as context for the repair prompt.
    Simplified: **O(c)**.

### Recipe Overview — AI Site theme generation pipeline

This recipe empowers an admin to restyle the entire site simply by describing
the look they want, letting the AI produce the styling and code. It exists to
let a non-coder redesign safely and reversibly: because a theme affects the
whole site rather than an isolated preview, every result is checked for safety
before it is applied, and each accepted theme is saved as a new version so the
previous one can always be restored.

### Recipe Pseudocode — AI Site theme generation pipeline

```
RECIPE SiteTheme.Generate
INPUT   the admin's description of the theme they want; for a refinement,
        also the currently active theme's CSS, JavaScript and HTML
OUTPUT  a checked, versioned site theme. Activating one never destroys the
        theme it replaced

STEP 1 — AI-CALL                // the one step that can answer differently
  Uses:   the theme prompt (or the repair prompt from STEP 4)
  attempt ← attempt, or 1 on the first try
  raw_response ← call_provider()
  NEXT: STEP 2 (passing raw_response)

STEP 2 — EXTRACT                // pull the three parts out of the reply
  Uses:   raw_response (from STEP 1)
  triple ← the CSS, JavaScript and HTML blocks
  IF any of the three is missing THEN
     NEXT: STEP 4 (passing the failure)
  ELSE
     NEXT: STEP 3 (passing triple)
  END IF

STEP 3 — PREFLIGHT              // stricter than an artwork's check
  Uses:   triple (from STEP 2, or the patched triple from STEP 5)
  // this runs in the site's OWN pages, not inside a sandboxed frame, so
  // there is nothing to contain a mistake
  IF the check fails THEN
     NEXT: STEP 4 (passing the error)
  ELSE
     NEXT: STEP 6 (passing triple)
  END IF

STEP 4 — REPAIR-OR-STOP         // tell the AI what was wrong, or give up
  Uses:   the error (from STEP 2 or 3), the previous reply, attempt
  IF attempt < cap THEN
     repair_prompt ← build(error + the previous reply)
     attempt ← attempt + 1
     NEXT: STEP 1 (passing repair_prompt)   // loops back
  ELSE
     STOP: "cap reached; the active theme is untouched"
  END IF

STEP 5 — REFINE                 // the other way in: editing a live theme
  Uses:   the current triple (from INPUT), and the edits in the AI's reply
  apply the matcher exactly as RECIPE ArtPiece.Refine does at its STEP 3 —
    all of the edits, or none of them
  IF every edit matched THEN
     NEXT: STEP 3 (passing the patched triple)   // check it again
  ELSE
     NEXT: STEP 4 (passing the rejection)
  END IF

STEP 6 — SNAPSHOT               // store it without discarding the old one
  Uses:   the accepted triple (from STEP 3)
  version ← store(SiteThemeSnapshot)   // the previous theme stays restorable
  RETURN version
```

### Recipe Instructions — AI Site theme generation pipeline

1. An admin describes a look for the whole site.
2. The AI is asked to produce the theme's styling and code.
3. The result is pulled out and checked for safety — and because a theme
   affects the entire site (not an isolated preview), this check is especially
   important.
4. If it fails and attempts remain, the AI is told what went wrong and tries
   again; otherwise the current theme is left untouched.
5. When refining an existing theme, the edits are matched against the real
   current theme (all-or-nothing) and the result is re-checked before saving.
6. An accepted theme is saved as a new version, and the previous theme is kept
   so it can be restored.

### Recipe Diagram — AI Site theme generation pipeline

![Site Theme Generation Pipeline Diagram](../diagrams/ai_site_theme_generation_pipeline.png)

### Analysis — AI Site theme generation pipeline

**Edge cases**
- Refinement re-enters the main flow at STEP 3: a patched triple is
  re-preflighted before it can ever be stored.

**Failure points**
- The same shape as [§3](ArtPieces.md#3-art-pieces-ai-art-pipelines): the checker and the attempt cap contain the AI's
  variability, an ambiguous edit stops rather than guessing, and a failed run
  leaves the active theme exactly as it was.
- *Residual:* the check reads the theme without running it, so a theme can
  pass and still look wrong once live. Snapshot history is the way back,
  which keeps even that failure reversible.

**Efficiency**
- The same profile as ArtPiece.Generate: the AI call dominates, and
  everything done locally is O(c) for c = code length.

**Potential improvements**
- Same as ArtPiece.Generate (report all preflight failures at once; persist
  attempt history), plus:
- A staged "preview" activation rendering the candidate theme in an isolated
  preview session before it touches live chrome — converts the residual
  static-validation risk from restore-after to catch-before.

---

[← §9 Security & Infrastructure](SecurityInfrastructure.md) · [↑ Algorithm catalog](../ALGORITHMS.md#table-of-contents) · [§11 AI Provider Client →](AiProviderClient.md)
