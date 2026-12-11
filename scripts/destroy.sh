#!/usr/bin/env bash
# Destroy everything. Idempotent: safe to re-run, also after a failed deploy.
source "$(dirname "${BASH_SOURCE[0]}")/cloud-lib.sh"
az_check
if [ "$(az group exists -n "$RG" --subscription "$SUB")" = "true" ]; then
  # remove what could block or keep billing: workloads, load balancers, registry content
  AKS="$(az aks list -g "$RG" --subscription "$SUB" --query '[0].name' -o tsv 2>/dev/null | tr -d '\r' || true)"
  if [ -n "$AKS" ]; then
    az aks get-credentials --subscription "$SUB" -g "$RG" -n "$AKS" --file "$(winpath "$KUBECONFIG")" --overwrite-existing >/dev/null 2>&1 || true
    kubectl scale deploy --all --replicas=0 >/dev/null 2>&1 || true
    kubectl delete svc -l 'app in (marketplace,billing,keycloak,mcp,grafana)' --ignore-not-found --timeout=180s >/dev/null 2>&1 || true
  fi
  for r in $(az acr list -g "$RG" --subscription "$SUB" --query '[].name' -o tsv 2>/dev/null | tr -d '\r'); do
    for repo in $(az acr repository list -n "$r" --subscription "$SUB" -o tsv 2>/dev/null | tr -d '\r'); do
      az acr repository delete -n "$r" --subscription "$SUB" --repository "$repo" --yes >/dev/null 2>&1 || true
    done
  done
  if [ -d "$TF_DATA_DIR" ]; then
    tf destroy -auto-approve -input=false -var "subscription_id=$SUB" || true
  fi
  # anything Terraform lost track of goes with the resource group
  if [ "$(az group exists -n "$RG" --subscription "$SUB")" = "true" ]; then
    az group delete -n "$RG" --subscription "$SUB" --yes
  fi
fi
# soft-deleted Key Vaults keep their name reserved; purge ours
for kv in $(az keyvault list-deleted --subscription "$SUB" --query "[?tags.Project=='$TAG_PROJECT'].name" -o tsv 2>/dev/null | tr -d '\r'); do
  az keyvault purge --subscription "$SUB" --name "$kv" >/dev/null 2>&1 || true
done
docker logout "$(tf output -raw acr_login_server 2>/dev/null || echo none)" >/dev/null 2>&1 || true
rm -f "$ROOT/.local/kubeconfig" "$ROOT/.local/cloud-url.txt"
echo "destroy finished"
