#!/usr/bin/env bash
set -euo pipefail

# Cloud Run injects PORT. Migrations are intentionally not run here: concurrent revisions
# must never race schema changes during request startup.
port="${PORT:-8080}"
sed -ri "s/^Listen [0-9]+/Listen ${port}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${port}>/" /etc/apache2/sites-available/000-default.conf
exec apache2-foreground
