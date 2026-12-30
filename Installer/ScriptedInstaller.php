<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

class ScriptedInstaller extends ScriptedInstallBase
{

    /** ScriptedInstallHelpers (addConfigurationKey/deleteConfigurationKeys/
     *  addConfigurationGroup) arrived in Zen Cart 2.0.1, and
     *  addConfigurationGroup took (string $title, array $properties) there
     *  before switching to (array $properties) in 2.1. These wrappers use
     *  the core helpers when present (either signature) and do the same
     *  work directly on 2.0.0. */
    private function zenxAddConfigurationKey(string $key, array $properties): void
    {
        if (method_exists($this, 'addConfigurationKey')) {
            $this->addConfigurationKey($key, $properties);
            return;
        }
        global $db;
        $exists = $db->Execute("SELECT configuration_id FROM " . TABLE_CONFIGURATION
            . " WHERE configuration_key = '" . $db->prepare_input($key) . "' LIMIT 1");
        if (!$exists->EOF) return;
        $data = ['configuration_key' => $key, 'date_added' => 'now()'];
        foreach (['configuration_title', 'configuration_value', 'configuration_description',
                  'configuration_group_id', 'sort_order', 'use_function', 'set_function',
                  'val_function'] as $field) {
            if (isset($properties[$field])) $data[$field] = $properties[$field];
        }
        zen_db_perform(TABLE_CONFIGURATION, $data);
    }

    private function zenxDeleteConfigurationKeys(array $keys): void
    {
        if (method_exists($this, 'deleteConfigurationKeys')) {
            $this->deleteConfigurationKeys($keys);
            return;
        }
        if (empty($keys)) return;
        global $db;
        $list = implode("','", array_map(static fn ($v) => $db->prepare_input((string)$v), $keys));
        $db->Execute("DELETE FROM " . TABLE_CONFIGURATION
            . " WHERE configuration_key IN ('" . $list . "')");
    }

    private function zenxAddConfigurationGroup(array $properties): int
    {
        global $db;
        $title = (string)($properties['configuration_group_title'] ?? '');
        if ($title !== '') {
            $exists = $db->Execute("SELECT configuration_group_id FROM " . TABLE_CONFIGURATION_GROUP
                . " WHERE configuration_group_title = '" . $db->prepare_input($title) . "' LIMIT 1");
            if (!$exists->EOF) return (int)$exists->fields['configuration_group_id'];
        }
        if (empty($properties['sort_order'])) {
            // Zen Cart 2.0.1's helper fatals fixing up an empty sort_order
            // (double WHERE in its UPDATE); supply one so it never tries.
            $max = $db->Execute("SELECT COALESCE(MAX(configuration_group_id), 0) + 1 AS nxt FROM " . TABLE_CONFIGURATION_GROUP);
            $properties['sort_order'] = (int)$max->fields['nxt'];
        }
        if (method_exists($this, 'addConfigurationGroup')) {
            $method = new ReflectionMethod($this, 'addConfigurationGroup');
            $params = $method->getParameters();
            $firstType = !empty($params) ? $params[0]->getType() : null;
            if (count($params) >= 2 || ($firstType instanceof ReflectionNamedType && $firstType->getName() === 'string')) {
                // Zen Cart 2.0.1 signature: (string $group_title, array $properties)
                return (int)$this->addConfigurationGroup($title, $properties);
            }
            return (int)$this->addConfigurationGroup($properties);
        }
        $data = [];
        foreach (['configuration_group_title', 'configuration_group_description', 'sort_order', 'visible'] as $field) {
            if (isset($properties[$field])) $data[$field] = $properties[$field];
        }
        zen_db_perform(TABLE_CONFIGURATION_GROUP, $data);
        $groupId = (int)$db->insert_ID();
        if (empty($properties['sort_order']) && $groupId > 0) {
            $db->Execute("UPDATE " . TABLE_CONFIGURATION_GROUP . " SET sort_order = " . $groupId
                . " WHERE configuration_group_id = " . $groupId);
        }
        return $groupId;
    }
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
            $this->zenxAddConfigurationKey($key, [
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
    /** Remove this plugin's Configuration section once its keys are
     *  gone. Only deletes the group row when no configuration rows
     *  remain in it, so a shared group (e.g. the common "zenX"
     *  group) survives while another plugin still uses it. */
    private function zenxDeleteEmptyConfigurationGroup(string $title): void
    {
        global $db;
        $prefix = defined('DB_PREFIX') ? (string)DB_PREFIX : '';
        $groupTable = defined('TABLE_CONFIGURATION_GROUP')
            ? TABLE_CONFIGURATION_GROUP : $prefix . 'configuration_group';
        $configTable = defined('TABLE_CONFIGURATION')
            ? TABLE_CONFIGURATION : $prefix . 'configuration';
        $db->Execute("DELETE FROM " . $groupTable
            . " WHERE configuration_group_title = '"
            . $db->prepare_input($title) . "'"
            . " AND NOT EXISTS (SELECT 1 FROM " . $configTable
            . " WHERE " . $configTable . ".configuration_group_id = "
            . $groupTable . ".configuration_group_id)");
    }

    /** Hide this plugin's Configuration section on uninstall while
     *  keeping its setting values for a reinstall (documented in
     *  README/INSTRUCTIONS, with purge SQL there). */
    private function zenxHideConfigurationGroup(string $title): void
    {
        global $db;
        $prefix = defined('DB_PREFIX') ? (string)DB_PREFIX : '';
        $groupTable = defined('TABLE_CONFIGURATION_GROUP')
            ? TABLE_CONFIGURATION_GROUP : $prefix . 'configuration_group';
        $db->Execute("UPDATE " . $groupTable . " SET visible = 0"
            . " WHERE configuration_group_title = '"
            . $db->prepare_input($title) . "'");
    }



    protected function executeUninstall()
    {
        zen_deregister_admin_pages(['configZenxWholesaleAddressBook']);
        $zenxKeys = array_keys(self::settingDefs());
        $this->zenxDeleteConfigurationKeys(array_merge($zenxKeys,
            array_map(static fn($k) => 'JNS_' . substr((string)$k, 5), $zenxKeys)));
        $this->zenxDeleteEmptyConfigurationGroup('zenX Wholesale Address Book');
        parent::executeUninstall();
    }
}
