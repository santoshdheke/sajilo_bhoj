#!/usr/bin/env bash
# PreToolUse hook (Edit|Write|MultiEdit): blocks edits to files Claude must not change.
# Exit code 2 blocks the tool call, and stderr is shown to Claude as the reason.
set -euo pipefail

file=$(jq -r '.tool_input.file_path // empty')
[ -z "$file" ] && exit 0

rel="${file#"${CLAUDE_PROJECT_DIR:-$PWD}"/}"

case "$rel" in
  .env|.env.*)
    [ "$rel" = ".env.example" ] && exit 0
    echo "Blocked: $rel holds real secrets. Ask the user to change it, or edit .env.example instead." >&2
    exit 2 ;;
  vendor/*|node_modules/*)
    echo "Blocked: $rel is a dependency. Change app code or composer.json instead." >&2
    exit 2 ;;
  composer.lock|package-lock.json)
    echo "Blocked: $rel is generated. Use composer/npm commands instead." >&2
    exit 2 ;;
  storage/framework/*|bootstrap/cache/*)
    echo "Blocked: $rel is a generated cache file." >&2
    exit 2 ;;
esac

exit 0
