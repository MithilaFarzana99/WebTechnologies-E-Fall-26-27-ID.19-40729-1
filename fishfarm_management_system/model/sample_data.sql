-- AquaFarm sample data (used by Settings > Reset Sample Data)
 

SET FOREIGN_KEY_CHECKS = 0;

DELETE FROM treatments;
DELETE FROM health_records;
DELETE FROM water_tests;
DELETE FROM feed_records;
DELETE FROM stock_adjustments;
DELETE FROM stockings;
DELETE FROM harvests;
DELETE FROM sales;
DELETE FROM customers;
DELETE FROM expenses;
DELETE FROM inventory_movements;
DELETE FROM inventory_items;
DELETE FROM duties;
DELETE FROM attendance;
DELETE FROM employees;
DELETE FROM ponds;
DELETE FROM species;

INSERT INTO species (id, species_name) VALUES
(1, 'Rui'), (2, 'Katla'), (3, 'Mrigel'), (4, 'Silver Carp'), (5, 'Tilapia'), (6, 'Pangas'), (7, 'Black Carp'), (8, 'Pabda');

INSERT INTO ponds (id, pond_name, area, depth, capacity, water_condition, status) VALUES
(1, 'Pond A', 40.00, 6.00, 20000, 'good', 'active'),
(2, 'Pond B', 30.00, 5.50, 15000, 'average', 'active'),
(3, 'Pond C', 25.00, 5.00, 10000, 'poor', 'active'),
(4, 'Pond D', 20.00, 5.00, 8000, 'good', 'inactive');

INSERT INTO stockings (id, pond_id, species_id, stocking_date, fingerling_count, unit_price, total_cost, created_by) VALUES
(1, 1, 1, '2026-10-01', 5000, 3.00, 15000.00, 2),
(2, 1, 2, '2026-10-01', 2000, 4.00, 8000.00, 2),
(3, 2, 5, '2026-10-10', 8000, 2.50, 20000.00, 2);

INSERT INTO feed_records (id, pond_id, feed_date, feed_type, quantity_kg, price_per_kg, total_cost, created_by) VALUES
(1, 1, CURDATE(), 'Floating Feed', 25.00, 45.00, 1125.00, 3),
(2, 2, CURDATE(), 'Floating Feed', 18.50, 45.00, 832.50, 3),
(3, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Sinking Feed', 22.00, 44.00, 968.00, 3);

INSERT INTO water_tests (id, pond_id, test_date, ph, temperature, dissolved_oxygen, next_test_date, created_by) VALUES
(1, 1, CURDATE(), 7.20, 28.50, 5.80, DATE_ADD(CURDATE(), INTERVAL 3 DAY), 3),
(2, 3, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 9.10, 31.00, 3.20, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 3);

INSERT INTO health_records (id, pond_id, record_date, symptom, description, photo, created_by) VALUES
(1, 2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Fin rot', 'Fins look damaged in several tilapia', NULL, 4);

INSERT INTO treatments (id, health_record_id, treatment, treatment_date, followup_date, created_by) VALUES
(1, 1, 'Salt bath and Potassium Permanganate', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 5 DAY), 4);

INSERT INTO harvests (id, pond_id, species_id, harvest_date, total_kg, rejected_kg, saleable_kg, price_per_kg, estimated_value, harvested_count, created_by) VALUES
(1, 1, 1, '2026-11-20', 120.00, 5.00, 115.00, 220.00, 25300.00, NULL, 2);

INSERT INTO customers (id, customer_name, phone, email, category, address) VALUES
(1, 'Hasan Fish House', '01811111111', 'hasan@example.com', 'wholesale', 'Mohakhali, Dhaka'),
(2, 'Green Garden Restaurant', '01822222222', NULL, 'restaurant', 'Gulshan, Dhaka');

INSERT INTO sales (id, customer_id, species_id, sale_date, weight_kg, price_per_kg, total_amount, paid_amount, due_amount, payment_status, created_by) VALUES
(1, 1, 1, '2026-11-21', 50.00, 220.00, 11000.00, 6000.00, 5000.00, 'partial', 2),
(2, 2, 2, '2026-11-22', 30.00, 250.00, 7500.00, 7500.00, 0.00, 'paid', 2);

INSERT INTO expenses (id, expense_date, category, pond_id, amount, description, created_by) VALUES
(1, '2026-10-01', 'fingerlings', 1, 23000.00, 'Rui and Katla fingerlings', 2),
(2, '2026-10-10', 'fingerlings', 2, 20000.00, 'Tilapia fingerlings', 2),
(3, '2026-11-01', 'feed', NULL, 12000.00, 'Monthly feed purchase', 2),
(4, '2026-11-05', 'medicine', 3, 2500.00, 'Medicine for Pond C', 2),
(5, '2026-11-10', 'labor', NULL, 15000.00, 'Worker wages', 2),
(6, '2026-11-15', 'electricity', NULL, 3200.00, 'Aerator electricity bill', 2);

INSERT INTO inventory_items (id, item_name, category, unit, quantity, reorder_level) VALUES
(1, 'Floating Feed', 'feed', 'kg', 350.00, 100.00),
(2, 'Sinking Feed', 'feed', 'kg', 80.00, 100.00),
(3, 'Lime (CaCO3)', 'medicine', 'kg', 40.00, 20.00),
(4, 'Potassium Permanganate', 'medicine', 'kg', 5.00, 5.00),
(5, 'Fishing Net', 'supplies', 'pcs', 6.00, 2.00);

INSERT INTO inventory_movements (id, item_id, movement_type, quantity, unit_cost, movement_date, purpose, created_by) VALUES
(1, 1, 'in', 400.00, 38.00, '2026-11-01', 'Monthly purchase', 2),
(2, 1, 'out', 50.00, 0.00, '2026-11-20', 'Daily feeding', 3);

INSERT INTO employees (id, full_name, phone, job_role, joining_date, salary, status) VALUES
(1, 'Jamal Hossain', '01911111111', 'Pond Worker', '2025-01-10', 12000.00, 'active'),
(2, 'Salma Begum', '01922222222', 'Feed Handler', '2025-03-01', 11000.00, 'active'),
(3, 'Abdul Malek', '01933333333', 'Night Guard', '2024-08-15', 10000.00, 'active');

INSERT INTO duties (id, employee_id, pond_id, duty_date, description) VALUES
(1, 1, 1, CURDATE(), 'Clean pond bank and check aerator'),
(2, 2, 2, CURDATE(), 'Morning and evening feeding');

INSERT INTO attendance (id, employee_id, attendance_date, status) VALUES
(1, 1, CURDATE(), 'present'),
(2, 2, CURDATE(), 'present'),
(3, 3, CURDATE(), 'leave');

SET FOREIGN_KEY_CHECKS = 1;