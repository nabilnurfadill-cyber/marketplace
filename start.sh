#!/bin/sh
set -e
mkdir -p /data/session /data/cache /data/logs /data/debugbar /data/uploads /data/produk
[ -f /data/database_v3.json ] || cp /seed/database_v3.json /data/
exec frankenphp php-server --listen ":${PORT:-8080}" --root /app/public
