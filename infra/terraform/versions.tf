terraform {
  required_version = ">= 1.5"
  required_providers {
    aws = {
      source  = "hashicorp/aws"
      version = ">= 5.0, < 7.0"
    }
    tls = {
      source  = "hashicorp/tls"
      version = "~> 4.0"
    }
    random = {
      source  = "hashicorp/random"
      version = "~> 3.6"
    }
  }
}

provider "aws" {
  region = var.region
  # Todas las piezas llevan estas etiquetas: se ven en la consola y en la factura
  default_tags {
    tags = {
      Proyecto      = "facturacion-unas"
      Curso         = "mantenimiento-de-software"
      GestionadoPor = "terraform"
    }
  }
}
