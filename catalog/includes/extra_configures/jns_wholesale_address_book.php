<?php
/**
 * zenX Wholesale Address Book — early limit override.
 *
 * Plugin extra_configures files load after the DB connection but BEFORE
 * init_db_config_read defines configuration constants, and
 * ConfigurationRepository only defines a constant if it is not already
 * defined. So for a logged-in wholesale customer we pre-define
 * MAX_ADDRESS_BOOK_ENTRIES to the wholesale maximum; retail customers
 * (and everyone else) fall through to the store-wide configuration
 * value (Configuration > Maximum Values > Address Book Entries).
 *
 * The session has not started yet at this point, so the customer id is
 * read from the database session record named by the session cookie.
 * Only address/checkout pages pay for the extra queries.
 */
if (!defined('IS_ADMIN_FLAG') || IS_ADMIN_FLAG === true || defined('MAX_ADDRESS_BOOK_ENTRIES')) {
    return;
}

$jnsWabPage = (string)($_GET['main_page'] ?? '');
$jnsWabRelevantPages = [
    'address_book',
    'address_book_process',
    'checkout_shipping_address',
    'checkout_payment_address',
    'checkout_shipping',
    'checkout_payment',
    'checkout_one',
    'checkout_confirmation',
];
$jnsWabIsOpcAjax = (($_GET['act'] ?? '') === 'ajaxOnePageCheckout');
if (!in_array($jnsWabPage, $jnsWabRelevantPages, true) && !$jnsWabIsOpcAjax) {
    return;
}

global $db;
if (!isset($db) || !is_object($db)) {
    return;
}

try {
    $jnsWabConfig = [];
    $jnsWabRows = $db->Execute(
        "SELECT configuration_key, configuration_value FROM " . TABLE_CONFIGURATION
        . " WHERE configuration_key IN ('JNS_WHOLESALE_ADDRESS_BOOK_ENABLED',"
        . " 'JNS_WHOLESALE_ADDRESS_BOOK_MAX', 'MAX_ADDRESS_BOOK_ENTRIES', 'WHOLESALE_PRICING_CONFIG')"
    );
    foreach ($jnsWabRows as $jnsWabRow) {
        $jnsWabConfig[$jnsWabRow['configuration_key']] = $jnsWabRow['configuration_value'];
    }
    if (($jnsWabConfig['JNS_WHOLESALE_ADDRESS_BOOK_ENABLED'] ?? '0') !== '1') {
        return;
    }
    if (($jnsWabConfig['WHOLESALE_PRICING_CONFIG'] ?? 'false') === 'false') {
        return;
    }
    $jnsWabRetailMax = max(1, (int)($jnsWabConfig['MAX_ADDRESS_BOOK_ENTRIES'] ?? 5));
    $jnsWabWholesaleMax = max($jnsWabRetailMax, (int)($jnsWabConfig['JNS_WHOLESALE_ADDRESS_BOOK_MAX'] ?? 100));

    $jnsWabSessionId = (string)($_COOKIE['zenid'] ?? ($_POST['zenid'] ?? ''));
    if ($jnsWabSessionId === '' || preg_match('/^[A-Za-z0-9,\-]{1,191}$/', $jnsWabSessionId) !== 1) {
        return;
    }
    $jnsWabSession = $db->Execute(
        "SELECT value FROM " . TABLE_SESSIONS
        . " WHERE sesskey = '" . $db->prepare_input($jnsWabSessionId) . "'"
        . " AND expiry > " . time() . " LIMIT 1"
    );
    if ($jnsWabSession->EOF) {
        return;
    }
    // Zen Cart stores session data base64-encoded in the sessions table, so
    // decode first; fall back to the raw value if it is not encoded.
    // PHP session serialization: customer_id|i:123; (guest checkout uses
    // a temporary id whose customers_whole is 0, so it stays retail).
    $jnsWabSessionValue = (string)$jnsWabSession->fields['value'];
    $jnsWabDecoded = base64_decode($jnsWabSessionValue, true);
    if ($jnsWabDecoded !== false) {
        $jnsWabSessionValue = $jnsWabDecoded;
    }
    if (preg_match('/customer_id\|i:(\d+);/', $jnsWabSessionValue, $jnsWabMatch) !== 1) {
        return;
    }
    $jnsWabCustomerId = (int)$jnsWabMatch[1];
    if ($jnsWabCustomerId <= 0) {
        return;
    }
    $jnsWabCol = $db->Execute("SHOW COLUMNS FROM " . TABLE_CUSTOMERS . " LIKE 'customers_whole'");
    if ($jnsWabCol->EOF) {
        return; // Wholesale pricing add-on (customers_whole) not installed.
    }
    $jnsWabCustomer = $db->Execute(
        "SELECT customers_whole FROM " . TABLE_CUSTOMERS
        . " WHERE customers_id = " . $jnsWabCustomerId . " LIMIT 1"
    );
    if ($jnsWabCustomer->EOF || (string)$jnsWabCustomer->fields['customers_whole'] === '0') {
        return;
    }

    define('MAX_ADDRESS_BOOK_ENTRIES', $jnsWabWholesaleMax);
    define('JNS_WHOLESALE_ADDRESS_BOOK_APPLIED', true);
} catch (Throwable $jnsWabError) {
    // Never break checkout over an address-book limit lookup; the
    // store-wide configuration value will define the constant instead.
    return;
}
