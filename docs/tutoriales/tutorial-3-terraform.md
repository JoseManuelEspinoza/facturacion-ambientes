# Tutorial 3: Infraestructura como código con Terraform

*Crear, cambiar y destruir los 4 ambientes en AWS con un solo comando*

Grupo 1 · Mantenimiento de Software (Unidad IV) · UNAS · diciembre 2026

## Contenido

1. ¿Qué vamos a aprender?
2. Conceptos fundamentales
3. Requisitos
4. Instalación paso a paso en Windows
5. Sintaxis básica de HCL
6. El ciclo de trabajo: init, plan, apply, destroy
7. Tu primer ejemplo: un firewall de práctica
8. Variables, locals y outputs
9. Data sources: consultar sin crear
10. `for_each`: un bloque, varias copias
11. `user_data` y `templatefile`: preparar el servidor al arrancar
12. El estado (`terraform.tfstate`)
13. Cómo leer un `plan`
14. Errores comunes
15. Nuestro ejemplo: los 4 ambientes del sistema de facturación

## ¿Qué vamos a aprender?

Al terminar este tutorial podrás:

1. Explicar qué es la **infraestructura como código (IaC)** y por qué ayuda a mantener la **paridad** entre ambientes.
2. Instalar Terraform, la AWS CLI y la GitHub CLI en Windows, y conectarlas a tu cuenta.
3. Leer y escribir archivos `.tf`: *providers*, *resources*, *data sources*, variables y *outputs*.
4. Usar el ciclo `init → plan → apply → destroy` sin miedo, sabiendo qué va a pasar antes de que pase.
5. Levantar los 4 servidores del grupo (dev, qa, staging y prod), conectarlos con GitHub Actions y destruirlos al terminar.

Al final se explica **nuestro ejemplo**: la carpeta `infra/terraform` del sistema de facturación.

## Conceptos fundamentales

**Infraestructura como código (IaC):** en vez de crear servidores con clics en la consola, se **describen** en archivos de texto. Esos archivos se guardan en Git, se revisan en un *pull request* y se pueden aplicar las veces que haga falta, con el mismo resultado.

**Terraform** es la herramienta de IaC más usada. Lee los archivos `.tf`, compara lo que describen con lo que existe en la nube y hace solo los cambios necesarios. Es **declarativo**: no le dices "crea un servidor", le dices "quiero que exista este servidor". Si ya existe, no hace nada.

| Concepto | Qué es | Ejemplo en nuestro proyecto |
|---|---|---|
| *Provider* | Plugin que sabe hablar con un servicio (AWS, GitHub, Azure...) | `hashicorp/aws`, `hashicorp/tls` |
| *Resource* | Algo que Terraform **crea y administra** | `aws_instance.app`, `aws_eip.app` |
| *Data source* | Algo que Terraform solo **consulta**, sin crearlo | `data.aws_ami.al2023` (la AMI más reciente) |
| *Variable* | Un valor que se puede cambiar sin tocar el código | `var.region`, `var.tipo_instancia` |
| *Local* | Un valor calculado para reutilizar dentro del código | `local.ambientes` |
| *Output* | Un valor que Terraform muestra al terminar | `ips`, `urls`, `deploy_keys` |
| *State* | El archivo donde Terraform anota lo que creó | `terraform.tfstate` |
| *Plan* | La lista de cambios que **haría**, sin hacerlos | `Plan: 21 to add` |
| *Apply* | Ejecutar el plan | Crea los 4 servidores |
| *Destroy* | Borrar todo lo que está en el estado | Deja la cuenta como estaba |

### Terraform frente a la consola de AWS

| | Consola (clics) | Terraform |
|---|---|---|
| Paridad entre ambientes | Depende de que cada persona haga los mismos clics | Garantizada: los 4 salen del mismo bloque de código |
| Repetir el montaje | Otra vez todos los clics | `terraform apply` |
| Saber qué existe y quién lo cambió | Revisar a mano | El código está en Git; el estado sabe qué existe |
| Borrar todo al final | Fácil olvidar una IP o un disco (y seguir pagando) | `terraform destroy` borra exactamente lo que creó |

## Requisitos

| Herramienta | Para qué | Versión usada |
|---|---|---|
| Cuenta AWS | Donde se crean los servidores | Plan gratuito con créditos |
| Terraform | Leer los `.tf` y crear la infraestructura | 1.5 o superior |
| AWS CLI | Guardar las credenciales que usa Terraform | v2 |
| GitHub CLI (`gh`) | Cargar los secretos en GitHub desde la terminal | 2.x |
| PowerShell | La terminal de Windows | La que trae Windows |

## Instalación paso a paso en Windows

### 1. Instalar las herramientas

Abre **PowerShell** (no hace falta como administrador) y ejecuta:

```powershell
winget install --id Hashicorp.Terraform -e
winget install --id Amazon.AWSCLI -e
winget install --id GitHub.cli -e
```

Cierra PowerShell y ábrelo de nuevo, para que reconozca los programas nuevos. Comprueba:

```powershell
terraform -version
aws --version
gh --version
```

> Si `terraform` no se reconoce, cierra **todas** las ventanas de PowerShell y de VS Code y vuelve a abrir. Si sigue igual, reinicia la PC.

### 2. Crear un usuario de AWS solo para Terraform

Terraform necesita permiso para crear recursos en tu cuenta. No uses el usuario principal (*root*).

1. Consola AWS → busca **IAM** → **Users** → **Create user**.
2. Nombre: `terraform-curso`. No marques acceso a la consola. **Next**.
3. **Attach policies directly** → marca `AdministratorAccess` → **Next** → **Create user**.
4. Entra al usuario → pestaña **Security credentials** → **Create access key** → *Command Line Interface (CLI)* → marca la confirmación → **Create access key**.
5. Copia el *Access key ID* y el *Secret access key*. El secreto **solo se muestra una vez**.

> Estas dos claves equivalen a la contraseña de tu cuenta. No las pegues en chats, en el repositorio, en capturas ni en la monografía. Al terminar el proyecto se borran.

### 3. Guardar las credenciales

```powershell
aws configure
```

| Pregunta | Qué responder |
|---|---|
| AWS Access Key ID | La clave del paso anterior |
| AWS Secret Access Key | El secreto del paso anterior |
| Default region name | `us-east-1` |
| Default output format | `json` |

Comprueba que funciona:

```powershell
aws sts get-caller-identity
```

Debe mostrar tu número de cuenta y `arn:aws:iam::...:user/terraform-curso`. Terraform encuentra estas credenciales solo (las guarda la CLI en `C:\Users\<tu usuario>\.aws\`).

### 4. Iniciar sesión en GitHub CLI

```powershell
gh auth login
```

Elige *GitHub.com* → *HTTPS* → *Login with a web browser*, copia el código y pégalo en la página que se abre. Comprueba con `gh auth status`.

### 5. (Opcional) Extensión de VS Code

Instala la extensión **HashiCorp Terraform**: colorea los `.tf`, autocompleta y marca errores mientras escribes.

## Sintaxis básica de HCL

Los archivos `.tf` están escritos en **HCL** (*HashiCorp Configuration Language*). Todo son **bloques**:

```hcl
# Un comentario empieza con # (o con //)
tipo_de_bloque "etiqueta_1" "etiqueta_2" {
  argumento = "valor"          # texto entre comillas dobles
  numero    = 20               # número sin comillas
  activo    = true             # booleano
  lista     = ["dev", "qa"]    # lista
  mapa      = { Name = "web" } # mapa (clave = valor)

  bloque_anidado {
    otro = "valor"
  }
}
```

Un *resource* siempre tiene dos etiquetas: **el tipo** (lo define el *provider*) y **un nombre local** (lo eliges tú):

```hcl
resource "aws_security_group" "practica" {
  name = "sg-practica"
}
```

Para usar un valor de otro bloque se escribe `tipo.nombre.atributo`:

```hcl
vpc_security_group_ids = [aws_security_group.practica.id]
```

| Regla | Detalle |
|---|---|
| Texto | Siempre comillas **dobles** `"..."`; las simples no existen en HCL |
| Interpolación | `"sg-${var.ambiente}"` mete un valor dentro de un texto |
| Referencias | `var.x` (variable), `local.x` (local), `data.tipo.nombre.x` (data source), `tipo.nombre.x` (resource) |
| Orden de los archivos | No importa: Terraform lee todos los `.tf` de la carpeta juntos y calcula el orden |
| Formato | `terraform fmt` alinea los `=` y corrige la sangría por ti |

## El ciclo de trabajo: init, plan, apply, destroy

| Comando | Qué hace | ¿Cambia algo en AWS? |
|---|---|---|
| `terraform init` | Descarga los *providers* a la carpeta `.terraform/`. Se corre una vez por carpeta (o al agregar un provider) | No |
| `terraform fmt` | Ordena el formato de los `.tf` | No |
| `terraform validate` | Revisa que la sintaxis y las referencias sean correctas | No |
| `terraform plan` | Muestra qué crearía, cambiaría o borraría | No |
| `terraform apply` | Muestra el plan, pide `yes` y lo ejecuta | **Sí** |
| `terraform output` | Muestra los *outputs* guardados en el estado | No |
| `terraform destroy` | Muestra qué borraría, pide `yes` y lo borra | **Sí** |

La costumbre sana es: **nunca un `apply` sin haber leído el `plan`**.

## Tu primer ejemplo: un firewall de práctica

Un Security Group no cuesta nada, así que sirve para practicar el ciclo completo sin gastar.

Crea una carpeta vacía, por ejemplo `C:\practica-terraform`, y dentro un archivo `main.tf`:

```hcl
terraform {
  required_providers {
    aws = {
      source  = "hashicorp/aws"
      version = ">= 5.0, < 7.0"
    }
  }
}

provider "aws" {
  region = "us-east-1"
}

resource "aws_security_group" "practica" {
  name        = "sg-practica-terraform"
  description = "Mi primer recurso con Terraform"
}

output "id_del_firewall" {
  value = aws_security_group.practica.id
}
```

Ahora, en PowerShell:

```powershell
cd C:\practica-terraform
terraform init
terraform plan
```

El plan muestra `+ resource "aws_security_group" "practica"` y al final `Plan: 1 to add, 0 to change, 0 to destroy`. Aplícalo:

```powershell
terraform apply
```

Escribe `yes`. Abre la consola → EC2 → Security Groups: ahí está `sg-practica-terraform`.

**Experimento 1: cambiar algo.** Agrega una regla dentro del bloque `resource`:

```hcl
  ingress {
    from_port   = 80
    to_port     = 80
    protocol    = "tcp"
    cidr_blocks = ["0.0.0.0/0"]
  }
```

Corre `terraform plan`. Ahora dice `~ update in-place` y `1 to change`: Terraform modifica el firewall que ya existe, no crea otro.

**Experimento 2: un cambio que obliga a recrear.** Cambia la descripción y corre `terraform plan`. Aparece `-/+ destroy and then create replacement` y el motivo `# forces replacement`: AWS no permite editar la descripción, así que Terraform tiene que borrar y crear. Es justo lo que el `plan` sirve para descubrir **antes**.

**Experimento 3: destruir.**

```powershell
terraform destroy
```

Escribe `yes`. El firewall desaparece de la consola. Puedes borrar la carpeta de práctica.

## Variables, locals y outputs

### Variables: lo que se puede cambiar

```hcl
variable "tipo_instancia" {
  description = "Mismo tipo para todos (paridad)"
  type        = string
  default     = "t3.micro"
}
```

Se usa como `var.tipo_instancia`. Hay tres formas de darle otro valor, de menor a mayor prioridad:

| Forma | Ejemplo |
|---|---|
| El `default` del bloque | `"t3.micro"` |
| Un archivo `terraform.tfvars` (se lee solo) | `tipo_instancia = "t3.small"` |
| En el comando | `terraform apply -var="tipo_instancia=t3.small"` |

> `terraform.tfvars` suele tener datos personales (tu correo, a veces claves). Por eso va en `.gitignore`, y en el repo se sube solo un `terraform.tfvars.example`.

### Locals: valores calculados

```hcl
locals {
  ambientes = toset(var.ambientes) # convierte la lista en un conjunto (sin repetidos)
}
```

Se usa como `local.ambientes`.

### Outputs: lo que Terraform te devuelve

```hcl
output "ips" {
  value = { for k, ip in aws_eip.app : k => ip.public_ip }
}

output "deploy_keys" {
  value     = { for k in local.ambientes : k => tls_private_key.deploy[k].private_key_openssh }
  sensitive = true # no se imprime en pantalla
}
```

```powershell
terraform output ips                 # muestra el mapa de IPs
terraform output -json deploy_keys   # muestra un output sensible (solo cuando lo pides)
```

La expresión `{ for k, ip in ... : k => ... }` es un *for* que arma un mapa: por cada ambiente `k`, su IP.

## Data sources: consultar sin crear

Un `data` le pregunta algo a AWS. No crea nada y `destroy` no lo borra.

```hcl
data "aws_ami" "al2023" {
  most_recent = true
  owners      = ["amazon"]
  filter {
    name   = "name"
    values = ["al2023-ami-2023.*-x86_64"]
  }
}
```

Esto responde: "¿cuál es la AMI más reciente de Amazon Linux 2023 para x86?". Se usa como `data.aws_ami.al2023.id`. Como se consulta **una sola vez** y los 4 servidores usan ese mismo valor, la paridad de sistema operativo queda garantizada.

Otro ejemplo: la red que AWS trae por defecto.

```hcl
data "aws_vpc" "por_defecto" {
  default = true
}
```

## `for_each`: un bloque, varias copias

Sin `for_each` habría que escribir 4 bloques casi iguales. Con `for_each`, un solo bloque crea una copia por cada elemento:

```hcl
resource "aws_instance" "app" {
  for_each      = toset(["dev", "qa", "staging", "prod"])
  ami           = data.aws_ami.al2023.id
  instance_type = "t3.micro"
  tags          = { Name = "facturacion-${each.key}" }
}
```

| Expresión | Valor |
|---|---|
| `each.key` | El elemento actual: `"dev"`, `"qa"`, `"staging"` o `"prod"` |
| `aws_instance.app["qa"]` | La instancia de QA |
| `aws_instance.app["qa"].public_ip` | Su IP |

En el `plan` se ven como `aws_instance.app["dev"]`, `aws_instance.app["qa"]`, etc. Si quitas `"dev"` de la lista, el siguiente `plan` dirá que borra **solo** ese servidor.

## `user_data` y `templatefile`: preparar el servidor al arrancar

`user_data` es un script que la instancia ejecuta **una sola vez, como root**, en su primer arranque. Lo usamos para instalar Docker y dejar el servidor listo sin entrar a mano.

El script vive en un archivo aparte con "huecos" que Terraform rellena con `templatefile`:

```hcl
user_data = templatefile("${path.module}/preparar-servidor.sh.tftpl", {
  ambiente        = each.key
  compose_version = var.compose_version
})
```

Dentro del `.tftpl`, `${ambiente}` se reemplaza por `dev`, `qa`, etc.:

```bash
echo "AMBIENTE=${ambiente}" > /opt/facturacion/.env
```

> Ojo: en un `.tftpl`, **todo** `${...}` lo interpreta Terraform. Para variables de Bash se usa `$VARIABLE` sin llaves o `$(comando)`.

El script tarda unos 5 minutos después del `apply`. Su registro queda en el servidor, en `/var/log/preparar-servidor.log`.

## El estado (`terraform.tfstate`)

Después del `apply`, Terraform guarda en `terraform.tfstate` qué creó y con qué IDs. Así, en el siguiente `plan` sabe qué existe, y en el `destroy` sabe qué borrar.

| Regla | Por qué |
|---|---|
| **Nunca subirlo a Git** | Contiene datos sensibles. En nuestro caso, las llaves privadas de despliegue |
| No editarlo a mano | Se puede corromper y Terraform "olvida" recursos que siguen costando |
| No borrarlo antes del `destroy` | Sin él, Terraform no sabe qué borrar y habría que hacerlo a mano en la consola |
| Una sola persona aplica | En equipos grandes se guarda en un *backend remoto* (por ejemplo un bucket S3) con bloqueo. Para el curso basta el archivo local en la PC de quien aplica |

## Cómo leer un `plan`

| Símbolo | Significado |
|---|---|
| `+` | Se va a crear |
| `~` | Se va a modificar sin recrear (*update in-place*) |
| `-` | Se va a borrar |
| `-/+` | Se borra y se vuelve a crear (*replacement*): **ojo**, en un servidor significa perder lo que tenía dentro |
| `(known after apply)` | El valor lo decide AWS al crear (por ejemplo, la IP) |
| `# forces replacement` | Indica qué cambio obliga a recrear |

La última línea resume: `Plan: X to add, Y to change, Z to destroy`. Si esperabas solo agregar y ves algo en `destroy`, **no apliques**: revisa primero.

## Errores comunes

| Lo que ves | Causa probable | Solución |
|---|---|---|
| `terraform : The term 'terraform' is not recognized` | PowerShell se abrió antes de instalar | Cierra y abre PowerShell |
| `No valid credential sources found` | Falta `aws configure` | Configura y prueba `aws sts get-caller-identity` |
| `Error: Inconsistent dependency lock file` | Cambió la versión de un provider | `terraform init -upgrade` |
| `VcpuLimitExceeded` | Las cuentas nuevas pueden tener un límite bajo de vCPU | Service Quotas → EC2 → *Running On-Demand Standard instances* → pedir 16 |
| `Unsupported ... t3.micro ... availability zone` | Esa zona no ofrece ese tipo | `zona = "b"` en `terraform.tfvars` |
| `no matching EC2 Subnet found` | No hay VPC por defecto en esa zona | Prueba otra `zona`, o en VPC → *Create default VPC* |
| `Error acquiring the state lock` | Quedó un `apply` a medias | Espera o cierra el otro proceso. Como último recurso: `terraform force-unlock <ID>` |
| El `plan` quiere recrear todos los servidores | Cambiaste algo que fuerza *replacement* (AMI, `user_data`) | Lee el `# forces replacement` y deshaz ese cambio si no lo querías |
| Cambiaste algo a mano en la consola de AWS | El estado ya no coincide con la realidad | `terraform plan` muestra la diferencia; corrige siempre desde el código |

## Nuestro ejemplo: los 4 ambientes del sistema de facturación

### Qué se crea

Un `terraform apply` crea **21 recursos**, todos con la etiqueta `GestionadoPor = terraform`:

| Recurso | Cantidad | Nombre |
|---|---|---|
| `aws_instance` | 4 | `facturacion-dev`, `-qa`, `-staging`, `-prod` (Amazon Linux 2023, t3.micro, disco gp3 de 20 GB cifrado) |
| `aws_security_group` | 4 | `facturacion-<ambiente>-sg`: solo puertos 22 y 80 |
| `aws_eip` | 4 | IP fija por servidor |
| `tls_private_key` (deploy) | 4 | Llave con la que GitHub Actions entra a cada servidor |
| `tls_private_key` (host) | 4 | Identidad de cada servidor, para el `known_hosts` |
| `aws_budgets_budget` | 1 | Alerta de presupuesto de 10 USD a tu correo |

### Los archivos (`infra/terraform/`)

| Archivo | Contenido |
|---|---|
| `versions.tf` | Versiones de Terraform y de los providers `aws` y `tls`; etiquetas comunes |
| `variables.tf` | Región, zona, lista de ambientes, tipo de instancia, disco, versión de Compose, correo |
| `main.tf` | AMI, red, llaves, firewalls, instancias, IPs y alerta |
| `preparar-servidor.sh.tftpl` | El `user_data`: identidad SSH, llave de despliegue, Docker, Compose, swap y `/opt/facturacion/.env` con claves aleatorias |
| `outputs.tf` | `ami_id`, `ips`, `urls`, `known_hosts` y `deploy_keys` (sensible) |
| `cargar-secretos-github.ps1` | Crea los environments en GitHub y carga secretos y variables desde los outputs |
| `terraform.tfvars.example` | Plantilla de tus valores |
| `.gitignore` | Excluye el estado, `.terraform/` y `terraform.tfvars` |

### Dos ideas de diseño que vale la pena explicar en la monografía

**1. Las llaves no viajan por personas.** `tls_private_key` genera en tu PC una llave de despliegue por ambiente. La parte pública entra al servidor por el `user_data`. La privada sale en un output sensible, y el script de PowerShell la carga directo como secreto `SSH_KEY` en GitHub. Nadie la copia, la pega ni la envía por chat.

**2. GitHub sabe que habla con el servidor real.** Normalmente, la primera vez que te conectas por SSH, el servidor te muestra su "huella" y tú confías a ciegas. Aquí Terraform genera también la **identidad** del servidor (*host key*) y la instala al arrancar. Por eso conoce de antemano la línea exacta de `known_hosts`, y el pipeline usa `StrictHostKeyChecking yes`: si alguien se hiciera pasar por el servidor, la conexión se cortaría.

### Paso a paso completo

```powershell
# 0. Ir a la carpeta
cd C:\SOFTWARE\php\facturacion\facturaci-n\infra\terraform

# 1. Tus valores (cambia el correo)
copy terraform.tfvars.example terraform.tfvars
notepad terraform.tfvars

# 2. Preparar
terraform init
terraform fmt
terraform validate

# 3. Ver qué va a pasar: debe decir "Plan: 21 to add, 0 to change, 0 to destroy"
terraform plan

# 4. Crear (escribe yes). Tarda unos 3 minutos
terraform apply

# 5. Ver las IPs y las URLs
terraform output ips
terraform output urls
```

Espera unos 5 minutos a que cada servidor termine de prepararse. Para comprobarlo: consola AWS → EC2 → `facturacion-dev` → **Connect** → **EC2 Instance Connect** → **Connect**, y en la terminal:

```bash
ls /opt/facturacion/.listo && docker compose version
cat /opt/facturacion/.env | grep AMBIENTE
```

Debe responder `Docker Compose version v2.29.7` y `AMBIENTE=dev`.

Luego carga todo en GitHub (necesitas rol Admin en el repo):

```powershell
Set-ExecutionPolicy -Scope Process Bypass
.\cargar-secretos-github.ps1 -Repo EliLuxurious/facturaci-n
```

El script, por cada ambiente: crea el environment, lo limita a su rama (`dev` → `develop`; `qa`, `staging` y `prod` → `main`) y carga `SSH_HOST`, `SSH_USER`, `SSH_KEY`, `SSH_KNOWN_HOSTS`, `APP_DIR` y `APP_URL`.

Queda **una cosa a mano**: Settings → Environments → `prod` → **Required reviewers** (un compañero) y **Prevent self-review**. Con eso, el pipeline del tutorial anterior ya puede desplegar en los 4 servidores.

### Evidencias para la monografía

| Captura | Qué demuestra |
|---|---|
| Salida de `terraform plan` (21 to add) | La infraestructura está descrita como código y se revisa antes de crearla |
| `terraform output ami_id` y la consola EC2 con los 4 servidores | Paridad: misma AMI y mismo tipo en los 4 |
| La página Settings → Environments con los 4 ambientes | Separación de configuración y secretos por ambiente |
| Salida de `terraform destroy` (21 destroyed) | Ciclo de vida completo y control de costos |

### Destruir al terminar

```powershell
cd C:\SOFTWARE\php\facturacion\facturaci-n\infra\terraform
terraform destroy
```

Revisa que diga `21 to destroy` y escribe `yes`. Después:

1. Consola AWS → EC2: sin instancias ni Elastic IPs en `us-east-1`.
2. IAM → `terraform-curso` → Security credentials: **desactiva y borra la access key**.
3. Borra `terraform.tfstate` y `terraform.tfstate.backup` de tu PC (contienen llaves privadas).
4. Opcional: en GitHub, borra los 4 environments (sus IPs ya no existen).
5. Revisa *Billing* a los 2 o 3 días.

### Costo de nuestro ejemplo

| Concepto | Cálculo (2 días) | USD aprox. |
|---|---|---|
| 4 × t3.micro | 4 × 48 h × 0,0104 | 2,00 |
| 4 IP públicas | 4 × 48 h × 0,005 | 0,96 |
| 4 discos de 20 GB | 80 GB × 0,08 × 2/30 | 0,43 |
| **Total** | | **≈ 3,40** |

### Por qué este diseño

- **Paridad por construcción:** un solo bloque con `for_each` crea los 4 servidores. Que sean iguales no depende de la disciplina de nadie.
- **Mínima exposición:** solo los puertos 22 y 80, acceso solo con llave, IMDSv2 obligatorio y disco cifrado.
- **Reproducible y desechable:** `apply` y `destroy` permiten tener los ambientes solo el tiempo necesario, que es lo que pide un proyecto de curso con créditos limitados.
- **Limitación honesta:** los 4 ambientes comparten una cuenta AWS. En una empresa, Prod iría en una cuenta aparte. Terraform lo permite con un segundo bloque `provider "aws"` con `alias` y otras credenciales, sin cambiar el resto del diseño.
