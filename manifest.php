<?php
return [
    'pluginVersion' => 'v1.0.4',
    'pluginName' => 'zenX Wholesale Address Book',
    'pluginDescription' => 'Wholesale customers (customers_whole tier set) get a larger address book (default 100 entries) while retail customers keep the store-wide Maximum Values > Address Book Entries limit (default 5). Contractors can save a ship-to address per job site without raising the limit for everyone.',
    'pluginAuthor' => 'zenX',
    'pluginId' => '0',
    'zcVersions' => ['v200', 'v201', 'v210', 'v221', 'v222', 'v223'],
    'changelog' => 'v1.0.4 2026-12-30: direct-access guards on plugin PHP files (typing a plugin file URL now shows Illegal Access instead of a server error); uninstall configuration-group cleanup. v1.0.3 2026-12-23: Zen Cart 2.0.0-2.2.3 compatibility: installer configuration key writes/deletes wrapped for 2.0.0 (no ScriptedInstallHelpers); wholesale pricing columns/constants already exist in 2.0.0 core. No settings or data changes. v1.0.2 2026-12-20: GPL LICENSE and INSTRUCTIONS.md added; no code or settings changes. v1.0.1 2026-12-17: renamed to zenX (ZenxWholesaleAddressBook folder, configZenxWholesaleAddressBook admin page; ZENX_WHOLESALE_ADDRESS_BOOK_* settings dual-read legacy JNS_ keys), with installer migration from the pre-rename registration, admin page and stored setting helpers - settings, tables and data preserved, delete the old plugin folder after installing; v1.0.0 initial release 2026-12-10',
    'github_repo' => '',
    'pluginGroups' => [],
];
