#!/usr/bin/env bash
# A disposable WordPress + WooCommerce sandbox for testing DSB Store Manager.
#
#   tests/setup-wp.sh <name> <port>      e.g. tests/setup-wp.sh core 8081
#
# Creates (once) a site in $DSB_WP_SITES/<name> on MariaDB database dsb_<name>,
# installs WooCommerce from the cached zip, symlinks THIS plugin directory into
# wp-content/plugins and activates it. Then serve it with:
#
#   tests/serve-wp.sh <name> <port>
#
# Login: admin / admin. Nothing here touches a real shop.
set -euo pipefail

NAME="${1:?usage: setup-wp.sh <name> <port>}"
PORT="${2:?usage: setup-wp.sh <name> <port>}"
PLUGIN_DIR="$(cd "$(dirname "$0")/.." && pwd)"
CACHE="${DSB_WP_CACHE:-/tmp/claude-0/s/344374811198/scratchpad/wp}"
SITES="${DSB_WP_SITES:-$CACHE/sites}"
ROOT="$SITES/$NAME"
DB="dsb_${NAME//-/_}"
WP=(php "$CACHE/wp-cli.phar" --allow-root --path="$ROOT")

start_db() {
  if mariadb -uroot -e 'select 1' >/dev/null 2>&1; then return; fi
  mkdir -p /run/mysqld && chown mysql:mysql /run/mysqld 2>/dev/null || true
  if [ ! -d /var/lib/mysql/mysql ]; then mariadb-install-db --user=mysql >/dev/null 2>&1 || true; fi
  nohup mariadbd --user=mysql >"$CACHE/mariadb.log" 2>&1 &
  for _ in $(seq 1 40); do
    mariadb -uroot -e 'select 1' >/dev/null 2>&1 && return
    sleep 0.5
  done
  echo "MariaDB did not start; see $CACHE/mariadb.log" >&2; exit 1
}

start_db
mariadb -uroot -e "CREATE DATABASE IF NOT EXISTS \`$DB\`; CREATE USER IF NOT EXISTS 'dsb'@'localhost' IDENTIFIED BY 'dsb'; GRANT ALL PRIVILEGES ON *.* TO 'dsb'@'localhost'; FLUSH PRIVILEGES;"

if [ ! -f "$ROOT/wp-config.php" ]; then
  mkdir -p "$ROOT"
  TMP="$(mktemp -d)"
  unzip -q "$CACHE/latest.zip" -d "$TMP"
  cp -r "$TMP/wordpress/." "$ROOT/"
  rm -rf "$TMP"
  "${WP[@]}" config create --dbname="$DB" --dbuser=dsb --dbpass=dsb --dbhost=localhost --skip-check --quiet
  "${WP[@]}" config set WP_DEBUG true --raw --quiet
  "${WP[@]}" config set WP_DEBUG_LOG true --raw --quiet
  "${WP[@]}" config set WP_DEBUG_DISPLAY false --raw --quiet
  "${WP[@]}" config set WP_ENVIRONMENT_TYPE local --quiet
  # Offline sandbox: no update checks or marketplace calls.
  "${WP[@]}" config set WP_HTTP_BLOCK_EXTERNAL true --raw --quiet
  "${WP[@]}" config set WP_ACCESSIBLE_HOSTS '127.0.0.1,localhost' --quiet
  "${WP[@]}" config set AUTOMATIC_UPDATER_DISABLED true --raw --quiet
  "${WP[@]}" core install --url="http://127.0.0.1:$PORT" --title="DSB sandbox ($NAME)" --admin_user=admin --admin_password=admin --admin_email=admin@example.com --skip-email --quiet
  "${WP[@]}" option update home "http://127.0.0.1:$PORT" --quiet
  "${WP[@]}" option update siteurl "http://127.0.0.1:$PORT" --quiet
  "${WP[@]}" rewrite structure '/%postname%/' --quiet
  unzip -q -o "$CACHE/woocommerce.latest-stable.zip" -d "$ROOT/wp-content/plugins/"
  "${WP[@]}" plugin activate woocommerce --quiet
  "${WP[@]}" option update woocommerce_currency EUR --quiet
  "${WP[@]}" option update woocommerce_default_country NL --quiet
  "${WP[@]}" option update woocommerce_manage_stock yes --quiet
  "${WP[@]}" option update woocommerce_hide_out_of_stock_items yes --quiet
  "${WP[@]}" option update woocommerce_coming_soon no --quiet
  "${WP[@]}" option update woocommerce_onboarding_profile '{"skipped":true}' --format=json --quiet || true
  # Bank transfer as a payment method so checkouts can complete in tests.
  "${WP[@]}" option update woocommerce_bacs_settings '{"enabled":"yes","title":"Bankoverschrijving"}' --format=json --quiet
  cat > "$ROOT/router.php" <<'PHP'
<?php
// Router for `php -S`: serve files, send everything else to WordPress.
$path = parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
if ( $path !== '/' && file_exists( __DIR__ . $path ) && ! is_dir( __DIR__ . $path ) ) {
	return false;
}
if ( is_dir( __DIR__ . $path ) && file_exists( __DIR__ . rtrim( $path, '/' ) . '/index.php' ) ) {
	$_SERVER['SCRIPT_NAME'] = rtrim( $path, '/' ) . '/index.php';
	require __DIR__ . rtrim( $path, '/' ) . '/index.php';
	return true;
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
require __DIR__ . '/index.php';
PHP
fi

ln -sfn "$PLUGIN_DIR" "$ROOT/wp-content/plugins/dsb-store-manager"
"${WP[@]}" plugin activate dsb-store-manager
echo "Site ready: $ROOT  (db $DB)  — serve with: $(dirname "$0")/serve-wp.sh $NAME $PORT"
echo "wp-cli:     php $CACHE/wp-cli.phar --allow-root --path=$ROOT <command>"
