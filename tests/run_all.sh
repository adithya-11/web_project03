#!/usr/bin/env bash
# Runs every automated check. Needs PHP 8 CLI; API suites need a running deployment and PUZZLE_DB_* variables.
#   BASE=https://codd.cs.gsu.edu/~anuni1/Project03_WinterWorkshop bash tests/run_all.sh
set -u
cd "$(dirname "$0")/.."
status=0
echo "== PHP syntax"; for f in $(find . -name '*.php' -not -path './tests/*'); do php -l "$f" >/dev/null || { echo "syntax error: $f"; status=1; }; done
echo "== Engine (PHP)"; php tests/engine_test.php | tail -1 || status=1
if command -v node >/dev/null; then echo "== Engine (JS)"; node tests/engine.test.mjs | tail -1 || status=1; fi
for t in api adaptive story social; do echo "== $t"; php tests/${t}_test.php | tail -1; [ "${PIPESTATUS[0]}" -eq 0 ] || status=1; done
exit $status
