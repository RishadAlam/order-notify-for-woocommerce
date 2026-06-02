# Pro Build Plan — Order Notify for WooCommerce (Premium)

Build spec for the **premium** version of _Order Notify for WooCommerce_. The free
plugin (this repo) ships on WordPress.org; the premium tier is sold via **Freemius**.
This plan extends the existing HookStack-based codebase — it does **not** start from
scratch. Hand this file to an agent (or follow it) to implement Pro.

## 0. Distribution model

Single codebase, Freemius freemium:

- The **same plugin** powers free and premium. Premium-only code is gated at runtime
  by the Freemius license check, not by a separate plugin.
- Free build → WordPress.org (no premium code paths active).
- Premium build → Freemius (premium features unlocked for licensed sites).
- Pricing (from the original brief): **$39/yr** single site · **$79/yr** 5 sites ·
  **$149/yr** unlimited. 14-day trial, no card.
- Payout: Freemius → Payoneer → Bangladesh bank.

## 1. Freemius integration

1. Add the Freemius SDK to `freemius/` (downloaded; **not** committed to the WP.org SVN
   trunk build — exclude from `scripts/build-zip.sh` for the free zip, include for the
   premium zip via a build flag).
2. Initialise in the main file **before** the container boots:
    ```php
    function onfw_fs() {
        global $onfw_fs;
        if ( ! isset( $onfw_fs ) ) {
            $onfw_fs = fs_dynamic_init( array(
                'id'             => 'YOUR_FREEMIUS_ID',
                'slug'           => 'order-notify-for-woocommerce',
                'type'           => 'plugin',
                'public_key'     => 'pk_YOUR_PUBLIC_KEY',
                'is_premium'     => false,
                'has_paid_plans' => true,
                'trial'          => array( 'days' => 14, 'is_require_payment' => false ),
                'menu'           => array( 'slug' => 'order-notify-for-woocommerce', 'parent' => array( 'slug' => 'woocommerce' ) ),
            ) );
        }
        return $onfw_fs;
    }
    onfw_fs();
    do_action( 'onfw_fs_loaded' );
    ```
3. Wrap the SDK + init so the free WP.org build runs cleanly when `freemius/` is absent
   (the existing autoloader-missing guard pattern).
4. Add a **`License` service** (`src/Services/License.php`) bound as a singleton:
   `is_premium(): bool` → `function_exists( 'onfw_fs' ) && onfw_fs()->can_use_premium_code()`.
   Everything premium asks `License::is_premium()` — keep the Freemius dependency behind
   this one seam so the rest of the code stays framework-pure and unit-testable (mock it).

## 2. Premium features → framework primitives

### 2.1 All order-status triggers (the 5 currently "coming soon")

- In `WooCommerceServiceProvider::boot()`, when `License::is_premium()` is true, register
  the additional hooks routed to new `OrderNotifier` methods:
    - `woocommerce_order_status_processing` → `order_processing`
    - `woocommerce_order_status_completed` → `order_completed`
    - `woocommerce_order_status_cancelled` → `order_cancelled`
    - `woocommerce_order_status_refunded` → `order_refunded`
    - shipped: hook the shipping plugin's status or a custom `wc-shipped` status → `order_shipped`
- `TemplateEngine` already defines defaults + labels for all 7 triggers. Premium unlocks
  editing of the 5 (the Templates UI `premium` flag flips to editable when licensed —
  drive it off `License::is_premium()` in the `templates` REST payload).
- `TemplatesController::update()` must accept the premium trigger keys only when licensed
  (extend the whitelist from `free_triggers()` to all triggers behind the license check).

### 2.2 Multiple admin notification numbers

- Settings: `order_notify_for_woocommerce_admin_phones` (array, premium). Keep the single
  `admin_phone` for free.
- `OrderNotifier::maybe_notify_admin()` loops all numbers when licensed.
- Add a repeatable-field UI on the General tab (premium-gated).

### 2.3 Send scheduling / delay

- Settings: per-trigger delay (minutes).
- On dispatch, when a delay is set, enqueue instead of sending immediately:
  store a `pending` Log row + `wp_schedule_single_event( time()+delay, 'onfw_send_queued', [log_id] )`.
- Cron handler resolves the queued Log, sends via `WhatsAppApi`, updates status.
- Register the cron action in a provider `boot()`; clear scheduled events on deactivation
  (extend `Plugin::deactivate`).

### 2.4 Unlimited log + filters + CSV export

- Add `QueryBuilder::offset(int)` (generalize, bound as `%d`, like `limit()`) + a
  `count()` method (`SELECT COUNT(*)` reusing `compile_wheres`) — same prepared-statement
  discipline. Add unit tests mirroring the existing QueryBuilder tests.
- `LogsController::index()`: when licensed, accept `page`, `per_page`, `status` params
  (validated via a `ListLogsRequest` FormRequest) and return paginated results + total;
  free stays capped at 50.
- New `GET logs/export` route → `LogExporter` service streams a CSV
  (`fputcsv` to `php://output`, proper `Content-Disposition`), gated `nonce` + `can:manage_woocommerce`
    - `License::is_premium()`.

### 2.5 Multisite support

- Network-activation aware activation: run the `Migrator` per-site (`get_sites()` loop) on
  network activate, and on `wp_initialize_site` for new sites.
- Option reads/writes stay per-site (default) unless a network-settings toggle is added.

## 3. Admin UI (premium)

- Reuse the React SPA. Gate premium controls behind a `premium: boolean` field added to the
  `settings` REST payload (from `License::is_premium()`).
- Replace "Premium — coming soon" badges with live, editable controls when licensed.
- Add an "Upgrade" notice (Freemius) only on the plugin's own page (never site-wide).

## 4. Security / standards (unchanged)

- Every new REST route: `nonce` + `can:manage_woocommerce` (+ license check for premium-only).
- All SQL through the Model/QueryBuilder (prepared). New `offset`/`count` keep `%i/%s/%d`.
- Escape output, i18n with the `order-notify-for-woocommerce` text domain, ABSPATH guard.
- No premium feature should fatal when the license lapses — degrade to free behaviour.

## 5. Tests

- `License` service (mocked Freemius seam): premium on/off.
- New triggers fire only when licensed (provider boot with mocked `License`).
- `QueryBuilder::offset()` + `count()` prepared-SQL assertions.
- `LogExporter` CSV shape.
- Scheduling: queued Log row created + cron event scheduled (mock `wp_schedule_single_event`).
- Keep `composer qa` + `pnpm qa` green; cover license-denied + nonce-missing paths.

## 6. Build + QA

- Two build targets: free zip (no `freemius/`, premium code paths inert) and premium zip
  (with `freemius/`). Parameterise `scripts/build-zip.sh` (`--premium`).
- Run Plugin Check on the **free** artifact → must stay `0 errors / 0 warnings`
  (Freemius is excluded from the free build; do not let premium-only files trip the free check).
- Premium artifact is delivered through Freemius, not WP.org.

## 7. Acceptance criteria

- Licensed site: all 7 triggers send; multiple admin numbers; per-trigger delay honoured;
  log paginates + filters + exports CSV; multisite migrations run per-site.
- Unlicensed/free: identical to today (2 triggers, single admin number, 50-row log, no export).
- `composer qa` + `pnpm qa` green; free Plugin Check still clean.

## 8. Open items for the owner

- Create the Freemius product; obtain **Plugin ID** + **public key**; drop into the init.
- Decide the "shipped" trigger source (WooCommerce has no core shipped status — depends on a
  shipping/tracking plugin or a custom status).
- Confirm trial length + plan tiers in Freemius match the pricing above.
