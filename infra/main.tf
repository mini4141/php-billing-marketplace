data "azurerm_client_config" "current" {}

resource "random_string" "sfx" {
  length  = 5
  upper   = false
  special = false
}

# Every credential is generated here and kept in Key Vault; scripts/deploy.sh turns them into one Kubernetes Secret.
resource "random_password" "p" {
  for_each    = toset(["mysql", "rabbitmq", "clickhouse", "webhook", "app", "keycloak-admin", "mcp-client", "demo-partner", "demo-admin", "grafana"])
  length      = 24
  special     = false # used inside URLs (amqp://user:pass@...)
  min_upper   = 2     # Azure MySQL wants three character classes
  min_lower   = 2
  min_numeric = 2
}

locals {
  sfx  = random_string.sfx.result
  tags = { Project = "php-billing-marketplace", Ephemeral = "true", ManagedBy = "terraform", Owner = "alvieirvansyah" }
}

resource "azurerm_resource_group" "rg" {
  name     = "rg-php-billing-marketplace"
  location = var.location
  tags     = local.tags
}

# ---------- registry and cluster ----------
resource "azurerm_container_registry" "acr" {
  name                = "acrpbm${local.sfx}"
  resource_group_name = azurerm_resource_group.rg.name
  location            = var.location
  sku                 = "Basic"
  admin_enabled       = true
  tags                = local.tags
}

resource "azurerm_kubernetes_cluster" "aks" {
  name                = "aks-php-billing-marketplace"
  resource_group_name = azurerm_resource_group.rg.name
  location            = var.location
  dns_prefix          = "pbm${local.sfx}"
  sku_tier            = "Free"
  tags                = local.tags

  default_node_pool {
    name            = "default"
    node_count      = 1
    vm_size         = var.aks_vm_size
    os_disk_size_gb = 30
  }
  identity {
    type = "SystemAssigned"
  }
  network_profile {
    network_plugin    = "kubenet"
    load_balancer_sku = "standard"
  }
}

# The cluster's outbound IP is the only address allowed through the MySQL and Redis firewalls.
data "azurerm_public_ip" "aks_out" {
  name                = split("/", tolist(azurerm_kubernetes_cluster.aks.network_profile[0].load_balancer_profile[0].effective_outbound_ips)[0])[8]
  resource_group_name = azurerm_kubernetes_cluster.aks.node_resource_group
}

# ---------- Azure Database for MySQL Flexible Server: databases "marketplace" and "billing" ----------
resource "azurerm_mysql_flexible_server" "mysql" {
  name                         = "mysql-pbm-${local.sfx}"
  resource_group_name          = azurerm_resource_group.rg.name
  location                     = var.location
  version                      = "8.0.21"
  administrator_login          = "pbmadmin"
  administrator_password       = random_password.p["mysql"].result
  sku_name                     = var.mysql_sku_name
  backup_retention_days        = 1
  geo_redundant_backup_enabled = false
  tags                         = local.tags

  storage {
    size_gb           = 20
    auto_grow_enabled = false
  }
  lifecycle {
    ignore_changes = [zone]
  }
}

resource "azurerm_mysql_flexible_database" "db" {
  for_each            = toset(["marketplace", "billing"])
  name                = each.key
  resource_group_name = azurerm_resource_group.rg.name
  server_name         = azurerm_mysql_flexible_server.mysql.name
  charset             = "utf8mb4"
  collation           = "utf8mb4_unicode_ci"
}

resource "azurerm_mysql_flexible_server_firewall_rule" "aks" {
  name                = "aks-outbound"
  resource_group_name = azurerm_resource_group.rg.name
  server_name         = azurerm_mysql_flexible_server.mysql.name
  start_ip_address    = data.azurerm_public_ip.aks_out.ip_address
  end_ip_address      = data.azurerm_public_ip.aks_out.ip_address
}

# ---------- Azure Cache for Redis (Basic C0, TLS only) ----------
resource "azurerm_redis_cache" "redis" {
  name                 = "redis-pbm-${local.sfx}"
  resource_group_name  = azurerm_resource_group.rg.name
  location             = var.location
  capacity             = 0
  family               = "C"
  sku_name             = "Basic"
  non_ssl_port_enabled = false
  minimum_tls_version  = "1.2"
  tags                 = local.tags
}

resource "azurerm_redis_firewall_rule" "aks" {
  name                = "aks_outbound"
  resource_group_name = azurerm_resource_group.rg.name
  redis_cache_name    = azurerm_redis_cache.redis.name
  start_ip            = data.azurerm_public_ip.aks_out.ip_address
  end_ip              = data.azurerm_public_ip.aks_out.ip_address
}

# ---------- Key Vault ----------
resource "azurerm_key_vault" "kv" {
  name                       = "kv-pbm-${local.sfx}"
  resource_group_name        = azurerm_resource_group.rg.name
  location                   = var.location
  tenant_id                  = data.azurerm_client_config.current.tenant_id
  sku_name                   = "standard"
  soft_delete_retention_days = 7
  purge_protection_enabled   = false
  tags                       = local.tags

  access_policy {
    tenant_id          = data.azurerm_client_config.current.tenant_id
    object_id          = data.azurerm_client_config.current.object_id
    secret_permissions = ["Get", "List", "Set", "Delete", "Purge", "Recover"]
  }
}

locals {
  secret_names = ["DB_HOST", "DB_USER", "DB_PASSWORD", "DB_SSL", "REDIS_URL", "RABBITMQ_USER", "RABBITMQ_PASSWORD", "CLICKHOUSE_USER",
    "CLICKHOUSE_PASSWORD", "WEBHOOK_SECRET", "APP_SECRET", "KEYCLOAK_ADMIN_PASSWORD", "MCP_CLIENT_SECRET", "DEMO_PARTNER_PASSWORD",
  "DEMO_ADMIN_PASSWORD", "GRAFANA_ADMIN_PASSWORD"]
  # Kubernetes Secret key -> value. Key Vault names use dashes (KEY_NAME -> key-name).
  app_secrets = {
    DB_HOST                 = azurerm_mysql_flexible_server.mysql.fqdn
    DB_USER                 = "pbmadmin"
    DB_PASSWORD             = random_password.p["mysql"].result
    DB_SSL                  = "true"
    REDIS_URL               = "tls://${azurerm_redis_cache.redis.hostname}:${azurerm_redis_cache.redis.ssl_port}?password=${urlencode(azurerm_redis_cache.redis.primary_access_key)}"
    RABBITMQ_USER           = "pbm"
    RABBITMQ_PASSWORD       = random_password.p["rabbitmq"].result
    CLICKHOUSE_USER         = "report"
    CLICKHOUSE_PASSWORD     = random_password.p["clickhouse"].result
    WEBHOOK_SECRET          = "whsec_${random_password.p["webhook"].result}"
    APP_SECRET              = random_password.p["app"].result
    KEYCLOAK_ADMIN_PASSWORD = random_password.p["keycloak-admin"].result
    MCP_CLIENT_SECRET       = random_password.p["mcp-client"].result
    DEMO_PARTNER_PASSWORD   = random_password.p["demo-partner"].result
    DEMO_ADMIN_PASSWORD     = random_password.p["demo-admin"].result
    GRAFANA_ADMIN_PASSWORD  = random_password.p["grafana"].result
  }
}

resource "azurerm_key_vault_secret" "app" {
  for_each     = toset(local.secret_names)
  name         = lower(replace(each.key, "_", "-"))
  value        = local.app_secrets[each.key]
  key_vault_id = azurerm_key_vault.kv.id
  tags         = local.tags
}
