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

## Auditoría del scheduler y las migraciones · 2026-12-21

Cloud Scheduler invoca `eventschedule-scheduler` cada 15 minutos. El job
ejecuta `php artisan schedule:run` con `git-3e8a31a`. Las cuatro últimas
ejecuciones consultadas, entre las 14:15 y las 15:00 UTC, terminaron
correctamente. La web recibe el 100 % del tráfico en `git-152905c`.

La [comparación de los dos commits](https://github.com/clubjapo/eventschedule/compare/3e8a31a...152905c)
solo contiene tres cambios del aviso de cookies: el middleware HTTP
`SecurityHeaders.php` añade el dominio de Studio a la directiva CSP
`script-src`, y se actualizan el JavaScript y la plantilla del banner.
La comparación estática confirmó que el registro de tareas de Laravel
(`routes/console.php`), los comandos, el arranque, las dependencias, el
Dockerfile y las migraciones coinciden.

| Imagen | Digest de Artifact Registry |
|---|---|
| Scheduler actual, `git-3e8a31a` | `sha256:b45f330830e8f5951d7a987baa41327cc1dcc1cfda48f94efcca08b688232b00` |
| Candidata, `git-152905c` | `sha256:793ae2d9f892e62c595932d90a238f592faa7b22efb90e69270dda1e15690e64` |

La candidata corresponde al [build de GitHub](https://console.cloud.google.com/cloud-build/builds;region=europe-west1/38eae078-0944-4fb9-abb8-048e70837da7?project=clubjapo-events-production) y su digest coincide con la revisión web activa.
Se ejecutó `php artisan schedule:list --no-ansi` en ambas imágenes por
digest en contenedores Docker locales sin red, sin credenciales de
producción, con clave Laravel de prueba, caché en memoria y SQLite
`:memory:`. Ambas devolvieron 37 tareas en el mismo orden, con nombres
o referencias de cierre y expresiones cron idénticos. Para comparar se
omitió solo el dato variable `Next Due` y se normalizaron espacios y
puntos de relleno. SHA-256 del listado normalizado:
`3468cfaa53492a61273fb458c23fa89e919957683fdef2440c3a32a92cce7d33`.
La prueba enumeró las tareas sin ejecutarlas.

Tras una aprobación separada para producción, comprobar que la web sigue
en el mismo digest y que no hay una ejecución del scheduler en curso.
Actualizar únicamente la imagen del job por digest y comprobar la
siguiente ejecución automática, su configuración y sus logs. Si falla,
restaurar el digest anterior. Esta alineación no requiere migraciones.

**Frecuencia del scheduler.** La programación de cada 15 minutos no coincide
con `docs/DEPLOY_GCP.md`, que indica invocar el job cada minuto. Laravel solo
ejecuta las tareas que vencen en el minuto en que corre `schedule:run`, así que
con la cadencia actual:

- Las tareas `everyMinute()` (`process-queue` y `process-scheduled-newsletters`)
  y `everyFiveMinutes()` (`retry-failed-jobs`, `app-sync-curator-sources`) solo
  se ejecutan cada 15 minutos.
- Las tareas horarias y diarias, como `charge-installments` y los recordatorios,
  solo se ejecutan si el job arranca dentro del minuto :00. Un arranque lento
  que pase al minuto :01 las salta hasta la hora siguiente.

Esto ya ocurría antes de esta auditoría y no depende de la imagen. Antes de
cambiar la programación a cada minuto, revisar en los logs si alguna ejecución
en punto ha empezado después del minuto :00 y confirmar el coste.

| Job de migración | Última ejecución visible (UTC) | Propuesta |
|---|---|---|
| `eventschedule-migrate` | 25 sep 2026, 14:16, correcta | Conservar. Sigue siendo el punto de entrada manual del procedimiento de release. Antes de usarlo, fijar por digest la imagen validada del release que trae la migración. |
| `eventschedule-migrate-booking-details` | 2 sep 2026, 00:04, correcta | Candidato a retirada. Fue una migración puntual y no aparece en los procedimientos ni workflows actuales. Confirmar con el responsable que no hay invocadores externos antes de retirarlo. |

Ninguno de los dos jobs era destino de las programaciones revisadas en
`europe-west1`. El historial visible y las referencias en GitHub no
acreditan por sí solos la ausencia de invocadores manuales o externos.
La auditoría se hizo en solo lectura y no ejecutó Laravel ni modificó
Cloud Run, Cloud Scheduler o la base de datos.

## Promoción del scheduler de Eventos · 2026-12-21

A las 17:18 CET se actualizó únicamente la imagen de
`eventschedule-scheduler` al digest validado de `git-152905c` indicado en
la auditoría anterior. Antes del cambio se comprobó que no había
ejecuciones en curso. La última, `eventschedule-scheduler-jz5r5`, había
terminado correctamente a las 17:15:21 CET. Cloud Run confirmó la
generación 3, con el comando `php` y los argumentos `artisan` y
`schedule:run`.

Cloud Scheduler registró el intento automático de las 17:30 CET.
La [primera ejecución](https://console.cloud.google.com/run/jobs/executions/details/europe-west1/eventschedule-scheduler-5k7qk?project=clubjapo-events-production)
se creó a las 17:30:05 y terminó a las 17:31:10 CET con una tarea
correcta. La ejecución confirmó el digest validado y los mismos
argumentos. El Scheduler siguió habilitado con su cadencia de 15 minutos.

La web mantuvo el 100 % del tráfico en `eventschedule-web-git-152905c`.
Los dos jobs de migración conservaron sus imágenes. Para revertir el
scheduler, restaurar solo su imagen al digest de `git-3e8a31a` indicado
en la auditoría.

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
