#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
WORKDIR="$(mktemp -d)"
cleanup() {
  rm -rf "$WORKDIR"
}
trap cleanup EXIT

FIELD="account_number"
PURPOSE="checkout.account"
VALUE="fake-account-0001"

php "$ROOT/tests/interoperability/php/generate-keys.php" "$WORKDIR"

JS_PAYLOAD="$(
  node "$ROOT/tests/interoperability/js/encrypt.mjs" \
    "$WORKDIR/metadata.json" "$FIELD" "$PURPOSE" "$VALUE"
)"
PHP_FROM_JS="$(
  printf '%s' "$JS_PAYLOAD" | php "$ROOT/tests/interoperability/php/decrypt.php" \
    key_01 "$(cat "$WORKDIR/keypair.b64")" "$FIELD" "$PURPOSE"
)"
if [ "$PHP_FROM_JS" != "$VALUE" ]; then
  echo "PHP failed to decrypt a JavaScript payload" >&2
  exit 1
fi

PHP_PAYLOAD="$(
  php "$ROOT/tests/interoperability/php/encrypt.php" \
    key_01 "$(cat "$WORKDIR/public.b64")" "$FIELD" "$PURPOSE" "$VALUE"
)"
JS_FROM_PHP="$(
  printf '%s' "$PHP_PAYLOAD" | node "$ROOT/tests/interoperability/js/decrypt.mjs" \
    "$WORKDIR/public.b64" "$WORKDIR/secret.b64" key_01 "$FIELD" "$PURPOSE"
)"
if [ "$JS_FROM_PHP" != "$VALUE" ]; then
  echo "JavaScript failed to decrypt a PHP payload" >&2
  exit 1
fi

if printf '%s' "$JS_PAYLOAD" | php "$ROOT/tests/interoperability/php/decrypt.php" \
  key_01 "$(cat "$WORKDIR/keypair.b64")" other_field "$PURPOSE" >/dev/null 2>"$WORKDIR/php-mismatch.err"; then
  echo "PHP accepted a field mismatch" >&2
  exit 1
fi
if ! grep -qx 'invalid_payload' "$WORKDIR/php-mismatch.err"; then
  echo "PHP mismatch error was not generic" >&2
  exit 1
fi

if printf '%s' "$PHP_PAYLOAD" | node "$ROOT/tests/interoperability/js/decrypt.mjs" \
  "$WORKDIR/public.b64" "$WORKDIR/secret.b64" key_01 "$FIELD" profile.account >/dev/null 2>"$WORKDIR/js-mismatch.err"; then
  echo "JavaScript accepted a purpose mismatch" >&2
  exit 1
fi
if ! grep -qx 'invalid_payload' "$WORKDIR/js-mismatch.err"; then
  echo "JavaScript mismatch error was not generic" >&2
  exit 1
fi

echo "interoperability checks passed"
