output "ami_id" {
  description = "La AMI que usan los 4 servidores (evidencia de paridad)"
  value       = data.aws_ami.al2023.id
}

output "ips" {
  description = "IP fija de cada ambiente"
  value       = { for k, ip in aws_eip.app : k => ip.public_ip }
}

output "urls" {
  description = "Para abrir en el navegador y para la variable APP_URL"
  value       = { for k, ip in aws_eip.app : k => "http://${ip.public_ip}" }
}

output "known_hosts" {
  description = "Linea known_hosts de cada servidor (secreto SSH_KNOWN_HOSTS)"
  value = {
    for k in local.ambientes :
    k => "${aws_eip.app[k].public_ip} ${trimspace(tls_private_key.host[k].public_key_openssh)}"
  }
}

output "deploy_keys" {
  description = "Llave privada de despliegue por ambiente (secreto SSH_KEY). Ver con: terraform output -json deploy_keys"
  value       = { for k in local.ambientes : k => tls_private_key.deploy[k].private_key_openssh }
  sensitive   = true
}

output "secretos_ssm" {
  description = "Ruta de los secretos de cada ambiente en SSM Parameter Store"
  value       = { for k in local.ambientes : k => "/facturacion/${k}/" }
}

output "cloudtrail_bucket" {
  description = "Bucket S3 donde CloudTrail guarda la auditoria"
  value       = var.crear_cloudtrail ? aws_s3_bucket.auditoria[0].id : null
}
