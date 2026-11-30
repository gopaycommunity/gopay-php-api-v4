#!/usr/bin/env bash
# Regenerate PHP model classes from the "next spec" — the upcoming version of the GoPay
# Payments API spec, ahead of what api-docs.gopay.com publishes.
# Run: SPEC_SOURCE=<url-or-path> composer codegen
#
# SPEC_SOURCE is required and may be either a URL or a local file path. The two supported
# ways to obtain the next spec — GoPay's internal pre-release feed, or a sideload from a
# commit of the API spec repo — are documented in CLAUDE.md. The source is deliberately not
# hardcoded here: this repo is mirrored to public gopaycommunity/gopay-php-api-v4 and
# `composer require` ships the whole working tree, so a URL baked into this script would be
# on every consumer's disk. See CLAUDE.md.
#
# STAMP_SPEC_URL is the public reference written into every generated file's header comment.
# It is intentionally the published docs URL, not wherever the bytes were actually fetched
# from, so the link in a generated file is one a consumer can open.
#
# Uses @openapitools/openapi-generator-cli v2.39 in Docker mode (no local Java needed).
# Generator version and Docker settings are in openapitools.json.
# Docker image openapitools/openapi-generator-cli:v7.9.0 must be available locally
# or pullable from Docker Hub.
#
# When generation completes, review the diff in src/Generated/ carefully:
#   - Ensure namespace matches GoPay\Payments\Generated\Model
#   - Ensure ModelInterface.fromArray(array): static is preserved
#
# The entire src/Generated/ directory is excluded from PHPStan analysis (phpstan.neon).

set -euo pipefail
cd "$(dirname "$0")/.."

TMP_DIR=".codegen-tmp"
GEN_DIR="src/Generated"

STAMP_SPEC_URL="https://api-docs.gopay.com/spec/en/payments.yaml"

if [ -z "${SPEC_SOURCE:-}" ]; then
  cat >&2 <<'USAGE'
codegen: no spec source given.

Set SPEC_SOURCE to the next spec. It may be a URL or a local path:

  SPEC_SOURCE='https://…/spec/en/payments.yaml' composer codegen   # internal feed
  SPEC_SOURCE='../gopay-payments-api-v4/spec/en/payments.yaml' composer codegen   # sideload

See CLAUDE.md ("Model classes — generated") for both sources.
USAGE
  exit 1
fi

# The spec is staged here and only moved onto spec/payments.yaml once it has been fetched,
# stripped and validated. Writing straight to the vendored path would leave it half-written by
# an interrupted download, or stripped-but-still-carrying-the-mock-host when the fail-closed
# check below aborts — and composer require ships that file to every consumer. Same approach as
# gp-gw-js-sdk's codegen.mjs.
TMP_SPEC="spec/.payments.yaml.tmp"
trap 'rm -f "$TMP_SPEC"' EXIT

case "$SPEC_SOURCE" in
  http://*|https://*)
    echo "→ Fetching the next spec ..."
    curl -fsSL --max-time 60 "$SPEC_SOURCE" -o "$TMP_SPEC"
    ;;
  *)
    if [ ! -f "$SPEC_SOURCE" ]; then
      echo "codegen: spec source not found: $SPEC_SOURCE" >&2
      exit 1
    fi
    # spec/payments.yaml is what this script writes, not something it reads. Passing it back
    # in copies it over itself and regenerates the models from whatever it already held, so
    # anything added upstream since the last refresh silently disappears. Refuse it rather
    # than produce a plausible-looking rollback.
    if [ "$(cd "$(dirname "$SPEC_SOURCE")" && pwd)/$(basename "$SPEC_SOURCE")" = "$(pwd)/spec/payments.yaml" ]; then
      echo "codegen: spec/payments.yaml is the vendored output of this script, not a spec source." >&2
      echo "Regenerating from it would roll the models back to whatever it already held." >&2
      echo "Pass the next spec instead — see CLAUDE.md." >&2
      exit 1
    fi
    echo "→ Copying the next spec from $SPEC_SOURCE ..."
    cp "$SPEC_SOURCE" "$TMP_SPEC"
    ;;
esac

# The pre-release feed injects a Prism mock server as the FIRST servers entry; the published
# spec (api-docs.gopay.com) lists only Sandbox and Production. Shipping it would leave
# servers[0] pointing at an internal mock host in a published SDK, so strip it.
echo "→ Stripping the injected mock server from servers ..."
python3 - "$TMP_SPEC" <<'PY'
import pathlib
import re
import sys

path = pathlib.Path(sys.argv[1])
text = path.read_text(encoding="utf-8")

# One servers list item: the "- url:" line plus its indented continuation lines.
# The url may be single-quoted, double-quoted or bare, so match all three. Indentation is
# captured rather than hardcoded, so a re-indented feed does not silently stop matching.
pattern = re.compile(
    r"\n([ \t]*)- url:[ \t]*['\"]?[^\n'\"]*payments-api-mock[^\n'\"]*['\"]?[^\n]*\n(?:\1[ \t]+[^\n]*\n)*",
)
text, count = pattern.subn("\n", text)
if count:
    path.write_text(text, encoding="utf-8")
print(f"   removed {count} mock server entr{'y' if count == 1 else 'ies'}")

# Fail closed: if the strip missed a form we did not anticipate, stop rather than
# generate — shipping a vendored spec pointing at a mock host is the bug we are
# preventing, and a silent no-op here is how it would come back. The staged file is
# discarded by the EXIT trap, so the vendored spec is never touched.
if "payments-api-mock" in path.read_text(encoding="utf-8"):
    sys.exit(
        "   ERROR: payments-api-mock still present after stripping.\n"
        "   The spec feed changed the shape of this entry — update the pattern in scripts/codegen.sh."
    )
PY

# Only now is the vendored spec replaced: everything above could still abort without leaving
# spec/payments.yaml in a state we would ship.
mv "$TMP_SPEC" spec/payments.yaml

echo "→ Generating PHP models from spec/payments.yaml ..."

# The CLI reads openapitools.json for generator config and Docker settings.
# useDocker:true causes it to volume-mount spec/ and .codegen-tmp into the container.
npx @openapitools/openapi-generator-cli@2.39.0 generate

# Verify the generator actually produced models BEFORE clearing src/Generated/. The generator
# can exit 0 without writing lib/Model (a spec it cannot parse, a Docker mount that silently
# failed); clearing first in that case empties src/Generated/ and the script still reports
# success — observed once, losing all 71 model classes.
if [ ! -d "$TMP_DIR/lib/Model" ]; then
  echo "codegen: generator produced no $TMP_DIR/lib/Model — leaving $GEN_DIR untouched." >&2
  echo "Check the generator output above; the spec may be unparseable or the Docker mount empty." >&2
  exit 1
fi

rm -rf "$GEN_DIR"
mkdir -p "$GEN_DIR"

cp -r "$TMP_DIR/lib/Model" "$GEN_DIR/"
for f in ObjectSerializer.php ModelInterface.php HeaderSelector.php; do
  if [ -f "$TMP_DIR/lib/$f" ]; then
    cp "$TMP_DIR/lib/$f" "$GEN_DIR/"
  fi
done

rm -rf "$TMP_DIR"

# `set -e` does not fire inside a `while` body, and the pipeline runs the loop in a subshell,
# so a failed awk here used to be swallowed: the file was left unstamped, the rest carried on
# and the script still printed "✓ Codegen complete". Fail explicitly instead.
echo "→ Stamping generated files with spec URL ..."
find "$GEN_DIR" -name "*.php" -print0 | while IFS= read -r -d '' file; do
  if ! awk -v spec="$STAMP_SPEC_URL" \
    'NR==1{print; print "// @generated from " spec; print "// Do not edit this file — report issues to the upstream spec, not here."; next}1' \
    "$file" > "$file.tmp"; then
    rm -f "$file.tmp"
    echo "codegen: failed to stamp $file" >&2
    exit 1
  fi
  mv "$file.tmp" "$file"
done || exit 1

echo "✓ Codegen complete → $GEN_DIR"
