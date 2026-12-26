#!/usr/bin/env bash
# Build locally from locked dependencies. Never invokes the deployment script.
set -euo pipefail
cd "$(dirname "$0")/.."
for tool in node php composer python3 gitleaks; do
  command -v "$tool" >/dev/null || { echo "Missing $tool" >&2; exit 1; }
done
stage="$(mktemp -d "${TMPDIR:-/tmp}/gleam-build.XXXXXXXX")"
trap 'rm -rf "$stage"' EXIT
test -x node_modules/.bin/vite && test -x vendor/bin/phpunit || {
  echo 'Install dependencies using composer install and pnpm install --frozen-lockfile.' >&2
  exit 1
}
composer validate --no-check-publish
while IFS= read -r source; do
  if [[ "$source" == *.php ]]; then php -l "$source" > /dev/null; fi
done < scripts/release-files.txt
vendor/bin/phpunit
vendor/bin/pint --test
vendor/bin/phpstan analyse --debug --memory-limit=3G > "$stage/phpstan.log" || { cat "$stage/phpstan.log"; exit 1; }
node --test tests/e2e/*.unit.mjs
node_modules/.bin/tsc --noEmit
node_modules/.bin/eslint 'assets/src/**/*.ts'
node_modules/.bin/stylelint 'assets/src/**/*.css'
node scripts/build-release-assets.mjs
python3 scripts/verify-release.py --build "$stage"

