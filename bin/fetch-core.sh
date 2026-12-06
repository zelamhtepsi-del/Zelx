#!/usr/bin/env bash
# Fetches the pinned ProcessWire core (wire/ and index.php) into the project root.
# The version is pinned by tag AND commit hash, so a moved tag cannot change the code.
set -euo pipefail

PW_TAG="3.0.261"
PW_COMMIT="95f47665dfb09635880336195b302948f471b576"

root="$(cd "$(dirname "$0")/.." && pwd)"
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT

git -c advice.detachedHead=false clone --quiet --depth 1 --branch "$PW_TAG" https://github.com/processwire/processwire.git "$tmp/pw"
actual="$(git -C "$tmp/pw" rev-parse HEAD)"
if [ "$actual" != "$PW_COMMIT" ]; then
  echo "Commit mismatch for $PW_TAG: expected $PW_COMMIT, got $actual" >&2
  exit 1
fi

rm -rf "$root/wire"
cp -a "$tmp/pw/wire" "$root/wire"
cp "$tmp/pw/index.php" "$root/index.php"
echo "ProcessWire $PW_TAG ($PW_COMMIT) installed into $root/wire"
