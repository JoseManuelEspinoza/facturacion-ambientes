# ============================================================
# 4 servidores IDENTICOS (dev, qa, staging, prod) para el sistema de facturacion.
# Lo unico que cambia entre ellos es el nombre del ambiente.
#   terraform apply    -> crea todo (unos 3 minutos + 5 de preparacion interna)
#   terraform destroy  -> borra todo (se deja de pagar)
# ============================================================

# --- Datos que Terraform consulta (no crea nada) ---

# La AMI de Amazon Linux 2023 mas reciente. Se consulta UNA vez y se usa en los 4:
# asi la paridad la garantiza el codigo, no la memoria de alguien.
data "aws_ami" "al2023" {
  most_recent = true
  owners      = ["amazon"]
  filter {
    name   = "name"
    values = ["al2023-ami-2023.*-x86_64"]
  }
  filter {
    name   = "architecture"
    values = ["x86_64"]
  }
}

# La red que AWS trae por defecto en cada cuenta
data "aws_vpc" "por_defecto" {
  default = true
}

data "aws_subnet" "elegida" {
  vpc_id            = data.aws_vpc.por_defecto.id
  availability_zone = "${var.region}${var.zona}"
  default_for_az    = true
}

locals {
  ambientes = toset(var.ambientes)
}

# --- Llaves generadas por Terraform ---

# Llave de DESPLIEGUE, una por ambiente. La publica va al servidor;
# la privada sale en un output "sensitive" para cargarla en GitHub.
resource "tls_private_key" "deploy" {
  for_each  = local.ambientes
  algorithm = "ED25519"
}

# Llave de IDENTIDAD del servidor (host key). Como Terraform la conoce,
# puede entregar el known_hosts exacto: GitHub sabra que habla con el servidor real.
resource "tls_private_key" "host" {
  for_each  = local.ambientes
  algorithm = "ED25519"
}

# --- Firewall: solo 22 (SSH) y 80 (web) ---
resource "aws_security_group" "app" {
  for_each    = local.ambientes
  name        = "facturacion-${each.key}-sg"
  description = "Facturacion ${each.key}: SSH y web"
  vpc_id      = data.aws_vpc.por_defecto.id

  ingress {
    description = "SSH (los runners de GitHub cambian de IP; solo se entra con llave)"
    from_port   = 22
    to_port     = 22
    protocol    = "tcp"
    cidr_blocks = ["0.0.0.0/0"]
  }
  ingress {
    description = "Web"
    from_port   = 80
    to_port     = 80
    protocol    = "tcp"
    cidr_blocks = ["0.0.0.0/0"]
  }
  egress {
    description = "Salida libre (descargar imagenes y paquetes)"
    from_port   = 0
    to_port     = 0
    protocol    = "-1"
    cidr_blocks = ["0.0.0.0/0"]
  }

  tags = { Name = "facturacion-${each.key}-sg", Ambiente = each.key }
}

# --- Los 4 servidores ---
resource "aws_instance" "app" {
  for_each               = local.ambientes
  ami                    = data.aws_ami.al2023.id
  instance_type          = var.tipo_instancia
  subnet_id              = data.aws_subnet.elegida.id
  vpc_security_group_ids = [aws_security_group.app[each.key].id]
  key_name               = var.llave_personal
  iam_instance_profile   = aws_iam_instance_profile.servidor[each.key].name # Fase 5: acceso a SUS secretos en SSM

  root_block_device {
    volume_size = var.disco_gb
    volume_type = "gp3"
    encrypted   = true
  }

  metadata_options {
    http_tokens = "required" # IMDSv2 (buena practica de seguridad)
  }

  # Script que corre UNA vez al primer arranque: instala Docker, Compose, etc.
  user_data = templatefile("${path.module}/preparar-servidor.sh.tftpl", {
    ambiente        = each.key
    region          = var.region
    compose_version = var.compose_version
    deploy_pub      = trimspace(tls_private_key.deploy[each.key].public_key_openssh)
    host_key_priv   = trimspace(tls_private_key.host[each.key].private_key_openssh)
    host_key_pub    = trimspace(tls_private_key.host[each.key].public_key_openssh)
  })
  user_data_replace_on_change = true

  # Si Amazon publica una AMI nueva, NO recrear los servidores en el siguiente apply
  lifecycle {
    ignore_changes = [ami]
  }

  tags = { Name = "facturacion-${each.key}", Ambiente = each.key }
}

# --- IP fija por servidor ---
resource "aws_eip" "app" {
  for_each = local.ambientes
  domain   = "vpc"
  instance = aws_instance.app[each.key].id
  tags     = { Name = "ip-facturacion-${each.key}", Ambiente = each.key }
}

# --- Alerta de presupuesto (opcional) ---
resource "aws_budgets_budget" "curso" {
  count        = var.correo_alertas == "" ? 0 : 1
  name         = "facturacion-curso"
  budget_type  = "COST"
  limit_amount = tostring(var.presupuesto_usd)
  limit_unit   = "USD"
  time_unit    = "MONTHLY"

  notification {
    comparison_operator        = "GREATER_THAN"
    threshold                  = 50
    threshold_type             = "PERCENTAGE"
    notification_type          = "ACTUAL"
    subscriber_email_addresses = [var.correo_alertas]
  }
  notification {
    comparison_operator        = "GREATER_THAN"
    threshold                  = 100
    threshold_type             = "PERCENTAGE"
    notification_type          = "FORECASTED"
    subscriber_email_addresses = [var.correo_alertas]
  }
}
