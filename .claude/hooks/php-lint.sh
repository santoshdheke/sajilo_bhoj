#!/usr/bin/env bash
# PostToolUse hook (Edit|Write|MultiEdit): syntax-checks the PHP file Claude just changed.
# On a syntax error it exits 2, so Claude sees the error at once and fixes it.
# No Pint here: the codebase doesn't follow Pint's preset, and running Pint on a file would rewrite all of it.
set -uo pipefail

file=$(jq -r '.tool_input.file_path // empty')
case "$file" in
  *.blade.php) exit 0 ;;   # Blade isn't plain PHP; check views over HTTP (smoke-test skill).
  *.php) ;;
  *) exit 0 ;;
esac
[ -f "$file" ] || exit 0

if ! out=$(php -l "$file" 2>&1); then
  echo "PHP syntax error after edit: $out" >&2
  exit 2
fi
exit 0
