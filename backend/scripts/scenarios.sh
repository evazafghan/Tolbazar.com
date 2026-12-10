#!/usr/bin/env bash
# Runs the 22 mandatory acceptance scenarios (DEVELOPMENT_ROADMAP.md) one Pest group at a time and writes a report.
# A scenario is green only when its group has at least one test, nothing failed and nothing was skipped.
# Usage: backend/scripts/scenarios.sh [report.md]      (exit 1 if any scenario is not green)
set -uo pipefail
cd "$(dirname "$0")/.."
REPORT="${1:-storage/logs/scenarios.md}"
mkdir -p "$(dirname "$REPORT")"

names=(
  "" "Customer registers and verifies mobile" "Vendor registers and is approved" "Vendor creates store" "Vendor adds product"
  "Customer buys from three vendors" "Each vendor uses a different fulfilment method" "Independent driver receives eligible job"
  "Vendor driver cannot access another vendor's orders" "Customer pickup completes" "Customer creates auction"
  "Another customer places valid bid" "Concurrent bids handled safely" "Auction closes, winner correct"
  "Stars earned after eligible purchase" "Admin awards Stars" "Duplicate events give no duplicate Stars" "Customer redeems reward"
  "Customer rates vendor" "Customer separately rates driver" "Financial records balanced" "Refunds and reversals auditable"
  "Unauthorized users blocked"
)

{
  echo "# Mandatory scenarios"
  echo
  echo "Commit \`$(git rev-parse --short HEAD 2>/dev/null || echo unknown)\`, $(date -u +%Y-%m-%dT%H:%MZ)."
  echo
  echo "| # | Scenario | Tests | Passed | Failed | Skipped | Result |"
  echo "|---|---|---|---|---|---|---|"
} > "$REPORT"

junit=$(mktemp)
trap 'rm -f "$junit"' EXIT
red=0
for n in $(seq 1 22); do
  # Counts come from the JUnit report: Pest's console output differs between terminals, CI and agents.
  rm -f "$junit"
  out=$(php artisan test --group="scenario-$n" --log-junit "$junit" 2>&1)
  rc=$?
  read -r tests failed skipped < <(php -r '$x = is_file($argv[1]) ? @simplexml_load_file($argv[1]) : false;
    $s = $x && isset($x->testsuite) ? $x->testsuite->attributes() : null;
    echo $s ? (int) $s["tests"] : 0, " ", $s ? (int) $s["failures"] + (int) $s["errors"] : 0, " ", $s ? (int) $s["skipped"] : 0, "\n";' "$junit")
  passed=$((tests - failed - skipped))
  if [ "$rc" -eq 0 ] && [ "$tests" -gt 0 ] && [ "$failed" -eq 0 ] && [ "$skipped" -eq 0 ]; then
    result="✅ green"
  else
    result="❌ not green"; red=1
    printf '%s\n' "$out" | tail -40 >&2
  fi
  echo "| $n | ${names[$n]} | $tests | $passed | $failed | $skipped | $result |" >> "$REPORT"
  echo "scenario $n: $result ($passed/$tests)"
done

echo >> "$REPORT"
[ "$red" -eq 0 ] && echo "All 22 scenarios green." >> "$REPORT" || echo "**Some scenarios are not green.**" >> "$REPORT"
echo "Report: $REPORT"
exit "$red"
