#!/usr/bin/env bash
# Runs every local test layer against the running stack (starts it if needed). Reports go to $TEST_OUT
# (default proof/phase1-local/tests). Exits non-zero on any failure.
source "$(dirname "${BASH_SOURCE[0]}")/lib.sh"
OUT="${TEST_OUT:-proof/phase1-local/tests}"; mkdir -p "$OUT" .local
OUT_ABS="$(cd "$OUT" && pwd)"; export TEST_OUT_ABS="$(winpath "$OUT_ABS")"
fail=0
run() { # name, command...   (output saved to $OUT/<name>.log)
  local name="$1"; shift
  if "$@" >"$OUT/$name.log" 2>&1; then echo "ok   $name"; else echo "FAIL $name (see $OUT/$name.log)"; tail -25 "$OUT/$name.log"; fail=1; fi
}

curl -sf -o /dev/null "$API_URL/healthz" 2>/dev/null || bash scripts/dev-up.sh
docker compose --profile test build -q marketplace-test billing-test mcp-test

# PHPUnit: unit and integration (MySQL, Redis, RabbitMQ, ClickHouse containers)
run phpunit-marketplace env MSYS_NO_PATHCONV=1 docker compose run --rm -T marketplace-test vendor/bin/phpunit --colors=never --testdox --log-junit /out/junit-marketplace.xml
run phpunit-billing env MSYS_NO_PATHCONV=1 docker compose run --rm -T billing-test vendor/bin/phpunit --colors=never --testdox --log-junit /out/junit-billing.xml
run phpunit-mcp env MSYS_NO_PATHCONV=1 docker compose run --rm -T mcp-test vendor/bin/phpunit --colors=never --testdox --log-junit /out/junit-mcp.xml
# End to end: the headline flow (signature refusal included) and the MCP tools
run e2e-flow  bash scripts/flow.sh
run mcp-smoke bash scripts/mcp-demo.sh
# Contract and chart
[ -x .local/lint/node_modules/.bin/spectral ] || npm install --prefix .local/lint --no-audit --no-fund --loglevel=error @stoplight/spectral-cli@6 >/dev/null
run openapi-lint .local/lint/node_modules/.bin/spectral lint marketplace/openapi.yaml --ruleset .spectral.yaml --fail-severity=warn
run helm-lint bash scripts/helm-lint.sh
exit $fail
