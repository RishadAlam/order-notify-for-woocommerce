# WordPress.org directory assets

These files are the marketing assets for the WordPress.org plugin directory. They
live in `.wordpress-org/` and are **deliberately excluded from the distributable
plugin ZIP** (see `scripts/build-zip.sh`). When you publish via SVN, commit them to
the repository's top-level `/assets/` directory.

## Files

| File                  | Size     | Status                                   |
| --------------------- | -------- | ---------------------------------------- |
| `icon-256x256.png`    | 256×256  | Placeholder — replace with final artwork |
| `icon-128x128.png`    | 128×128  | Placeholder — replace with final artwork |
| `banner-1544x500.png` | 1544×500 | Placeholder — replace with final artwork |
| `banner-772x250.png`  | 772×250  | Placeholder — replace with final artwork |

The icon/banner here are simple, on-brand placeholders generated during the build
(WhatsApp green, chat-bubble + check motif). **Replace them with professionally
designed artwork before submitting to the directory.**

## Screenshots — ACTION REQUIRED

`readme.txt` references three screenshots that are **not yet captured**. Add them
here as `screenshot-1.png`, `screenshot-2.png`, `screenshot-3.png`, matching the
order of the `== Screenshots ==` section in `readme.txt`:

1. **General settings** — WooCommerce → Order Notify → General tab (Meta API
   credentials + Test connection).
2. **Message Templates** — the Templates tab (editable templates + placeholders).
3. **Logs** — the Logs tab (per-order delivery status).

To capture them: run `pnpm build`, activate the plugin on a WooCommerce site, open
each tab under **WooCommerce → Order Notify**, and screenshot it.

## Note on the WhatsApp trademark

"WhatsApp" and "WA" are restricted terms and must not appear in the plugin **name**
or **slug** (this is why the plugin is named _Order Notify for WooCommerce_). The
term may still be used in the **description**, screenshots and these marketing
assets to explain what the plugin does.
