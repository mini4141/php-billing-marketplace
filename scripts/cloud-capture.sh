#!/usr/bin/env bash
# Phase 2 proof against AKS. Called by capture-proof.sh phase2 with the proof folder.
source "$(dirname "${BASH_SOURCE[0]}")/cloud-lib.sh"
source "$ROOT/scripts/flow-lib.sh"
P="${1:-proof/phase2-cloud}"; mkdir -p "$P"/{screenshots,logs,tests}
az_check
set -a; source .local/cloud-url.txt; set +a
# cloud credentials come from the Kubernetes Secret (filled from Key Vault), not from .env
for k in DEMO_PARTNER_PASSWORD DEMO_ADMIN_PASSWORD CLICKHOUSE_USER CLICKHOUSE_PASSWORD RABBITMQ_USER RABBITMQ_PASSWORD; do
  export "$k=$(kubectl get secret pbm-secrets -o jsonpath="{.data.$k}" | base64 -d)"
done
# internal services (payment mock, ClickHouse, RabbitMQ management, Prometheus) through port-forwards
PFS=()
fwd() { kubectl port-forward "svc/$1" "$2:$3" >/dev/null 2>&1 & PFS+=($!); }
trap 'for p in "${PFS[@]}"; do kill "$p" 2>/dev/null || true; done' EXIT
fwd payment-mock 28070 8070; fwd clickhouse 28123 8123; fwd rabbitmq 25672 15672; fwd prometheus 29090 9090
export PAY_URL=http://localhost:28070 CH_URL=http://localhost:28123 RMQ_URL=http://localhost:25672
sleep 5
shot() { node scripts/capture.mjs text "$1" "$2" "$3"; }

{ az resource list -g "$RG" --subscription "$SUB" --query '[].{name:name,type:type,location:location}' -o table; echo
  az mysql flexible-server show -g "$RG" --subscription "$SUB" -n "$(basename "$(out mysql_host)" .mysql.database.azure.com)" \
    --query '{name:name,version:version,sku:sku.name,tier:sku.tier,state:state,storageGb:storage.storageSizeGb}' -o yaml
  az redis show -g "$RG" --subscription "$SUB" -n "$(out redis_host | cut -d. -f1)" --query '{name:name,sku:sku.name,capacity:sku.capacity,tlsOnly:!enableNonSslPort,minTls:minimumTlsVersion,state:provisioningState}' -o yaml
  az aks show -g "$RG" --subscription "$SUB" -n "$(out aks_name)" --query '{name:name,version:kubernetesVersion,vmSize:agentPoolProfiles[0].vmSize,nodes:agentPoolProfiles[0].count,state:powerState.code}' -o yaml
  echo; tf output | grep -v password
} 2>&1 | redact >"$P/resources.txt"
{ kubectl get nodes -o wide; echo; kubectl get pods,svc -o wide; echo; helm list; } 2>&1 | redact >"$P/logs/cloud-pods.txt"

# headline flow against the public endpoints, then MCP and error tracking
bash scripts/flow.sh 2>&1 | redact | tee "$P/logs/cloud-flow.txt"
test "${PIPESTATUS[0]}" -eq 0
bash scripts/mcp-demo.sh 2>&1 | redact | tee "$P/logs/cloud-mcp.txt"
{
  ADMIN="$(token admin "$DEMO_ADMIN_PASSWORD")"
  curl -s -X POST "$API_URL/debug/error" -H "Authorization: Bearer $ADMIN"; echo
  curl -s "$API_URL/errors" -H "Authorization: Bearer $ADMIN" | jq -c '.items[0] | {event_id, level, exception: .exception.type, message: .exception.value}'
  echo "# JSON log line on AKS (kubectl logs)"
  kubectl logs deploy/marketplace -c fpm --tail 200 | grep '"unhandled exception"' | tail -1 | jq -c '{message, level_name, event_id: .context.event_id}'
  echo "# managed services in use (Azure MySQL over TLS, Azure Cache for Redis over TLS)"
  kubectl exec deploy/marketplace -c fpm -- php -r 'echo "DB_HOST=", preg_replace("/^[^.]+/", "<server>", getenv("DB_HOST")), " DB_SSL=", getenv("DB_SSL"), " REDIS=", preg_replace("#//([^.]+)\.([^:]+):(\d+).*#", "//<cache>.$2:$3", getenv("REDIS_URL")), "\n";'
} 2>&1 | redact | tee "$P/logs/cloud-errors.txt"
cp "$P/logs/cloud-flow.txt" "$P/tests/cloud-e2e.log"; cp "$P/logs/cloud-mcp.txt" "$P/tests/cloud-mcp.log"

# Grafana under load: backlog with the consumer scaled to 0, then drained
export TOKEN
stop() { kubectl scale deploy/billing-consumer --replicas=0 >/dev/null; kubectl wait --for=delete pod -l app=billing-consumer --timeout=120s >/dev/null 2>&1 || true; }
start() { kubectl scale deploy/billing-consumer --replicas=1 >/dev/null; }
TOKEN="$(token partner "$DEMO_PARTNER_PASSWORD")"
stop
for i in $(seq 1 15); do
  from="$(date -u -d "+$((600 + i * 4)) days" +%Y-%m-%d)"; to="$(date -u -d "$from +2 days" +%Y-%m-%d)"
  api POST /bookings "{\"listing_id\":5,\"from\":\"$from\",\"to\":\"$to\",\"guest\":\"cloud-load-$i\"}" >/dev/null
  api GET /listings >/dev/null
done
ADMIN="$(token admin "$DEMO_ADMIN_PASSWORD")"
for _ in 1 2 3 4; do curl -s -X POST "$API_URL/debug/error" -H "Authorization: Bearer $ADMIN" >/dev/null; done
sleep 30; start; sleep 40
{ echo "# Prometheus on AKS"
  for q in 'max_over_time(sum(rabbitmq_queue_messages_ready{queue="billing.booking-created"})[10m:5s])' 'sum by (status) (app_http_requests_total)' 'billing_invoices'; do
    echo "> $q"; curl -s "http://localhost:29090/api/v1/query" --data-urlencode "query=$q" | jq -c '[.data.result[] | {metric: .metric, value: .value[1]}]'
  done; } 2>&1 | redact | tee "$P/logs/cloud-prometheus.txt"

shot "$P/logs/cloud-flow.txt" "$P/screenshots/01-cloud-booking.png" "AKS: token, cached availability, booking -> RabbitMQ -> invoice, signed webhook, ClickHouse report"
node scripts/capture.mjs url "$GRAFANA_URL/d/marketplace?orgId=1&from=now-8m&to=now&kiosk" "$P/screenshots/02-cloud-grafana.png" 6000
node scripts/capture.mjs login "$API_URL" "$P/screenshots/03-cloud-login.png" "AKS: sign-in through Keycloak, availability from Azure Cache for Redis over Azure MySQL"
node scripts/capture.mjs url "$BILLING_URL/invoices" "$P/screenshots/04-cloud-invoices.png"
shot "$P/logs/cloud-mcp.txt" "$P/screenshots/05-cloud-mcp.png" "AKS: MCP tools"
shot "$P/logs/cloud-pods.txt" "$P/screenshots/06-cloud-pods.png" "AKS: nodes, pods and LoadBalancer services"
shot "$P/resources.txt" "$P/screenshots/07-cloud-resources.png" "Azure resources (rg-php-billing-marketplace)"
