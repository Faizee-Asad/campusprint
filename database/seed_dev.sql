-- =============================================================================
-- DEVELOPMENT SEED ONLY — DO NOT RUN IN PRODUCTION
-- =============================================================================
-- Creates sample Super Admin & Shop Owner accounts for local testing.
-- Change or delete these accounts before deploying to Hostinger.
--
--   Super Admin : admin@campusprint.local / Admin@1234
--   Shop Owner  : owner@campusprint.local / Owner@1234
-- =============================================================================

INSERT IGNORE INTO users (name, phone, email, password_hash, role, status) VALUES
    (
        'Asad Faizee (Admin)',
        '9000000001',
        'admin@campusprint.local',
        '$2y$10$LdYRGvHZOlaAycRok.MsA.pasFO5v1VyxuIKdu6ROCjiC41DLSIXi',
        'super_admin',
        'active'
    ),
    (
        'Demo Print Shop Owner',
        '9000000002',
        'owner@campusprint.local',
        '$2y$10$VjZm3tEMnwIOJCKkmy4gXOxk9ek2yXIw4sp702VM/tyNuOai30DF.',
        'owner',
        'active'
    );

-- Milestone 3 — Sample city, college, hostels, and shop
INSERT IGNORE INTO cities (name, state, is_active) VALUES
    ('Pune', 'Maharashtra', 1);

INSERT INTO colleges (city_id, name)
SELECT c.id, 'Sample Engineering College'
FROM cities c
WHERE c.name = 'Pune' AND c.state = 'Maharashtra'
  AND NOT EXISTS (SELECT 1 FROM colleges WHERE name = 'Sample Engineering College');

INSERT INTO hostels (city_id, college_id, name, type, address, handover_point, delivery_cutoff_time, allow_entry, is_active)
SELECT c.id, col.id, 'Narmada Girls Hostel', 'girls', 'Near Campus Gate 2', 'Main gate / Warden desk', '21:00:00', 0, 1
FROM cities c
LEFT JOIN colleges col ON col.city_id = c.id AND col.name = 'Sample Engineering College'
WHERE c.name = 'Pune' AND c.state = 'Maharashtra'
  AND NOT EXISTS (SELECT 1 FROM hostels WHERE name = 'Narmada Girls Hostel');

INSERT INTO hostels (city_id, college_id, name, type, address, handover_point, delivery_cutoff_time, allow_entry, is_active)
SELECT c.id, col.id, 'Sahyadri Boys Hostel', 'boys', 'East Campus Road', 'Security desk', '22:00:00', 0, 1
FROM cities c
LEFT JOIN colleges col ON col.city_id = c.id AND col.name = 'Sample Engineering College'
WHERE c.name = 'Pune' AND c.state = 'Maharashtra'
  AND NOT EXISTS (SELECT 1 FROM hostels WHERE name = 'Sahyadri Boys Hostel');

INSERT IGNORE INTO shops (owner_id, name, slug, phone, address, upi_id, is_online, opens_at, closes_at, min_order_paise, express_fee_paise, slab_basis, commission_type, commission_value, status)
SELECT u.id, 'QuickPrint Campus Hub', 'quickprint-campus-hub', '9000000002', 'Shop 4, College Market', 'quickprint@upi', 1, '09:00:00', '21:00:00', 1000, 1000, 'page', 'flat', 300, 'active'
FROM users u
WHERE u.email = 'owner@campusprint.local';

-- Milestone 4 — Default rate card slabs for QuickPrint Campus Hub
INSERT INTO rate_cards (shop_id, color_mode, side, paper_size, min_pages, max_pages, price_paise)
SELECT s.id, rc.color_mode, rc.side, rc.paper_size, rc.min_pages, rc.max_pages, rc.price_paise
FROM shops s
CROSS JOIN (
    SELECT 'bw' AS color_mode, 'single' AS side, 'A4' AS paper_size, 1 AS min_pages, 20 AS max_pages, 200 AS price_paise
    UNION ALL SELECT 'bw', 'single', 'A4', 21, 100, 150
    UNION ALL SELECT 'bw', 'single', 'A4', 101, NULL, 100
    UNION ALL SELECT 'bw', 'double', 'A4', 1, 20, 150
    UNION ALL SELECT 'bw', 'double', 'A4', 21, 100, 120
    UNION ALL SELECT 'bw', 'double', 'A4', 101, NULL, 80
    UNION ALL SELECT 'color', 'single', 'A4', 1, NULL, 600
    UNION ALL SELECT 'color', 'double', 'A4', 1, NULL, 500
    UNION ALL SELECT 'color_photo', 'single', 'A4', 1, NULL, 1500
    UNION ALL SELECT 'bw', 'single', 'A3', 1, NULL, 500
    UNION ALL SELECT 'bw', 'single', 'Legal', 1, NULL, 300
) rc
WHERE s.slug = 'quickprint-campus-hub'
  AND NOT EXISTS (SELECT 1 FROM rate_cards WHERE shop_id = s.id);

-- Default add-on services (binding, lamination, etc.)
INSERT INTO services (shop_id, name, category, price_paise, unit, is_active)
SELECT s.id, sv.name, sv.category, sv.price_paise, sv.unit, 1
FROM shops s
CROSS JOIN (
    SELECT 'Staple' AS name, 'binding' AS category, 500 AS price_paise, 'per copy' AS unit
    UNION ALL SELECT 'Spiral Binding', 'binding', 3000, 'per copy'
    UNION ALL SELECT 'Hard Binding', 'binding', 12000, 'per copy'
    UNION ALL SELECT 'Lamination (A4)', 'lamination', 2000, 'per sheet'
    UNION ALL SELECT 'Passport Photos (8 pcs)', 'addon', 6000, 'per set'
    UNION ALL SELECT 'Document Scanning', 'addon', 500, 'per page'
) sv
WHERE s.slug = 'quickprint-campus-hub'
  AND NOT EXISTS (SELECT 1 FROM services WHERE shop_id = s.id);

-- Map demo shop to sample hostels with delivery fee & free-delivery threshold
INSERT IGNORE INTO shop_hostels (shop_id, hostel_id, delivery_fee_paise, free_delivery_above_paise, is_active)
SELECT s.id, h.id, 1000, 10000, 1
FROM shops s
CROSS JOIN hostels h
WHERE s.slug = 'quickprint-campus-hub';
