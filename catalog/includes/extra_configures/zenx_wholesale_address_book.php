<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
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

$zenxWabPage = (string)($_GET['main_page'] ?? '');
$zenxWabRelevantPages = [
    'address_book',
    'address_book_process',
    'checkout_shipping_address',
    'checkout_payment_address',
    'checkout_shipping',
    'checkout_payment',
    'checkout_one',
    'checkout_confirmation',
];
$zenxWabIsOpcAjax = (($_GET['act'] ?? '') === 'ajaxOnePageCheckout');
if (!in_array($zenxWabPage, $zenxWabRelevantPages, true) && !$zenxWabIsOpcAjax) {
    return;
}

global $db;
if (!isset($db) || !is_object($db)) {
    return;
}

try {
    $zenxWabConfig = [];
    $zenxWabRows = $db->Execute(
        "SELECT configuration_key, configuration_value FROM " . TABLE_CONFIGURATION
        . " WHERE configuration_key IN ('ZENX_WHOLESALE_ADDRESS_BOOK_ENABLED',"
        . " 'ZENX_WHOLESALE_ADDRESS_BOOK_MAX', 'JNS_WHOLESALE_ADDRESS_BOOK_ENABLED',"
        . " 'JNS_WHOLESALE_ADDRESS_BOOK_MAX', 'MAX_ADDRESS_BOOK_ENTRIES', 'WHOLESALE_PRICING_CONFIG')"
    );
    foreach ($zenxWabRows as $zenxWabRow) {
        $zenxWabConfig[$zenxWabRow['configuration_key']] = $zenxWabRow['configuration_value'];
    }
    // Dual-read legacy JNS_ keys on pre-rename stores (ZENX_ wins).
    $zenxWabEnabled = $zenxWabConfig['ZENX_WHOLESALE_ADDRESS_BOOK_ENABLED']
        ?? $zenxWabConfig['JNS_WHOLESALE_ADDRESS_BOOK_ENABLED'] ?? '0';
    if ($zenxWabEnabled !== '1') {
        return;
    }
    if (($zenxWabConfig['WHOLESALE_PRICING_CONFIG'] ?? 'false') === 'false') {
        return;
    }
    $zenxWabRetailMax = max(1, (int)($zenxWabConfig['MAX_ADDRESS_BOOK_ENTRIES'] ?? 5));
    $zenxWabWholesaleMax = max($zenxWabRetailMax, (int)($zenxWabConfig['ZENX_WHOLESALE_ADDRESS_BOOK_MAX']
        ?? $zenxWabConfig['JNS_WHOLESALE_ADDRESS_BOOK_MAX'] ?? 100));

    $zenxWabSessionId = (string)($_COOKIE['zenid'] ?? ($_POST['zenid'] ?? ''));
    if ($zenxWabSessionId === '' || preg_match('/^[A-Za-z0-9,\-]{1,191}$/', $zenxWabSessionId) !== 1) {
        return;
    }
    $zenxWabSession = $db->Execute(
        "SELECT value FROM " . TABLE_SESSIONS
        . " WHERE sesskey = '" . $db->prepare_input($zenxWabSessionId) . "'"
        . " AND expiry > " . time() . " LIMIT 1"
    );
    if ($zenxWabSession->EOF) {
        return;
    }
    // Zen Cart stores session data base64-encoded in the sessions table, so
    // decode first; fall back to the raw value if it is not encoded.
    // PHP session serialization: customer_id|i:123; (guest checkout uses
    // a temporary id whose customers_whole is 0, so it stays retail).
    $zenxWabSessionValue = (string)$zenxWabSession->fields['value'];
    $zenxWabDecoded = base64_decode($zenxWabSessionValue, true);
    if ($zenxWabDecoded !== false) {
        $zenxWabSessionValue = $zenxWabDecoded;
    }
    if (preg_match('/customer_id\|i:(\d+);/', $zenxWabSessionValue, $zenxWabMatch) !== 1) {
        return;
    }
    $zenxWabCustomerId = (int)$zenxWabMatch[1];
    if ($zenxWabCustomerId <= 0) {
        return;
    }
    $zenxWabCustomer = $db->Execute(
        "SELECT customers_whole FROM " . TABLE_CUSTOMERS
        . " WHERE customers_id = " . $zenxWabCustomerId . " LIMIT 1"
    );
    if ($zenxWabCustomer->EOF || (string)$zenxWabCustomer->fields['customers_whole'] === '0') {
        return;
    }

    define('MAX_ADDRESS_BOOK_ENTRIES', $zenxWabWholesaleMax);
    define('ZENX_WHOLESALE_ADDRESS_BOOK_APPLIED', true);
} catch (Throwable $zenxWabError) {
    // Never break checkout over an address-book limit lookup; the
    // store-wide configuration value will define the constant instead.
    return;
}
