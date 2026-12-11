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
            $this->addConfigurationKey($key, [
                'configuration_title' => $title,
                'configuration_value' => $default,
                'configuration_description' => $description,
                'configuration_group_id' => 907,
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
