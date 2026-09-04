<?php
/**
 * Table setup shared by the quotation pages (quotes.php, quote_form.php,
 * quote_view.php and the storefront wholesale submission).
 * quotation_requests / quotation_items hold incoming requests from the
 * Wholesale page; quotations / quotation_lines hold the priced quotations
 * created by staff in the dashboard.
 */
function ensure_quotation_tables($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS quotation_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        company_name VARCHAR(150) NOT NULL,
        contact_name VARCHAR(100) DEFAULT NULL,
        email VARCHAR(150) NOT NULL,
        phone VARCHAR(50) NOT NULL,
        message TEXT,
        status VARCHAR(20) NOT NULL DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS quotation_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        quotation_id INT NOT NULL,
        product_id INT DEFAULT NULL,
        product_name VARCHAR(200) NOT NULL,
        item_code VARCHAR(100) DEFAULT NULL,
        quantity INT NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (quotation_id)
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS quotations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        request_id INT DEFAULT NULL,
        company_name VARCHAR(150) NOT NULL,
        contact_name VARCHAR(100) DEFAULT NULL,
        email VARCHAR(150) DEFAULT NULL,
        phone VARCHAR(50) DEFAULT NULL,
        valid_until DATE DEFAULT NULL,
        tax_percent DECIMAL(5,2) NOT NULL DEFAULT 0,
        notes TEXT,
        created_by VARCHAR(100) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS quotation_lines (
        id INT AUTO_INCREMENT PRIMARY KEY,
        quotation_id INT NOT NULL,
        product_id INT DEFAULT NULL,
        item_name VARCHAR(200) NOT NULL,
        item_code VARCHAR(100) DEFAULT NULL,
        quantity INT NOT NULL DEFAULT 1,
        unit_price DECIMAL(10,2) NOT NULL DEFAULT 0,
        INDEX (quotation_id)
    )");

    // Added after the table first shipped - ignore the duplicate-column error
    // on installs that already have it.
    try { $pdo->exec("ALTER TABLE quotations ADD COLUMN terms TEXT AFTER notes"); } catch (PDOException $e) {}
}

/**
 * Default Terms & Conditions for a new quotation. A custom template saved in
 * Dashboard > Settings ('quotation_terms') takes precedence; this built-in
 * text is the fallback so new installs start with something sensible.
 */
function default_quotation_terms($site_settings) {
    if (!empty($site_settings['quotation_terms'])) {
        return $site_settings['quotation_terms'];
    }
    $code = defined('CURRENCY_CODE') ? CURRENCY_CODE : 'AED';
    return "1. Prices are quoted in {$code} and are exclusive of VAT unless stated otherwise.\n"
         . "2. This quotation is valid until the date stated above.\n"
         . "3. Payment terms: 100% upon delivery unless otherwise agreed in writing.\n"
         . "4. Delivery: 3-7 working days from confirmation of order.\n"
         . "5. Goods once sold are not returnable or exchangeable.\n"
         . "6. Prices are subject to revision if order quantities change.";
}

/** Display number for a quotation, e.g. Q-0007 */
function quotation_number($id) {
    return 'Q-' . str_pad((string)(int)$id, 4, '0', STR_PAD_LEFT);
}
