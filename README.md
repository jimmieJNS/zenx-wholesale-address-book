# zenX Wholesale Address Book (v1.0.0)

Wholesale customers get a larger address book (default 100 entries) while retail customers keep Configuration > Maximum Values > Address Book Entries. Requires a wholesale-pricing add-on that provides the `customers.customers_whole` tier column and the `WHOLESALE_PRICING_CONFIG` setting; without it the plugin is inert (guarded, no errors) and everyone keeps the store-wide limit.

Requirements: Zen Cart 2.2.0–2.2.2, PHP 8.x. Encapsulated plugin — no core files are edited.

## Install

1. Back up your store files and database.
2. Unzip the package and copy the `JnsWholesaleAddressBook` folder into your store so the plugin files sit at exactly `zc_plugins/JnsWholesaleAddressBook/v1.0.0/` (i.e. `zc_plugins/JnsWholesaleAddressBook/v1.0.0/manifest.php` must exist). Do not copy the `admin/` or `catalog/` folders into your store root — encapsulated plugins load from `zc_plugins/` only.
3. In Zen Cart admin go to **Modules > Plugin Manager**, find **zenX Wholesale Address Book** (v1.0.0), and click **Install**, then make sure it shows as enabled/installed.
4. Grant the plugin's admin page (if any) to other admin profiles under Admin Access if needed; the superuser profile is granted automatically.

## Configure

Configuration > zenX Wholesale Address Book: `JNS_WHOLESALE_ADDRESS_BOOK_ENABLED` (default 1) and `JNS_WHOLESALE_ADDRESS_BOOK_MAX` (default 100, total entries including the primary address).

## Upgrade

1. Back up files and database.
2. Copy the new version folder alongside the old one (`zc_plugins/JnsWholesaleAddressBook/<new-version>/`), then in **Modules > Plugin Manager** install/upgrade to the new version. Do not uninstall first — uninstalling removes settings (see below).
3. After Plugin Manager shows the new version installed, the old version folder may be deleted.
4. Reinstalling this same version (v1.0.0): replace the files in `zc_plugins/JnsWholesaleAddressBook/v1.0.0/` and re-run Install in Plugin Manager if prompted; existing data and settings are preserved (installers are idempotent and never overwrite existing configuration values).

## Uninstall

In **Modules > Plugin Manager**, click **Uninstall** for zenX Wholesale Address Book, then optionally delete the `zc_plugins/JnsWholesaleAddressBook/v1.0.0/` folder. No core files were edited, so nothing else needs reverting.

### Data retained on uninstall

No plugin tables; customer address book entries are core data and are kept. Both `JNS_WHOLESALE_ADDRESS_BOOK_*` keys are removed; the `zenX Wholesale Address Book` configuration group remains.

## Purge (delete retained data permanently)

Only do this after uninstalling, with a fresh database backup. In the SQL below replace `<DB_PREFIX>` with your store's table prefix from `includes/configure.php` (`DB_PREFIX`, often empty — then just remove the placeholder).

```sql
DELETE FROM `<DB_PREFIX>configuration` WHERE configuration_key LIKE 'JNS_WHOLESALE_ADDRESS_BOOK_%';
DELETE FROM `<DB_PREFIX>configuration_group` WHERE configuration_group_title = 'zenX Wholesale Address Book';
```

Also remove any leftover admin-page rows if present: `DELETE FROM `<DB_PREFIX>admin_pages` WHERE page_key LIKE 'toolsJns%';` — only for this plugin's page key, and only if you are sure no other zenX plugin uses it.

## External services

None. No external service, API, or network call.

## Notes

No core files are edited; the limit is pre-defined for wholesale sessions on address/checkout pages and enforced server-side via notifiers.

## License

GPL-2.0 — see LICENSE.
