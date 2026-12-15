<?php
use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

class ScriptedInstaller extends ScriptedInstallBase
{
    public static function settingDefs()
    {
        return [
            'JNS_WHOLESALE_ADDRESS_BOOK_ENABLED' => [
                'Wholesale Address Book Limit Enabled',
                '1',
                'When enabled, wholesale customers (customers_whole tier set) may save up to the wholesale maximum below. Retail customers keep Configuration > Maximum Values > Address Book Entries.',
                'zen_cfg_select_option(array(\'1\', \'0\'), ',
            ],
            'JNS_WHOLESALE_ADDRESS_BOOK_MAX' => [
                'Wholesale Maximum Address Book Entries',
                '100',
                'Maximum total address-book entries (including the primary address) for wholesale customers. Retail customers are unaffected.',
                null,
            ],
        ];
    }

    protected function executeInstall()
    {
        global $db;
        // Resolve the configuration group by title so a preferred id already
        // used by another plugin on a vanilla store is never hijacked.
        $groupId = 0;
        $check = $db->Execute("SELECT configuration_group_id FROM " . TABLE_CONFIGURATION_GROUP
            . " WHERE configuration_group_title = 'zenX Wholesale Address Book' LIMIT 1");
        if (!$check->EOF) {
            $groupId = (int)$check->fields['configuration_group_id'];
        } else {
            $idCheck = $db->Execute("SELECT configuration_group_id FROM " . TABLE_CONFIGURATION_GROUP
                . " WHERE configuration_group_id = 907 LIMIT 1");
            if ($idCheck->EOF) {
                $db->Execute("INSERT INTO " . TABLE_CONFIGURATION_GROUP
                    . " (configuration_group_id, configuration_group_title, configuration_group_description, sort_order, visible)"
                    . " VALUES (907, 'zenX Wholesale Address Book', 'Larger address book for wholesale customers', 907, 1)");
                $groupId = 907;
            } else {
                $db->Execute("INSERT INTO " . TABLE_CONFIGURATION_GROUP
                    . " (configuration_group_title, configuration_group_description, sort_order, visible)"
                    . " VALUES ('zenX Wholesale Address Book', 'Larger address book for wholesale customers', 907, 1)");
                $groupId = (int)$db->Insert_ID();
            }
        }
        $db->Execute("UPDATE " . TABLE_CONFIGURATION_GROUP . " SET visible = 1 WHERE configuration_group_id = " . $groupId);
        $sort = 10;
        foreach (self::settingDefs() as $key => [$title, $default, $description, $setFunction]) {
            $this->addConfigurationKey($key, [
                'configuration_title' => $title,
                'configuration_value' => $default,
                'configuration_description' => $description,
                'configuration_group_id' => $groupId,
                'sort_order' => $sort++,
                'set_function' => $setFunction,
            ]);
        }
        parent::executeInstall();
    }

    protected function executeUninstall()
    {
        $this->deleteConfigurationKeys(array_keys(self::settingDefs()));
        parent::executeUninstall();
    }
}
