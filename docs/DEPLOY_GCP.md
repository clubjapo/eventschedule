# GCP deployment runbook

Set `PROJECT_ID`, `REGION`, `INSTANCE`, `BUCKET` and `IMAGE` in your terminal. Enable Cloud Run, Cloud Build, Artifact Registry, Cloud SQL Admin, Secret Manager and Cloud Scheduler APIs. Create a small MySQL 8 Cloud SQL instance in the service region, a regional Artifact Registry Docker repository, and a private assets bucket.

Deploy the same immutable image three times: `eventschedule-web` serves HTTP, `eventschedule-migrate` runs `php artisan migrate --force`, and `eventschedule-scheduler` runs `php artisan schedule:run`. Attach the Cloud SQL instance and the runtime service account to all three. Give that account Cloud SQL Client, Secret Manager Secret Accessor and bucket-scoped Storage Object Admin.

Cloud Scheduler invokes `https://run.googleapis.com/v2/projects/PROJECT_ID/locations/REGION/jobs/eventschedule-scheduler:run` every minute using an OAuth service account with `roles/run.invoker` on the job. Use one task and max retries one; Laravel's database-backed scheduler locks prevent overlapping work.

The GitHub workflow uses OpenID Connect/WIF. Create a provider restricted to this repository and grant only the deploy service account the roles needed for Cloud Build, Artifact Registry upload, Cloud Run deploy and job execution. Populate repository variables `GCP_PROJECT_ID`, `GCP_REGION`, `GCP_ARTIFACT_REPOSITORY`, `GCP_WORKLOAD_IDENTITY_PROVIDER` and `GCP_DEPLOY_SERVICE_ACCOUNT`; no JSON service-account key is stored in GitHub.

Before mapping `eventos.clubjapo.com`, deploy and health-check the generated Cloud Run URL. Then complete the Google custom-domain/load-balancer flow appropriate to the selected region and add the requested Cloudflare DNS record. Do not proxy or change live DNS until the Google target has been verified.
