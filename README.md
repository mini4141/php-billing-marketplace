# PHP Billing Marketplace

[![ci](https://github.com/mini4141/php-billing-marketplace/actions/workflows/ci.yml/badge.svg)](https://github.com/mini4141/php-billing-marketplace/actions/workflows/ci.yml)

A rental marketplace and a billing system that share data through messages. A **Symfony 7** API takes bookings, caches availability in **Redis** and publishes `booking.created` to **RabbitMQ**. A **Yii2** billing app consumes the event, creates an invoice and accepts a **Stripe-style signed webhook** that marks it paid. Paid amounts land in **ClickHouse** for reporting, and a **PHP MCP server** lets an assistant search bookings and read today's revenue. **Keycloak** protects the API (OAuth 2.0 / OIDC); **Prometheus** and **Grafana** show queue depth and error rate. It runs on Docker Compose, on kind with Helm, and on **AKS** with Azure Database for MySQL, Azure Cache for Redis, ACR and Key Vault (Terraform).

## Architecture

```mermaid
flowchart LR
  U[Guest or partner] -->|OIDC login| KC[Keycloak]
  U -->|Bearer token| API[Symfony marketplace API<br/>nginx + php-fpm]
  API --> MY[(MySQL: marketplace)]
  API --> RD[(Redis: availability cache)]
  API -->|booking.created| RQ[RabbitMQ]
  RQ --> CON[Yii2 consumer]
  CON --> MY2[(MySQL: billing)]
  PAY[Payment mock] -->|HMAC-signed webhook| BI[Yii2 billing web]
  BI --> MY2
  BI -->|paid events| CH[(ClickHouse)]
  MCP[MCP server] -->|client credentials| KC
  MCP --> API
  MCP --> CH
  PR[Prometheus] --> API & BI & RQ
  GF[Grafana] --> PR
```

| Path | What |
|---|---|
| `marketplace/` | Symfony API: listings, availability (Redis), bookings (RabbitMQ), Keycloak JWT check, `/metrics`, error tracking, `openapi.yaml` |
| `billing/` | Yii2 app: booking consumer, invoices page, `POST /webhook/payment`, ClickHouse writer, migrations |
| `mcp/` | MCP server over HTTP: `search_bookings`, `revenue_today` |
| `reporting/` | ClickHouse schema and `revenue.sql` |
| `deploy/` | Keycloak realm, payment mock, nginx template, MySQL and RabbitMQ config |
| `observability/` | Prometheus config, Grafana datasource and dashboard |
| `charts/pbm` | Helm chart (kind and AKS) |
| `infra/` | Terraform (azurerm): AKS, ACR, MySQL Flexible Server, Azure Cache for Redis, Key Vault |
| `scripts/` | dev-up/down, seed, flow, MCP demo, tests, kind demo, proof capture, deploy/destroy |

## Quickstart (local)

Needs Docker Desktop, bash and `jq`. PHP and Composer run inside containers.

```bash
bash scripts/dev-up.sh       # build and start everything, load demo data
bash scripts/flow.sh         # token -> availability (cache hit) -> booking -> invoice -> signed webhook -> ClickHouse report
bash scripts/mcp-demo.sh     # MCP tools over HTTP
bash scripts/test-all.sh     # every test layer
bash scripts/dev-down.sh     # stop and remove the stack
```

| URL | |
|---|---|
| http://localhost:8000/auth/login | Sign in through Keycloak (user `partner`, password from `.env`) |
| http://localhost:8001/invoices | Yii2 invoices page |
| http://localhost:3001/d/marketplace | Grafana dashboard |
| http://localhost:8090/mcp | MCP endpoint (POST JSON-RPC) |

## Deploy and destroy (Azure)

```bash
az login
bash scripts/deploy.sh             # Terraform, images to ACR, Helm on AKS, public endpoints in .local/cloud-url.txt
bash scripts/capture-proof.sh phase2
bash scripts/destroy.sh            # idempotent
bash scripts/verify-destroyed.sh   # exits non-zero if anything billable is left
```

## Proof and write-up

- [proof/README.md](proof/README.md): every screenshot and log, with what it proves
- [docs/PORTFOLIO.md](docs/PORTFOLIO.md): problem, architecture, stack table, what was hard, cost, how to reproduce
- [docs/DECISIONS.md](docs/DECISIONS.md), [docs/AI_USAGE.md](docs/AI_USAGE.md)
