# PROGRESS

Started: 2026-12-11. Cloud window start: 2026-12-11T16:28:09Z (deploy.sh start; Azure southeastasia).

## Baseline (before build, 2026-12-11)
- Free space on C: 43.3 GB (43335 MB free of 242954 MB)
- `docker system df`: Images 3 (2.842 GB), Containers 3, Local volumes 10 (455 MB), Build cache 0
- Containers: roblox-trend-analytics-postgres-1, casebook-embeddings, casebook-vector-db
- Networks: bridge, casebook_default, host, kind, none, roblox-trend-analytics_default
- Volumes: 10 pre-existing (casebook_*, roblox-trend-analytics_*, anonymous)
- kind clusters: none
- Caches at baseline: Composer `%LOCALAPPDATA%\composer` 43 MB (not used: Composer runs in containers with its cache in `.local/`), `~/.npm` absent, `~/.cache` 372 MB
- Project compose name / label: `pbm` (kind cluster `pbm`, images `pbm/*`)

## Phase 0: scaffold
- [x] README.md, PROGRESS.md, docs/DECISIONS.md, docs/AI_USAGE.md, .gitignore, .gitattributes, .env.example, CI workflow

## Requirement coverage matrix (SPECS section 2)
- [x] PHP backend with Symfony (`marketplace/`)
- [x] Yii2 application (`billing/`)
- [x] MySQL (both apps, separate databases)
- [x] RabbitMQ messaging (marketplace publisher, billing consumer)
- [x] Redis caching (availability cache, request counters, error list)
- [x] ClickHouse analytics (`reporting/`, payments written by billing)
- [x] REST APIs, OpenAPI (`marketplace/openapi.yaml`, Spectral lint)
- [x] Payment provider integration with webhooks (Stripe-style HMAC signature, `deploy/payment-mock`)
- [x] Keycloak, OAuth 2.0 (realm, authorization code demo, JWKS verification, client credentials for MCP)
- [x] AI tooling with MCP (`mcp/`, two tools)
- [x] Kubernetes, Docker, Prometheus, Grafana (`charts/pbm`, `observability/`)
- [x] Incident-friendly logging and error tracking (JSON logs everywhere, Sentry-style error events)

## Phase 1: Local
- [x] `tests/`: PHPUnit and integration reports (JUnit XML for marketplace, billing, MCP)
- [x] `logs/`: rabbit flow, webhook signature, cache hit, MCP session, error sample, Prometheus queries
- [x] `screenshots/01-login.png`, `02-invoices.png`, `03-report.png`, `04-grafana.png` (plus 05 to 11)
- [x] kind runs the Helm chart once (full flow and MCP through port-forwards)
- [x] `scripts/test-all.sh` green (7 layers), CI green on `main`

## Phase 2: Cloud (Azure)
- [x] `screenshots/01-cloud-booking.png`, `02-cloud-grafana.png` (plus login, invoices, MCP, pods, resources)
- [x] `logs/cloud-flow.txt`, `resources.txt`
- Deploy notes: first apply failed on the MySQL password policy (fixed in Terraform, re-applied; nothing else changed); secret keys from `terraform output -json` carried a CR on Windows (fixed). Redis creation 25 min.

## Phase 3: Destroy
- [x] `destroy.sh` scales to 0, deletes LoadBalancer services, empties ACR, deletes the resource group (37 resources destroyed, 17:23:32Z)
- [x] `verify-destroyed.sh`: no AKS, MySQL, Redis or ACR (exit 0)

## Phase 4: Write-up
- [x] `docs/PORTFOLIO.md`, README final
- Cloud window: 16:28:09Z to 17:23:32Z (about 55 min). Estimated cost under 1 USD.

## Disk check
- After cleanup and WSL disk compaction: 41.6 GB free vs baseline 43.3 GB (within 2 GB). Passed.
