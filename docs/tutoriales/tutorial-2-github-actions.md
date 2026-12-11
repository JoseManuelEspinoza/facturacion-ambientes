# Tutorial 2: Integración y despliegue continuo con GitHub Actions

*Sintaxis, conceptos y pipeline de regresión paso a paso*

Grupo Tema 1 · Mantenimiento de Software · UNAS · noviembre 2026

## Contenido

1. ¿Qué vamos a aprender?
2. Conceptos fundamentales
3. Sintaxis básica de YAML
4. Tu primer workflow
5. Eventos: ¿cuándo se ejecuta?
6. Jobs y steps
7. Expresiones, condiciones y variables
8. Secretos
9. Artifacts: guardar el reporte
10. Ejecutar Playwright en GitHub Actions
11. Despliegue continuo por SSH
12. Medir el tiempo de feedback
13. Errores comunes
14. Nuestro ejemplo: pipeline del sistema de facturación

## ¿Qué vamos a aprender?

Al terminar este tutorial podrás:

1. Explicar qué es CI/CD y qué hace GitHub Actions.
2. Leer y escribir un *workflow* en YAML: eventos, *jobs*, *steps*, condiciones y secretos.
3. Ejecutar automáticamente las pruebas de Playwright en cada *pull request* y en cada *push*.
4. Desplegar al servidor (EC2) solo cuando las pruebas pasan.
5. Medir el **tiempo de feedback** del pipeline.

Al final se explica **nuestro ejemplo**: el pipeline de regresión y despliegue del sistema de facturación.

## Conceptos fundamentales

**Integración continua (CI):** cada cambio que se sube al repositorio se compila y se prueba automáticamente, para descubrir errores en minutos y no al final.

**Despliegue continuo (CD):** si las pruebas pasan, el cambio se publica automáticamente en el servidor.

**GitHub Actions** es el servicio de GitHub que ejecuta esos pasos en máquinas virtuales temporales cada vez que ocurre algo en el repositorio.

| Concepto | Qué es | Ejemplo |
|---|---|---|
| *Workflow* | Un archivo YAML en `.github/workflows/` que describe el pipeline | `regresion.yml` |
| *Event* (`on`) | Lo que dispara el workflow | `push`, `pull_request`, `schedule` |
| *Job* | Un grupo de pasos que corre en una máquina | `regresion-completa` |
| *Step* | Un paso dentro de un job: un comando o una *action* | `npm ci` |
| *Runner* | La máquina virtual que ejecuta el job | `ubuntu-latest` |
| *Action* | Un paso reutilizable publicado por alguien | `actions/checkout@v4` |
| *Secret* | Un dato sensible guardado cifrado en GitHub | La llave `.pem` del servidor |
| *Artifact* | Un archivo que el job guarda para descargarlo después | El reporte de Playwright |
| *Environment* | Un destino de despliegue con reglas propias | `produccion` |
| `needs` | Hace que un job espere a otro | El despliegue espera a las pruebas |

## Sintaxis básica de YAML

YAML describe datos con **sangría de espacios** (nunca tabulaciones).

```yaml
# Un comentario empieza con #
nombre: regresion            # clave: valor
numeros: [1, 2, 3]           # lista en una línea
ramas:                       # lista en varias líneas
  - main
  - develop
job:                         # un mapa dentro de otro (2 espacios de sangría)
  runs-on: ubuntu-latest
  timeout-minutes: 15
script: |                    # texto de varias líneas (se respetan los saltos)
  npm ci
  npx playwright test
```

| Regla | Detalle |
|---|---|
| Sangría | 2 espacios por nivel; un espacio de más o de menos cambia el significado |
| `clave: valor` | Siempre un espacio después de los dos puntos |
| `- ` | Elemento de una lista |
| Barra vertical al final (`script: ` + barra) | Bloque de texto multilínea (ideal para varios comandos) |
| Comillas | Necesarias si el valor empieza con `*`, `{`, `@` o tiene `: ` |

## Tu primer workflow

Crea el archivo `.github/workflows/hola.yml`:

```yaml
name: hola-mundo              # nombre que se ve en la pestaña Actions

on: [push]                    # se ejecuta en cada push

jobs:
  saludar:                    # identificador del job
    runs-on: ubuntu-latest    # máquina virtual Ubuntu
    steps:
      - uses: actions/checkout@v4          # descarga el código del repo
      - name: Decir hola
        run: echo "Hola desde GitHub Actions"
      - name: Ver archivos
        run: ls -la
```

Súbelo (`git add`, `git commit`, `git push`) y abre la pestaña **Actions** del repositorio: verás la ejecución con cada paso, su salida y su duración.

## Eventos: ¿cuándo se ejecuta?

```yaml
on:
  pull_request:                 # al abrir o actualizar un pull request
    branches: [main]
  push:                         # al subir commits (incluye el merge de un PR)
    branches: [main]
  schedule:
    - cron: '0 6 * * *'         # todos los días a las 06:00 UTC (01:00 en Perú)
  workflow_dispatch:            # botón "Run workflow" para ejecutarlo a mano
```

El formato `cron` tiene 5 campos: `minuto hora día-del-mes mes día-de-la-semana`.

| Ejemplo | Significado |
|---|---|
| `0 6 * * *` | Todos los días a las 06:00 UTC |
| `0 */4 * * *` | Cada 4 horas |
| `30 2 * * 1` | Lunes a las 02:30 UTC |

## Jobs y steps

```yaml
jobs:
  pruebas:
    runs-on: ubuntu-latest
    timeout-minutes: 30
    steps:
      - uses: actions/checkout@v4            # 1. traer el código

      - uses: actions/setup-node@v4          # 2. instalar Node.js
        with:
          node-version: 22
          cache: npm                         #    guarda node_modules entre ejecuciones

      - name: Instalar dependencias          # 3. comandos propios
        run: |
          npm ci
          npx playwright install --with-deps chromium
```

- **`uses`** ejecuta una *action* publicada. El `@v4` fija la versión.
- **`with`** le pasa parámetros a la action.
- **`run`** ejecuta comandos de la terminal del runner.
- **`npm ci`** instala exactamente lo que dice `package-lock.json` (más rápido y reproducible que `npm install`).

## Expresiones, condiciones y variables

Las expresiones van entre `${{ }}` y GitHub las evalúa antes de ejecutar el paso.

```yaml
jobs:
  regresion-pr:
    if: github.event_name == 'pull_request'        # solo en pull requests
    ...
  desplegar:
    needs: regresion-completa                      # espera a que pase este job
    if: github.event_name == 'push' && github.ref == 'refs/heads/main'
    steps:
      - name: Mostrar datos
        env:
          RAMA: ${{ github.ref_name }}             # variable de entorno
        run: echo "Commit ${{ github.sha }} en la rama $RAMA"

      - name: Solo si algo falló
        if: failure()
        run: docker compose logs app

      - name: Siempre, falle o no
        if: always()
        run: echo "fin"
```

| Contexto o función | Qué contiene |
|---|---|
| `github.event_name` | El evento: `push`, `pull_request`, `schedule`... |
| `github.ref` / `github.ref_name` | La rama (`refs/heads/main` / `main`) |
| `github.sha` | El commit que se está probando |
| `github.base_ref` | En un PR, la rama destino (`main`) |
| `secrets.NOMBRE` | Un secreto del repositorio |
| `success()`, `failure()`, `always()` | Condiciones según el resultado de los pasos anteriores |

## Secretos

Nunca escribas claves, tokens ni llaves en el workflow. Se guardan en **Settings → Secrets and variables → Actions → New repository secret** y se usan así:

```yaml
- name: Usar un secreto
  env:
    LLAVE: ${{ secrets.EC2_SSH_KEY }}
  run: printf '%s\n' "$LLAVE" > ~/.ssh/ec2.pem
```

GitHub oculta su valor en los logs (aparece como `***`), y los pull requests que vienen de *forks* no pueden leerlos.

## Artifacts: guardar el reporte

```yaml
- uses: actions/upload-artifact@v4
  if: always()                      # también si las pruebas fallaron
  with:
    name: reporte-playwright
    path: playwright-report/
    retention-days: 14
```

El reporte HTML queda para descargar al final de la página de la ejecución, en la sección **Artifacts**.

## Ejecutar Playwright en GitHub Actions

Un job de pruebas E2E necesita **levantar el sistema** dentro del runner antes de probarlo:

```yaml
- name: Levantar el sistema (PHP + MariaDB) con Docker
  run: docker compose up -d --build app db

- name: Esperar a que el sistema responda
  run: npx wait-on http://localhost:8080 --timeout 120000

- name: Ejecutar las pruebas
  run: npx playwright test
```

Para la etapa rápida de un pull request se usan las estrategias reducidas:

```yaml
- uses: actions/checkout@v4
  with:
    fetch-depth: 0                   # historial completo: lo necesita --only-changed

- name: TIA - solo lo afectado por el cambio
  run: npx playwright test --only-changed=origin/${{ github.base_ref }} --pass-with-no-tests

- name: Riesgo - suite crítica
  if: always()
  run: npx playwright test --grep @critico
```

## Despliegue continuo por SSH

El despliegue entra al servidor con la llave guardada como secreto, actualiza el código y reinicia los contenedores:

```yaml
desplegar-ec2:
  needs: regresion-completa          # solo si las pruebas pasaron
  if: github.event_name == 'push' && github.ref == 'refs/heads/main'
  runs-on: ubuntu-latest
  concurrency:
    group: despliegue-ec2            # nunca dos despliegues a la vez
  steps:
    - name: Preparar la llave SSH
      env:
        EC2_SSH_KEY: ${{ secrets.EC2_SSH_KEY }}
        EC2_HOST: ${{ secrets.EC2_HOST }}
      run: |
        install -m 700 -d ~/.ssh
        printf '%s\n' "$EC2_SSH_KEY" > ~/.ssh/ec2.pem
        chmod 600 ~/.ssh/ec2.pem
        ssh-keyscan -H "$EC2_HOST" >> ~/.ssh/known_hosts

    - name: Actualizar y reconstruir
      run: |
        ssh -i ~/.ssh/ec2.pem "${{ secrets.EC2_USER }}@${{ secrets.EC2_HOST }}" \
          "cd ${{ secrets.EC2_APP_DIR }} && git pull --ff-only && docker compose up -d --build app db"
```

**Preparación del servidor (una sola vez):**

1. Abrir los puertos 22 (SSH) y 8080 (sistema) en el *security group* de AWS.
2. Instalar Git y Docker Compose. En Amazon Linux, Compose se instala como plugin en `/usr/local/lib/docker/cli-plugins/`.
3. Encender Docker y darle permiso al usuario: `sudo systemctl enable --now docker` y `sudo usermod -aG docker ec2-user`.
4. Clonar el repositorio y crear su `.env` con claves propias.
5. Crear los secretos `EC2_HOST`, `EC2_USER`, `EC2_SSH_KEY` y `EC2_APP_DIR` en GitHub.

## Medir el tiempo de feedback

El **tiempo de feedback** es lo que tarda el pipeline desde el *push* hasta que el desarrollador ve el resultado. Humble y Farley (2010) recomiendan que la etapa de commit dure menos de 10 minutos.

**Desde la página:** en **Actions**, cada ejecución muestra su duración total, y al entrar se ve la de cada job y cada paso.

**Desde la terminal**, con la CLI de GitHub (`gh`):

```bash
gh run list --workflow regresion.yml --limit 10
gh run view <id-de-la-ejecución>          # duración de cada job
gh run list --workflow regresion.yml --json event,createdAt,updatedAt,conclusion > corridas.json
```

Con ese JSON se calcula la duración de cada corrida (`updatedAt - createdAt`) y se saca la mediana por tipo de evento (`pull_request`, `push`, `schedule`), por ejemplo en una hoja de cálculo.

Para una comparación justa, repite cada tipo de ejecución **al menos 5 veces** y reporta la mediana, porque los runners compartidos varían entre corridas.

## Errores comunes

| Mensaje | Causa | Solución |
|---|---|---|
| `Invalid workflow file` | Sangría o sintaxis YAML incorrecta | Revisar espacios; GitHub marca la línea |
| `npm ci` falla | Falta `package-lock.json` en el repo | Ejecutar `npm install` localmente y subir el lock |
| `wait-on` agota el tiempo | El sistema no levantó en Docker | Ver `docker compose logs app` en un paso con `if: failure()` |
| `--only-changed` no encuentra la rama | El checkout trae solo el último commit | `fetch-depth: 0` en `actions/checkout` |
| `Permission denied (publickey)` | Usuario o llave incorrectos en los secretos | Revisar `EC2_USER` y pegar el `.pem` completo |
| `Not possible to fast-forward` | Alguien editó archivos a mano en el servidor | `git status` en el servidor y descartar o subir esos cambios |
| `docker compose: unknown flag` | Falta el plugin Compose en el servidor | Instalar el plugin |

## Nuestro ejemplo: pipeline del sistema de facturación

### Las cuatro etapas

| Etapa | Cuándo | Qué ejecuta | Para qué |
|---|---|---|---|
| 1. Pull request | Al abrir o actualizar un PR hacia `main` | TIA (`--only-changed`) + `@critico` | Feedback rápido antes de integrar |
| 2. Integración | Push o merge a `main` | Regresión completa (55 pruebas) | Seguridad total antes de desplegar |
| 3. Nocturna | Todos los días 01:00 (Perú) | Regresión completa | Detectar pruebas inestables y cambios de entorno |
| 4. Despliegue | Solo si la etapa 2 pasó | SSH al EC2, `git merge --ff-only`, `docker compose up`, migraciones y verificación | Publicar sin pasos manuales |

### El archivo completo (resumido)

```yaml
name: regresion

on:
  pull_request:
    branches: [main]
  push:
    branches: [main]
  schedule:
    - cron: '0 6 * * *'
  workflow_dispatch:

jobs:
  regresion-pr:                                   # ETAPA 1
    if: github.event_name == 'pull_request'
    runs-on: ubuntu-latest
    timeout-minutes: 15
    steps:
      - uses: actions/checkout@v4
        with: { fetch-depth: 0 }
      - uses: actions/setup-node@v4
        with: { node-version: 22, cache: npm }
      - run: |
          npm ci
          npx playwright install --with-deps chromium
      - run: docker compose up -d --build app db
      - run: npx wait-on http://localhost:8080 --timeout 120000
      - name: TIA
        run: npx playwright test --only-changed=origin/${{ github.base_ref }} --pass-with-no-tests
      - name: Riesgo
        if: always()
        run: npx playwright test --grep @critico
      - uses: actions/upload-artifact@v4
        if: always()
        with: { name: reporte-pr, path: playwright-report/ }

  regresion-completa:                             # ETAPAS 2 y 3
    if: github.event_name != 'pull_request'
    runs-on: ubuntu-latest
    timeout-minutes: 30
    steps:
      - uses: actions/checkout@v4
      - uses: actions/setup-node@v4
        with: { node-version: 22, cache: npm }
      - run: |
          npm ci
          npx playwright install --with-deps chromium
      - run: docker compose up -d --build app db
      - run: npx wait-on http://localhost:8080 --timeout 120000
      - run: npx playwright test
      - if: failure()
        run: docker compose logs app --tail=200
      - uses: actions/upload-artifact@v4
        if: always()
        with: { name: reporte-completo, path: playwright-report/ }

  desplegar-ec2:                                  # ETAPA 4
    needs: regresion-completa
    if: github.event_name == 'push' && github.ref == 'refs/heads/main'
    runs-on: ubuntu-latest
    concurrency: { group: despliegue-ec2, cancel-in-progress: false }
    environment: produccion
    steps:
      - name: Preparar la llave SSH
        # ... (ver sección de despliegue)
      - name: Actualizar el código, reconstruir y aplicar migraciones
        # git merge --ff-only <commit probado>
        # docker compose up -d --build app db
        # mariadb < BD/migraciones/*.sql
      - name: Verificar que el sistema responde
        # curl http://localhost:$APP_PORT hasta 2 minutos
      - name: Borrar la llave del runner
        if: always()
        run: rm -f ~/.ssh/ec2.pem
```

El archivo real, con todos los comentarios, está en `.github/workflows/regresion.yml`.

### Lo que pasó en la primera ejecución

1. Se subió la rama `laboratorio-regresion` y se abrió el **pull request #1**.
2. La **etapa 1** (TIA + `@critico`) terminó en verde en **4 min 0 s**: ese es el primer dato del tiempo de feedback.
3. Al hacer **merge**, se ejecutaron la regresión completa y el despliegue al EC2 (`facturacion.im-unknown.online`).

### Por qué este diseño

- El desarrollador recibe feedback en minutos en el PR sin esperar la suite completa.
- La regresión completa no desaparece: corre en `main` y cada noche, donde su costo no bloquea a nadie.
- **Nada se despliega si una prueba falla** (`needs: regresion-completa`).
- TIA no ve cambios en PHP ni en Docker; por eso en el PR siempre se ejecuta también `@critico`, y en `main` la completa.
