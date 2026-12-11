#!/usr/bin/env bash
# Demo data: listings come from app:db:init --seed (run at start-up); this adds a few bookings so pages and reports are not empty.
source "$(dirname "${BASH_SOURCE[0]}")/lib.sh"
source "$ROOT/scripts/flow-lib.sh"
mkdir -p .local
TOKEN="$(token partner "$DEMO_PARTNER_PASSWORD")"
for l in 2 3 4; do
  from="$(date -u -d "+$((RANDOM % 200 + 20)) days" +%Y-%m-%d)"; to="$(date -u -d "$from +2 days" +%Y-%m-%d)"
  api POST /bookings "{\"listing_id\":$l,\"from\":\"$from\",\"to\":\"$to\",\"guest\":\"seed-guest-$l\"}" | jq -c '{id,listing_id,guest,amount}'
done
