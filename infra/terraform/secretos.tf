# ============================================================
# Fase 5 (Grupo 3): SECRETOS FUERA DEL SERVIDOR Y AUDITORIA
#
#  - Cada ambiente guarda sus claves en SSM Parameter Store como SecureString
#    (cifradas con KMS):  /facturacion/<ambiente>/DB_PASSWORD y DB_ROOT_PASSWORD
#  - Cada servidor tiene un ROL IAM que solo puede leer y cambiar SU ruta:
#    el servidor de dev no puede leer las claves de prod.
#  - CloudTrail registra quien leyo o cambio cada secreto (auditoria).
#  - El .env del servidor ya no guarda contrasenas: desplegar.sh las pide a SSM.
# ============================================================

data "aws_caller_identity" "yo" {}

# --- Claves iniciales (luego se rotan con scripts/rotar-secreto.sh) ---
resource "random_password" "db_app" {
  for_each = local.ambientes
  length   = 32
  special  = false
}

resource "random_password" "db_root" {
  for_each = local.ambientes
  length   = 32
  special  = false
}

resource "aws_ssm_parameter" "db_password" {
  for_each    = local.ambientes
  name        = "/facturacion/${each.key}/DB_PASSWORD"
  description = "Clave del usuario de la app en MariaDB (${each.key})"
  type        = "SecureString"
  value       = random_password.db_app[each.key].result
  tags        = { Ambiente = each.key }
  # La rotacion cambia el valor fuera de Terraform: no revertirla en el siguiente apply
  lifecycle { ignore_changes = [value] }
}

resource "aws_ssm_parameter" "db_root_password" {
  for_each    = local.ambientes
  name        = "/facturacion/${each.key}/DB_ROOT_PASSWORD"
  description = "Clave root de MariaDB (${each.key})"
  type        = "SecureString"
  value       = random_password.db_root[each.key].result
  tags        = { Ambiente = each.key }
  lifecycle { ignore_changes = [value] }
}

# --- Rol IAM por servidor: minimo privilegio sobre SU ruta ---
data "aws_iam_policy_document" "asumir_ec2" {
  statement {
    actions = ["sts:AssumeRole"]
    principals {
      type        = "Service"
      identifiers = ["ec2.amazonaws.com"]
    }
  }
}

resource "aws_iam_role" "servidor" {
  for_each           = local.ambientes
  name               = "facturacion-${each.key}-servidor"
  assume_role_policy = data.aws_iam_policy_document.asumir_ec2.json
  tags               = { Ambiente = each.key }
}

data "aws_iam_policy_document" "secretos" {
  for_each = local.ambientes
  statement {
    sid       = "LeerYRotarSoloSusSecretos"
    actions   = ["ssm:GetParameter", "ssm:GetParameters", "ssm:GetParametersByPath", "ssm:PutParameter"]
    resources = ["arn:aws:ssm:${var.region}:${data.aws_caller_identity.yo.account_id}:parameter/facturacion/${each.key}/*"]
  }
}

resource "aws_iam_role_policy" "secretos" {
  for_each = local.ambientes
  name     = "secretos-${each.key}"
  role     = aws_iam_role.servidor[each.key].id
  policy   = data.aws_iam_policy_document.secretos[each.key].json
}

resource "aws_iam_instance_profile" "servidor" {
  for_each = local.ambientes
  name     = "facturacion-${each.key}-servidor"
  role     = aws_iam_role.servidor[each.key].name
}

# --- Auditoria: CloudTrail guarda en S3 cada llamada a la API (incluye GetParameter/PutParameter) ---
resource "aws_s3_bucket" "auditoria" {
  count         = var.crear_cloudtrail ? 1 : 0
  bucket        = "facturacion-auditoria-${data.aws_caller_identity.yo.account_id}"
  force_destroy = true # el curso hace "terraform destroy" al final
}

resource "aws_s3_bucket_public_access_block" "auditoria" {
  count                   = var.crear_cloudtrail ? 1 : 0
  bucket                  = aws_s3_bucket.auditoria[0].id
  block_public_acls       = true
  block_public_policy     = true
  ignore_public_acls      = true
  restrict_public_buckets = true
}

data "aws_iam_policy_document" "auditoria" {
  count = var.crear_cloudtrail ? 1 : 0
  statement {
    sid       = "CloudTrailRevisaPermisos"
    actions   = ["s3:GetBucketAcl"]
    resources = [aws_s3_bucket.auditoria[0].arn]
    principals {
      type        = "Service"
      identifiers = ["cloudtrail.amazonaws.com"]
    }
  }
  statement {
    sid       = "CloudTrailEscribe"
    actions   = ["s3:PutObject"]
    resources = ["${aws_s3_bucket.auditoria[0].arn}/AWSLogs/${data.aws_caller_identity.yo.account_id}/*"]
    principals {
      type        = "Service"
      identifiers = ["cloudtrail.amazonaws.com"]
    }
    condition {
      test     = "StringEquals"
      variable = "s3:x-amz-acl"
      values   = ["bucket-owner-full-control"]
    }
  }
}

resource "aws_s3_bucket_policy" "auditoria" {
  count  = var.crear_cloudtrail ? 1 : 0
  bucket = aws_s3_bucket.auditoria[0].id
  policy = data.aws_iam_policy_document.auditoria[0].json
}

resource "aws_cloudtrail" "auditoria" {
  count                         = var.crear_cloudtrail ? 1 : 0
  name                          = "facturacion-auditoria"
  s3_bucket_name                = aws_s3_bucket.auditoria[0].id
  include_global_service_events = true
  is_multi_region_trail         = false
  enable_log_file_validation    = true # detecta si alguien altera los registros
  depends_on                    = [aws_s3_bucket_policy.auditoria]
}
