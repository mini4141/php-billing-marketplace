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

AKS (1 node Standard_FX2ms_v2), Azure Database for MySQL Flexible Server (Burstable B1ms, TLS), Azure Cache for Redis (Basic C0, TLS only), ACR, Key Vault; RabbitMQ, ClickHouse, Keycloak, Prometheus and Grafana as pods. Region southeastasia.

| Artifact | What it proves |
|---|---|
| `phase2-cloud/screenshots/01-cloud-booking.png`, `logs/cloud-flow.txt` | The headline flow on AKS through public endpoints: Keycloak token, Redis cache miss then hit, booking, RabbitMQ consumer invoice, wrong signature refused, signed webhook paid, ClickHouse report |
| `phase2-cloud/screenshots/02-cloud-grafana.png`, `logs/cloud-prometheus.txt` | Grafana on AKS: queue backlog of 15 while the consumer was scaled to 0, drained after scale-up; API 5xx share |
| `phase2-cloud/screenshots/03-cloud-login.png` | Browser sign-in on the Keycloak load balancer, callback on the API load balancer, token verified |
| `phase2-cloud/screenshots/04-cloud-invoices.png` | Yii2 invoice page on AKS (Azure MySQL) |
| `phase2-cloud/screenshots/05-cloud-mcp.png`, `logs/cloud-mcp.txt` | MCP tools on AKS |
| `phase2-cloud/logs/cloud-errors.txt` | Error event on AKS, its JSON log line from `kubectl logs`, and the pod's DB and Redis settings (Azure hosts, TLS) |
| `phase2-cloud/screenshots/06-cloud-pods.png`, `logs/cloud-pods.txt` | Nodes, pods, LoadBalancer services, Helm release |
| `phase2-cloud/screenshots/07-cloud-resources.png`, `resources.txt` | Azure resources with SKUs (redacted) |
| `phase2-cloud/tests/` | Cloud end-to-end and MCP runs (both exit 0) |

## Phase 3: destroy

| Artifact | What it proves |
|---|---|
| `phase3-destroy/verify-destroyed.txt` | Resource group gone; no AKS, MySQL, Redis, ACR, public IP, load balancer or disk left for the project (`scripts/verify-destroyed.sh` exit 0) |
