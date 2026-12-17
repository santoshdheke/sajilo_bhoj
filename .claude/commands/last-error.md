---
description: Explain and fix the latest error in storage/logs/laravel.log
allowed-tools: Bash(tail *), Bash(grep *), Read, Grep, Glob
---
Read the most recent error entry in `storage/logs/laravel.log`:

!`tail -n 120 storage/logs/laravel.log 2>/dev/null | grep -n "ERROR" | tail -n 3`

1. Find the full stack trace of the newest ERROR (`tail -n 200 storage/logs/laravel.log`).
2. Open the first frame that belongs to this project (`app/` or `Modules/`, not `vendor/`) and read that code.
3. Explain the root cause in 2–3 sentences.
4. Propose the fix. Apply it only if it is small and clearly right, otherwise ask. $ARGUMENTS
