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

red=0
for n in $(seq 1 22); do
  out=$(php artisan test --group="scenario-$n" 2>&1)
  json=$(printf '%s\n' "$out" | grep -E '^\{"tool":"pest"' | tail -1)
  read -r tests passed failed skipped < <(php -r '$j = json_decode($argv[1] ?: "{}", true) ?: [];
    echo ($j["tests"] ?? 0), " ", ($j["passed"] ?? 0), " ", ($j["failures"] ?? 0) + ($j["errors"] ?? 0), " ", ($j["skipped"] ?? 0), "\n";' "$json")
  if [ "$tests" -gt 0 ] && [ "$failed" -eq 0 ] && [ "$skipped" -eq 0 ] && [ "$passed" -eq "$tests" ]; then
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
