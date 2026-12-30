# zenX Wholesale Address Book — Instructions

## What it does

Wholesale customers (a `customers_whole` tier set on the customer)
get a larger address book — default **100 entries** — while retail
customers keep the store-wide limit in
Configuration > Maximum Values > Address Book Entries (default 5).
Built for contractors who need a saved ship-to address per job site.

## Requirements

- Zen Cart 2.0.0, 2.0.1, 2.1.0, 2.2.1, 2.2.2 or 2.2.3.
- Wholesale pricing enabled (Configuration > Wholesale Pricing) and
  wholesale tiers assigned to the customers who should get the
  larger limit. With wholesale pricing off, nobody gets the raised
  limit.

## Install

1. Tools > Plugin Manager, find "zenX Wholesale Address Book",
   click Install.
2. Configuration > zenX Wholesale Address Book: check
   **Wholesale Address Book Limit Enabled** (default on) and
   **Wholesale Maximum Address Book Entries** (default 100,
   includes the primary address).
3. No core or template edits. An encapsulated `extra_configures`
   file pre-defines the address-book limit for logged-in wholesale
   customers on address/checkout pages, and an observer rejects
   new entries at the effective limit (closing the direct-POST
   bypass).

## Disable / uninstall

- Disabling the plugin in Plugin Manager turns the raised limit
  off; everyone falls back to the store-wide limit. Saved
  addresses are not deleted.
- Uninstalling removes the admin page and the
  `ZENX_WHOLESALE_ADDRESS_BOOK_*` settings. Saved addresses stay.

## License

GNU General Public License v2.0. See LICENSE.

## v1.0.3 (2026-12-23)

Zen Cart 2.0.0-2.2.3 compatibility: installer configuration key writes/deletes wrapped for 2.0.0 (no ScriptedInstallHelpers); wholesale pricing columns/constants already exist in 2.0.0 core.


## v1.0.4 (2026-12-30)

- Direct-access guards: opening a plugin PHP file by its web address now shows "Illegal Access" instead of a server error.
- Uninstall now removes the plugin's Configuration section once its settings are deleted (a shared section is kept while another plugin still uses it), so no empty section is left behind.
