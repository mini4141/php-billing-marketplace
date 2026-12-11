# Proof index

Every artifact is produced by `scripts/capture-proof.sh` (phase1, ci, phase2) or `scripts/verify-destroyed.sh`, so it can be reproduced.

## Phase 1: local (Docker Compose, then kind)

| Artifact | What it proves |
|---|---|
| `phase1-local/screenshots/01-login.png` | Keycloak login page of realm `marketplace`, then the API callback: authorization code exchanged, RS256 token verified against the JWKS, listings with Redis cache hit/miss |
| `phase1-local/screenshots/02-invoices.png` | Yii2 billing page: invoices created from `booking.created` events, open and paid |
| `phase1-local/screenshots/03-report.png` | ClickHouse revenue per day from `reporting/revenue.sql` |
| `phase1-local/screenshots/04-grafana.png` | Grafana: RabbitMQ queue depth rising while the consumer is paused and draining after, API 5xx share, requests by status |
| `phase1-local/screenshots/05-rabbit-flow.png` | Booking -> RabbitMQ (management API counters) -> Yii2 consumer -> invoice |
| `phase1-local/screenshots/06-webhook-signed.png` | Wrong signature refused with 400, valid HMAC signature marks the invoice paid |
| `phase1-local/screenshots/07-mcp.png` | MCP session over HTTP: initialize, tools/list, `search_bookings`, `revenue_today` |
| `phase1-local/screenshots/08-error-tracking.png` | Error event captured with id and stack frames, same event in the JSON log, admin-only view |
| `phase1-local/screenshots/09-tests.png` | `scripts/test-all.sh`: all layers green |
| `phase1-local/screenshots/10-kind-helm.png` | Helm chart on kind: all pods ready and the full flow through port-forwards |
| `phase1-local/screenshots/11-ci.png` | GitHub Actions runs on `main` |
| `phase1-local/logs/cache-hit.txt` | Second availability call answered from Redis (`X-Cache: HIT`) |
| `phase1-local/logs/rabbit-flow.txt` | Publisher log line, queue counters (published = delivered = acked), consumer log line, invoice |
| `phase1-local/logs/webhook-signed.txt` | Signed webhook flow with both outcomes and the billing log lines |
| `phase1-local/logs/report.txt` | ClickHouse report output |
| `phase1-local/logs/mcp-session.txt` | Raw MCP JSON-RPC session |
| `phase1-local/logs/error-sample.txt` | Sentry-style error event, JSON log line, role check |
| `phase1-local/logs/prometheus-queries.txt` | The PromQL behind the Grafana panels and their values |
| `phase1-local/logs/phpunit.txt` | PHPUnit results: marketplace (unit, Redis, MySQL, RabbitMQ), billing (signature, consumer to paid invoice to ClickHouse), MCP server |
| `phase1-local/logs/openapi-lint.txt` | `marketplace/openapi.yaml` passes Spectral (`spectral:oas`) |
| `phase1-local/logs/helm-lint.txt` | `helm lint` for the kind and AKS value sets |
| `phase1-local/logs/kind-helm.txt` | kind cluster, chart install, pods, flow and MCP on kind |
| `phase1-local/logs/test-all.txt`, `dev-up.txt` | Test summary and stack start-up |
| `phase1-local/tests/` | JUnit XML per PHP app and one log per test layer |

## Phase 2: cloud (Azure, AKS)

_Filled in after the cloud run._

## Phase 3: destroy

_Filled in after destroy._
