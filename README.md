# zenX Wholesale Address Book

Wholesale customers (a `customers_whole` tier is set on the customer)
get a larger address book — default **100 entries** — while retail
customers keep the store-wide limit in
Configuration > Maximum Values > Address Book Entries (default 5).
Built for contractors who need a saved ship-to address per job site.

## Settings

Configuration > zenX Wholesale Address Book:

- **Wholesale Address Book Limit Enabled** (default on)
- **Wholesale Maximum Address Book Entries** (default 100, includes
  the primary address)

## How it works

- An encapsulated `extra_configures` file runs before Zen Cart defines
  configuration constants. For a logged-in wholesale customer on
  address/checkout pages it pre-defines `MAX_ADDRESS_BOOK_ENTRIES` to
  the wholesale maximum, so core address-book, checkout address, and
  One-Page Checkout screens all use the raised limit with no core or
  template edits. Retail customers fall through to the store-wide
  configuration value.
- An observer hooks the address-book and checkout new-address
  validation notifiers and rejects new entries at the effective
  limit, closing the direct-POST bypass core leaves open.

Requires wholesale pricing to be enabled
(Configuration > Wholesale Pricing) and Zen Cart 2.0.0 through 2.2.3.

Settings are `ZENX_WHOLESALE_ADDRESS_BOOK_*` on fresh installs;
pre-rename `JNS_WHOLESALE_ADDRESS_BOOK_*` rows are dual-read and preserved.

## License

GNU General Public License v2.0. See LICENSE.

## v1.0.3 (2026-12-23)

Zen Cart 2.0.0-2.2.3 compatibility: installer configuration key writes/deletes wrapped for 2.0.0 (no ScriptedInstallHelpers); wholesale pricing columns/constants already exist in 2.0.0 core.


## v1.0.4 (2026-12-30)

- Direct-access guards: opening a plugin PHP file by its web address now shows "Illegal Access" instead of a server error.
- Uninstall now removes the plugin's Configuration section once its settings are deleted (a shared section is kept while another plugin still uses it), so no empty section is left behind.
