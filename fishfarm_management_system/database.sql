-- Fish Farm Management System (AquaFarm) Database
-- Created: November 30, 2026
-- WARNING: importing this file drops and recreates fish_farm_db (all data is deleted)

DROP DATABASE IF EXISTS fish_farm_db;
CREATE DATABASE fish_farm_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE fish_farm_db;

-- Users Table (all 4 roles login from this table)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    username VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20),
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'manager', 'staff', 'veterinarian') NOT NULL,
    status ENUM('pending', 'approved', 'rejected', 'blocked') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Ponds Table (ponds are deactivated, never deleted)
CREATE TABLE ponds (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pond_name VARCHAR(100) NOT NULL UNIQUE,
    area DECIMAL(10,2) NOT NULL,
    depth DECIMAL(6,2) NOT NULL,
    capacity INT NOT NULL,
    water_condition ENUM('good', 'average', 'poor') DEFAULT 'good',
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Species Table (fixed catalogue)
CREATE TABLE species (
    id INT AUTO_INCREMENT PRIMARY KEY,
    species_name VARCHAR(100) NOT NULL UNIQUE
);

-- Stocking Records (fingerlings bought and released)
CREATE TABLE stockings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pond_id INT NOT NULL,
    species_id INT NOT NULL,
    stocking_date DATE NOT NULL,
    fingerling_count INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL DEFAULT 0,
    total_cost DECIMAL(12,2) NOT NULL DEFAULT 0,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pond_id) REFERENCES ponds(id),
    FOREIGN KEY (species_id) REFERENCES species(id)
);

-- Stock Adjustments (mortality or recount corrections)
CREATE TABLE stock_adjustments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pond_id INT NOT NULL,
    species_id INT NOT NULL,
    adjustment_count INT NOT NULL,
    reason VARCHAR(255) NOT NULL,
    adjustment_date DATE NOT NULL,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pond_id) REFERENCES ponds(id),
    FOREIGN KEY (species_id) REFERENCES species(id)
);

-- Feed Records
CREATE TABLE feed_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pond_id INT NOT NULL,
    feed_date DATE NOT NULL,
    feed_type VARCHAR(100) NOT NULL,
    quantity_kg DECIMAL(10,2) NOT NULL,
    price_per_kg DECIMAL(10,2) NOT NULL DEFAULT 0,
    total_cost DECIMAL(12,2) NOT NULL DEFAULT 0,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pond_id) REFERENCES ponds(id)
);

-- Water Tests
CREATE TABLE water_tests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pond_id INT NOT NULL,
    test_date DATE NOT NULL,
    ph DECIMAL(4,2) NOT NULL,
    temperature DECIMAL(5,2) NOT NULL,
    dissolved_oxygen DECIMAL(5,2) NOT NULL,
    next_test_date DATE,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pond_id) REFERENCES ponds(id)
);

-- Health Observations
CREATE TABLE health_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pond_id INT NOT NULL,
    record_date DATE NOT NULL,
    symptom VARCHAR(100) NOT NULL,
    description TEXT,
    photo VARCHAR(255),
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pond_id) REFERENCES ponds(id)
);

-- Treatments (linked to a health observation)
CREATE TABLE treatments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    health_record_id INT NOT NULL,
    treatment VARCHAR(255) NOT NULL,
    treatment_date DATE NOT NULL,
    followup_date DATE,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (health_record_id) REFERENCES health_records(id) ON DELETE CASCADE
);

-- Harvest Records
CREATE TABLE harvests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pond_id INT NOT NULL,
    species_id INT NOT NULL,
    harvest_date DATE NOT NULL,
    total_kg DECIMAL(10,2) NOT NULL,
    rejected_kg DECIMAL(10,2) NOT NULL DEFAULT 0,
    saleable_kg DECIMAL(10,2) NOT NULL,
    price_per_kg DECIMAL(10,2) NOT NULL DEFAULT 0,
    estimated_value DECIMAL(12,2) NOT NULL DEFAULT 0,
    harvested_count INT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pond_id) REFERENCES ponds(id),
    FOREIGN KEY (species_id) REFERENCES species(id)
);

-- Customers
CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(150),
    category ENUM('retail', 'wholesale', 'restaurant') DEFAULT 'retail',
    address VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Sales
CREATE TABLE sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    species_id INT NOT NULL,
    sale_date DATE NOT NULL,
    weight_kg DECIMAL(10,2) NOT NULL,
    price_per_kg DECIMAL(10,2) NOT NULL,
    total_amount DECIMAL(12,2) NOT NULL,
    paid_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
    due_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
    payment_status ENUM('paid', 'partial', 'due') DEFAULT 'due',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (species_id) REFERENCES species(id)
);

-- Expenses (pond_id is empty for general expenses)
CREATE TABLE expenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    expense_date DATE NOT NULL,
    category ENUM('fingerlings', 'feed', 'medicine', 'labor', 'electricity', 'transport', 'other') NOT NULL,
    pond_id INT,
    amount DECIMAL(12,2) NOT NULL,
    description VARCHAR(255) NOT NULL,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pond_id) REFERENCES ponds(id)
);

-- Inventory Items
CREATE TABLE inventory_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_name VARCHAR(150) NOT NULL UNIQUE,
    category ENUM('feed', 'medicine', 'supplies') NOT NULL,
    unit VARCHAR(20) NOT NULL,
    quantity DECIMAL(10,2) NOT NULL DEFAULT 0,
    reorder_level DECIMAL(10,2) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Inventory Movements (stock in / stock out history)
CREATE TABLE inventory_movements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    movement_type ENUM('in', 'out') NOT NULL,
    quantity DECIMAL(10,2) NOT NULL,
    unit_cost DECIMAL(10,2) NOT NULL DEFAULT 0,
    movement_date DATE NOT NULL,
    purpose VARCHAR(255),
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id) REFERENCES inventory_items(id)
);

-- Employees (farm workers, not system users)
CREATE TABLE employees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    job_role VARCHAR(50) NOT NULL,
    joining_date DATE NOT NULL,
    salary DECIMAL(10,2) NOT NULL DEFAULT 0,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Duty Assignments
CREATE TABLE duties (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    pond_id INT,
    duty_date DATE NOT NULL,
    description VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id),
    FOREIGN KEY (pond_id) REFERENCES ponds(id)
);

-- Attendance (one row per employee per day)
CREATE TABLE attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    attendance_date DATE NOT NULL,
    status ENUM('present', 'absent', 'leave') NOT NULL,
    UNIQUE KEY unique_attendance (employee_id, attendance_date),
    FOREIGN KEY (employee_id) REFERENCES employees(id)
);

-- ===================== SAMPLE DATA =====================
-- Default password for all sample users: password

INSERT INTO users (full_name, username, email, phone, password, role, status) VALUES
('System Admin', 'admin', 'admin@aquafarm.com', '01711111111', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'approved'),
('Rahim Uddin', 'manager', 'manager@aquafarm.com', '01722222222', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'manager', 'approved'),
('Karim Mia', 'staff', 'staff@aquafarm.com', '01733333333', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff', 'approved'),
('Dr. Nasrin Akter', 'vet', 'vet@aquafarm.com', '01744444444', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'veterinarian', 'approved');

INSERT INTO species (species_name) VALUES
('Rui'), ('Katla'), ('Mrigel'), ('Silver Carp'), ('Tilapia'), ('Pangas'), ('Black Carp'), ('Pabda');

INSERT INTO ponds (pond_name, area, depth, capacity, water_condition, status) VALUES
('Pond A', 40.00, 6.00, 20000, 'good', 'active'),
('Pond B', 30.00, 5.50, 15000, 'average', 'active'),
('Pond C', 25.00, 5.00, 10000, 'poor', 'active'),
('Pond D', 20.00, 5.00, 8000, 'good', 'inactive');

INSERT INTO stockings (pond_id, species_id, stocking_date, fingerling_count, unit_price, total_cost, created_by) VALUES
(1, 1, '2026-10-01', 5000, 3.00, 15000.00, 2),
(1, 2, '2026-10-01', 2000, 4.00, 8000.00, 2),
(2, 5, '2026-10-10', 8000, 2.50, 20000.00, 2);

INSERT INTO feed_records (pond_id, feed_date, feed_type, quantity_kg, price_per_kg, total_cost, created_by) VALUES
(1, CURDATE(), 'Floating Feed', 25.00, 45.00, 1125.00, 3),
(2, CURDATE(), 'Floating Feed', 18.50, 45.00, 832.50, 3),
(1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Sinking Feed', 22.00, 44.00, 968.00, 3);

INSERT INTO water_tests (pond_id, test_date, ph, temperature, dissolved_oxygen, next_test_date, created_by) VALUES
(1, CURDATE(), 7.20, 28.50, 5.80, DATE_ADD(CURDATE(), INTERVAL 3 DAY), 3),
(3, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 9.10, 31.00, 3.20, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 3);

INSERT INTO health_records (pond_id, record_date, symptom, description, photo, created_by) VALUES
(2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Fin rot', 'Fins look damaged in several tilapia', NULL, 4);

INSERT INTO treatments (health_record_id, treatment, treatment_date, followup_date, created_by) VALUES
(1, 'Salt bath and Potassium Permanganate', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 5 DAY), 4);

INSERT INTO harvests (pond_id, species_id, harvest_date, total_kg, rejected_kg, saleable_kg, price_per_kg, estimated_value, harvested_count, created_by) VALUES
(1, 1, '2026-11-20', 120.00, 5.00, 115.00, 220.00, 25300.00, NULL, 2);

INSERT INTO customers (customer_name, phone, email, category, address) VALUES
('Hasan Fish House', '01811111111', 'hasan@example.com', 'wholesale', 'Mohakhali, Dhaka'),
('Green Garden Restaurant', '01822222222', NULL, 'restaurant', 'Gulshan, Dhaka');

INSERT INTO sales (customer_id, species_id, sale_date, weight_kg, price_per_kg, total_amount, paid_amount, due_amount, payment_status, created_by) VALUES
(1, 1, '2026-11-21', 50.00, 220.00, 11000.00, 6000.00, 5000.00, 'partial', 2),
(2, 2, '2026-11-22', 30.00, 250.00, 7500.00, 7500.00, 0.00, 'paid', 2);

INSERT INTO expenses (expense_date, category, pond_id, amount, description, created_by) VALUES
('2026-10-01', 'fingerlings', 1, 23000.00, 'Rui and Katla fingerlings', 2),
('2026-10-10', 'fingerlings', 2, 20000.00, 'Tilapia fingerlings', 2),
('2026-11-01', 'feed', NULL, 12000.00, 'Monthly feed purchase', 2),
('2026-11-05', 'medicine', 3, 2500.00, 'Medicine for Pond C', 2),
('2026-11-10', 'labor', NULL, 15000.00, 'Worker wages', 2),
('2026-11-15', 'electricity', NULL, 3200.00, 'Aerator electricity bill', 2);

INSERT INTO inventory_items (item_name, category, unit, quantity, reorder_level) VALUES
('Floating Feed', 'feed', 'kg', 350.00, 100.00),
('Sinking Feed', 'feed', 'kg', 80.00, 100.00),
('Lime (CaCO3)', 'medicine', 'kg', 40.00, 20.00),
('Potassium Permanganate', 'medicine', 'kg', 5.00, 5.00),
('Fishing Net', 'supplies', 'pcs', 6.00, 2.00);

INSERT INTO inventory_movements (item_id, movement_type, quantity, unit_cost, movement_date, purpose, created_by) VALUES
(1, 'in', 400.00, 38.00, '2026-11-01', 'Monthly purchase', 2),
(1, 'out', 50.00, 0.00, '2026-11-20', 'Daily feeding', 3);

INSERT INTO employees (full_name, phone, job_role, joining_date, salary, status) VALUES
('Jamal Hossain', '01911111111', 'Pond Worker', '2025-01-10', 12000.00, 'active'),
('Salma Begum', '01922222222', 'Feed Handler', '2025-03-01', 11000.00, 'active'),
('Abdul Malek', '01933333333', 'Night Guard', '2024-08-15', 10000.00, 'active');

INSERT INTO duties (employee_id, pond_id, duty_date, description) VALUES
(1, 1, CURDATE(), 'Clean pond bank and check aerator'),
(2, 2, CURDATE(), 'Morning and evening feeding');

INSERT INTO attendance (employee_id, attendance_date, status) VALUES
(1, CURDATE(), 'present'),
(2, CURDATE(), 'present'),
(3, CURDATE(), 'leave');