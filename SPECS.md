# SPECS.md: PHP Billing Marketplace

## 1. Summary

A vacation-rental marketplace backend. Partners publish listings; guests book them through a Symfony REST API. Booking events travel over RabbitMQ to a Yii2 billing app that creates invoices and processes payment webhooks. Reporting rows land in ClickHouse and an MCP server answers simple booking and revenue questions for an assistant.

**Demo story:**
1. Log in through Keycloak and list availability (served from Redis).
2. Create a booking; see the queue message and the consumer log.
3. Show the Yii2 invoice and send a signed payment webhook.
4. Run the ClickHouse revenue report.
5. Ask the MCP server for `revenue_today`.
6. Show Grafana queue depth and error rate.

## 2. Requirement coverage matrix

Each row is a requirement found in the mapped jobs, in generic words (no company names). `Covered by` points to code or config. `Proof` points to a file in `proof/`.

| Requirement | Covered by | Proof |
|---|---|---|
| PHP backend with Symfony | `marketplace/` | `logs/phpunit.txt` |
| Yii2 application | `billing/` | `screenshots/02-invoices.png` |
| MySQL | both apps | `logs/phpunit.txt` |
| RabbitMQ messaging | `marketplace` publisher, `billing` consumer | `logs/rabbit-flow.txt` |
| Redis caching | availability cache | `logs/cache-hit.txt` |
| ClickHouse analytics | `reporting/` | `screenshots/03-report.png` |
| REST APIs, OpenAPI | `marketplace/openapi.yaml` | `logs/openapi-lint.txt` |
| Payment provider integration with webhooks | `billing/webhook` | `logs/webhook-signed.txt` |
| Keycloak, OAuth 2.0 | `deploy/keycloak` | `screenshots/01-login.png` |
| AI tooling with MCP | `mcp/` | `logs/mcp-session.txt` |
| Kubernetes, Docker, Prometheus, Grafana | `charts/`, `observability/` | `screenshots/04-grafana.png` |
| Incident-friendly logging and error tracking | JSON logs, error endpoint | `logs/error-sample.txt` |

Mapped jobs (internal, kept out of the repo): 8, 16. Headline items: PHP (Symfony, Yii2), MySQL, RabbitMQ, Redis, ClickHouse, Keycloak, Kubernetes.

## 3. Architecture

```mermaid
flowchart LR
  U[Guest or partner] -->|OIDC| KC[Keycloak]
  U --> API[Symfony marketplace API]
  API --> MY[(MySQL)]
  API --> RD[(Redis)]
  API --> RQ[RabbitMQ]
  RQ --> BI[Yii2 billing]
  BI --> MY2[(MySQL billing)]
  PAY[Payment mock] -->|signed webhook| BI
  BI --> CH[(ClickHouse)]
  MCP[MCP server] --> API
  MCP --> CH
```

## 4. Repository layout

```
marketplace/    Symfony API
billing/        Yii2 app
mcp/            PHP MCP server
reporting/      ClickHouse schema and queries
deploy/         Keycloak realm, payment mock
charts/         Helm
observability/  Prometheus and Grafana
infra/          Terraform
scripts/  docs/  tests/  proof/
```

## 5. Features (end-to-end)

### F1: Listings and availability
- `GET /listings`, `GET /listings/{id}/availability` with a Redis cache over MySQL.
- **Accept:** the second availability call is a cache hit.

### F2: Bookings
- `POST /bookings` stores the booking and publishes `booking.created` to RabbitMQ.
- **Accept:** a booking row and a queue message exist.

### F3: Billing
- The Yii2 consumer creates an invoice; `POST /webhook/payment` checks an HMAC signature and marks it paid; paid events go to ClickHouse.
- **Accept:** a signed webhook flips the invoice to paid; a bad signature is refused.

### F4: Reporting
- ClickHouse table `payments`; `reporting/revenue.sql` returns revenue per day.
- **Accept:** the report returns the paid amount.

### F5: MCP tools
- `search_bookings` and `revenue_today` over HTTP.
- **Accept:** both tools answer in `scripts/mcp-demo.sh`.

## 6. Data model

- `listing(id, title, city, price)` and `booking(id, listing_id, guest, from, to, status)` in MySQL (marketplace)
- `invoice(id, booking_id, amount, status)` in MySQL (billing)
- `payments(ts, invoice_id, amount)` in ClickHouse

## 7. Interfaces

- **REST:** `/listings`, `/bookings`, `/healthz`
- **Webhook:** `POST /webhook/payment`
- **Queue:** `booking.created`
- **MCP tools:** `search_bookings`, `revenue_today`

## 8. Test plan

| Layer | Test |
|---|---|
| Unit | PHPUnit for pricing and signature check |
| Integration | containers: MySQL, Redis, RabbitMQ; booking to invoice flow |
| Contract | OpenAPI lint |
| MCP | scripted tool calls |
| Chart | `helm lint` |

## 9. Phase 1: Local

Docker Compose runs both PHP apps (php-fpm and nginx), MySQL, Redis, RabbitMQ, ClickHouse, Keycloak, a payment mock, Prometheus and Grafana. kind runs the Helm chart once.

- [ ] `tests/`: PHPUnit and integration reports
- [ ] `logs/`: rabbit flow, webhook signature, cache hit, MCP session
- [ ] `screenshots/01-login.png`, `02-invoices.png`, `03-report.png`, `04-grafana.png`

## 10. Phase 2: Cloud (Azure)

| Local | Azure |
|---|---|
| MySQL | Azure Database for MySQL Flexible Server |
| Redis | Azure Cache for Redis Basic |
| RabbitMQ pod | RabbitMQ pod on AKS |
| ClickHouse pod | ClickHouse pod on AKS |
| kind | AKS |
| local registry | ACR |

`scripts/deploy.sh`:
1. `terraform apply` creates the group, AKS, ACR, MySQL, Redis and Key Vault.
2. Build, push and `helm upgrade --install`.
3. Run migrations and seed.
4. Run the booking, webhook and report flow against the public endpoint.

- [ ] `screenshots/01-cloud-booking.png`, `02-cloud-grafana.png`
- [ ] `logs/cloud-flow.txt`, `resources.txt`

## 11. Phase 3: Destroy

`destroy.sh` scales to 0, deletes LoadBalancer services and empties ACR, then deletes the resource group. `verify-destroyed.sh` checks for no AKS, MySQL, Redis or ACR.

## 12. Out of scope

No real payments, no partner onboarding screens, no search engine, no multi-region.
