#!/usr/bin/env bash
# Unit tests: no database, no network, no core checkout.
set -u
cd "$(dirname "$0")/.."
fail=0
for t in tests/*.php; do
    [ "$t" = tests/index.php ] && continue
    echo "── $t"
    php "$t" | tail -3
    [ "${PIPESTATUS[0]}" -eq 0 ] || fail=1
done
exit "$fail"
