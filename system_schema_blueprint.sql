CREATE DATABASE IF NOT EXISTS azani_isp DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE azani_isp;

-- 1. INSTITUTIONS TABLE
CREATE TABLE institutions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    category ENUM('Primary', 'Junior', 'Senior', 'College') NOT NULL,
    contact_name VARCHAR(100) NOT NULL,
    contact_position VARCHAR(50) NOT NULL,
    contact_phone VARCHAR(15) NOT NULL,
    contact_email VARCHAR(100) NOT NULL,
    registration_status ENUM('Pending', 'Registered', 'Active', 'Suspended') DEFAULT 'Pending',
    current_bandwidth ENUM('4MBPS', '10MBPS', '20MBPS', '25MBPS', '50MBPS') NOT NULL,
    registration_date DATE NOT NULL,
    INDEX idx_category (category),
    INDEX idx_status (registration_status)
) ENGINE=InnoDB;

-- 2. INFRASTRUCTURE ASSESSMENTS TABLE
CREATE TABLE infrastructure_assessments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    institution_id INT UNIQUE NOT NULL,
    computers_needed INT DEFAULT 0,
    lan_nodes_needed INT DEFAULT 0,
    is_ready_for_connectivity TINYINT(1) DEFAULT 0,
    assessment_date DATE NOT NULL,
    FOREIGN KEY (institution_id) REFERENCES institutions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. BILLS TABLE
CREATE TABLE bills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    institution_id INT NOT NULL,
    bill_type ENUM('Registration', 'Installation', 'Hardware', 'Monthly') NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    discount_applied DECIMAL(12,2) DEFAULT 0.00,
    fine_applied DECIMAL(12,2) DEFAULT 0.00,
    net_amount DECIMAL(12,2) GENERATED ALWAYS AS (amount - discount_applied + fine_applied) STORED,
    billing_date DATE NOT NULL,
    due_date DATE NOT NULL,
    payment_status ENUM('Unpaid', 'Partially Paid', 'Paid', 'Overdue', 'Disputed') DEFAULT 'Unpaid',
    FOREIGN KEY (institution_id) REFERENCES institutions(id) ON DELETE CASCADE,
    INDEX idx_bill_status (payment_status),
    INDEX idx_billing_date (billing_date)
) ENGINE=InnoDB;

-- 4. PAYMENTS TABLE
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    institution_id INT NOT NULL,
    bill_id INT DEFAULT NULL,
    amount_paid DECIMAL(12,2) NOT NULL,
    payment_date DATE NOT NULL,
    payment_method ENUM('M-Pesa', 'Bank Transfer', 'Cheque') NOT NULL,
    reference_number VARCHAR(50) UNIQUE NOT NULL,
    FOREIGN KEY (institution_id) REFERENCES institutions(id) ON DELETE CASCADE,
    FOREIGN KEY (bill_id) REFERENCES bills(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 5. OVERDUE FINES TABLE
CREATE TABLE overdue_fines (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bill_id INT UNIQUE NOT NULL,
    fine_amount DECIMAL(12,2) NOT NULL,
    date_applied DATE NOT NULL,
    FOREIGN KEY (bill_id) REFERENCES bills(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. AUDIT LOGS TABLE
CREATE TABLE audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    institution_id INT DEFAULT NULL,
    action_performed VARCHAR(255) NOT NULL,
    performed_by VARCHAR(100) DEFAULT 'System_Automator',
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (institution_id) REFERENCES institutions(id) ON DELETE SET NULL
) ENGINE=InnoDB;