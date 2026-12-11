#!/usr/bin/env bash
# Capture proof for a phase. Usage: capture-proof.sh phase1 | ci | phase2
#   phase1  fresh local stack: every feature, all tests, Grafana under load, screenshots; then the kind run; stack removed at the end
#   ci      screenshot of the GitHub Actions runs (after a push)
#   phase2  against the deployed AKS stack (after scripts/deploy.sh, before scripts/destroy.sh)
source "$(dirname "${BASH_SOURCE[0]}")/lib.sh"
source "$ROOT/scripts/flow-lib.sh"
phase="${1:?usage: capture-proof.sh phase1|ci|phase2}"
shot() { node scripts/capture.mjs text "$1" "$2" "$3"; }
svc_log() { docker compose logs --no-log-prefix "$1" 2>/dev/null | grep -E "$2" | tail -"${3:-3}"; }
queue_stats() {
  curl -s -u "$RABBITMQ_USER:$RABBITMQ_PASSWORD" "$RMQ_URL/api/queues/%2F/billing.booking-created" |
    jq -c '{queue: .name, consumers, messages_ready, messages_unacked, published: .message_stats.publish, delivered: .message_stats.deliver_get, acked: .message_stats.ack}'
}
load_for_grafana() { # queue backlog (consumer paused), some 5xx, then the consumer drains the queue
  local stop="$1" start="$2"
  TOKEN="$(token partner "$DEMO_PARTNER_PASSWORD")"
  $stop
  for i in $(seq 1 15); do
    from="$(date -u -d "+$((400 + i * 4)) days" +%Y-%m-%d)"; to="$(date -u -d "$from +2 days" +%Y-%m-%d)"
    api POST /bookings "{\"listing_id\":5,\"from\":\"$from\",\"to\":\"$to\",\"guest\":\"load-$i\"}" >/dev/null
    api GET /listings >/dev/null; api GET /listings/5/availability >/dev/null
  done
  ADMIN="$(token admin "$DEMO_ADMIN_PASSWORD")"
  for _ in 1 2 3 4; do curl -s -X POST "$API_URL/debug/error" -H "Authorization: Bearer $ADMIN" >/dev/null; done
  sleep 30
  $start
  sleep 35
}

case "$phase" in
  phase1)
    P=proof/phase1-local; mkdir -p "$P"/{screenshots,logs,tests} .local
    bash scripts/dev-down.sh >/dev/null 2>&1 || true
    bash scripts/dev-up.sh 2>&1 | tee "$P/logs/dev-up.txt"
    TOKEN="$(token partner "$DEMO_PARTNER_PASSWORD")"
    step_cache 2>&1 | tee "$P/logs/cache-hit.txt"
    {
      step_booking
      echo; echo "# marketplace log: event published"
      sleep 1; svc_log marketplace-fpm "booking.created published" 1
      echo; echo "# RabbitMQ queue billing.booking-created (management API)"
      sleep 6; queue_stats
      echo; step_invoice
      echo; echo "# billing consumer log"
      svc_log billing-consumer "invoice created from booking.created" 1
    } >"$P/logs/rabbit-flow.txt" 2>&1; cat "$P/logs/rabbit-flow.txt"
    {
      step_webhook
      echo; echo "# billing log: refusal and payment"
      svc_log billing-fpm "webhook refused|invoice paid" 2
    } >"$P/logs/webhook-signed.txt" 2>&1; cat "$P/logs/webhook-signed.txt"
    step_report 2>&1 | tee "$P/logs/report.txt"
    bash scripts/mcp-demo.sh 2>&1 | tee "$P/logs/mcp-session.txt"
    {
      ADMIN="$(token admin "$DEMO_ADMIN_PASSWORD")"
      echo "# POST /debug/error as admin (deliberate failure)"
      curl -s -X POST "$API_URL/debug/error" -H "Authorization: Bearer $ADMIN"; echo
      echo; echo "# GET /errors: the captured event (Sentry-style)"
      curl -s "$API_URL/errors" -H "Authorization: Bearer $ADMIN" | jq '.items[0]'
      echo; echo "# the same event in the structured JSON log of marketplace-fpm"
      svc_log marketplace-fpm '"unhandled exception"' 1 | jq -c '{message, channel, level_name, event_id: .context.event_id, exception: .context.exception.type}'
      echo; echo "# role check: partner token on /errors"
      curl -s "$API_URL/errors" -H "Authorization: Bearer $TOKEN"; echo
    } >"$P/logs/error-sample.txt" 2>&1; cat "$P/logs/error-sample.txt"
    load_for_grafana "docker compose stop billing-consumer" "docker compose start billing-consumer"
    {
      echo "# Prometheus queries behind the Grafana panels"
      for q in 'max_over_time(sum(rabbitmq_queue_messages_ready{queue="billing.booking-created"})[10m:5s])' \
               'sum(rabbitmq_queue_messages_ready{queue="billing.booking-created"})' \
               'sum by (status) (app_http_requests_total)' 'app_bookings_total' 'billing_invoices'; do
        echo "> $q"; curl -s "http://localhost:9090/api/v1/query" --data-urlencode "query=$q" | jq -c '[.data.result[] | {metric: .metric, value: .value[1]}]'
      done
    } >"$P/logs/prometheus-queries.txt" 2>&1; cat "$P/logs/prometheus-queries.txt"
    TEST_OUT="$P/tests" bash scripts/test-all.sh 2>&1 | tee "$P/logs/test-all.txt"
    for t in marketplace billing mcp; do echo "== $t"; grep -vE '^\s*$' "$P/tests/phpunit-$t.log"; echo; done >"$P/logs/phpunit.txt"
    cp "$P/tests/openapi-lint.log" "$P/logs/openapi-lint.txt"
    cp "$P/tests/helm-lint.log" "$P/logs/helm-lint.txt"
    node scripts/capture.mjs login "$API_URL" "$P/screenshots/01-login.png" "Sign-in through Keycloak (OAuth 2.0 authorization code), then availability from the Redis cache"
    node scripts/capture.mjs url "$BILLING_URL/invoices" "$P/screenshots/02-invoices.png"
    shot "$P/logs/report.txt" "$P/screenshots/03-report.png" "ClickHouse revenue report (reporting/revenue.sql)"
    node scripts/capture.mjs url "$GRAFANA_URL/d/marketplace?orgId=1&from=now-8m&to=now&kiosk" "$P/screenshots/04-grafana.png" 5000
    shot "$P/logs/rabbit-flow.txt" "$P/screenshots/05-rabbit-flow.png" "Booking -> RabbitMQ booking.created -> Yii2 consumer -> invoice"
    shot "$P/logs/webhook-signed.txt" "$P/screenshots/06-webhook-signed.png" "Stripe-style signed webhook: wrong signature refused, valid one pays the invoice"
    shot "$P/logs/mcp-session.txt" "$P/screenshots/07-mcp.png" "MCP server over HTTP: initialize, tools/list, search_bookings, revenue_today"
    shot "$P/logs/error-sample.txt" "$P/screenshots/08-error-tracking.png" "Error tracking: captured event, JSON log line, admin-only view"
    shot "$P/logs/test-all.txt" "$P/screenshots/09-tests.png" "scripts/test-all.sh"
    bash scripts/dev-down.sh
    bash scripts/kind-demo.sh "$P/logs"
    shot "$P/logs/kind-helm.txt" "$P/screenshots/10-kind-helm.png" "Helm chart on kind: pods and the full flow"
    ;;
  ci)
    node scripts/capture.mjs url "https://github.com/mini4141/php-billing-marketplace/actions" proof/phase1-local/screenshots/11-ci.png 2500
    ;;
  phase2)
    P=proof/phase2-cloud; mkdir -p "$P"/{screenshots,logs,tests}
    bash "$ROOT/scripts/cloud-capture.sh" "$P"
    ;;
esac
