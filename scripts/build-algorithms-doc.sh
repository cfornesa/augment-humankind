#!/usr/bin/env bash
# Concatenates ALGORITHMS.md and every algorithms/*.md section into ONE
# markdown file for PDF rendering, then rewrites cross-file links into
# internal anchors so they still work inside a single document.
#
# On GitHub the doc set navigates as files; a PDF has no files inside it, so
# every "Something.md#anchor" must become just "#anchor" here.
#
# Usage: scripts/build-algorithms-doc.sh [output.md]
set -euo pipefail

OUT="${1:-ALGORITHMS.combined.md}"
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

# Section order must match the portal's table of contents.
SECTIONS=(
  SiteSearch Blog ArtPieces ImmersiveGallery Collections CommentsReactions
  ContentManagement Syndication SecurityInfrastructure SiteThemeGeneration
  AiProviderClient MovementSonification FrontendPresentation PlatformUtilities
)

for s in "${SECTIONS[@]}"; do
  [ -f "algorithms/$s.md" ] || { echo "::error::missing algorithms/$s.md" >&2; exit 1; }
done

{
  cat ALGORITHMS.md
  for s in "${SECTIONS[@]}"; do
    printf '\n\n---\n\n'
    cat "algorithms/$s.md"
  done
} > "$OUT.tmp"

# --- rewrite links for the single-document context ---
#  ../ALGORITHMS.md#frag  -> #frag        (catalog links)
#  Section.md#frag        -> #frag        (sibling-file heading links)
#  Section.md             -> section heading (bare next/prev links) — handled below
#  BACKLOG.md#algorithms  -> plain text   (the backlog is intentionally outside the PDF)
#  ../path/to/file        -> path/to/file (repo paths, back to root-relative)
sed -E \
  -e 's@\]\(\.\./ALGORITHMS\.md#@](#@g' \
  -e 's@\[Algorithms backlog\]\(BACKLOG\.md#algorithms\)@Algorithms backlog (`BACKLOG.md`)@g' \
  -e 's@\]\(([A-Za-z]+)\.md#@](#@g' \
  -e 's@\]\(algorithms/([A-Za-z]+)\.md#@](#@g' \
  -e 's@\]\(\.\./@](@g' \
  "$OUT.tmp" > "$OUT.tmp2"

# Bare section-file links (footer prev/next, and the portal's contents table)
# become the anchor of that section's heading.
python3 - "$OUT.tmp2" "$OUT" <<'PY'
import re, sys
src, dst = sys.argv[1], sys.argv[2]
order = ["SiteSearch","Blog","ArtPieces","ImmersiveGallery","Collections",
         "CommentsReactions","ContentManagement","Syndication",
         "SecurityInfrastructure","SiteThemeGeneration","AiProviderClient",
         "MovementSonification","FrontendPresentation","PlatformUtilities"]
anchor = {
    "SiteSearch": "#1-site-search",
    "Blog": "#2-blog",
    "ArtPieces": "#3-art-pieces-ai-art-pipelines",
    "ImmersiveGallery": "#4-immersive-gallery-exhibits-immersive-galleryjs",
    "Collections": "#5-collections-downloads-bundling",
    "CommentsReactions": "#6-comments-reactions",
    "ContentManagement": "#7-content-management-shared-by-blog-pieces-pages-exhibits-collections",
    "Syndication": "#8-syndication-outbound-to-socialblog-platforms-libsyndication",
    "SecurityInfrastructure": "#9-security-infrastructure-supports-every-function-above",
    "SiteThemeGeneration": "#10-site-theme-ai-generation-site-theme-generationphp",
    "AiProviderClient": "#11-ai-provider-client-aiproviderclientphp",
    "MovementSonification": "#12-movement-sonification-tonejs",
    "FrontendPresentation": "#13-frontend-presentation-theme-runtime",
    "PlatformUtilities": "#14-platform-utilities",
}
t = open(src).read()
t = re.sub(r"\]\((?:algorithms/)?([A-Za-z]+)\.md\)",
           lambda m: f"]({anchor[m.group(1)]})" if m.group(1) in anchor else m.group(0), t)
open(dst, "w").write(t)
PY

rm -f "$OUT.tmp" "$OUT.tmp2"

# --- verify no DOC-SET link survived as a file reference ---
# Links to other repo docs (AGENTS.md, CONSTRAINTS.md, docs/*.md) are fine and
# are left alone; only the 14 section files and the portal must be anchors now.
SECTION_RE="$(IFS='|'; echo "${SECTIONS[*]}")"
if grep -nE "\]\((\.\./)?(algorithms/)?(${SECTION_RE})\.md[)#]" "$OUT"; then
  echo "::error::doc-set links survived as file references in $OUT" >&2
  exit 1
fi
if grep -nE '\]\(\.\./ALGORITHMS\.md[)#]' "$OUT"; then
  echo "::error::catalog links survived as file references in $OUT" >&2
  exit 1
fi

echo "Built $OUT ($(wc -l < "$OUT") lines, $(grep -c '^## ' "$OUT") top-level sections)"
