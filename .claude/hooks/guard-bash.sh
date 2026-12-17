#!/usr/bin/env bash
# PreToolUse hook (Bash): stops commands that wipe databases or leak secrets, even when they are allowed elsewhere.
set -euo pipefail

cmd=$(jq -r '.tool_input.command // empty')

if echo "$cmd" | grep -Eq 'artisan +(migrate:(fresh|reset|refresh)|db:wipe)'; then
  echo "Blocked: this drops tables in all four databases (core, restaurant, shop, school). Ask the user to run it themselves." >&2
  exit 2
fi

if echo "$cmd" | grep -Eq '(cat|less|more|head|tail|grep|sed|awk)[^|;&]*\.env($|[^.a-z])'; then
  echo "Blocked: .env holds real secrets. Read .env.example, or ask the user for the one value you need." >&2
  exit 2
fi

if echo "$cmd" | grep -Eq '(DROP +(TABLE|DATABASE)|TRUNCATE +)'; then
  echo "Blocked: destructive SQL. Ask the user first." >&2
  exit 2
fi

exit 0
