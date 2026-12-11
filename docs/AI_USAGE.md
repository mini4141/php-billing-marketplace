# AI usage

- Claude Code wrote the code, scripts, chart, Terraform and documents of this repository, working from `CLAUDE.md` and `SPECS.md`.
- Every feature was checked by running it, not by reading it: `scripts/test-all.sh` (PHPUnit unit and integration tests against real MySQL, Redis, RabbitMQ and ClickHouse containers, the end-to-end flow, the MCP smoke test, OpenAPI and Helm lint), the same suite in GitHub Actions, a kind run of the Helm chart and a run on AKS.
- The proof in `proof/` is produced by scripts (`scripts/capture-proof.sh`), so every screenshot and log can be reproduced.
- Library choices that the tooling forced (for example security advisories blocking older predis and php-jwt releases) are recorded in `docs/DECISIONS.md`.
