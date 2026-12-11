output "resource_group" { value = azurerm_resource_group.rg.name }
output "acr_name" { value = azurerm_container_registry.acr.name }
output "acr_login_server" { value = azurerm_container_registry.acr.login_server }
output "acr_admin_username" { value = azurerm_container_registry.acr.admin_username }
output "acr_admin_password" {
  value     = azurerm_container_registry.acr.admin_password
  sensitive = true
}
output "aks_name" { value = azurerm_kubernetes_cluster.aks.name }
output "key_vault" { value = azurerm_key_vault.kv.name }
output "mysql_host" { value = azurerm_mysql_flexible_server.mysql.fqdn }
output "redis_host" { value = azurerm_redis_cache.redis.hostname }
output "secret_keys" { value = local.secret_names }
