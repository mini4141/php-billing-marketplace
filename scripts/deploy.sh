#!/usr/bin/env bash
# Deploy to Azure from this PC: Terraform, images to ACR, Kubernetes Secret from Key Vault, Helm on AKS.
# Writes the start time to .local/cloud-start.txt and the public URLs to .local/cloud-url.txt.
source "$(dirname "${BASH_SOURCE[0]}")/cloud-lib.sh"
az_check
date -u +%Y-%m-%dT%H:%M:%SZ >"$ROOT/.local/cloud-start.txt"

# 1. infrastructure. Some subscriptions refuse the smallest MySQL SKU in a region: try the next (each retry only adds what is missing).
tf init -input=false >/dev/null
applied=""
for sku in ${MYSQL_SKUS:-B_Standard_B1ms B_Standard_B2s GP_Standard_D2ds_v4}; do
  echo "terraform apply with MySQL SKU $sku"
  if tf apply -auto-approve -input=false -var "subscription_id=$SUB" -var "mysql_sku_name=$sku"; then applied=1; break; fi
done
[ -n "$applied" ] || { echo "terraform apply failed for every MySQL SKU" >&2; exit 1; }
LOGIN="$(out acr_login_server)"; KV="$(out key_vault)"; AKS="$(out aks_name)"

# 2. images to ACR (unique tag per deploy so nodes never reuse a cached image)
ACR_USER="$(out acr_admin_username)"; ACR_PW="$(out acr_admin_password)"
echo "$ACR_PW" | docker login "$LOGIN" -u "$ACR_USER" --password-stdin >/dev/null
TAG="0.1.0-$(date -u +%H%M%S)"
for app in marketplace billing mcp; do
  docker build -q --target runtime -f "$app/Dockerfile" -t "$LOGIN/pbm/$app:$TAG" . >/dev/null
done
docker build -q -f deploy/payment-mock/Dockerfile -t "$LOGIN/pbm/payment-mock:$TAG" . >/dev/null
for app in marketplace billing mcp payment-mock; do docker push -q "$LOGIN/pbm/$app:$TAG"; done

# 3. cluster credentials; the app secret is read back from Key Vault
az aks get-credentials --subscription "$SUB" -g "$RG" -n "$AKS" --file "$(winpath "$KUBECONFIG")" --overwrite-existing >/dev/null
args=()
for k in $(tf output -json secret_keys | jq -r '.[]' | tr -d '\r'); do
  v="$(az keyvault secret show --subscription "$SUB" --vault-name "$KV" --name "$(echo "$k" | tr 'A-Z_' 'a-z-')" --query value -o tsv | tr -d '\r')"
  args+=(--from-literal="$k=$v")
done
kubectl create secret generic pbm-secrets --dry-run=client -o yaml "${args[@]}" | kubectl apply -f - >/dev/null
kubectl create secret docker-registry acr-pull --dry-run=client -o yaml --docker-server="$LOGIN" \
  --docker-username="$ACR_USER" --docker-password="$ACR_PW" | kubectl apply -f - >/dev/null

# 4. Helm: managed MySQL and Redis, everything public behind LoadBalancer services
helm_prep
common=(--set image.registry="$LOGIN/pbm" --set image.tag="$TAG" --set image.pullPolicy=IfNotPresent --set imagePullSecret=acr-pull
        --set secrets.existingSecret=pbm-secrets --set mysql.enabled=false --set redis.enabled=false --set publicServiceType=LoadBalancer)
helm upgrade --install pbm charts/pbm "${common[@]}" --set keycloak.publicUrl=http://pending --wait --timeout 20m

# 5. public endpoints; the login redirect needs Keycloak's address, known only now
ip() { for _ in $(seq 1 60); do v="$(kubectl get svc "$1" -o jsonpath='{.status.loadBalancer.ingress[0].ip}')"; [ -n "$v" ] && { echo "$v"; return; }; sleep 5; done; return 1; }
KC_IP="$(ip keycloak)"
helm upgrade pbm charts/pbm "${common[@]}" --set keycloak.publicUrl="http://$KC_IP:8080" --wait --timeout 10m
cat >"$ROOT/.local/cloud-url.txt" <<URLS
KC_URL=http://$KC_IP:8080
API_URL=http://$(ip marketplace)
BILLING_URL=http://$(ip billing)
MCP_URL=http://$(ip mcp):8090
GRAFANA_URL=http://$(ip grafana)
URLS
set -a; source "$ROOT/.local/cloud-url.txt"; set +a
wait_http "$API_URL/healthz" 90; wait_http "$BILLING_URL/healthz" 90; wait_http "$KC_URL/realms/marketplace" 90
echo "deployed: API $API_URL  billing $BILLING_URL  Keycloak $KC_URL  MCP $MCP_URL  Grafana $GRAFANA_URL"
