# Putting the theme on dripstorebro.com

The live shop runs on Hostinger. Everything happens over SSH with
`server.sh`, which runs **on the server** and installs straight from this
(public) GitHub repository at a pinned commit. Nothing is built on the server:
the compiled CSS, fonts and images are committed in `wp-theme/dsb-theme/`.

## Once: SSH access

hPanel → Advanced → SSH Access: enable SSH and add the public key of the
computer that connects (`~/.ssh/id_ed25519.pub`). Note the host, port
(usually 65002) and user (`u123456789`). Never put a password in a script.

```bash
ssh -p 65002 u123456789@<server-ip>
```

## Each deploy

On the server (replace `<commit>` with the full commit id to deploy):

```bash
mkdir -p ~/dsb-deploy && curl -fsSL https://raw.githubusercontent.com/pieterwrld/dsb-theme/<commit>/wp-theme/deploy/server.sh -o ~/dsb-deploy/server.sh
```

```bash
bash ~/dsb-deploy/server.sh check
```

```bash
bash ~/dsb-deploy/server.sh backup
```

Copy the backup to your own computer (run this on your computer):

```bash
scp -P 65002 -r u123456789@<server-ip>:dsb-backups/<stamp> ~/dsb-backups/
```

```bash
bash ~/dsb-deploy/server.sh install <commit>
```

First time only — let administrators see the new theme while customers keep the old one:

```bash
bash ~/dsb-deploy/server.sh preview on
```

Log in at `/wp-admin` and walk the shop: homepage, a collection, a product,
add to cart, the cart drawer, checkout up to the payment step. Then:

```bash
bash ~/dsb-deploy/server.sh activate-plugin
```

```bash
bash ~/dsb-deploy/server.sh switch
```

Something wrong? Back to the previous theme in one step (it stays installed):

```bash
bash ~/dsb-deploy/server.sh rollback
```

Later deploys are `install <commit>` only: the theme updates in place and the
previous copy is kept under `~/dsb-deploy/releases/`.

## Without SSH: upload in wp-admin

When the server can't be reached over SSH, the same install works from
wp-admin. It takes a few minutes and needs an administrator account.

1. hPanel → Websites → Backups: make a backup first.
2. Build both zips: `node wp-theme/build.mjs --zip` writes
   `wp-theme/dist/dsb-theme.zip` and `wp-theme/dist/dsb-store-manager.zip`.
3. Plugins → Add New → Upload Plugin → `dsb-store-manager.zip` → Activate.
   The next admin page records WooCommerce's current image sizes
   (`includes/modules/theme-switch.php`), like `install` does over SSH.
4. Appearance → Themes → Add New → Upload Theme → `dsb-theme.zip`. Don't
   activate yet: **Live Preview** shows the new theme to you alone.
5. Appearance → Themes → DripStoreBro → Activate, then LiteSpeed Cache →
   Purge All (admin bar).

Rollback: Appearance → Themes → Ecomus → Activate, then Purge All again.
A later version: upload the new `dsb-theme.zip` the same way and choose
"Replace current with uploaded".

## Updates without SSH or zips: the deploy key

Once the theme and plugin are installed, later versions go live straight from
this repository through the plugin's **Updates** page
(`includes/modules/deploy.php`). No SSH, no uploads.

Once: an administrator opens DSB Store Manager → Updates → **Sleutel maken**
and pastes the key into the secure form Claude shows (it is stored in the
session's environment and sent as `X-DSB-Deploy-Token`, never in chat or in
this repository). Revoking the key on the same page turns deploying off.

Each update, after the commit is pushed to the allowed branch:

```bash
curl -s https://dripstorebro.com/wp-json/dsb/v1/deploy
```

```bash
curl -s -X POST https://dripstorebro.com/wp-json/dsb/v1/deploy -H 'Content-Type: application/json' -d '{"sha":"<full commit>","targets":["plugin","theme"]}'
```

The site checks that the commit is the head of the allowed branch, downloads
it from GitHub, extracts only the theme and plugin folders, refuses anything
whose PHP does not parse, swaps the folders, loads the home page, `/merken/`,
a product page, the storefront route and admin-ajax, and puts the previous
version back by itself on a server error. The last three versions of each are
kept; `POST /wp-json/dsb/v1/deploy/rollback {"targets":["theme"]}` (or the
Terugzetten buttons) restores one. Empty folders are not in a git archive:
the theme's `woocommerce/` and the plugin's `languages/` hold no files.

## What switching does and doesn't do

- `switch` activates `dsb-theme`, removes the preview, flushes the object
  cache and purges LiteSpeed. The old theme (Ecomus) stays installed;
  Elementor and the other plugins stay active (plain pages may use them).
- **Ecomus Addons is paused by the switch** (DSB Store Manager,
  `modules/theme-switch.php`), however the theme is activated: wp-admin,
  WP-CLI or `server.sh`. The plugin builds its widgets and its product layout
  on the Ecomus theme's own classes; with any other theme active, a page that
  holds one of its widgets ends in a fatal error (the cart page,
  `/shop-cart/`, does). Its settings and data stay. Switching back to Ecomus
  turns it on again; both steps are logged (type `theme`). Turned on by hand
  while `dsb-theme` is active, it gets an admin notice.
- With the deploy key the switch needs no wp-admin: `POST /dsb/v1/deploy/theme`
  with `{"theme":"dsb-theme"}` switches, purges the caches and checks home,
  brands, a product, the cart and the storefront API. When a check fails,
  Ecomus is switched on again at once (Ecomus Addons with it). The same route
  with `{"theme":"ecomus"}` switches back by hand.
- The preview (`?dsb-preview=1` with the deploy key) leaves Ecomus Addons out
  of the request as well, so it shows the shop as it is after the switch. A
  fatal error in the preview shows its message to the key holder.
- `install` (while the old theme is still active) records WooCommerce's
  current image sizes in the `dsb_wc_image_sizes` option, and `dsb-theme`
  reports exactly those. Without that, WooCommerce would regenerate every
  product image after the switch and resize on the fly until done.
- The theme writes no rewrite rules and changes no product, order or page.
  Widgets of the old theme come back when it is reactivated.
- `inc/compat.php` keeps the page builder's and the WhatsApp chat plugin's
  front-end files off the theme's own templates, puts the theme's template
  back where a builder plugin swaps in its own, and drops files that plugins
  load from the active theme's folder that this theme does not have.
