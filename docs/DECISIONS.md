# Decisions

One line each: date, decision, reason.

- 2026-12-11 Composer runs in the `composer:2` container (cache under gitignored `.local/`); no PHP toolchain installed on the host. Lockfiles target PHP 8.3 (`config.platform.php`), images use `php:8.3-*-alpine3.22`.
- 2026-12-11 Symfony 7.4 (LTS) with Doctrine DBAL only (no ORM): two tables, plain SQL migrations in `marketplace/migrations` applied by `app:db:init`. Yii2 uses its own migration tool.
- 2026-12-11 Library versions resolved by Composer's advisory check: predis 3.x and firebase/php-jwt 7.x (older majors are blocked by security advisories).
- 2026-12-11 Yii2 billing is installed without bower assets (`replace` in composer.json): it renders plain HTML tables and JSON, no jQuery widgets, so asset-packagist is not needed. GridView was not used for the same reason.
- 2026-12-11 php-fpm behind nginx for both apps; nginx (official image, env template) needs no copy of the code because it always targets the front controller. In Kubernetes nginx and fpm share a pod.
- 2026-12-11 Request counters for `/metrics` live in Redis: PHP-FPM workers share no memory, and a Prometheus client library would need APCu or Redis anyway.
- 2026-12-11 "Sentry-style" error tracking without a Sentry account: unhandled exceptions become events (id, exception, top frames, request, tags) in the JSON log and a Redis list behind the admin-only `GET /errors`. No paid third-party API (CLAUDE.md section 9).
- 2026-12-11 The MCP server implements the Streamable HTTP transport (protocol 2025-06-18) with JSON responses only (no SSE) in plain PHP: two tools need no SDK. `search_bookings` calls the marketplace API with a Keycloak client-credentials token; `revenue_today` queries ClickHouse.
- 2026-12-11 Keycloak runs `start-dev` with realm import; secrets in the realm file are `${ENV}` placeholders filled from `.env` (local) or Key Vault (cloud). `sslRequired: none` because the cloud showcase uses plain HTTP on load balancer IPs. In the chart Keycloak's hostname is dynamic; the API only checks that the issuer ends in `/realms/marketplace` and the RS256 signature against the realm JWKS.
- 2026-12-11 Billing pages (invoice list) are not behind Keycloak: SPECS asks Keycloak to protect the API; partner onboarding screens are out of scope.
- 2026-12-11 Both apps share one MySQL server with two databases (`marketplace`, `billing`) and one app user; they share messages, never tables.
- 2026-12-11 ClickHouse table uses ReplacingMergeTree on (day, payment_id), so a replayed webhook cannot double-count revenue.
- 2026-12-11 Grafana is published on host port 3001 locally: port 3000 is already used on this PC.
- 2026-12-11 Screenshots are rendered with headless Google Chrome through `playwright-core` (installed under gitignored `.local/pw`), as in earlier projects: reproducible, no browser download.
- 2026-12-11 RabbitMQ health checks use the Prometheus plugin endpoint (`:15692/metrics`), not `rabbitmq-diagnostics`: the CLI runs as root and, if it runs before the broker starts, creates a root-owned `.erlang.cookie` the broker cannot read (seen once in Compose, every time on kind).
- 2026-12-11 kind loads only this project's four images; the node pulls the pinned upstream images itself. `kind load` cannot import pulled multi-platform images from Docker 29's containerd image store.
- 2026-12-11 Terraform passwords use `min_upper`/`min_lower`/`min_numeric`: Azure MySQL refused a generated password without digits (three character classes required).
- 2026-12-11 MySQL Flexible Server 8.0.21 Burstable B1ms (accepted first time in southeastasia); locally MySQL 8.4. Azure Cache for Redis Basic C0 was still creatable (took 25 min). AKS node `Standard_FX2ms_v2`, as in earlier projects for this subscription.
- 2026-12-11 `scripts/lib.sh` fills from `.env` only the variables the caller has not set, so the cloud run's credentials (read from the Kubernetes Secret) are not overwritten by local dev values.
- 2026-12-11 Cloud capture waits until the consumer pod is deleted before creating the backlog: a terminating pod keeps consuming during its grace period.
