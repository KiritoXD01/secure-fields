#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/../../.." && pwd)"
EXAMPLE="$ROOT/examples/client-server"
HOST="${SECURE_FIELDS_EXAMPLE_HOST:-127.0.0.1}"
PORT="${SECURE_FIELDS_EXAMPLE_PORT:-8080}"

if ! command -v php >/dev/null 2>&1; then
  echo "PHP 8.3 or later is required." >&2
  exit 1
fi

if [[ ! -f "$ROOT/packages/php/vendor/autoload.php" ]]; then
  echo "Install PHP dependencies: composer install --working-dir=packages/php" >&2
  exit 1
fi

if [[ ! -f "$ROOT/packages/javascript/dist/index.js" ]]; then
  echo "Build the JavaScript SDK: npm ci --prefix packages/javascript && npm run build --prefix packages/javascript" >&2
  exit 1
fi

if [[ ! -f "$ROOT/packages/javascript/node_modules/libsodium-wrappers/dist/modules-esm/libsodium-wrappers.mjs" ]]; then
  echo "Install JavaScript dependencies: npm ci --prefix packages/javascript" >&2
  exit 1
fi

if [[ ! -f "$EXAMPLE/private/keypair.json" ]]; then
  php "$EXAMPLE/bin/generate-keys.php"
fi

echo "Secure Fields local example: http://${HOST}:${PORT}/"
echo "This demo runs locally. GitHub Pages cannot decrypt."
exec php -S "${HOST}:${PORT}" -t "$EXAMPLE/public" "$EXAMPLE/router.php"
