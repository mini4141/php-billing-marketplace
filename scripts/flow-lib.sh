#!/usr/bin/env bash
# The demo flow as small functions, used by flow.sh, capture-proof.sh and the cloud run. Source after lib.sh.

token() { # user password -> access token (password grant on the public client; scripts only)
  curl -sf "$KC_URL/realms/marketplace/protocol/openid-connect/token" \
    -d grant_type=password -d client_id=marketplace-web -d "username=$1" -d "password=$2" | jq -r .access_token
}
api() { # method path [json] -> body; uses $TOKEN
  curl -sS -X "$1" "$API_URL$2" -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' ${3:+-d "$3"}
}

step_cache() { # second availability call is a Redis hit
  echo "# GET /listings (token for user partner from Keycloak)"
  api GET /listings | jq -c '.items[]'
  echo; echo "# GET /listings/2/availability twice: X-Cache header and body"
  for i in 1 2; do
    curl -sS -D - -o "$ROOT/.local/avail.json" "$API_URL/listings/2/availability" -H "Authorization: Bearer $TOKEN" | grep -i '^x-cache' | tr -d '\r'
    jq -c . "$ROOT/.local/avail.json"
  done
}

step_booking() { # POST /bookings -> sets BOOKING_ID and AMOUNT
  local from to
  from="$(date -u -d "+$((RANDOM % 300 + 30)) days" +%Y-%m-%d)"; to="$(date -u -d "$from +3 days" +%Y-%m-%d)"
  echo "# POST /bookings (listing 1, $from to $to)"
  BOOKING="$(api POST /bookings "{\"listing_id\":1,\"from\":\"$from\",\"to\":\"$to\"}")"
  echo "$BOOKING" | jq .
  BOOKING_ID="$(echo "$BOOKING" | jq -r .id)"; AMOUNT="$(echo "$BOOKING" | jq -r .amount)"
  [ "$BOOKING_ID" != null ] || { echo "booking failed" >&2; return 1; }
}

step_invoice() { # waits for the consumer to invoice BOOKING_ID -> sets INVOICE_ID
  echo "# billing: invoice for booking $BOOKING_ID (created by the RabbitMQ consumer)"
  for _ in $(seq 1 30); do
    INVOICE="$(curl -sf "$BILLING_URL/invoices.json?booking_id=$BOOKING_ID" | jq -c '.items[0] // empty')"
    [ -n "$INVOICE" ] && break; sleep 1
  done
  [ -n "$INVOICE" ] || { echo "no invoice for booking $BOOKING_ID" >&2; return 1; }
  echo "$INVOICE" | jq .
  INVOICE_ID="$(echo "$INVOICE" | jq -r .id)"
}

step_webhook() { # bad signature refused, good signature pays the invoice
  echo "# payment mock -> billing webhook with a WRONG signature (expect 400)"
  bad="$(curl -sS "$PAY_URL/pay" -d "{\"invoice_id\":$INVOICE_ID,\"amount\":$AMOUNT,\"bad_signature\":true}")"
  echo "$bad" | jq .
  [ "$(echo "$bad" | jq .webhook_status)" = 400 ] || { echo "bad signature was not refused" >&2; return 1; }
  echo; echo "# payment mock -> billing webhook with the shared-secret HMAC signature (expect 200 paid)"
  good="$(curl -sS "$PAY_URL/pay" -d "{\"invoice_id\":$INVOICE_ID,\"amount\":$AMOUNT}")"
  echo "$good" | jq .
  [ "$(echo "$good" | jq -r .webhook_response.status)" = paid ] || { echo "invoice not paid" >&2; return 1; }
  echo; echo "# invoice after the webhook"
  curl -sf "$BILLING_URL/invoices/$INVOICE_ID" | jq -c '{id,booking_id,amount,status,payment_id,paid_at}'
}

step_report() { # ClickHouse revenue per day (reporting/revenue.sql)
  echo "# ClickHouse: reporting/revenue.sql"
  curl -sS "$CH_URL/" -H "X-ClickHouse-User: $CLICKHOUSE_USER" -H "X-ClickHouse-Key: $CLICKHOUSE_PASSWORD" \
    --data-binary "$(cat "$ROOT/reporting/revenue.sql") FORMAT PrettyCompactMonoBlock"
}

mcp_call() { # json-rpc body -> response
  curl -sS "$MCP_URL/mcp" -H 'Content-Type: application/json' -H 'Accept: application/json, text/event-stream' \
    -H 'MCP-Protocol-Version: 2025-06-18' -d "$1"
}
