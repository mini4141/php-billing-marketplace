#!/usr/bin/env bash
source "$(dirname "${BASH_SOURCE[0]}")/lib.sh"
helm_prep
helm lint charts/pbm
helm lint charts/pbm --set mysql.enabled=false --set redis.enabled=false --set publicServiceType=LoadBalancer
helm template pbm charts/pbm >/dev/null && echo "helm template ok"
