#!/usr/bin/env bash
# Headline behaviour end to end: token -> cached availability -> booking -> queue -> invoice -> signed webhook -> ClickHouse report.
source "$(dirname "${BASH_SOURCE[0]}")/lib.sh"
source "$ROOT/scripts/flow-lib.sh"
mkdir -p .local
TOKEN="$(token partner "$DEMO_PARTNER_PASSWORD")"
step_cache
echo; step_booking
echo; step_invoice
echo; step_webhook
echo; step_report
echo; echo "flow ok: booking $BOOKING_ID -> invoice $INVOICE_ID paid ($AMOUNT cents)"
