#!/usr/bin/env bash
#
# Build a production-ready plugin archive at build/order-notify-for-woocommerce.zip.
#
# Steps: build the front-end assets, install production-only Composer
# dependencies, stage the runtime files (excluding all dev/source/config),
# zip them, then restore the development dependencies.
set -euo pipefail

SLUG="order-notify-for-woocommerce"
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DIST="${ROOT}/build"
STAGE="${DIST}/${SLUG}"

cd "${ROOT}"

echo "▶ Building front-end assets"
npx vite build

echo "▶ Installing production Composer dependencies"
composer install --no-dev --optimize-autoloader --no-interaction --quiet

echo "▶ Staging plugin files"
rm -rf "${DIST}"
mkdir -p "${STAGE}"

# Allowlist: only the runtime files/dirs the plugin needs at execution time.
# Anything not listed here never enters the archive, so new dev/source/config
# files cannot leak into a release.
INCLUDE=(
	"order-notify-for-woocommerce.php"
	"uninstall.php"
	"readme.txt"
	"LICENSE"
	"src"
	"config"
	"routes"
	"vendor"
	"public/build"
	"languages"
)

for item in "${INCLUDE[@]}"; do
	if [ ! -e "${ROOT}/${item}" ]; then
		echo "⚠ skipping missing ${item}"
		continue
	fi
	mkdir -p "${STAGE}/$(dirname "${item}")"
	rsync -a \
		--exclude='.gitkeep' \
		--exclude='*.map' \
		"${ROOT}/${item}" "${STAGE}/$(dirname "${item}")/"
done

echo "▶ Restoring development Composer dependencies"
composer install --no-interaction --quiet

echo "▶ Creating archive"
( cd "${DIST}" && zip -rqX "${SLUG}.zip" "${SLUG}" )

echo "✅ Built ${DIST}/${SLUG}.zip"
