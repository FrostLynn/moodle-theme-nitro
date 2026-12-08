#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
rm -f "$ROOT_DIR/nitro.zip" "$ROOT_DIR/local_nitro.zip"

(cd "$ROOT_DIR/theme" && zip -rq "$ROOT_DIR/nitro.zip" nitro)
(cd "$ROOT_DIR/local" && zip -rq "$ROOT_DIR/local_nitro.zip" nitro)

echo "Built nitro.zip and local_nitro.zip in $ROOT_DIR"
