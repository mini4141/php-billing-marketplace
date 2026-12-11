#!/usr/bin/env bash
# Runs the Helm chart once on a throwaway kind cluster (MySQL and Redis pods as stand-ins), runs the full flow
# through port-forwards, then deletes the cluster. Needs the images built by dev-up.sh. Usage: kind-demo.sh [log-dir]
source "$(dirname "${BASH_SOURCE[0]}")/lib.sh"
LOG="${1:-proof/phase1-local/logs}"; mkdir -p "$LOG" .local
CLUSTER=pbm
export KUBECONFIG="$ROOT/.local/kind-kubeconfig"
PFS=()
cleanup() { for p in "${PFS[@]:-}"; do [ -n "$p" ] && kill "$p" 2>/dev/null || true; done; kind delete cluster --name "$CLUSTER" >/dev/null 2>&1 || true; rm -f "$KUBECONFIG"; }
trap cleanup EXIT
{
  kind create cluster --name "$CLUSTER" --wait 120s
  # our four images come from the local Docker cache; the node pulls the pinned upstream images itself
  # (kind cannot import pulled multi-platform images from Docker's containerd image store)
  for i in pbm/marketplace:dev pbm/billing:dev pbm/mcp:dev pbm/payment-mock:dev; do kind load docker-image --name "$CLUSTER" "$i"; done
  helm_prep
  helm upgrade --install pbm charts/pbm --set keycloak.publicUrl=http://localhost:18080 --wait --timeout 25m
  kubectl get pods -o wide
  echo
  fwd() { kubectl port-forward "svc/$1" "$2:$3" >/dev/null 2>&1 & PFS+=($!); }
  fwd marketplace 18000 80; fwd billing 18001 80; fwd keycloak 18080 8080; fwd payment-mock 18070 8070; fwd clickhouse 18123 8123; fwd mcp 18090 8090
  sleep 5
  echo "--- full flow on kind (through port-forwards)"
  KC_URL=http://localhost:18080 API_URL=http://localhost:18000 BILLING_URL=http://localhost:18001 PAY_URL=http://localhost:18070 \
    CH_URL=http://localhost:18123 bash scripts/flow.sh | grep -vE '^\{"id":[0-9]+,"title"' 
  echo "--- MCP on kind"
  MCP_URL=http://localhost:18090 bash scripts/mcp-demo.sh | tail -3
} 2>&1 | tee "$LOG/kind-helm.txt"
test "${PIPESTATUS[0]}" -eq 0
