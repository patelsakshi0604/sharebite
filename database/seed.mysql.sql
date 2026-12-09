-- Optional demo data for MySQL. Run after schema.mysql.sql.
-- Both demo accounts use the password: password123
USE sharebite;

INSERT INTO users (name, email, password_hash, role, phone, city, organisation) VALUES
('Green Leaf Restaurant', 'donor@sharebite.test', '$2y$10$s8S4ML5NjUSUCHD3Pq0eFeRHpfs0x507dTWkmo3fapVPP6ayIVeoC', 'donor', '250-555-0101', 'Victoria', 'Green Leaf Restaurant'),
('Hope Community Kitchen', 'receiver@sharebite.test', '$2y$10$s8S4ML5NjUSUCHD3Pq0eFeRHpfs0x507dTWkmo3fapVPP6ayIVeoC', 'receiver', '250-555-0144', 'Victoria', 'Hope Community Kitchen');

INSERT INTO donations (donor_id, food_name, quantity, food_type, best_before, pickup_from, pickup_to, pickup_address, notes) VALUES
((SELECT id FROM users WHERE email = 'donor@sharebite.test'), 'Vegetable biryani', 25, 'vegetarian',
 NOW() + INTERVAL 1 DAY, NOW() + INTERVAL 2 HOUR, NOW() + INTERVAL 5 HOUR, '1020 Fort St, Victoria', 'Packed in foil trays. Please bring bags.'),
((SELECT id FROM users WHERE email = 'donor@sharebite.test'), 'Bread and pastries', 60, 'vegetarian',
 NOW() + INTERVAL 2 DAY, NOW() + INTERVAL 1 DAY, NOW() + INTERVAL 27 HOUR, '1020 Fort St, Victoria', NULL);
