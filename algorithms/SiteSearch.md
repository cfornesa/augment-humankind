*One section of the [ALGORITHMS.md](../ALGORITHMS.md) catalog. That file holds
the conventions used here, the [data structure vocabulary](../ALGORITHMS.md#data-structures),
and the [library inventory](../ALGORITHMS.md#libraries).*

---

<a id="s1"></a>

## 1. Site Search

<a id="s1-1"></a>

### 1.1 Query parsing — `search_parse_query()` ([search.php](../public/app/helpers/search.php))

- **Role:** Core — backs STEP 1–4 of the Site Search pipeline recipe.
- **Taxonomy:** Searching.
- **Supplementary classification:** Text parsing / tokenisation (project-specific).
- **Language:** PHP
- **What it does:** Turns whatever a visitor typed into a safe database query.
  It takes the raw query string, capped at 200 characters, and returns a
  boolean search expression, the cleaned-up terms, and a list of short terms
  needing the slower fallback — or `null` when nothing usable is left.
- **Logic:**
  - Pass 1: pull out balanced `"..."` segments as exact phrases, removing
    MySQL boolean operators from inside each.
  - Pass 2: strip those operators from the remaining loose words.
  - Lowercase every token and drop duplicates.
  - Turn tokens of 3 characters or more into required prefix terms
    (`+word*`) in a MySQL FULLTEXT boolean expression.
  - Also add tokens of 3 characters or fewer to a `LIKE` fallback list, so
    short queries still work on servers with a raised
    `innodb_ft_min_token_size`.
- **Characteristics:**
  - The same query always produces the same expression.
  - Always finishes — the 200-character cap bounds the work.
  - The logic would port to any language.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: PHP
  - *(the seen-set that removes duplicate tokens)*
  - Data Structure: **List**
  - Language: PHP
  - *(the phrases, terms, and fallback terms, each kept in order)*
- **Libraries:**
  - **None — vanilla PHP**: `preg_match_all` and `preg_replace` for both
    passes.
- **Complexity:**
  - Time — Total: O(n) for n = the capped query length (n ≤ 200) — two linear
    passes, plus a hash-set dedup over t tokens where t ≤ n.
    Simplified: **O(n)**.
  - Space — Total: O(t) for the deduplicated terms and phrases, t ≤ n.
    Simplified: **O(n)**, since t shares the same 200-character bound.

<a id="s1-2"></a>

### 1.2 Hybrid FULLTEXT + LIKE retrieval — `search_like_recall_clause()`

- **Role:** Core — backs STEP 5 of the Site Search pipeline recipe.
- **Taxonomy:** Searching, Greedy.
- **Supplementary classification:** Indexed retrieval with short-token fallback (project-specific).
- **Language:** PHP
- **What it does:** Builds one SQL query that asks the database two questions
  at once, so that short search words are never silently dropped.
- **Logic:**
  - Compose an indexed FULLTEXT branch with per-term `LIKE '%term%'` tests,
    joined by OR.
  - Escape `\`, `%`, and `_` in every term.
  - Accept the trade: each `LIKE` branch is an unindexed table scan, which is
    only worth it for the rare short-token case.
- **Characteristics:**
  - Recall never drops a short token just because the index ignores it.
  - The cost is bounded in practice, because fallback terms only exist for
    tokens of 3 characters or fewer.
- **Data Structures:**
  - Data Structure: **List**
  - Language: PHP
  - *(the fallback terms, each contributing one predicate)*
- **Libraries:**
  - **PDO** (built into PHP): runs the composed query, with every piece of
    user text bound as a parameter rather than pasted into SQL.
- **Complexity:**
  - Time — Total: O(log R) for the indexed FULLTEXT branch, where R = number
    of rows, plus O(s·R) for s fallback branches, each an unindexed scan.
    Simplified: **O(s·R)** — the scans dominate whenever s > 0; with no short
    tokens the query is **O(log R)**.
  - Space — Total: O(1) beyond the database's own result buffer; the clause
    is one fixed-size string built from s terms. Simplified: **O(1)**.

<a id="s1-3"></a>

### 1.3 Snippet extraction and highlighting — `search_snippet()`

- **Role:** Core — backs STEP 6 of the Site Search pipeline recipe.
- **Taxonomy:** Searching.
- **Supplementary classification:** Windowed highlighting (project-specific).
- **Language:** PHP
- **What it does:** Produces the short highlighted preview under each search
  result, cut from around the first place a search word appears.
- **Logic:**
  - Scan the text for the earliest case-insensitive occurrence of any term.
  - Take a window of ±80 characters around it, capped at 220, clamped to the
    text's bounds and ellipsised where it was cut.
  - Escape the window as HTML **first**.
  - Then wrap each escaped term in `<mark>`.
- **Characteristics:**
  - Escaping before wrapping is what makes the output safe to display: the
    order rules out injected markup by construction.
  - The output is always valid HTML.
  - Always finishes — the window has a fixed maximum size.
- **Data Structures:**
  - Data Structure: **List**
  - Language: PHP
  - *(the terms scanned for, in order)*
- **Libraries:**
  - **None — vanilla PHP**: `stripos` for the scan, `htmlspecialchars` for
    escaping, `preg_replace` for the highlight.
- **Complexity:**
  - Time — Total: O(t·n) for the first-occurrence scan over t terms and text
    of length n, plus O(w) for the escape-and-highlight pass over the window,
    where w ≤ 220 is constant. Simplified: **O(t·n)** per row, or **O(R·t·n)**
    across R rows — and since rows are independent, this parallelises easily.
  - Space — Total: O(w) for the snippet, w ≤ 220. Simplified: **O(1)**.

### Recipe Overview — Site Search pipeline

This recipe empowers any site visitor to find posts by keyword or phrase
instead of browsing the whole site by hand. It exists so that content stays
discoverable as the site grows: it turns whatever someone types into a safe
database query, returns the matching posts, and hands back a short, highlighted
preview of each so the reader can judge relevance at a glance.

### Recipe Pseudocode — Site Search pipeline

```
RECIPE Search.Query
INPUT   raw_query : untrusted text from the request
OUTPUT  results   : rows, each with a safe highlighted preview

STEP 1 — CLAMP                  // cap the work before doing any of it
  Uses:   raw_query (from the request)
  bounded_query ← truncate(raw_query, 200 chars)
  NEXT: STEP 2 (passing bounded_query)

STEP 2 — EXTRACT-PHRASES        // quoted text is an exact phrase
  Uses:   bounded_query (from STEP 1)
  phrases[] ← the balanced "..." segments, with the operators
              + - > < ( ) ~ @ * removed from inside each
  remainder ← whatever text was not quoted
  NEXT: STEP 3 (passing phrases[], remainder)

STEP 3 — CLEAN-WORDS            // tidy the loose words, and bail if none
  Uses:   remainder (from STEP 2), phrases[] (from STEP 2, for the seen-set)
  strip operators and stray quotes; lowercase; drop duplicates
    → terms[] (every token), unquoted[] (the non-phrase words)
  IF terms[] is empty THEN
     RETURN null                // the caller runs no search at all
  ELSE
     NEXT: STEP 4 (passing terms[], unquoted[])
  END IF

STEP 4 — SPLIT-BRANCHES         // long words go to the index, short ones
                                // also get the slower fallback
  Uses:   phrases[] (from STEP 2), unquoted[] (from STEP 3)
  FOR EACH p IN phrases[] DO
     boolean_expr += +"p"                       // required, exact
  END FOR
  FOR EACH w IN unquoted[] DO
     IF length(w) ≥ 3 THEN boolean_expr += +w*  // required, prefix
     IF length(w) ≤ 3 THEN like_terms[] += w    // length 3 goes in BOTH
  END FOR
  IF boolean_expr = '' AND like_terms[] is empty THEN
     RETURN null
  ELSE
     NEXT: STEP 5 (passing boolean_expr, like_terms[])
  END IF

STEP 5 — QUERY                  // one statement, two ways of matching
  Uses:   boolean_expr, like_terms[] (from STEP 4)
  rows[] ← a single SQL statement joining two groups of tests with OR,
           which the database evaluates together rather than in turn:
             group 1: MATCH(...) AGAINST(boolean_expr IN BOOLEAN MODE)
             group 2: LOWER(col) LIKE LOWER('%term%'), one per like_term
                      (% _ \ escaped; user text only ever bound as a
                      parameter, never pasted into the statement)
  NEXT: STEP 6 (passing rows[])

STEP 6 — SNIPPET                // build each result's highlighted preview
  Uses:   rows[] (from STEP 5), terms[] (from STEP 3)
  FOR EACH row IN rows[] DO     // rows are independent — any order is fine
     i ← the earliest case-insensitive match of any term in row.text
     IF i found THEN
        window ← ±80 chars around i, capped at 220, ellipsised where cut
        row.snippet ← wrap each term in <mark>( escape(window) )
                      // escape FIRST, then wrap — this ordering is what
                      // makes the output safe to display
     ELSE
        row.snippet ← escape( the first 220 characters )
     END IF
  END FOR
  RETURN rows[]
```

### Recipe Instructions — Site Search pipeline

1. A visitor types something into the search box and submits it.
2. If what they typed is very long, the system keeps only the first 200
   characters.
3. It separates anything inside quotation marks (treated as an exact phrase)
   from the ordinary words, and removes punctuation that has special meaning
   to the database.
4. If nothing usable is left (the box was empty, or held only symbols), the
   search stops here and no results are looked up.
5. Longer words are used for fast, index-based matching; very short words
   (three letters or fewer) also get a slower, thorough backup match so they
   aren't missed.
6. The database is asked, in a single request, for all posts matching either
   kind of term.
7. For each result, the system finds the first place a search word appears,
   cuts out a short passage around it, makes that passage safe to display,
   and highlights the matching words inside it.
8. The list of results — each with its highlighted preview — is shown to the
   visitor.

### Recipe Diagram — Site Search pipeline

![Site Search Diagram](../diagrams/site_search_pipeline.png)

### Analysis — Site Search pipeline

**Edge cases**
- An empty, whitespace-only, or operator-only query returns `null` at STEP 3
  or 4, so the pipeline ends before any SQL runs.
- If every token is short, `boolean_expr` is empty and the fallback group
  matches on its own.
- A term sitting across the edge of the snippet window still gives a correct
  excerpt, but that one highlight is lost.

**Failure points**
- *Fail-closed* (it stops rather than guessing): if a deployment has drifted
  and the FULLTEXT index is missing, STEP 5 raises a database error. The fix
  is the schema-convergence script ([§9.6](SecurityInfrastructure.md#s9-6)).

**Efficiency**
- Parsing costs O(n) in query length n — two passes, no database access, and
  memoized on the raw string for the life of the request. One `/search`
  request asks for the same parse seven times — once for snippet terms, then
  once inside each of the six model searchers — and pays for it once.
- The FULLTEXT branch is index-backed. Each fallback term forces a scan, which
  stays bounded because fallback terms only exist for tokens of 3 characters
  or fewer.
- Snippets cost O(t·n) per row for t terms over text of length n, and rows are
  independent of one another.

**Potential improvements**
- Replace the LIKE recall branch with an n-gram or prefix index if short-token
  searches become common; costs index storage and write amplification for a
  currently-rare case.
- Multi-fragment snippets (highlight *all* windows containing terms, à la
  search engines) instead of only the first; more useful excerpts at ~2–3×
  snippet cost per row.

---

[↑ Algorithm catalog](../ALGORITHMS.md#table-of-contents) · [§2 Blog →](Blog.md)
