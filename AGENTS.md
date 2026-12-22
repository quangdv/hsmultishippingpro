# hsmultishippingpro

Multi-address shipping module for PrestaShop 1.7, 8, and 9 by PrestaMonster.

## Project conventions

- Source tree lives under `src/hsmultishippingpro/`.
- Keep all text files using LF line endings.
- Ensure every directory inside `src/hsmultishippingpro/` contains a standard PrestaShop `index.php` redirect guard.
- Never commit or package runtime-generated `config.xml`.
- Keep PHP compatible with PHP 7.2 through PHP 8.4 (avoid PHP 8-only syntax in runtime files).
- Avoid arbitrary `!important` in CSS; scope rules under `.hsms-*` selectors.
- Use minimal overrides: only `override/classes/Cart.php`, delegating all logic to `HsMsCartService`.
- Write `changelog.txt` entries in plain, non-technical English for merchants.
- Edit Front Office JavaScript sources under `webpack/dev/js/`, then rebuild `src/hsmultishippingpro/views/js/front.js` via `webpack/1_webpack.bat` (watch mode) or `npm run build` inside `webpack/` (use `webpack/2_mklink.bat` to hard-link `views/js/front.js` to `webpack/build/js/front.js`).

## Naming conventions (strictly enforced)

- **Variables, parameters, and class/static properties**: `snake_case` ONLY (e.g. `$id_cart`, `$id_product`, `$id_address_delivery`, `$package_list_cache`, `address_id`, `form_data`). Never use `camelCase` except where required by PrestaShop core override signatures (e.g. `$keepOrderPrices` in `override/classes/Cart.php`).
- **Methods & functions**: `camelCase` (e.g. `syncCartAllocations()`, `hookActionValidateOrder()`, `saveAddressNote()`).
- **Classes**: `PascalCase` with module prefix `HsMs` / `HsMultiShippingPro`.
- **Constants**: `UPPER_SNAKE_CASE` (e.g. `CONFIG_ENABLED`, `CLASS_ADMIN_TAB`).
- **Database tables & columns**: `snake_case` (`hsms_cart_state`, `hsms_cart_allocation`, `hsms_cart_note`).

## Shared module harness

- Run `node D:/Modules/harness/scripts/harness.mjs init --module hsmultishippingpro` and `status --module hsmultishippingpro`.
- Read/update this module's records under `D:/Modules/harness/modules/hsmultishippingpro/`.
- Run `node D:/Modules/harness/scripts/harness.mjs verify --module hsmultishippingpro --mode STANDARD` and `end-session --module hsmultishippingpro --mode STANDARD` before reporting completion.
- Run business contract tests in `tests/` alongside syntax verification.

<!-- shared-prestashop-harness -->
## Shared module harness

Read the shared workflow at `D:/Modules/harness/README.md` before starting work. This repository keeps its own coding rules above; the shared workflow supplies session continuity and verification.

- Run `node D:/Modules/harness/scripts/harness.mjs init --module hsmultishippingpro` and `status --module hsmultishippingpro`.
- Read/update this module's records under `D:/Modules/harness/modules/hsmultishippingpro/` (current_state, session_handoff, progress, change_queue).
- Run `node D:/Modules/harness/scripts/harness.mjs verify --module hsmultishippingpro --mode STANDARD`, then `end-session --module hsmultishippingpro --mode STANDARD` before reporting completion.
- Baseline STANDARD checks syntax only. Add module-owned business checks for affected behavior; do not claim installed-shop, browser or release acceptance from syntax checks. FULL stays BLOCKED until an adapter defines it.
- Preserve existing edits. Save all modified/new text with LF. Do not commit or deploy automatically.
