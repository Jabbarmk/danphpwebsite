-- ============================================================================
--  deploy_database.sql  -  Dan Trading, manual deploy
--
--  Run this ONCE in phpMyAdmin on the LIVE database (u119118418_dantrading)
--  after uploading the files from deploy_files.txt.
--
--  The script is idempotent: every statement is guarded with IF NOT EXISTS /
--  WHERE checks (MariaDB syntax, which is what Hostinger runs), so running it
--  a second time changes nothing and reports "0 rows affected".
--
--  Note: the PHP code also creates all of this automatically on first use -
--  this script simply lets you do it explicitly up front via phpMyAdmin.
-- ============================================================================


-- ----------------------------------------------------------------------------
-- 1. Columns that older live schemas may be missing
--    (used by the staff system, category hierarchy and quotations)
-- ----------------------------------------------------------------------------
ALTER TABLE users      ADD COLUMN IF NOT EXISTS full_name VARCHAR(100) DEFAULT NULL;
ALTER TABLE users      ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE categories ADD COLUMN IF NOT EXISTS parent_id INT DEFAULT NULL;
ALTER TABLE products   ADD COLUMN IF NOT EXISTS item_code VARCHAR(100) DEFAULT NULL AFTER id;


-- ----------------------------------------------------------------------------
-- 2. Roles & permissions (staff system)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(30) NOT NULL UNIQUE,
    label VARCHAR(50) NOT NULL,
    permissions TEXT NOT NULL,
    is_protected TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Seed the four default roles only when missing ('quotes' already included)
INSERT INTO roles (name, label, permissions, is_protected)
SELECT 'super_admin', 'Super Admin',
       '["dashboard","products","categories","sliders","offers","orders","quotes","customers","reviews","settings"]', 1
WHERE NOT EXISTS (SELECT 1 FROM roles WHERE name = 'super_admin');

INSERT INTO roles (name, label, permissions, is_protected)
SELECT 'admin', 'Admin',
       '["dashboard","products","categories","sliders","offers","orders","quotes","customers","reviews","settings"]', 1
WHERE NOT EXISTS (SELECT 1 FROM roles WHERE name = 'admin');

INSERT INTO roles (name, label, permissions, is_protected)
SELECT 'sales', 'Sales',
       '["dashboard","products","categories","offers","orders","customers","reviews"]', 0
WHERE NOT EXISTS (SELECT 1 FROM roles WHERE name = 'sales');

INSERT INTO roles (name, label, permissions, is_protected)
SELECT 'accounts', 'Accounts',
       '["dashboard","orders","settings"]', 0
WHERE NOT EXISTS (SELECT 1 FROM roles WHERE name = 'accounts');

-- Roles that already existed before this deploy: grant the new 'quotes'
-- permission to the protected roles (Admin / Super Admin) if they lack it
UPDATE roles
SET permissions = CONCAT(SUBSTRING(permissions, 1, CHAR_LENGTH(permissions) - 1), ',"quotes"]')
WHERE is_protected = 1
  AND permissions NOT LIKE '%"quotes"%'
  AND permissions LIKE '[%]'
  AND permissions <> '[]';

-- If no Super Admin exists yet, promote the original admin account(s) so the
-- store owner is not locked out of Staff / Roles management
UPDATE users
SET role = 'super_admin'
WHERE role = 'admin'
  AND (SELECT cnt FROM (SELECT COUNT(*) AS cnt FROM users WHERE role = 'super_admin') x) = 0;


-- ----------------------------------------------------------------------------
-- 3. Wholesale quotation requests (submitted from the public /wholesale/ page)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS quotation_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_name VARCHAR(150) NOT NULL,
    contact_name VARCHAR(100) DEFAULT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(50) NOT NULL,
    message TEXT,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS quotation_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    quotation_id INT NOT NULL,
    product_id INT DEFAULT NULL,
    product_name VARCHAR(200) NOT NULL,
    item_code VARCHAR(100) DEFAULT NULL,
    quantity INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (quotation_id)
);


-- ----------------------------------------------------------------------------
-- 4. Priced quotations created by staff in the dashboard
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS quotations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT DEFAULT NULL,
    company_name VARCHAR(150) NOT NULL,
    contact_name VARCHAR(100) DEFAULT NULL,
    email VARCHAR(150) DEFAULT NULL,
    phone VARCHAR(50) DEFAULT NULL,
    valid_until DATE DEFAULT NULL,
    tax_percent DECIMAL(5,2) NOT NULL DEFAULT 0,
    notes TEXT,
    terms TEXT,
    created_by VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- In case the quotations table was already created by an earlier file upload
-- (before the Terms & Conditions feature), add the column it would be missing
ALTER TABLE quotations ADD COLUMN IF NOT EXISTS terms TEXT AFTER notes;

CREATE TABLE IF NOT EXISTS quotation_lines (
    id INT AUTO_INCREMENT PRIMARY KEY,
    quotation_id INT NOT NULL,
    product_id INT DEFAULT NULL,
    item_name VARCHAR(200) NOT NULL,
    item_code VARCHAR(100) DEFAULT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL DEFAULT 0,
    INDEX (quotation_id)
);


-- ----------------------------------------------------------------------------
-- 5. Stock management
--    products.stock: NULL = not tracked (always purchasable), number = qty,
--    0 = shown as Out of Stock. stock_alerts holds "notify me" subscriptions.
-- ----------------------------------------------------------------------------
ALTER TABLE products ADD COLUMN IF NOT EXISTS stock INT DEFAULT NULL AFTER sale_price;

CREATE TABLE IF NOT EXISTS stock_alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT DEFAULT NULL,
    email VARCHAR(150) NOT NULL,
    notified_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_alert (product_id, email)
);


-- ----------------------------------------------------------------------------
-- 6. Settings
--    Nothing to insert here: the new keys (site_logo, products_cover,
--    offers_cover, contact_cover, wholesale_cover, about_image,
--    quotation_terms) are created automatically the first time you save them
--    in Dashboard > Settings.
-- ----------------------------------------------------------------------------

-- Done. Verify with:
--   SHOW TABLES LIKE 'quotation%';
--   SELECT name, permissions FROM roles;
