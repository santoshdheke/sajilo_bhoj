---
name: smoke-test
description: Check that pages of the locally running site actually load (HTTP status and Laravel errors) for a tenant host, optionally logged in to /admin. Use after changing controllers, routes or Blade views, or when asked "does the page work?".
argument-hint: "<host> [path ...] e.g. first.sajilovoj.local /admin/suppliers /menu"
allowed-tools: Bash(curl *), Bash(grep *), Bash(tail *), Bash(php artisan view:clear)
---
# Smoke test pages over HTTP

The local site is served by nginx + php-fpm as **www-data** on tenant hosts such as `first.sajilovoj.local`.
Test through HTTP, not by rendering Blade in the CLI (that breaks compiled-view ownership, see CLAUDE.md).

Arguments: `$ARGUMENTS`. The first word is the host. The rest are paths (default `/`).

## Steps
1. Keep cookies and responses in the session scratchpad (or `mktemp -d`), not in the project folder.
2. For each public path:
   `curl -sS -o "$DIR/page.html" -w "%{http_code} %{url_effective}\n" "http://<host><path>"`
3. For `/admin/...` paths you need a login. Ask the user for test credentials (never read them from `.env` or the
   database). Then:
   - GET `/admin/login` with `-c $DIR/jar`, and pull the `_token` value from the form.
   - POST `/admin/login` with `-b/-c $DIR/jar`, `--data-urlencode` for `_token`, `email` and `password`.
   - Request each admin path with `-b $DIR/jar`.
4. A path passes on 200, or on a 302 that you expected. On 500 (or 200 with an error page):
   - Grep the saved HTML for `SQLSTATE|Undefined|Call to|not found|must be|Route \[`.
   - Read the newest entry in `storage/logs/laravel.log` (`tail -n 80`).
5. If the error is "touch(): Utime failed", run `php artisan view:clear` and retry once.

## Output
A table of path | status | result (OK or the error and file:line). End with the root cause of each failure.
