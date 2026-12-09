# Desplegar Eventos solo desde git

Producción (`eventos.clubjapo.com`, Cloud Run `eventschedule-web` en el proyecto
`clubjapo-events-production`, `europe-west1`) debe salir siempre de un commit de
la rama `clubjapo-integration`, que es la rama por defecto de este repo. `main`
es el código original del proyecto, sin lo de ClubJapo.

## Cómo funciona

Un trigger de Cloud Build, al hacer push a `clubjapo-integration`, ejecuta
`cloudbuild.release.yaml`:

1. `docker build --network=cloudbuild --no-cache`, el mismo build que los releases manuales.
2. Imagen `europe-west1-docker.pkg.dev/clubjapo-events-production/eventschedule/eventschedule-web:git-<sha>`.
3. Revisión `eventschedule-web-git-<sha>` **sin tráfico**, con URL de prueba en la etiqueta `git-<sha>`.

## Promover una revisión (manual)

```powershell
$sha = "<sha corto>"
$image = "europe-west1-docker.pkg.dev/clubjapo-events-production/eventschedule/eventschedule-web:git-$sha"
$p = "--project=clubjapo-events-production"; $r = "--region=europe-west1"

# 1. Probar la URL etiquetada: /partials/clubjapo-header y /auth/clubjapo
# 2. Migraciones, solo si el commit las trae (el entrypoint no las ejecuta):
gcloud run jobs update eventschedule-migrate --image $image $p $r
gcloud run jobs execute eventschedule-migrate --wait $p $r
# 3. Tráfico:
gcloud run services update-traffic eventschedule-web --to-revisions=eventschedule-web-git-$sha=100 $p $r
# 4. Job del scheduler con la misma imagen:
gcloud run jobs update eventschedule-scheduler --image $image $p $r
```

Rollback: `update-traffic` a la revisión anterior.

Después de cada release hay que ejecutar `npm run release:smoke:sso` en
clubjapostudio. Si cambió la cabecera, también hay que actualizar la cabecera
commiteada de Garage y publicar Garage.

## Activación (una sola vez)

1. En la consola de Cloud Build de `clubjapo-events-production`, vincular el repo
   `clubjapo/eventschedule` (2.ª gen., `europe-west1`).
2. Dar a la cuenta de servicio de Cloud Build `roles/run.admin`,
   `roles/artifactregistry.writer` y `roles/iam.serviceAccountUser` sobre
   `eventschedule-runtime@clubjapo-events-production.iam.gserviceaccount.com`.
3. Crear el trigger:

```powershell
gcloud builds triggers create github --name=eventos-release-from-git `
  --project=clubjapo-events-production --region=europe-west1 `
  --repository=projects/clubjapo-events-production/locations/europe-west1/connections/<conexion>/repositories/clubjapo-eventschedule `
  --branch-pattern='^clubjapo-integration$' --build-config=cloudbuild.release.yaml `
  --ignored-files='docs/**,**/*.md,tests/**'
```

El workflow `.github/workflows/deploy-cloud-run.yml` (manual, con Workload Identity)
nunca se ha usado y despliega directamente con tráfico. Se sustituye por este flujo.

## Regla

No usar `gcloud builds submit` ni `gcloud run deploy` desde una copia local. Una
revisión de `eventschedule-web` cuyo nombre no termine en `git-<sha>` es una
anomalía.
