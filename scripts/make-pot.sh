#!/usr/bin/env bash
#
# Generate the translation template at languages/order-notify-for-woocommerce.pot using WP-CLI.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

cd "${ROOT}"

wp i18n make-pot . languages/order-notify-for-woocommerce.pot \
	--domain=order-notify-for-woocommerce \
	--exclude=node_modules,vendor,tests,public,dist,resources/js \
	--headers='{"Report-Msgid-Bugs-To":"https://wordpress.org/support/plugin/order-notify-for-woocommerce"}'

echo "✅ Generated languages/order-notify-for-woocommerce.pot"
