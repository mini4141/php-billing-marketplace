variable "subscription_id" {
  type        = string
  description = "Azure subscription id (passed by scripts/deploy.sh)"
}

variable "location" {
  type    = string
  default = "southeastasia"
}

variable "aks_vm_size" {
  type    = string
  default = "Standard_FX2ms_v2" # the smallest size this subscription may use for AKS in southeastasia (see docs/DECISIONS.md)
}

variable "mysql_sku_name" {
  type    = string
  default = "B_Standard_B1ms"
}
