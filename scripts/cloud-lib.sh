#!/usr/bin/env bash
# Shared cloud helpers (Azure). Source after lib.sh.
source "$(dirname "${BASH_SOURCE[0]}")/lib.sh"
RG=rg-php-billing-marketplace
TAG_PROJECT=php-billing-marketplace
mkdir -p "$ROOT/.local"
export KUBECONFIG="$ROOT/.local/kubeconfig"
export TF_DATA_DIR="$ROOT/.local/tfdata"
export AZURE_CORE_ONLY_SHOW_ERRORS=1
az_check() {
  SUB="$(az account show --query id -o tsv 2>/dev/null | tr -d '\r')" || { echo "az login is required (az account show failed)" >&2; return 1; }
  [ -n "$SUB" ] || { echo "no subscription selected" >&2; return 1; }
  export SUB ARM_SUBSCRIPTION_ID="$SUB"
}
tf() { (cd "$ROOT/infra" && terraform "$@"); }
out() { tf output -raw "$1" | tr -d '\r'; }
# Removes ids, keys and addresses from CLI output before it is saved as proof.
redact() {
  sed -E "s/${SUB:-no-sub}/<SUBSCRIPTION_ID>/g; s/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/<ID>/g;
          s/[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}/<IP>/g; s/(password=)[^ \"&]+/\1<REDACTED>/Ig"
}
