variable "region" {
  description = "Region de AWS donde se crean los 4 servidores"
  type        = string
  default     = "us-east-1"
}

variable "zona" {
  description = "Letra de la zona de disponibilidad (todos los servidores en la misma)"
  type        = string
  default     = "a"
}

variable "ambientes" {
  description = "Un servidor por cada ambiente"
  type        = list(string)
  default     = ["dev", "qa", "staging", "prod"]
}

variable "tipo_instancia" {
  description = "Mismo tipo para todos (paridad)"
  type        = string
  default     = "t3.micro"
}

variable "disco_gb" {
  type    = number
  default = 20
}

variable "compose_version" {
  description = "Version de Docker Compose, igual en todos los servidores"
  type        = string
  default     = "2.29.7"
}

variable "llave_personal" {
  description = "Nombre de un key pair que YA exista en AWS para entrar tu por SSH (opcional; sin el, usa EC2 Instance Connect)"
  type        = string
  default     = null
}

variable "correo_alertas" {
  description = "Correo para la alerta de presupuesto (vacio = no crear la alerta)"
  type        = string
  default     = ""
}

variable "presupuesto_usd" {
  description = "Monto mensual que dispara la alerta"
  type        = number
  default     = 10
}

variable "crear_cloudtrail" {
  description = "Crear el trail de CloudTrail + bucket S3 de auditoria (Fase 5). El historial de 90 dias de la consola existe igual."
  type        = bool
  default     = true
}
