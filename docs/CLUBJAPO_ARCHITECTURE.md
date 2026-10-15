# ClubJapo deployment architecture

## Identity

`foro.clubjapo.com` is the only identity provider. `eventos.clubjapo.com` is a Laravel service provider and never receives or stores a Discourse password or cookie.

The login route creates 32 random bytes, stores only its SHA-256 digest in `discourse_connect_nonces`, and redirects to Discourse's `/session/sso_provider`. The request `sso` Base64 payload contains the nonce and the fixed callback URL. Both directions use HMAC-SHA256 over the original Base64 text. The callback validates the hexadecimal signature with `hash_equals`, parses a bounded unique-key payload, atomically consumes the unexpired nonce, and then uses `external_id` as `users.discourse_user_id`.

`external_id` is immutable identity. Email is only mutable contact data. A matching email belonging to an unlinked local account rejects the login: no silent linking is performed. A linked user's email is refreshed only when it does not collide with another account. Event Schedule logout remains local and does not send `logout=true` to Discourse.

Configure Discourse Admin > Site Settings with `enable discourse connect provider` and a provider secret whose allowed domain covers `eventos.clubjapo.com`. Configure the same secret only in Google Secret Manager. Do not log `sso`, `sig`, email, nonce or the secret.

## Runtime configuration

Cloud Run service variables: `APP_ENV=production`, `APP_URL=https://eventos.clubjapo.com`, `DB_CONNECTION=mysql`, `DB_SOCKET=/cloudsql/PROJECT:REGION:INSTANCE`, `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=sync`, `LOG_CHANNEL=stderr`, `FILESYSTEM_DISK=gcs`, `GOOGLE_CLOUD_PROJECT`, `GCS_BUCKET`, `GCS_PATH_PREFIX`, `CLUBJAPO_DISCOURSE_CONNECT_ENABLED=true`, and `DISCOURSE_BASE_URL=https://foro.clubjapo.com`.

Secret Manager references: `APP_KEY`, `DB_PASSWORD`, `DISCOURSE_CONNECT_SECRET`, SMTP credentials, payment/webhook keys, and any optional AI keys. The Cloud Run service account needs Cloud SQL Client, Secret Manager Secret Accessor, and Storage Object Admin on the dedicated assets bucket.

## Vehicle collection at registration

Both Studio and Event Schedule use the Discourse `external_id` as the owner key. Event Schedule requests the signed-in member's vehicles from Studio's server-only `/api/integrations/eventschedule/vehicles` endpoint, authenticated with `EVENTSCHEDULE_VEHICLES_SECRET`. The same endpoint also accepts a server-to-server `POST` so a member can add a minimal vehicle (make, model, year and generation) while registering for an event. Studio remains the canonical collection and creates the shared `CJ-XXXXXX` identifier; no secret is ever sent to a browser. Configure the same secret in both projects; `CLUBJAPO_STUDIO_API_URL` defaults to `https://studio.clubjapo.com`.

RSVP and ticket checkout submit a `vehicle_public_id` (for example `CJ-123456`). Immediately before creating a sale, Event Schedule resolves that ID again for the signed-in Discourse account. It ignores submitted make/model, saves the trusted snapshot plus the stable ID in `sales`, and fails closed if Studio is unavailable. A member with no vehicle is directed to `https://studio.clubjapo.com/studio` to add one; a publicly published Garage is not required. Existing sales retain their make/model snapshots and have a null `vehicle_public_id` until a new registration is made.

Cloud SQL is MySQL 8 in the same region as Cloud Run. Attach the instance to the service and job; use the Unix socket above and no database password in images. Enable automated backups and point-in-time recovery when the budget permits. Apply `php artisan migrate --force` as a one-off Cloud Run Job for each release, before shifting service traffic.

The GCS disk uses Application Default Credentials from the Cloud Run service account. Keep temporary transformations in `storage/app/temp`; they are ephemeral by design. Do not use GCS for logs. Backups/imports currently hard-code Laravel's local disk and must remain disabled until moved to a separate private GCS disk.

## Scheduler and queues

Deploy a second Cloud Run Job with the same image and command `php artisan schedule:run`, one task and one-minute cadence. Cloud Scheduler invokes the Job's `:run` API with OAuth; do not expose an unauthenticated cron endpoint. `CACHE_STORE=database` is mandatory because scheduler overlap locks must be visible to all instances. Sync queues need no Redis or permanent worker; large newsletter delivery should stay disabled or move later to a durable queue.

## Domain, security and attribution

Map `eventos.clubjapo.com` through the Cloud Run domain mapping/load-balancer approach selected for the project, then add only the required DNS record in Cloudflare. Do not share the Event Schedule session cookie with `foro.clubjapo.com`; use host-only secure, HTTP-only, SameSite=Lax cookies and HTTPS.

The Attribution Assurance License is binding: retain the signed license text and display a prominent attribution at application launch naming Hillel Coren, Event Schedule, and https://www.eventschedule.com. Do not remove required Event Schedule branding without written permission.
