# ============================================================
# Carga en GitHub los environments, secretos y variables de los 4 ambientes
# a partir de los outputs de Terraform. Ejecutar en PowerShell, dentro de
# infra/terraform, DESPUES de "terraform apply":
#
#   .\cargar-secretos-github.ps1 -Repo EliLuxurious/facturaci-n
#
# Requisitos: GitHub CLI instalado (gh auth login) y rol Admin en el repo.
# Las llaves pasan directo de Terraform a GitHub: no se copian a mano ni por chat.
# ============================================================
param([Parameter(Mandatory = $true)][string]$Repo)
$ErrorActionPreference = 'Stop'

function Leer-Output($nombre) {
  ((terraform output -json $nombre) -join "`n") | ConvertFrom-Json
}

$ips    = Leer-Output 'ips'
$llaves = Leer-Output 'deploy_keys'
$known  = Leer-Output 'known_hosts'
$ramas  = @{ dev = 'develop'; qa = 'main'; staging = 'main'; prod = 'main' }

foreach ($amb in 'dev', 'qa', 'staging', 'prod') {
  Write-Host "== $amb ==" -ForegroundColor Cyan

  # Crear el environment y limitarlo a su rama
  gh api -X PUT "repos/$Repo/environments/$amb" `
    -F "deployment_branch_policy[protected_branches]=false" `
    -F "deployment_branch_policy[custom_branch_policies]=true" | Out-Null
  gh api -X POST "repos/$Repo/environments/$amb/deployment-branch-policies" `
    -f "name=$($ramas[$amb])" 2>$null | Out-Null

  # Secretos (GitHub los cifra; nadie puede volver a leerlos)
  gh secret set SSH_HOST        --repo $Repo --env $amb --body $ips.$amb
  gh secret set SSH_USER        --repo $Repo --env $amb --body 'ec2-user'
  gh secret set SSH_KEY         --repo $Repo --env $amb --body $llaves.$amb
  gh secret set SSH_KNOWN_HOSTS --repo $Repo --env $amb --body $known.$amb

  # Variables (visibles)
  gh variable set APP_DIR --repo $Repo --env $amb --body '/opt/facturacion'
  gh variable set APP_URL --repo $Repo --env $amb --body "http://$($ips.$amb)"
}

Write-Host ""
Write-Host "Listo. Falta a mano: Settings > Environments > prod > Required reviewers" -ForegroundColor Yellow
Write-Host "(un companero como revisor) y marcar 'Prevent self-review'." -ForegroundColor Yellow
