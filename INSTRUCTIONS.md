# zenX Wholesale Address Book — Instructions

Version v1.0.0 · Requires Zen Cart 2.2.0, 2.2.1 or 2.2.2 · Author: zenX

## What it does

Wholesale customers get a larger address book, while retail customers keep the store-wide limit. Customers with a wholesale tier set (`customers_whole`) get the wholesale maximum (default 100 entries); everyone else keeps the store-wide **Maximum Values > Address Book Entries** limit (default 5). Contractors can save a ship-to address per job site without raising the limit for everyone.

## Requirements

Zen Cart 2.2.x only. Your store must use the `customers_whole` wholesale tier field to mark wholesale customers. No other plugin required.

## Install

1. In your Zen Cart admin, go to **Modules > Plugin Manager**.
2. If the plugin is already listed, skip to step 4. Otherwise, upload the
   plugin folder (`JnsWholesaleAddressBook`) into your store's
   `zc_plugins/` directory, keeping the version folder inside it
   (`zc_plugins/JnsWholesaleAddressBook/v1.0.0/`).
3. In **Modules > Plugin Manager**, find the plugin in the list and click
   **Install**. The installer creates the tables and settings it needs.
4. If your admin profile does not see the new menu item, go to
   **Admin > Admins > Admin Profiles**, edit your profile, and tick the
   new page.
5. Test on a copy of your store first if you can, and take a backup
   (files + database) before installing any plugin.

## Uninstall

Go to **Modules > Plugin Manager**, select the plugin and click
**Uninstall**. Uninstalling removes the plugin's files from the store
and its admin pages. Check the plugin's own notes below for anything
it stores in the database that uninstalling does or does not remove.

## Configure

Settings live in admin configuration (keys start with `JNS_WHOLESALE_ADDRESS_BOOK_`):
- **Wholesale Address Book Enabled**.
- **Wholesale Address Book Max** — default 100 entries.

The retail limit is the core setting **Configuration > Maximum Values > Address Book Entries** (default 5) — this plugin does not change it.

## How to use it

1. Mark a customer as wholesale (set their `customers_whole` tier) in the customer record.
2. That customer can now save up to the wholesale maximum of addresses in their address book, one per job site if they like.
3. Retail customers are unaffected.

Day to day: nothing to do per order. Set the tier when you set up a wholesale account.

## Notes and conflicts

If a customer is not marked wholesale, they keep the retail limit even if you raise the wholesale maximum.
## Tested on a clean store

Test-installed Dec 11, 2026 on a fresh Zen Cart 2.2.2 store with only the demo catalog. The wholesale limit originally never applied: the plugin read the customer id from the raw session record, but Zen Cart stores session data base64-encoded, so the lookup never matched. Fixed: the session value is now base64-decoded before the lookup. Verified end to end: a wholesale-tier customer saved 8 addresses, past the retail limit of 5. Note: the plugin also needs your store's wholesale pricing setting turned on (`WHOLESALE_PRICING_CONFIG` must not be `false`) — on a store where wholesale pricing is off, the wholesale limit does not apply.

---
*zenX plugin for Zen Cart. Install on a test copy of your store first, and keep a backup.*
