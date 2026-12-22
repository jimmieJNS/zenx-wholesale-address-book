<?php
use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

class ScriptedInstaller extends ScriptedInstallBase
{
    public static function settingDefs()
    {
        return [
            'ZENX_WHOLESALE_ADDRESS_BOOK_ENABLED' => [
                'Wholesale Address Book Limit Enabled',
                '1',
                'When enabled, wholesale customers (customers_whole tier set) may save up to the wholesale maximum below. Retail customers keep Configuration > Maximum Values > Address Book Entries.',
                'zen_cfg_select_option(array(\'1\', \'0\'), ',
            ],
            'ZENX_WHOLESALE_ADDRESS_BOOK_MAX' => [
                'Wholesale Maximum Address Book Entries',
                '100',
                'Maximum total address-book entries (including the primary address) for wholesale customers. Retail customers are unaffected.',
                null,
            ],
        ];
    }


    /**
     * Rename migration: releases before this version shipped under the
     * legacy plugin folder/identity named in $legacy below; this release
     * ships as ZenxWholesaleAddressBook with zenx_* names throughout. Configuration keys,
     * tables, settings, data and tokens are preserved (dual-read where
     * a stored key still carries the legacy prefix). This removes the
     * legacy plugin registration (plugin_control + versions), moves
     * admin-profile access to the new page key(s), deregisters the
     * legacy admin page(s), and rewrites any stored set_function
     * strings that named legacy helpers. The legacy strings in this
     * one method exist solely to find and migrate them. After
     * installing this version the old plugin folder can be deleted.
     */
    private function migrateRenamedPlugin(): void
    {
        global $db;
        $legacy = ['unique_key' => 'JnsWholesaleAddressBook', 'page_keys' => ['configJnsWholesaleAddressBook' => 'configZenxWholesaleAddressBook'], 'set_function' => []];
        $prefix = defined('DB_PREFIX') ? (string)DB_PREFIX : '';
        $tableExists = function (string $t) use ($db): bool {
            $r = $db->Execute("SELECT COUNT(*) AS c FROM information_schema.TABLES"
                . " WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='" . $db->prepare_input($t) . "'");
            return (int)$r->fields['c'] > 0;
        };
        foreach (['plugin_control', 'plugin_control_versions'] as $suffix) {
            $table = $prefix . $suffix;
            if ($tableExists($table)) {
                $db->Execute("DELETE FROM " . $table
                    . " WHERE unique_key = '" . $db->prepare_input($legacy['unique_key']) . "'");
            }
        }
        $profilesTable = defined('TABLE_ADMIN_PAGES_TO_PROFILES')
            ? TABLE_ADMIN_PAGES_TO_PROFILES : $prefix . 'admin_pages_to_profiles';
        foreach ($legacy['page_keys'] as $oldKey => $newKey) {
            if ($tableExists($profilesTable)) {
                if ($newKey !== '') {
                    $db->Execute("INSERT IGNORE INTO " . $profilesTable . " (profile_id, page_key)"
                        . " SELECT profile_id, '" . $db->prepare_input($newKey) . "' FROM " . $profilesTable
                        . " WHERE page_key = '" . $db->prepare_input($oldKey) . "'");
                }
                $db->Execute("DELETE FROM " . $profilesTable
                    . " WHERE page_key = '" . $db->prepare_input($oldKey) . "'");
            }
            if (function_exists('zen_deregister_admin_pages')) {
                zen_deregister_admin_pages([$oldKey]);
            }
        }
        if (!empty($legacy['set_function'])) {
            $configTable = defined('TABLE_CONFIGURATION')
                ? TABLE_CONFIGURATION : $prefix . 'configuration';
            $rows = $db->Execute("SELECT configuration_id, set_function FROM " . $configTable
                . " WHERE set_function LIKE '%jns%'");
            while (!$rows->EOF) {
                $sf = str_replace(array_keys($legacy['set_function']),
                    array_values($legacy['set_function']),
                    (string)$rows->fields['set_function']);
                if ($sf !== (string)$rows->fields['set_function']) {
                    $db->Execute("UPDATE " . $configTable . " SET set_function = '"
                        . $db->prepare_input($sf) . "' WHERE configuration_id = "
                        . (int)$rows->fields['configuration_id']);
                }
                $rows->MoveNext();
            }
        }
    }

    /** True when a pre-rename legacy JNS_ configuration row exists, so
     *  the installer must not insert a ZENX_ default that would shadow
     *  the merchant's preserved value (dual-read handles the rest). */
    private function zenxLegacyConfigExists(string $key): bool
    {
        global $db;
        if (strpos($key, 'ZENX_') !== 0) return false;
        $legacy = 'JNS_' . substr($key, 5);
        $configTable = defined('TABLE_CONFIGURATION')
            ? TABLE_CONFIGURATION
            : (defined('DB_PREFIX') ? (string)DB_PREFIX : '') . 'configuration';
        $r = $db->Execute("SELECT configuration_id FROM " . $configTable
            . " WHERE configuration_key = '" . $db->prepare_input($legacy) . "' LIMIT 1");
        return !$r->EOF;
    }

    protected function executeInstall()
    {
        $this->migrateRenamedPlugin();
        global $db;
        // Visible configuration group 907: Configuration > zenX Wholesale Address Book.
        $check = $db->Execute("SELECT configuration_group_id FROM " . TABLE_CONFIGURATION_GROUP
            . " WHERE configuration_group_id = 907");
        if ($check->EOF) {
            $db->Execute("INSERT INTO " . TABLE_CONFIGURATION_GROUP
                . " (configuration_group_id, configuration_group_title, configuration_group_description, sort_order, visible)"
                . " VALUES (907, 'zenX Wholesale Address Book', 'Larger address book for wholesale customers', 907, 1)");
        }
        $sort = 10;
        foreach (self::settingDefs() as $key => [$title, $default, $description, $setFunction]) {
            if ($this->zenxLegacyConfigExists($key)) { $sort++; continue; }
            $this->addConfigurationKey($key, [
                'configuration_title' => $title,
                'configuration_value' => $default,
                'configuration_description' => $description,
                'configuration_group_id' => 907,
                'sort_order' => $sort++,
                'set_function' => $setFunction,
            ]);
        }
        zen_deregister_admin_pages(['configZenxWholesaleAddressBook']);
        zen_register_admin_page('configZenxWholesaleAddressBook', 'BOX_CONFIGURATION_ZENX_WHOLESALE_ADDRESS_BOOK',
            'FILENAME_CONFIGURATION', 'gID=907', 'configuration', 'Y', 917);
        $db->Execute("INSERT IGNORE INTO " . TABLE_ADMIN_PAGES_TO_PROFILES . " (profile_id, page_key) VALUES (1, 'configZenxWholesaleAddressBook')");
        parent::executeInstall();
    }

    protected function executeUpgrade($oldVersion = null)
    {
        // Idempotent full install (see executeInstall).
        $this->executeInstall();
        parent::executeUpgrade($oldVersion);
    }

    protected function executeUninstall()
    {
        zen_deregister_admin_pages(['configZenxWholesaleAddressBook']);
        $zenxKeys = array_keys(self::settingDefs());
        $this->deleteConfigurationKeys(array_merge($zenxKeys,
            array_map(static fn($k) => 'JNS_' . substr((string)$k, 5), $zenxKeys)));
        parent::executeUninstall();
    }
}
