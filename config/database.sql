DROP DATABASE IF EXISTS ibhims;

CREATE DATABASE ibhims;

USE ibhims;


-- =========================================================
-- ROLES
-- =========================================================

CREATE TABLE roles (
    role_id INT AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(50) NOT NULL UNIQUE
);


-- =========================================================
-- USERS
-- =========================================================

CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    role_id INT NOT NULL,
    purok_id INT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    middle_name VARCHAR(100) NULL,
    last_name VARCHAR(100) NOT NULL,
    birth_date DATE NULL,
    sex ENUM('Male', 'Female', 'Other') NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    contact_no VARCHAR(30) NULL,
    address TEXT NULL,
    profile_picture VARCHAR(255) NULL,
    status ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id)
        REFERENCES roles(role_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);


-- =========================================================
-- SECURITY QUESTIONS
-- =========================================================

CREATE TABLE security_questions (
    security_question_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    question_type ENUM(
        'favorite_color',
        'pet_name',
        'birth_city',
        'mother_maiden'
    ) NOT NULL,
    question VARCHAR(255) NOT NULL,
    answer_hash VARCHAR(255) NOT NULL,
    FOREIGN KEY (user_id)
        REFERENCES users(user_id)
);


-- =========================================================
-- PATIENTS
-- =========================================================

CREATE TABLE patients (
    patient_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL UNIQUE,
    middle_name VARCHAR(100),
    birth_date DATE,
    sex ENUM('Male', 'Female', 'Other'),
    address TEXT,
    contact_number VARCHAR(30),
    blood_type VARCHAR(5),
    emergency_contact VARCHAR(150),
    FOREIGN KEY (user_id)
        REFERENCES users(user_id)
);


-- =========================================================
-- MEDICINE CATEGORIES
-- =========================================================

CREATE TABLE medicine_categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE
);


-- =========================================================
-- MEDICINES
-- =========================================================

CREATE TABLE medicines (
    medicine_id INT AUTO_INCREMENT PRIMARY KEY,
    medicine_name VARCHAR(150) NOT NULL,
    generic_name VARCHAR(150),
    category_id INT NOT NULL,
    status ENUM(
        'In Stock',
        'Low Stock',
        'Out of Stock',
        'Expired',
        'Inactive'
    ) NOT NULL DEFAULT 'In Stock',
    dosage VARCHAR(100),
    unit VARCHAR(50) NOT NULL DEFAULT 'tablet',
    stock_units INT NOT NULL DEFAULT 0,
    reorder_level INT NOT NULL DEFAULT 20,
    expiration_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id)
        REFERENCES medicine_categories(category_id)
);


-- =========================================================
-- CONSULTATIONS
CREATE TRIGGER medicines_status_before_insert
BEFORE INSERT ON medicines
FOR EACH ROW
SET NEW.status = CASE
    WHEN NEW.status = 'Inactive' THEN 'Inactive'
    WHEN NEW.expiration_date IS NOT NULL AND LAST_DAY(NEW.expiration_date) < CURDATE() THEN 'Expired'
    WHEN NEW.stock_units <= 0 THEN 'Out of Stock'
    WHEN NEW.stock_units <= NEW.reorder_level THEN 'Low Stock'
    ELSE 'In Stock'
END;

CREATE TRIGGER medicines_status_before_update
BEFORE UPDATE ON medicines
FOR EACH ROW
SET NEW.status = CASE
    WHEN NEW.status = 'Inactive' THEN 'Inactive'
    WHEN NEW.expiration_date IS NOT NULL AND LAST_DAY(NEW.expiration_date) < CURDATE() THEN 'Expired'
    WHEN NEW.stock_units <= 0 THEN 'Out of Stock'
    WHEN NEW.stock_units <= NEW.reorder_level THEN 'Low Stock'
    ELSE 'In Stock'
END;


-- =========================================================

CREATE TABLE consultations (
    consultation_id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    medicine_id INT NULL,
    diagnosis VARCHAR(255) NOT NULL,
    frequency VARCHAR(100),
    duration VARCHAR(100),
    quantity INT,
    instructions TEXT,
    consultation_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    type VARCHAR(255),
    FOREIGN KEY (patient_id)
        REFERENCES patients(patient_id),
    FOREIGN KEY (medicine_id)
        REFERENCES medicines(medicine_id)
);


-- =========================================================
-- PRESCRIPTIONS
-- =========================================================

CREATE TABLE prescriptions (
    prescription_id INT AUTO_INCREMENT PRIMARY KEY,
    consultation_id INT NOT NULL,
    medicine_id INT NOT NULL,
    dosage VARCHAR(100),
    frequency VARCHAR(100),
    duration VARCHAR(100),
    FOREIGN KEY (consultation_id)
        REFERENCES consultations(consultation_id),
    FOREIGN KEY (medicine_id)
        REFERENCES medicines(medicine_id)
);


-- =========================================================
-- AUDIT LOGS
-- =========================================================

CREATE TABLE audit_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    activity VARCHAR(255) NOT NULL,
    timestamp DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)
        REFERENCES users(user_id)
);


-- =========================================================
-- INVENTORY TRANSACTIONS
-- =========================================================

CREATE TABLE inventory_transactions (
    transaction_id INT AUTO_INCREMENT PRIMARY KEY,
    medicine_id INT NOT NULL,
    user_id INT NOT NULL,
    transaction_type ENUM(
        'Stock In',
        'Stock Out',
        'Adjustment',
        'Disposal'
    ) NOT NULL,
    quantity_changed INT NOT NULL,
    transaction_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    remarks TEXT,
    FOREIGN KEY (medicine_id)
        REFERENCES medicines(medicine_id),
    FOREIGN KEY (user_id)
        REFERENCES users(user_id)
);


-- =========================================================
-- STOCK COUNTS
-- =========================================================

CREATE TABLE stock_counts (
    stock_count_id INT AUTO_INCREMENT PRIMARY KEY,
    count_date DATE NOT NULL,
    counted_by INT NOT NULL,
    status ENUM(
        'Completed',
        'Pending',
        'Cancelled'
    ) NOT NULL DEFAULT 'Completed',
    notes TEXT,
    FOREIGN KEY (counted_by)
        REFERENCES users(user_id)
);


-- =========================================================
-- STOCK COUNT ITEMS
-- =========================================================

CREATE TABLE stock_count_items (
    stock_count_item_id INT AUTO_INCREMENT PRIMARY KEY,
    stock_count_id INT NOT NULL,
    medicine_id INT NOT NULL,
    system_quantity INT NOT NULL,
    counted_quantity INT NOT NULL,
    variance INT GENERATED ALWAYS AS
        (counted_quantity - system_quantity) STORED,
    FOREIGN KEY (stock_count_id)
        REFERENCES stock_counts(stock_count_id),
    FOREIGN KEY (medicine_id)
        REFERENCES medicines(medicine_id),
    UNIQUE (stock_count_id, medicine_id)
);


-- =========================================================
-- DOCUMENT TYPES
-- =========================================================

CREATE TABLE document_types (
    document_type_id INT AUTO_INCREMENT PRIMARY KEY,
    document_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT
);


-- =========================================================
-- REQUEST NATURES
-- =========================================================

CREATE TABLE request_natures (
    nature_id INT AUTO_INCREMENT PRIMARY KEY,
    nature_name VARCHAR(100) NOT NULL UNIQUE
);


-- =========================================================
-- DOCUMENT REQUESTS
-- =========================================================

CREATE TABLE document_requests (
    request_id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NULL,
    document_type_id INT NOT NULL,
    nature_id INT NOT NULL,
    request_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status ENUM(
        'Pending',
        'Approved',
        'Declined'
    ) NOT NULL DEFAULT 'Pending',

    requester_first_name VARCHAR(100) NOT NULL,
    requester_last_name VARCHAR(100) NOT NULL,
    requester_middle_name VARCHAR(100),
    requester_address TEXT NOT NULL,
    requester_contact VARCHAR(30),
    requester_email VARCHAR(100),

    proxy_first_name VARCHAR(100),
    proxy_last_name VARCHAR(100),

    copies INT NOT NULL DEFAULT 1,

    id_front_path VARCHAR(255),
    id_back_path VARCHAR(255),

    processed_by INT NULL,
    processed_date DATETIME NULL,
    remarks TEXT,

    FOREIGN KEY (patient_id)
        REFERENCES patients(patient_id),

    FOREIGN KEY (document_type_id)
        REFERENCES document_types(document_type_id),

    FOREIGN KEY (nature_id)
        REFERENCES request_natures(nature_id),

    FOREIGN KEY (processed_by)
        REFERENCES users(user_id)
);


-- =========================================================
-- INSERT ROLES
-- =========================================================

INSERT INTO roles (role_name) VALUES
('Super Administrator'),
('Administrator'),
('Nurse'),
('BHW'),
('Barangay Captain');


-- =========================================================
-- INSERT USERS
-- =========================================================

INSERT INTO users (
    role_id,
    purok_id,
    username,
    password_hash,
    first_name,
    middle_name,
    last_name,
    birth_date,
    sex,
    email,
    contact_no,
    address,
    profile_picture,
    status
)
VALUES
(
    1,
    1,
    'superadmin',
    '$2y$10$BIQmb1FGvlGd86P7lAuN4.LHGTiHtes.r7EmW/8wRT9JIr4inmo2C',
    'Ana',
    'M.',
    'Reyes',
    '1988-05-14',
    'Female',
    'ana@example.test',
    '09170000001',
    'Purok 1, Barangay Magtanggol',
    NULL,
    'Active'
),
(
    2,
    2,
    'admin1',
    '$2y$10$BIQmb1FGvlGd86P7lAuN4.LHGTiHtes.r7EmW/8wRT9JIr4inmo2C',
    'Marco',
    'D.',
    'Santos',
    '1990-09-21',
    'Male',
    'marco@example.test',
    '09170000002',
    'Purok 2, Barangay Magtanggol',
    NULL,
    'Active'
),
(
    3,
    3,
    'nurse1',
    '$2y$10$BIQmb1FGvlGd86P7lAuN4.LHGTiHtes.r7EmW/8wRT9JIr4inmo2C',
    'Liza',
    'R.',
    'Cruz',
    '1995-02-08',
    'Female',
    'liza@example.test',
    '09170000003',
    'Purok 3, Barangay Magtanggol',
    NULL,
    'Active'
),
(
    4,
    4,
    'bhw1',
    '$2y$10$BIQmb1FGvlGd86P7lAuN4.LHGTiHtes.r7EmW/8wRT9JIr4inmo2C',
    'Ramon',
    'L.',
    'Garcia',
    '1984-11-30',
    'Male',
    'ramon@example.test',
    '09170000004',
    'Purok 4, Barangay Magtanggol',
    NULL,
    'Active'
);


-- =========================================================
-- SECURITY QUESTIONS
-- =========================================================

INSERT INTO security_questions
(user_id, question_type, question, answer_hash)
VALUES
(1, 'favorite_color', 'What is your favorite color?', MD5('blue')),
(1, 'pet_name', 'What is your pet''s name?', MD5('max')),
(1, 'birth_city', 'What city were you born in?', MD5('munoz')),
(1, 'mother_maiden', 'What is your mother''s maiden name?', MD5('mother')),

(2, 'favorite_color', 'What is your favorite color?', MD5('blue')),
(2, 'pet_name', 'What is your pet''s name?', MD5('max')),
(2, 'birth_city', 'What city were you born in?', MD5('munoz')),
(2, 'mother_maiden', 'What is your mother''s maiden name?', MD5('mother')),

(3, 'favorite_color', 'What is your favorite color?', MD5('blue')),
(3, 'pet_name', 'What is your pet''s name?', MD5('max')),
(3, 'birth_city', 'What city were you born in?', MD5('munoz')),
(3, 'mother_maiden', 'What is your mother''s maiden name?', MD5('mother')),

(4, 'favorite_color', 'What is your favorite color?', MD5('blue')),
(4, 'pet_name', 'What is your pet''s name?', MD5('max')),
(4, 'birth_city', 'What city were you born in?', MD5('munoz')),
(4, 'mother_maiden', 'What is your mother''s maiden name?', MD5('mother'));


-- =========================================================
-- MEDICINE CATEGORIES
-- =========================================================

INSERT INTO medicine_categories (category_name) VALUES
('Pain Relief & Fever'),
('Antibiotics'),
('High Blood Pressure'),
('Diabetes'),
('Allergy'),
('Stomach & Digestion'),
('Vitamins & Supplements'),
('Cough, Cold & Breathing'),
('Other'),
('Worms & Parasites'),
('Skin Care'),
('Reproductive Health');


-- =========================================================
-- PATIENTS
-- =========================================================

INSERT INTO patients (
    user_id,
    middle_name,
    birth_date,
    sex,
    address,
    contact_number,
    blood_type,
    emergency_contact
)
VALUES
(
    NULL,
    'M.',
    '1994-04-10',
    'Female',
    'Barangay Magtanggol',
    '09170000101',
    'O+',
    'Pedro Dela Cruz'
),
(
    NULL,
    'R.',
    '1981-11-22',
    'Male',
    'Barangay Magtanggol',
    '09170000102',
    'A+',
    'Maria Santos'
),
(
    NULL,
    'L.',
    '2004-07-05',
    'Female',
    'Barangay Magtanggol',
    '09170000103',
    'B+',
    'Jose Ramos'
),
(
    NULL,
    'T.',
    '1967-02-18',
    'Male',
    'Barangay Magtanggol',
    '09170000104',
    'O-',
    'Lina Torres'
);


-- =========================================================
-- MEDICINES
-- =========================================================

INSERT INTO medicines (
    medicine_name,
    generic_name,
    category_id,
    status,
    dosage,
    unit,
    stock_units,
    reorder_level,
    expiration_date
)
VALUES
(
    'Paracetamol 500mg',
    'Paracetamol',
    1,
    'Low Stock',
    '500mg',
    'tablet',
    10,
    20,
    DATE_ADD(CURDATE(), INTERVAL 90 DAY)
),
(
    'Amoxicillin 500mg',
    'Amoxicillin',
    2,
    'In Stock',
    '500mg',
    'capsule',
    80,
    20,
    DATE_ADD(CURDATE(), INTERVAL 12 DAY)
),
(
    'Amlodipine 5mg',
    'Amlodipine',
    3,
    'In Stock',
    '5mg',
    'tablet',
    60,
    20,
    DATE_ADD(CURDATE(), INTERVAL 180 DAY)
),
(
    'Vitamin C 500mg',
    'Ascorbic Acid',
    7,
    'Expired',
    '500mg',
    'tablet',
    15,
    20,
    DATE_SUB(CURDATE(), INTERVAL 7 DAY)
);


-- =========================================================
-- CONSULTATIONS
-- =========================================================

INSERT INTO consultations (
    patient_id,
    medicine_id,
    diagnosis,
    frequency,
    duration,
    quantity,
    instructions,
    consultation_date,
    type
)
VALUES
(
    1,
    1,
    'Common Cold',
    '3 times daily',
    '3 days',
    9,
    'Take after meals',
    DATE_SUB(NOW(), INTERVAL 6 DAY),
    NULL
),
(
    2,
    3,
    'Hypertension',
    'Once daily',
    '30 days',
    30,
    'Monitor blood pressure',
    DATE_SUB(NOW(), INTERVAL 5 DAY),
    NULL
),
(
    3,
    2,
    'Respiratory Infection',
    '3 times daily',
    '7 days',
    21,
    'Complete the prescribed course',
    DATE_SUB(NOW(), INTERVAL 4 DAY),
    NULL
),
(
    1,
    1,
    'Fever',
    '3 times daily',
    '3 days',
    9,
    'Take after meals',
    DATE_SUB(NOW(), INTERVAL 3 DAY),
    NULL
),
(
    4,
    3,
    'Hypertension',
    'Once daily',
    '30 days',
    30,
    'Monitor blood pressure',
    DATE_SUB(NOW(), INTERVAL 2 DAY),
    NULL
),
(
    2,
    1,
    'Headache',
    'As needed',
    '2 days',
    6,
    'Do not exceed recommended dose',
    DATE_SUB(NOW(), INTERVAL 1 DAY),
    NULL
),
(
    3,
    2,
    'Respiratory Infection',
    '3 times daily',
    '7 days',
    21,
    'Complete the prescribed course',
    NOW(),
    NULL
),
(
    4,
    3,
    'Hypertension',
    'Once daily',
    '30 days',
    30,
    'Continue medication',
    DATE_SUB(NOW(), INTERVAL 20 DAY),
    NULL
);


-- =========================================================
-- PRESCRIPTIONS
-- =========================================================

INSERT INTO prescriptions (
    consultation_id,
    medicine_id,
    dosage,
    frequency,
    duration
)
VALUES
(1, 1, '500mg', '3 times daily', '3 days'),
(2, 3, '5mg', 'Once daily', '30 days'),
(3, 2, '500mg', '3 times daily', '7 days'),
(4, 1, '500mg', '3 times daily', '3 days'),
(5, 3, '5mg', 'Once daily', '30 days'),
(6, 1, '500mg', 'As needed', '2 days'),
(7, 2, '500mg', '3 times daily', '7 days'),
(8, 3, '5mg', 'Once daily', '30 days');


-- =========================================================
-- INVENTORY TRANSACTIONS
-- =========================================================

INSERT INTO inventory_transactions (
    medicine_id,
    user_id,
    transaction_type,
    quantity_changed,
    transaction_date,
    remarks
)
VALUES
(
    1,
    3,
    'Stock Out',
    -9,
    DATE_SUB(NOW(), INTERVAL 3 DAY),
    'Dispensed for consultation'
),
(
    2,
    3,
    'Stock Out',
    -21,
    DATE_SUB(NOW(), INTERVAL 1 DAY),
    'Dispensed for consultation'
),
(
    1,
    2,
    'Stock In',
    50,
    DATE_SUB(NOW(), INTERVAL 15 DAY),
    'New delivery'
);


-- =========================================================
-- STOCK COUNTS
-- =========================================================

INSERT INTO stock_counts (
    count_date,
    counted_by,
    status,
    notes
)
VALUES
(
    DATE_SUB(CURDATE(), INTERVAL 2 DAY),
    3,
    'Completed',
    'Weekly physical stock count'
);


-- =========================================================
-- STOCK COUNT ITEMS
-- =========================================================

INSERT INTO stock_count_items (
    stock_count_id,
    medicine_id,
    system_quantity,
    counted_quantity
)
VALUES
(1, 1, 10, 9),
(1, 2, 80, 80),
(1, 3, 60, 59),
(1, 4, 15, 15);


-- =========================================================
-- DOCUMENT TYPES
-- =========================================================

INSERT INTO document_types (
    document_name,
    description
)
VALUES
(
    'Child Immunization Record',
    'Child immunization record'
),
(
    'Medical Certificate',
    'Medical certificate'
);


-- =========================================================
-- REQUEST NATURES
-- =========================================================

INSERT INTO request_natures (
    nature_name
)
VALUES
('Personal'),
('Immediate Family');


-- =========================================================
-- DOCUMENT REQUESTS
-- =========================================================

INSERT INTO document_requests (
    patient_id,
    document_type_id,
    nature_id,
    request_date,
    status,

    requester_first_name,
    requester_last_name,
    requester_middle_name,
    requester_address,
    requester_contact,
    requester_email,

    proxy_first_name,
    proxy_last_name,

    copies,
    id_front_path,
    id_back_path,

    processed_by,
    processed_date,
    remarks
)
VALUES
(
    1,
    1,
    1,
    DATE_SUB(NOW(), INTERVAL 5 DAY),
    'Approved',

    'Juan',
    'Dela Cruz',
    'M.',
    'Barangay Magtanggol, Science City of Munoz, Nueva Ecija',
    '09171234567',
    'juan.delacruz@example.test',

    NULL,
    NULL,

    1,
    'uploads/request-ids/test-front.png',
    'uploads/request-ids/test-back.png',

    2,
    DATE_SUB(NOW(), INTERVAL 4 DAY),
    'Ready for release'
),
(
    2,
    2,
    1,
    DATE_SUB(NOW(), INTERVAL 2 DAY),
    'Pending',

    'Maria',
    'Santos',
    'R.',
    'Barangay Magtanggol, Science City of Munoz, Nueva Ecija',
    '09170000102',
    'maria.santos@example.test',

    NULL,
    NULL,

    1,
    NULL,
    NULL,

    NULL,
    NULL,
    NULL
),
(
    3,
    1,
    2,
    NOW(),
    'Pending',

    'Jose',
    'Ramos',
    'L.',
    'Barangay Magtanggol, Science City of Munoz, Nueva Ecija',
    '09170000103',
    'jose.ramos@example.test',

    'Pedro',
    'Ramos',

    1,
    NULL,
    NULL,

    NULL,
    NULL,
    NULL
),
(
    4,
    2,
    1,
    DATE_SUB(NOW(), INTERVAL 12 DAY),
    'Declined',

    'Lina',
    'Torres',
    'T.',
    'Barangay Magtanggol, Science City of Munoz, Nueva Ecija',
    '09170000104',
    'lina.torres@example.test',

    NULL,
    NULL,

    1,
    NULL,
    NULL,

    2,
    DATE_SUB(NOW(), INTERVAL 11 DAY),
    'Incomplete requirements'
),
(
    1,
    2,
    2,
    DATE_SUB(NOW(), INTERVAL 1 DAY),
    'Approved',

    'Juan',
    'Dela Cruz',
    'M.',
    'Barangay Magtanggol, Science City of Munoz, Nueva Ecija',
    '09171234567',
    'juan.delacruz@example.test',

    'Pedro',
    'Dela Cruz',

    1,
    'uploads/request-ids/test-front.png',
    'uploads/request-ids/test-back.png',

    2,
    NOW(),
    'Approved for immediate family request'
);


-- =========================================================
-- AUDIT LOGS
-- =========================================================

INSERT INTO audit_logs (
    user_id,
    activity,
    timestamp
)
VALUES
(
    3,
    'Added a medicine inventory transaction',
    DATE_SUB(NOW(), INTERVAL 3 DAY)
),
(
    2,
    'Approved a document request',
    DATE_SUB(NOW(), INTERVAL 4 DAY)
),
(
    3,
    'Recorded a consultation',
    DATE_SUB(NOW(), INTERVAL 1 DAY)
),
(
    1,
    'Generated reports',
    NOW()
);


-- Select your existing iBHIMS database before running this script as a database administrator.
DROP EVENT IF EXISTS delete_old_stock_counts;

DELIMITER $$
CREATE EVENT delete_old_stock_counts
ON SCHEDULE EVERY 1 DAY
STARTS CURRENT_TIMESTAMP
ON COMPLETION PRESERVE
ENABLE
DO
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;
    START TRANSACTION;
    DELETE items FROM stock_count_items items
    INNER JOIN stock_counts counts ON counts.stock_count_id = items.stock_count_id
    WHERE counts.count_date < DATE_SUB(CURDATE(), INTERVAL 6 MONTH);
    DELETE FROM stock_counts
    WHERE count_date < DATE_SUB(CURDATE(), INTERVAL 6 MONTH);
    COMMIT;
END$$
DELIMITER ;

-- Enable daily cleanup while MySQL is running.
SET GLOBAL event_scheduler = ON;
