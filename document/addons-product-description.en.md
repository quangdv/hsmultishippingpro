# PrestaShop Addons Product Listing — English

## Product Title (Addons Display Name)
`Multi-Address Shipping, Split Orders & Multiple Carriers`

## Short Description / Summary (Addons field)
Let customers ship each product—or split quantities—to separate delivery addresses with per-address carriers, individual order notes, and one single checkout payment. Automatically creates linked sub-orders sharing one reference.

*(229 characters — fits PrestaShop Addons summary limit cleanly.)*

---

## SEO Metadata
- **Meta Title (57 chars):** `Multi-Address Shipping & Split Orders Module | PrestaShop`
- **Meta Description (155 chars):** `Let customers ship products to multiple addresses, split quantities, pick carriers & add notes per destination in one checkout for PrestaShop 1.7, 8 and 9.`
- **Suggested Keywords:** `multi-address shipping`, `multi shipping`, `ship to multiple addresses`, `split order`, `multiple carriers`, `per-address delivery notes`, `multiple delivery addresses`, `prestashop 9`

---

## Full Description (Copy-paste into PrestaShop Addons "Description")

Bring back the familiar PrestaShop 1.6 multi-address shipping experience—modernized for **PrestaShop 1.7, 8, and 9**. With **Multi-Address Shipping, Split Orders & Multiple Carriers** (*Multi Shipping Pro*), shoppers can send every item in a single cart to a different delivery address, split quantities across recipients, choose a shipping carrier and delivery note for each destination, and complete everything with **one combined payment**.

Perfect for **gift stores, florists, gourmet food & wine shops, holiday hampers, corporate gifting, and B2B stores** shipping to multiple branches or offices.

### What Your Customers Can Do
1. **Enable multi-address delivery in one click** — from the shopping cart footer or directly inside Checkout Step 2 (*Addresses*).
2. **Assign a separate delivery address per product** — clear product matrix positioned right above the Continue button, with thumbnails on every row (including duplicated/split lines).
3. **Duplicate or split quantities effortlessly** — select *"Ship to multiple addresses"* right from the address dropdown even when quantity is **1**, split existing units when quantity is **2+**, adjust quantities inline with **− / +** steppers, or remove extra lines cleanly with a single click.
4. **Choose a shipping carrier per destination** — familiar PrestaShop Classic-style carrier cards grouped per delivery address (for example, *Click & Collect* for home and *Courier* for the office), with live shipping total recalculation.
5. **Add separate delivery notes per order** — each destination address gets its own auto-saved note field. Notes never leak or mix across shipments.
6. **Pay once, track every shipment** — one single checkout payment automatically generates linked sub-orders sharing the exact same order reference. Customers can review and switch between all related shipments from Order Confirmation and Order History.

---

## What Your Merchants Will Love (Benefits)
- **Higher average order value (AOV)** — customers stop abandoning large multi-recipient carts when they no longer have to place separate repetitive orders.
- **Zero fulfillment mix-ups** — each sub-order keeps its own recipient address, carrier, shipping cost, invoice/delivery slip, and dedicated delivery note.
- **Unified accounting & support** — all split sub-orders share a single order reference and appear together in the Back Office **Multi-Address Order Group** panel for one-click navigation.
- **Fast setup & live health checks** — configure all 5 storefront options under **Shipping → Multi Shipping Pro** with a built-in override status banner.
- **Clean, minimal footprint** — uses only **1 lightweight Cart override** and dedicated database tables without altering PrestaShop core tables.
- **Ready for international stores** — includes complete translations in **5 languages**: English, French, German, Italian, and Spanish.

---

## Features List (Addons field)
- Multi-address delivery toggle in the **Shopping Cart footer** (AJAX save) and **Checkout Addresses** step.
- Per-product delivery address assignment matrix with **product thumbnails**, inline **− / + quantity steppers**, and red trash **Remove** action.
- Smart address dropdown including **"Create a new address"** and **"Ship to multiple addresses"** (works even at quantity 1).
- Automatic line merging when duplicate rows for the same product and variant point to the same address.
- **Split 1 existing unit** action when quantity is 2 or more (controllable from Back Office).
- **Per-address carrier selection** styled natively for PrestaShop Classic, with live shipping cost recalculation and missing-carrier checkout protection.
- **Per-order auto-saved delivery notes** attached strictly to each sub-order as native PrestaShop customer messages and customer threads (automatically hides the single global comment box when active).
- **Single combined payment** creating linked sub-orders sharing the exact same order reference, with accurate per-order taxes and shipping totals.
- **Order Confirmation** breakdown table showing Order ID, delivery address, carrier, products, note, shipping fee, and total per shipment.
- **Customer Order Detail** *Related Shipments* panel with *Viewing* badge and one-click links to sibling sub-orders.
- **Back Office Order Group** panel displaying all linked sub-orders, live order status badges, individual notes, and quick sibling navigation.
- Dedicated Back Office menu tab: **Shipping → Multi Shipping Pro** with live override health check banner (Green / Yellow / Red) and 5 simple toggles:
  - Enable Multi Shipping (master switch)
  - Enable by default for new carts
  - Show toggle on Shopping Cart page
  - Show address assignment in Checkout
  - Allow splitting product quantities
- Production-optimized, lightweight frontend JavaScript and scoped CSS with zero core template modifications.
- Built-in translations for **EN, FR, DE, IT, and ES**.

---

## Compatibility & Important Notes
- **PrestaShop Compatibility:** PrestaShop **1.7.0 – 1.7.8**, **8.x**, and **9.x** (including 9.2).
- **PHP Compatibility:** PHP **7.2 – 8.4**.
- **Requirements:** PrestaShop overrides must be enabled (*Advanced Parameters → Performance → Disable all overrides: No*).
- **Checkout & Theme Compatibility:** Built for PrestaShop's **standard multi-step checkout** and **Classic / Classic-based themes** (desktop & mobile responsive). Third-party **One-Page Checkout** modules or heavily customized checkout themes are not supported out of the box and may require integration adjustments.
- **Existing Overrides:** If your store already has a custom `override/classes/Cart.php`, please review and merge it before deploying to production.
- **Multistore / Logged-In Customers:** Customers must be signed in with saved delivery addresses to assign multiple destinations.
