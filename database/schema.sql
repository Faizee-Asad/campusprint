-- =============================================================================
-- Print Delivery Platform — Database Schema (MySQL 8 / MariaDB)
-- Engine: InnoDB | Charset: utf8mb4 | Collation: utf8mb4_unicode_ci
-- =============================================================================
-- Updated incrementally per milestone as defined in PRD Section 15.
-- Current Milestone: Milestone 11 — Super Admin Dashboard, Settlements, Coupons & Settings
-- =============================================================================

SET NAMES utf8mb4;
SET time_zone = '+05:30';

-- -----------------------------------------------------------------------------
-- 1. settings — Global platform key/value configuration (editable by Admin)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS settings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `key` VARCHAR(100) NOT NULL,
    `value` TEXT NULL,
    value_type ENUM('string', 'int', 'bool', 'json') NOT NULL DEFAULT 'string',
    description VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_settings_key (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. rate_limits — Fixed/sliding window throttling for OTP, login, uploads, APIs
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS rate_limits (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    bucket_key VARCHAR(191) NOT NULL,
    hits INT UNSIGNED NOT NULL DEFAULT 1,
    window_start TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_rate_limits_bucket (bucket_key),
    KEY idx_rate_limits_expires_at (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. audit_logs — Security & compliance trail (status changes, deletions, etc.)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_user_id BIGINT UNSIGNED NULL,
    actor_role VARCHAR(30) NULL,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(60) NULL,
    entity_id BIGINT UNSIGNED NULL,
    meta_json JSON NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_audit_actor (actor_user_id),
    KEY idx_audit_entity (entity_type, entity_id),
    KEY idx_audit_action (action),
    KEY idx_audit_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Default Foundation Settings (idempotent via INSERT IGNORE)
-- -----------------------------------------------------------------------------
INSERT IGNORE INTO settings (`key`, `value`, value_type, description) VALUES
    ('platform_name', 'CampusPrint', 'string', 'Public brand name displayed across the app'),
    ('platform_fee_paise', '0', 'int', 'Default platform fee per order in paise'),
    ('file_retention_hours', '48', 'int', 'Hours after delivery before uploaded files are auto-deleted'),
    ('girls_hostel_cutoff_time', '21:00', 'string', 'Default latest delivery time for girls hostels (24h HH:MM)'),
    ('otp_expiry_minutes', '5', 'int', 'OTP validity window in minutes'),
    ('otp_max_per_hour', '5', 'int', 'Max OTP requests allowed per phone number per hour'),
    ('stale_order_minutes', '15', 'int', 'Minutes before an unaccepted order is flagged/cancelled'),
    ('otp_provider', 'mock', 'string', 'Active OTP provider: mock, msg91, twilio, whatsapp'),
    ('maintenance_mode', '0', 'bool', 'When enabled, non-admin users see a maintenance page');

-- =============================================================================
-- Milestone 2 — Authentication (users, otp_codes)
-- =============================================================================

-- -----------------------------------------------------------------------------
-- 4. users — Customers, shop owners, delivery staff, and super admins
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NULL,
    phone VARCHAR(20) NULL,
    email VARCHAR(150) NULL,
    password_hash VARCHAR(255) NULL,
    role ENUM('customer', 'owner', 'delivery', 'super_admin') NOT NULL DEFAULT 'customer',
    hostel_id BIGINT UNSIGNED NULL,
    room_info VARCHAR(100) NULL,
    college_id_last4 CHAR(4) NULL,
    status ENUM('active', 'banned') NOT NULL DEFAULT 'active',
    last_login_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_phone (phone),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role (role),
    KEY idx_users_hostel (hostel_id),
    KEY idx_users_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 5. otp_codes — Hashed one-time login codes (5-min expiry, attempt-limited)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS otp_codes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    phone VARCHAR(20) NOT NULL,
    code_hash VARCHAR(255) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    used_at TIMESTAMP NULL,
    ip VARCHAR(45) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_otp_phone_created (phone, created_at),
    KEY idx_otp_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- Milestone 3 — Admin Masters (cities, colleges, hostels, shops)
-- =============================================================================

-- -----------------------------------------------------------------------------
-- 6. cities — Supported launch cities
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS cities (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    state VARCHAR(100) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_cities_name_state (name, state),
    KEY idx_cities_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 7. colleges — Colleges/universities within a city (optional parent of hostel)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS colleges (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    city_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(150) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_colleges_city (city_id),
    CONSTRAINT fk_colleges_city FOREIGN KEY (city_id) REFERENCES cities(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 8. hostels — Delivery destinations with girls hostel safety rules
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS hostels (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    city_id BIGINT UNSIGNED NOT NULL,
    college_id BIGINT UNSIGNED NULL,
    name VARCHAR(150) NOT NULL,
    type ENUM('girls', 'boys', 'pg', 'other') NOT NULL DEFAULT 'girls',
    address VARCHAR(255) NULL,
    handover_point VARCHAR(150) NOT NULL DEFAULT 'Main gate / Warden desk',
    delivery_cutoff_time TIME NULL,
    allow_entry TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_hostels_city (city_id),
    KEY idx_hostels_college (college_id),
    KEY idx_hostels_type (type),
    KEY idx_hostels_active (is_active),
    CONSTRAINT fk_hostels_city FOREIGN KEY (city_id) REFERENCES cities(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hostels_college FOREIGN KEY (college_id) REFERENCES colleges(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 9. shops — Partner print shops (multi-tenant ready)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS shops (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    owner_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(160) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    address VARCHAR(255) NULL,
    upi_id VARCHAR(100) NULL,
    upi_qr_image VARCHAR(255) NULL,
    is_online TINYINT(1) NOT NULL DEFAULT 0,
    opens_at TIME NOT NULL DEFAULT '09:00:00',
    closes_at TIME NOT NULL DEFAULT '21:00:00',
    min_order_paise INT UNSIGNED NOT NULL DEFAULT 0,
    express_fee_paise INT UNSIGNED NOT NULL DEFAULT 0,
    slab_basis ENUM('page', 'sheet') NOT NULL DEFAULT 'page',
    commission_type ENUM('flat', 'percent', 'subscription', 'hybrid') NOT NULL DEFAULT 'flat',
    commission_value INT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('active', 'inactive', 'suspended') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_shops_slug (slug),
    KEY idx_shops_owner (owner_id),
    KEY idx_shops_status (status),
    CONSTRAINT fk_shops_owner FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- Milestone 4 — Shop Setup (shop_hostels, rate_cards, services)
-- =============================================================================
-- Upgrade note if importing onto an existing Milestone 3 database:
--   ALTER TABLE shops
--     ADD COLUMN express_fee_paise INT UNSIGNED NOT NULL DEFAULT 0 AFTER min_order_paise,
--     ADD COLUMN slab_basis ENUM('page','sheet') NOT NULL DEFAULT 'page' AFTER express_fee_paise;

-- -----------------------------------------------------------------------------
-- 10. shop_hostels — Service area & delivery fee per hostel
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS shop_hostels (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    shop_id BIGINT UNSIGNED NOT NULL,
    hostel_id BIGINT UNSIGNED NOT NULL,
    delivery_fee_paise INT UNSIGNED NOT NULL DEFAULT 0,
    free_delivery_above_paise INT UNSIGNED NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_shop_hostel (shop_id, hostel_id),
    KEY idx_shop_hostels_shop (shop_id),
    KEY idx_shop_hostels_hostel (hostel_id),
    CONSTRAINT fk_shop_hostels_shop FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE,
    CONSTRAINT fk_shop_hostels_hostel FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 11. rate_cards — Per-page pricing slabs per shop
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS rate_cards (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    shop_id BIGINT UNSIGNED NOT NULL,
    color_mode ENUM('bw', 'color', 'color_photo') NOT NULL DEFAULT 'bw',
    side ENUM('single', 'double') NOT NULL DEFAULT 'single',
    paper_size ENUM('A4', 'A3', 'Legal') NOT NULL DEFAULT 'A4',
    min_pages INT UNSIGNED NOT NULL DEFAULT 1,
    max_pages INT UNSIGNED NULL,
    price_paise INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_rate_cards_lookup (shop_id, color_mode, side, paper_size, min_pages),
    CONSTRAINT fk_rate_cards_shop FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 12. services — Add-on services (binding, lamination, photos, scanning, etc.)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS services (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    shop_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL,
    category ENUM('binding', 'lamination', 'addon') NOT NULL DEFAULT 'addon',
    price_paise INT UNSIGNED NOT NULL,
    unit VARCHAR(40) NOT NULL DEFAULT 'per copy',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_services_shop_cat (shop_id, category, is_active),
    CONSTRAINT fk_services_shop FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- Milestone 5 — Order Creation (temp_uploads, orders, order_files, order_status_history)
-- =============================================================================

-- -----------------------------------------------------------------------------
-- 13. temp_uploads — Staged customer uploads owned by user_id before checkout
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS temp_uploads (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    upload_token VARCHAR(64) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    stored_name VARCHAR(120) NOT NULL,
    mime VARCHAR(120) NOT NULL,
    size BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_temp_uploads_token (upload_token),
    KEY idx_temp_uploads_user (user_id),
    CONSTRAINT fk_temp_uploads_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 14. orders — Customer print orders with immutable price snapshot
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS orders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_no VARCHAR(32) NOT NULL,
    customer_id BIGINT UNSIGNED NOT NULL,
    shop_id BIGINT UNSIGNED NOT NULL,
    hostel_id BIGINT UNSIGNED NOT NULL,
    room_info VARCHAR(100) NULL,
    status ENUM(
        'placed',
        'accepted',
        'printing',
        'ready',
        'out_for_delivery',
        'delivered',
        'rejected',
        'cancelled',
        'change_requested',
        'failed_delivery'
    ) NOT NULL DEFAULT 'placed',
    payment_mode ENUM('cod', 'upi_on_delivery', 'online') NOT NULL DEFAULT 'upi_on_delivery',
    payment_status ENUM('unpaid', 'paid', 'partially_paid') NOT NULL DEFAULT 'unpaid',
    subtotal_paise INT UNSIGNED NOT NULL DEFAULT 0,
    delivery_fee_paise INT UNSIGNED NOT NULL DEFAULT 0,
    express_fee_paise INT UNSIGNED NOT NULL DEFAULT 0,
    platform_fee_paise INT UNSIGNED NOT NULL DEFAULT 0,
    discount_paise INT UNSIGNED NOT NULL DEFAULT 0,
    total_paise INT UNSIGNED NOT NULL DEFAULT 0,
    delivery_slot ENUM('asap', 'today_evening', 'tomorrow_morning') NOT NULL DEFAULT 'asap',
    delivery_otp_hash VARCHAR(255) NOT NULL,
    delivery_otp_enc VARCHAR(255) NULL,
    eta_minutes SMALLINT UNSIGNED NULL,
    reject_reason VARCHAR(255) NULL,
    change_note VARCHAR(255) NULL,
    notes VARCHAR(500) NULL,
    confidential TINYINT(1) NOT NULL DEFAULT 0,
    price_confirmed TINYINT(1) NOT NULL DEFAULT 1,
    accepted_at TIMESTAMP NULL,
    delivered_at TIMESTAMP NULL,
    files_delete_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_orders_order_no (order_no),
    KEY idx_orders_customer (customer_id, created_at),
    KEY idx_orders_shop_status (shop_id, status, created_at),
    KEY idx_orders_hostel_slot (hostel_id, delivery_slot),
    KEY idx_orders_files_delete (files_delete_at),
    CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_orders_shop FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE RESTRICT,
    CONSTRAINT fk_orders_hostel FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 15. order_files — Per-file print options and price snapshot
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS order_files (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    stored_name VARCHAR(120) NOT NULL,
    mime VARCHAR(120) NOT NULL,
    size BIGINT UNSIGNED NOT NULL,
    page_count INT UNSIGNED NOT NULL DEFAULT 1,
    pages_selected INT UNSIGNED NOT NULL DEFAULT 1,
    page_range VARCHAR(100) NULL,
    needs_page_confirm TINYINT(1) NOT NULL DEFAULT 0,
    color_mode ENUM('bw', 'color', 'color_photo') NOT NULL DEFAULT 'bw',
    side ENUM('single', 'double') NOT NULL DEFAULT 'single',
    paper_size ENUM('A4', 'A3', 'Legal') NOT NULL DEFAULT 'A4',
    paper_type ENUM('normal', 'bond') NOT NULL DEFAULT 'normal',
    copies SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    pages_per_sheet TINYINT UNSIGNED NOT NULL DEFAULT 1,
    orientation ENUM('portrait', 'landscape') NOT NULL DEFAULT 'portrait',
    binding_service_id BIGINT UNSIGNED NULL,
    binding_name VARCHAR(120) NULL,
    binding_price_paise INT UNSIGNED NOT NULL DEFAULT 0,
    lamination TINYINT(1) NOT NULL DEFAULT 0,
    lamination_price_paise INT UNSIGNED NOT NULL DEFAULT 0,
    unit_rate_paise INT UNSIGNED NOT NULL DEFAULT 0,
    line_price_paise INT UNSIGNED NOT NULL DEFAULT 0,
    file_deleted_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_order_files_order (order_id),
    CONSTRAINT fk_order_files_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 16. order_status_history — Vertical tracking timeline with timestamps
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS order_status_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    status VARCHAR(32) NOT NULL,
    changed_by BIGINT UNSIGNED NULL,
    note VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_osh_order (order_id, created_at),
    CONSTRAINT fk_osh_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- Milestone 8 — Delivery Runs & Payments
-- =============================================================================

-- -----------------------------------------------------------------------------
-- 17. delivery_runs — Batched hostel delivery runs for route efficiency
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS delivery_runs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    shop_id BIGINT UNSIGNED NOT NULL,
    delivery_user_id BIGINT UNSIGNED NULL,
    hostel_id BIGINT UNSIGNED NOT NULL,
    delivery_person_name VARCHAR(100) NULL,
    delivery_person_phone VARCHAR(20) NULL,
    status ENUM('planned', 'started', 'completed') NOT NULL DEFAULT 'planned',
    started_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_runs_shop_status (shop_id, status),
    KEY idx_runs_hostel (hostel_id),
    CONSTRAINT fk_runs_shop FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE,
    CONSTRAINT fk_runs_hostel FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE RESTRICT,
    CONSTRAINT fk_runs_user FOREIGN KEY (delivery_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 18. delivery_run_orders — Orders grouped inside a delivery run
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS delivery_run_orders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    run_id BIGINT UNSIGNED NOT NULL,
    order_id BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_run_order (order_id),
    KEY idx_run_orders_run (run_id),
    CONSTRAINT fk_run_orders_run FOREIGN KEY (run_id) REFERENCES delivery_runs(id) ON DELETE CASCADE,
    CONSTRAINT fk_run_orders_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 19. payments — Cash / UPI collection ledger per order
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS payments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    mode ENUM('cod', 'upi_on_delivery', 'online') NOT NULL DEFAULT 'cod',
    amount_paise INT UNSIGNED NOT NULL,
    status ENUM('unpaid', 'paid', 'partially_paid') NOT NULL DEFAULT 'paid',
    reference VARCHAR(120) NULL,
    collected_by BIGINT UNSIGNED NULL,
    collected_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_payments_order (order_id),
    KEY idx_payments_collected (collected_at),
    CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_payments_collector FOREIGN KEY (collected_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- Milestone 10 — Reviews, Complaints & Notifications
-- =============================================================================

-- -----------------------------------------------------------------------------
-- 20. reviews — Customer rating & comment after delivery (1 per order)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reviews (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    customer_id BIGINT UNSIGNED NOT NULL,
    shop_id BIGINT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    comment VARCHAR(500) NULL,
    is_hidden TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_reviews_order (order_id),
    KEY idx_reviews_shop (shop_id, is_hidden),
    CONSTRAINT fk_reviews_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_customer FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_shop FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 21. complaints — Support tickets raised per order
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS complaints (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    type ENUM('wrong_print', 'late', 'quality', 'payment', 'safety', 'other') NOT NULL DEFAULT 'other',
    description TEXT NOT NULL,
    status ENUM('open', 'in_review', 'resolved', 'dismissed') NOT NULL DEFAULT 'open',
    resolution TEXT NULL,
    resolved_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_complaints_status (status, created_at),
    KEY idx_complaints_user (user_id),
    KEY idx_complaints_order (order_id),
    CONSTRAINT fk_complaints_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_complaints_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 22. notifications — In-app status alerts for students & shop owners
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    body VARCHAR(255) NOT NULL,
    link VARCHAR(255) NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_notif_user_read (user_id, is_read, created_at),
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- Milestone 11 — Coupons & Shop Commission Settlements
-- =============================================================================

-- -----------------------------------------------------------------------------
-- 23. coupons — Promotional discount codes managed by Super Admin
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS coupons (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(40) NOT NULL,
    type ENUM('flat', 'percent') NOT NULL DEFAULT 'flat',
    value INT UNSIGNED NOT NULL,
    min_order_paise INT UNSIGNED NOT NULL DEFAULT 0,
    max_discount_paise INT UNSIGNED NULL,
    usage_limit INT UNSIGNED NULL,
    used_count INT UNSIGNED NOT NULL DEFAULT 0,
    expires_at TIMESTAMP NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_coupons_code (code),
    KEY idx_coupons_active (is_active, expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 24. settlements — Commission settlement ledger per print shop
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS settlements (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    shop_id BIGINT UNSIGNED NOT NULL,
    period_start DATE NOT NULL,
    period_end DATE NOT NULL,
    orders_count INT UNSIGNED NOT NULL DEFAULT 0,
    gross_paise INT UNSIGNED NOT NULL DEFAULT 0,
    commission_paise INT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('settled') NOT NULL DEFAULT 'settled',
    reference VARCHAR(120) NULL,
    settled_by BIGINT UNSIGNED NULL,
    settled_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_settlements_shop (shop_id, settled_at),
    CONSTRAINT fk_settlements_shop FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE,
    CONSTRAINT fk_settlements_by FOREIGN KEY (settled_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
