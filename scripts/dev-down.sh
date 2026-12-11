#!/usr/bin/env bash
# Stops the local stack and removes its containers, networks and volumes (project "pbm" only).
source "$(dirname "${BASH_SOURCE[0]}")/lib.sh"
docker compose --profile test down -v --remove-orphans
