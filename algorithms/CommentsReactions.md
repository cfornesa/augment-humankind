*One section of the [ALGORITHMS.md](../ALGORITHMS.md) catalog. That file holds
the conventions used here, the [data structure vocabulary](../ALGORITHMS.md#data-structures),
and the [library inventory](../ALGORITHMS.md#libraries).*

---

<a id="s6"></a>

## 6. Comments & Reactions

> **Scope note (2026-07-29).** Every algorithm catalogued below is a *comment*
> algorithm. **There is no reaction write algorithm, because reactions have no
> write path** — no route, controller, model method, form, or JS creates a
> reaction anywhere in the codebase. The `reactions` table therefore cannot hold
> rows, and the counts rendered on blog posts are structurally always `0`. What
> does exist: the table and its `UNIQUE (post_id, user_id, type)` key, a SQL
> `GROUP BY` count read in `BlogPost.php`, and admin list/delete. This section's
> title describes the intended surface, not the built one. Recorded in
> BACKLOG.md as I-12.

<a id="s6-1"></a>

### 6.1 Comment retrieval and shaping — [Comment.php](../public/app/models/Comment.php)

- **Role:** Core — backs the read steps of the Comment lifecycle pipeline.
- **Taxonomy:** Sorting.
- **Supplementary classification:** Comment shaping (project-specific).
- **Language:** PHP
- **What it does:** Fetches the comments for one post or artwork and reshapes
  them into the fixed form the public API returns.
- **Logic:**
  - `commentsFor(itemType, itemId)` selects the matching comments through an
    index, already ordered by time — the ordering is the database's job, not
    this code's.
  - `toApiPayloadList()` walks the returned rows once and maps each into a
    fixed public shape.
- **Characteristics:**
  - Sorting is delegated to the database's index rather than done in PHP.
  - The fixed output shape is what makes the API's response predictable.
- **Data Structures:**
  - Data Structure: **List**
  - Language: PHP
  - *(the returned comments, in time order)*
- **Libraries:**
  - **PDO** (built into PHP): the indexed, ordered query.
- **Complexity:**
  - Time — Total: O(log R + c) — an indexed seek over R total comment rows,
    then an ordered scan and mapping of the c comments returned.
    Simplified: **O(c)** — once the index has narrowed the seek, the returned
    set dominates.
  - Space — Total: O(c) for the shaped result. Simplified: **O(c)**.

<a id="s6-2"></a>

### 6.2 Ownership check — `comment_belongs_to_current_actor()` ([auth.php](../public/app/helpers/auth.php))

- **Role:** Helper — supports [§6.3](#s6-3) "Soft-delete / restore lifecycle" and the
  edit path, deciding whether the current visitor may act on a comment.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Ownership predicate (project-specific).
- **Language:** PHP
- **What it does:** Decides whether the person currently signed in is the
  author of a given comment.
- **Logic:**
  - Work out who the current actor is from whichever session exists — admin
    or member, since sign-in is site-wide here.
  - Compare that identity against the comment's stored author fields.
  - Return a plain yes or no.
- **Characteristics:**
  - One unambiguous boolean answer, with no middle case.
  - Because sign-in is site-wide, an admin session satisfies this check
    without a second login.
- **Data Structures:**
  - Data Structure: **Hash Table**
  - Language: PHP
  - *(the session, read by key)*
- **Libraries:**
  - **None — vanilla PHP**: session access and field comparison.
- **Complexity:**
  - Time — Total: O(1) — one session lookup and a fixed number of field
    comparisons. Simplified: **O(1)**.
  - Space — Total: O(1). Simplified: **O(1)**.

<a id="s6-3"></a>

### 6.3 Soft-delete / restore lifecycle — `softDelete()` / `restore()` / trash queries

- **Role:** Core — backs the delete and restore steps of the Comment
  lifecycle pipeline.
- **Taxonomy:** None in the cited source taxonomy.
- **Supplementary classification:** Soft-delete state machine (project-specific).
- **Language:** PHP
- **What it does:** Makes deleting a comment reversible, by marking it as
  deleted rather than actually removing it.
- **Logic:**
  - Represent the two states with a single `deleted_at` timestamp: empty
    means active, set means trashed.
  - `softDelete()` sets it; `restore()` clears it.
  - Every read path filters on that column, so a trashed comment simply stops
    appearing.
- **Characteristics:**
  - Nothing is destroyed, so any deletion can be undone.
  - This is what satisfies the project's rule against irreversible removal.
- **Data Structures:**
  - Data Structure: **None** — the state is one timestamp column
    (**primitive**).
- **Libraries:**
  - **PDO** (built into PHP): the single-row update, and the filtered reads.
- **Complexity:**
  - Time — Total: O(1) for the single-row timestamp change. Listing the trash
    costs O(log R + c), the same indexed-filter pattern as [§6.1](#s6-1).
    Simplified: **O(1)** per transition.
  - Space — Total: O(1) — no storage beyond the existing timestamp column.
    Simplified: **O(1)**.

### Recipe Overview — Comment lifecycle pipeline

This recipe empowers logged-in users to discuss the site's items and empowers
admins to moderate that discussion. It exists to enable conversation while
keeping control and safety: anyone may read, only signed-in people may post,
authors and admins may edit or remove, and "deleting" only hides a comment so
it can be restored — with permanent removal reserved for the admin trash.

### Recipe Pseudocode — Comment lifecycle pipeline

```
RECIPE Comments.Lifecycle
INPUT   the actor's session (admin OR site member — sign-in is site-wide),
        the comment text, and the target (itemType, itemId)
OUTPUT  an ordered, shaped comment list per item, and a reversible trash
        state

STEP 1 — RESOLVE-ACTOR          // who is doing this, if anyone
  Uses:   whichever session exists
  actor ← resolve(session)
  IF actor is null THEN
     STOP: "write path refused"   // reading (STEP 3) stays open to everyone
  ELSE
     // what the caller asked for decides which path runs next:
     NEXT: STEP 2 (create)  OR  STEP 4 (edit / delete), passing actor
  END IF

STEP 2 — INSERT                 // save a new comment
  Uses:   actor (from STEP 1), text and target (from INPUT)
  row ← store(content, credited to actor, target, timestamp)
  NEXT: STEP 3                   // the row is now visible to readers

STEP 3 — READ                   // public; needs no actor at all
  Uses:   itemType, itemId
  rows[] ← SELECT WHERE deleted_at IS NULL, ordered by time by the database
  RETURN map(rows[] → the FIXED public shape)
         // only the intended fields ever leave

STEP 4 — AUTHORIZE-MUTATION     // may this actor change this comment?
  Uses:   actor (from STEP 1), the comment's author fields
  IF actor is the author OR actor is an admin THEN
     NEXT: STEP 5 (passing the requested change)
  ELSE
     STOP: "refused"
  END IF

STEP 5 — MUTATE                 // the state machine: active ⇄ trashed
  Uses:   the requested change (from STEP 4)
  CASE change OF
     edit:       updateContent()
                 RETURN
     softDelete: set deleted_at
                 RETURN          // now hidden from every STEP 3 read
     restore:    clear deleted_at
                 RETURN          // comes back EXACTLY as it was
     hardDelete: permanently delete (admin trash only)
                 RETURN          // IRREVERSIBLE — the only such transition
                                 // anywhere in this pipeline
  END CASE
```

### Recipe Instructions — Comment lifecycle pipeline

1. Someone tries to comment. The system identifies who they are from their
   login (admin or regular user). If they are not logged in, they cannot post
   — but anyone can still read.
2. To post, their comment is saved with their name, the item it belongs to,
   and the time.
3. To read, the system fetches all non-deleted comments for that item in time
   order and returns only the intended public fields.
4. To edit or delete, the system checks that the person is either the
   comment's author or an admin; otherwise it refuses.
5. Editing updates the text; "delete" simply hides the comment (and can be
   undone by restoring it); only a permanent delete from the admin trash is
   irreversible.

### Recipe Diagram — Comment lifecycle pipeline

![Comment Lifecycle Pipeline Diagram](../diagrams/comment_lifecycle_pipeline.png)

### Analysis — Comment lifecycle pipeline

**Edge cases**
- If an author's account is deleted later, the comment still displays, from
  the attribution stored on it at the time.
- Restoring a trashed comment brings it back exactly as it was, because the
  change only ever touched `deleted_at`.

**Failure points**
- *Fail-open* (it degrades and keeps going): on a fresh deployment with no
  comments table, the memoized
  `tableExists()` probe makes the feature degrade to "no comments"
  (empty-database convention), no crash.
- Hard delete is the one irreversible transition and is reachable only
  through the admin trash.

**Efficiency**
- A read is one indexed query plus an O(c) mapping over the c comments
  returned. A write touches one row.
- The memoized existence probe costs at most one query per request.

**Potential improvements**
- Paginate STEP 3 for heavily-commented items (currently bounded only by
  item popularity); straightforward LIMIT/OFFSET or keyset pagination.
- Cache the shaped payload list per item with invalidation on STEP 2/5 —
  worth it only if comment reads dominate.
- Aggregate reactions in SQL (GROUP BY) rather than shaping in PHP if counts
  become hot.

---

[← §5 Collections (downloads / bundling)](Collections.md) · [↑ Algorithm catalog](../ALGORITHMS.md#table-of-contents) · [§7 Content Management →](ContentManagement.md)
