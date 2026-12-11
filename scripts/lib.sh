#!/usr/bin/env bash
# Shared helpers. Source from other scripts.
set -euo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
export ROOT
cd "$ROOT"
[ -f .env ] || cp .env.example .env
# .env fills only what the caller has not set (the cloud run exports its own credentials)
while IFS='=' read -r k v; do
  case "$k" in ''|\#*) continue ;; esac
  [ -n "${!k+x}" ] || export "$k=$v"
done < <(tr -d '\r' <"$ROOT/.env")
# Endpoints (local defaults; the cloud run overrides them from .local/cloud-url.txt)
KC_URL="${KC_URL:-http://localhost:8080}"
API_URL="${API_URL:-http://localhost:8000}"
BILLING_URL="${BILLING_URL:-http://localhost:8001}"
PAY_URL="${PAY_URL:-http://localhost:8070}"
MCP_URL="${MCP_URL:-http://localhost:8090}"
CH_URL="${CH_URL:-http://localhost:8123}"
RMQ_URL="${RMQ_URL:-http://localhost:15672}"
GRAFANA_URL="${GRAFANA_URL:-http://localhost:3001}"
export KC_URL API_URL BILLING_URL PAY_URL MCP_URL CH_URL RMQ_URL GRAFANA_URL

wait_http() { # url, tries (2 s apart)
  for _ in $(seq 1 "${2:-60}"); do curl -sf -o /dev/null "$1" && return 0; sleep 2; done
  echo "timeout waiting for $1" >&2; return 1
}
# Path for a Windows tool (docker bind mounts, node) when running under Git Bash.
winpath() { if command -v cygpath >/dev/null; then cygpath -m "$1"; else echo "$1"; fi; }
# Copy the files the chart cannot read from outside its directory.
helm_prep() {
  local f="$ROOT/charts/pbm/files"; mkdir -p "$f"
  cp deploy/nginx/default.conf.template deploy/keycloak/marketplace-realm.json deploy/rabbitmq/enabled_plugins \
     reporting/schema.sql deploy/mysql/init.sql observability/prometheus.yml \
     observability/grafana/dashboards/marketplace.json "$f/"
  cp observability/grafana/provisioning/datasources/prometheus.yml "$f/datasource.yml"
  cp observability/grafana/provisioning/dashboards/dashboards.yml "$f/dashboards-provider.yml"
}
