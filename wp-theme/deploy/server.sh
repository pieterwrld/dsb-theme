#!/usr/bin/env bash
# DripStoreBro — put the dsb-theme and DSB Store Manager on the live server,
# preview them, switch, and switch back. Runs ON the web server (Hostinger),
# over SSH:
#
#   bash server.sh check                 versions, active theme, plugins, disk space (changes nothing)
#   bash server.sh backup                database + themes/plugins/mu-plugins → ~/dsb-backups/<stamp>/
#   bash server.sh install <commit>      dsb-theme + dsb-store-manager from GitHub at <commit> into
#                                        wp-content (old copies kept in ~/dsb-deploy/releases/<stamp>/);
#                                        activates nothing
#   bash server.sh preview on|off        administrators see dsb-theme on the front end, customers don't
#   bash server.sh activate-plugin       activate DSB Store Manager
#   bash server.sh switch                dsb-theme for everyone; the old theme stays installed
#   bash server.sh rollback              back to the theme that was active before `switch`
#   bash server.sh status                what is installed and active
#
# WP_ROOT defaults to ~/domains/dripstorebro.com/public_html.
# Backups hold customer data: they stay in the account's home directory
# (outside public_html) and are never committed anywhere.

set -euo pipefail

REPO="pieterwrld/dsb-theme"
WP_ROOT="${WP_ROOT:-$HOME/domains/dripstorebro.com/public_html}"
STATE="$HOME/dsb-deploy"
STAMP="$(date +%Y%m%d-%H%M%S)"
THEMES="$WP_ROOT/wp-content/themes"
PLUGINS="$WP_ROOT/wp-content/plugins"
MU="$WP_ROOT/wp-content/mu-plugins"

say()  { printf '\033[1m%s\033[0m\n' "$*"; }
die()  { printf 'ERROR: %s\n' "$*" >&2; exit 1; }
wpc()  { wp --path="$WP_ROOT" "$@"; }

[ -f "$WP_ROOT/wp-config.php" ] || die "no WordPress at $WP_ROOT (set WP_ROOT)"
command -v wp >/dev/null || die "wp-cli not found"
mkdir -p "$STATE"

purge_caches() {
	wpc cache flush >/dev/null 2>&1 || true
	if wpc litespeed-purge all >/dev/null 2>&1; then say "LiteSpeed cache purged"; else say "LiteSpeed purge not available — purge it in wp-admin"; fi
}

# WooCommerce regenerates every product image when a theme switch changes its
# image sizes. Record the current theme's sizes once, while it is still the
# active one; dsb-theme reports the same sizes (inc/setup.php), so nothing is
# regenerated and every existing thumbnail stays in use.
capture_wc_sizes() {
	if [ "$(wpc option get stylesheet)" = "dsb-theme" ]; then return; fi
	if wpc option get dsb_wc_image_sizes >/dev/null 2>&1; then
		echo "  image sizes recorded earlier: $(wpc option get dsb_wc_image_sizes --format=json)"
		return
	fi
	wpc eval 'if ( ! function_exists( "wc_get_image_size" ) ) { echo "WooCommerce not loaded: sizes not recorded"; return; } $s = array(); foreach ( array( "thumbnail", "single", "gallery_thumbnail" ) as $k ) { $s[ $k ] = wc_get_image_size( $k ); } add_option( "dsb_wc_image_sizes", $s, "", false ); echo "  image sizes recorded: ", wp_json_encode( $s );'
	echo
}

cmd_check() {
	say "PHP";        php -r 'echo PHP_VERSION, PHP_EOL;'
	say "WordPress";  wpc core version
	say "Site";       wpc option get home
	say "Theme";      echo "template=$(wpc option get template) stylesheet=$(wpc option get stylesheet)"
	say "Permalinks"; wpc option get permalink_structure
	say "WooCommerce pages"
	for k in cart checkout myaccount shop; do
		id="$(wpc option get "woocommerce_${k}_page_id" 2>/dev/null || echo '')"
		echo "  $k: $id $( [ -n "$id" ] && wpc post get "$id" --field=post_name 2>/dev/null )"
	done
	say "Active plugins"; wpc plugin list --status=active --fields=name,version --format=csv
	say "Must-use plugins"; ls -1 "$MU" 2>/dev/null || echo "  (none)"
	say "WooCommerce image sizes"
	wpc eval 'if ( function_exists( "wc_get_image_size" ) ) { foreach ( array( "thumbnail", "single", "gallery_thumbnail" ) as $k ) { echo "  $k: ", wp_json_encode( wc_get_image_size( $k ) ), PHP_EOL; } }' 2>/dev/null || true
	say "Disk";       df -h "$HOME" | tail -1; du -sh "$WP_ROOT/wp-content/themes" "$WP_ROOT/wp-content/plugins" 2>/dev/null
	say "Database";   wpc db size --human-readable 2>/dev/null || true
}

cmd_backup() {
	local dest="$HOME/dsb-backups/$STAMP"
	mkdir -p "$dest"; chmod 700 "$HOME/dsb-backups" "$dest"
	say "Database → $dest/database.sql.gz"
	wpc db export - --quiet | gzip -6 > "$dest/database.sql.gz"
	say "Themes, plugins, mu-plugins → $dest/code.tgz"
	local parts=(themes plugins); [ -d "$MU" ] && parts+=(mu-plugins)
	tar -czf "$dest/code.tgz" -C "$WP_ROOT/wp-content" "${parts[@]}"
	echo "template=$(wpc option get template) stylesheet=$(wpc option get stylesheet)" > "$dest/active-theme.txt"
	wpc plugin list --status=active --field=name > "$dest/active-plugins.txt"
	[ -f "$WP_ROOT/.htaccess" ] && cp "$WP_ROOT/.htaccess" "$dest/htaccess.txt"
	gzip -t "$dest/database.sql.gz" && tar -tzf "$dest/code.tgz" >/dev/null
	(cd "$dest" && sha256sum ./* > SHA256SUMS)
	ls -lh "$dest"
	echo "$dest" > "$STATE/last-backup"
	say "Backup OK: $dest"
}

# Copies a directory into place next to the live one, then swaps the two.
place() {
	local from="$1" to="$2" keep="$3"
	rm -rf "$to.new"
	cp -a "$from" "$to.new"
	if [ -e "$to" ]; then mv "$to" "$keep/previous-$(basename "$to")"; fi
	mv "$to.new" "$to"
}

cmd_install() {
	local ref="${1:-}"
	[[ "$ref" =~ ^[0-9a-f]{7,40}$ ]] || die "install needs a commit id (hex)"
	local work="$STATE/releases/$STAMP"
	mkdir -p "$work"
	say "Downloading $REPO@$ref"
	curl -fsSL "https://codeload.github.com/$REPO/tar.gz/$ref" -o "$work/source.tgz"
	tar -xzf "$work/source.tgz" -C "$work"
	local src; src="$(find "$work" -mindepth 1 -maxdepth 1 -type d | head -1)"
	[ -f "$src/wp-theme/dsb-theme/style.css" ] || die "theme missing in $ref"
	[ -f "$src/wp-theme/dsb-theme/assets/css/app.css" ] || die "compiled CSS missing in $ref"
	[ -f "$src/dsb-plugins/dsb-store-manager/dsb-store-manager.php" ] || die "plugin missing in $ref"
	# Development helpers never go on the server.
	rm -rf "$src/dsb-plugins/dsb-store-manager/tests"
	say "PHP syntax check with this server's PHP ($(php -r 'echo PHP_VERSION;'))"
	local bad=0 f
	while IFS= read -r -d '' f; do
		php -l "$f" >/dev/null 2>&1 || { php -l "$f"; bad=1; }
	done < <(find "$src/wp-theme/dsb-theme" "$src/dsb-plugins/dsb-store-manager" -name '*.php' -print0)
	[ "$bad" = 0 ] || die "syntax errors — nothing installed"
	say "Putting the files in place"
	place "$src/wp-theme/dsb-theme" "$THEMES/dsb-theme" "$work"
	place "$src/dsb-plugins/dsb-store-manager" "$PLUGINS/dsb-store-manager" "$work"
	cp "$src/wp-theme/deploy/dsb-preview.php" "$STATE/dsb-preview.php"
	echo "$ref" > "$STATE/installed-ref"
	capture_wc_sizes
	wpc theme list --fields=name,status,version
	say "Installed $ref (nothing activated). Previous copies, if any: $work"
}

cmd_preview() {
	case "${1:-}" in
		on)
			[ -f "$STATE/dsb-preview.php" ] || die "run install first"
			[ -d "$THEMES/dsb-theme" ] || die "dsb-theme not installed"
			mkdir -p "$MU"
			cp "$STATE/dsb-preview.php" "$MU/dsb-preview.php"
			say "Preview ON: logged-in administrators see dsb-theme; customers don't." ;;
		off)
			rm -f "$MU/dsb-preview.php"
			say "Preview OFF" ;;
		*) die "preview on|off" ;;
	esac
}

cmd_activate_plugin() {
	wpc plugin activate dsb-store-manager
	wpc plugin list --name=dsb-store-manager --fields=name,status,version
}

cmd_switch() {
	local t s
	t="$(wpc option get template)"; s="$(wpc option get stylesheet)"
	[ "$s" != "dsb-theme" ] || die "dsb-theme is already active"
	[ -d "$THEMES/dsb-theme" ] || die "dsb-theme not installed"
	echo "$s" > "$STATE/previous-theme"
	say "Previous theme: $s (template $t) — kept installed"
	capture_wc_sizes
	wpc theme activate dsb-theme
	rm -f "$MU/dsb-preview.php"
	purge_caches
	say "dsb-theme is live. Undo with: bash server.sh rollback"
}

cmd_rollback() {
	[ -f "$STATE/previous-theme" ] || die "no previous theme recorded"
	local prev; prev="$(cat "$STATE/previous-theme")"
	wpc theme activate "$prev"
	purge_caches
	say "Back on $prev"
}

cmd_status() {
	echo "installed ref: $(cat "$STATE/installed-ref" 2>/dev/null || echo none)"
	echo "active theme:  $(wpc option get stylesheet)"
	echo "preview:       $( [ -f "$MU/dsb-preview.php" ] && echo on || echo off )"
	echo "previous:      $(cat "$STATE/previous-theme" 2>/dev/null || echo none)"
	echo "last backup:   $(cat "$STATE/last-backup" 2>/dev/null || echo none)"
	wpc plugin list --name=dsb-store-manager --fields=name,status,version 2>/dev/null || true
}

case "${1:-}" in
	check)           cmd_check ;;
	backup)          cmd_backup ;;
	install)         cmd_install "${2:-}" ;;
	preview)         cmd_preview "${2:-}" ;;
	activate-plugin) cmd_activate_plugin ;;
	switch)          cmd_switch ;;
	rollback)        cmd_rollback ;;
	status)          cmd_status ;;
	*) sed -n '2,20p' "$0"; exit 1 ;;
esac
