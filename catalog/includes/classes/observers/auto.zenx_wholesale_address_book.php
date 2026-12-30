<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/**
 * zenX Wholesale Address Book — server-side enforcement.
 *
 * Core only hides the add-address form at the limit; the address-book
 * and checkout new-address POST handlers do not re-check the count, so
 * a crafted POST could exceed it. These validation notifiers close
 * that hole for both retail (store-wide limit) and wholesale
 * (raised limit, pre-defined by the plugin extra_configures file).
 * MAX_ADDRESS_BOOK_ENTRIES already holds the effective limit for the
 * current customer by the time observers run.
 */
class zcObserverZenxWholesaleAddressBook extends base
{
    public function __construct()
    {
        $this->attach($this, [
            'NOTIFY_ADDRESS_BOOK_PROCESS_VALIDATION',
            'NOTIFY_MODULE_CHECKOUT_NEW_ADDRESS_VALIDATION',
        ]);
    }

    private function addressBookIsFull(): bool
    {
        $customerId = (int)($_SESSION['customer_id'] ?? 0);
        if ($customerId <= 0 || !defined('MAX_ADDRESS_BOOK_ENTRIES')) {
            return false;
        }
        global $db;
        $check = $db->Execute(
            "SELECT COUNT(*) AS total FROM " . TABLE_ADDRESS_BOOK
            . " WHERE customers_id = " . $customerId
        );
        return (int)$check->fields['total'] >= (int)MAX_ADDRESS_BOOK_ENTRIES;
    }

    public function update(&$class, $eventID, $p1, &$p2, &$p3 = null, &$p4 = null, &$p5 = null)
    {
        global $messageStack;
        switch ($eventID) {
            case 'NOTIFY_ADDRESS_BOOK_PROCESS_VALIDATION':
                // Only new entries count against the limit; edits don't.
                if (($_POST['action'] ?? '') !== 'process') {
                    return;
                }
                if ($this->addressBookIsFull()) {
                    $p2 = true;
                    if (isset($messageStack) && defined('ERROR_ADDRESS_BOOK_FULL')) {
                        $messageStack->add('addressbook', ERROR_ADDRESS_BOOK_FULL);
                    }
                }
                break;

            case 'NOTIFY_MODULE_CHECKOUT_NEW_ADDRESS_VALIDATION':
                if ($this->addressBookIsFull()) {
                    $p2 = true;
                    if (isset($messageStack) && defined('ERROR_ADDRESS_BOOK_FULL')) {
                        $messageStack->add('checkout_address', ERROR_ADDRESS_BOOK_FULL);
                    }
                }
                break;
        }
    }
}
