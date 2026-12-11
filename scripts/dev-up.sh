#!/usr/bin/env bash
# Builds and starts the local stack, waits until every endpoint answers, then loads demo data.
source "$(dirname "${BASH_SOURCE[0]}")/lib.sh"
services="mysql redis rabbitmq clickhouse keycloak marketplace-fpm marketplace billing-fpm billing billing-consumer payment-mock mcp prometheus grafana"
# one retry: a broker or database that loses a start-up race is simply started again
docker compose up -d --build --wait --wait-timeout 600 $services || docker compose up -d --wait --wait-timeout 600 $services
for u in "$API_URL/healthz" "$BILLING_URL/healthz" "$PAY_URL/healthz" "$MCP_URL/healthz" "$KC_URL/realms/marketplace" "$GRAFANA_URL/api/health"; do
  wait_http "$u" 90
done
docker compose ps --format 'table {{.Service}}\t{{.Status}}'
[ -n "${SKIP_SEED:-}" ] || bash "$ROOT/scripts/seed.sh"
