DROP DATABASE IF EXISTS ibhims;

CREATE DATABASE ibhims;

USE ibhims;

CREATE TABLE roles (
    role_id INT AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(50) NOT NULL UNIQUE
);

-- new users table drop and run again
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
    FOREIGN KEY (role_id) REFERENCES roles (role_id) ON UPDATE CASCADE ON DELETE RESTRICT
);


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
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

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
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

CREATE TABLE medicine_categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE
);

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
    batch_number VARCHAR(100) NOT NULL UNIQUE,
    supplier VARCHAR(150),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id)
        REFERENCES medicine_categories(category_id)
);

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

CREATE TABLE audit_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    activity VARCHAR(255) NOT NULL,
    timestamp DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)
        REFERENCES users(user_id)
);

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

CREATE TABLE document_types (
    document_type_id INT AUTO_INCREMENT PRIMARY KEY,
    document_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT
);

CREATE TABLE request_natures (
    nature_id INT AUTO_INCREMENT PRIMARY KEY,
    nature_name VARCHAR(100) NOT NULL UNIQUE
);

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

INSERT INTO roles (role_name) VALUES
('Super Administrator'),
('Administrator'),
('Nurse'),
('BHW'),
('Barangay Captain');

-- INSERT INTO users
-- (role_id, username, password_hash, first_name, last_name,
--  email, contact_no, status)
-- VALUES
-- (1, 'superadmin', '$2y$12$sJtQWXLY3VeZdkY7d1AzkeE047LE1YWCYFHchqE5DSD9bovcMOCcy', 'Ana', 'Reyes',
--  'ana@example.test', '09170000001', 'Active'),
-- (2, 'admin1', '$2y$12$wwEgKo8ANJx7VLxx70NuXu8JBrAAgp2SEGoDqzq8pWwss864E.Z22', 'Marco', 'Santos',
--  'marco@example.test', '09170000002', 'Active'),
-- (3, 'nurse1', '$2y$12$HxYii4nNbROxUow05KPEHOe.oLb2/5SZ6j/An5A/Uaapan7mEOAQm', 'Liza', 'Cruz',
--  'liza@example.test', '09170000003', 'Active'),
-- (4, 'bhw1', '$2y$12$Y979VYIx2WZuhI7s5iaAaOEgXGzIA0kEwqPYFsp8EA5m8X4XWPzRO', 'Ramon', 'Garcia',
--  'ramon@example.test', '09170000004', 'Active');

INSERT INTO
    users (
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
VALUES (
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

INSERT INTO security_questions
(user_id, question_type, question, answer_hash)
VALUES
(1, 'favorite_color', 'What is your favorite color?', '$2y$12$mZ65e.RbY.cVqZTrimJPNuHTtMmmiAGj4Tpd1SfZSDXFtoCx6NMke'),
(1, 'pet_name', 'What is your pet''s name?', '$2y$12$dyt6B5OA0L6fAZsLsddKBeokuLayGvi1Nnmo.TPaxjPoKeTZxhYke'),
(1, 'birth_city', 'What city were you born in?', '$2y$12$qTxqm9KU2p7ET/xJO.j93.Z25BrBpnkw7Zuq78uRYxlxXouKeU.hi'),
(1, 'mother_maiden', 'What is your mother''s maiden name?', '$2y$12$t1Sz.BFhH1Ci7VETihuxPuZWv6mmupsh/O5TCz08qzeNjjmDBQVmu'),
(2, 'favorite_color', 'What is your favorite color?', '$2y$12$jvRzp1MStx0ovzjiTF6kS.zEpiIa6/QflYTjxrSUGIy6ggrN2lXta'),
(2, 'pet_name', 'What is your pet''s name?', '$2y$12$Z9esXYNF2hy4Skss22gAUujLzJfFi4G5lNFOwP70mwqpDxZa1wuOi'),
(2, 'birth_city', 'What city were you born in?', '$2y$12$kKADVP2AJ3B0ZkyEs4735.C7TwOw2fAueb3quZ7ratPbkvGRjRvD.'),
(2, 'mother_maiden', 'What is your mother''s maiden name?', '$2y$12$xwfAk6dUpHhY1VAZk.9UYecZdwSaaIwhkBXjB8IAdKkZW3GAICB3m'),
(3, 'favorite_color', 'What is your favorite color?', '$2y$12$Wlju9L5RFD9cqMuHthGLTuBSc3mmtu3KUwx26yfqyS6kmEJURxPES'),
(3, 'pet_name', 'What is your pet''s name?', '$2y$12$5UzyHZbSbTyL5w.z2zQ6QeGHV4p8R3zts6.uxM/uBrigibjV4MQC.'),
(3, 'birth_city', 'What city were you born in?', '$2y$12$i86MOcdnBb8mdrBNlNLfI.LwlYh/FZ8jZjH5UmD3xpVS/D1mSkqri'),
(3, 'mother_maiden', 'What is your mother''s maiden name?', '$2y$12$g/WSjg/BOhi9HlCZVtQ72uTP0l3rJX3eOs3NFnEBLdHTGfOiz.bWi'),
(4, 'favorite_color', 'What is your favorite color?', '$2y$12$IHU6S/p4keuRIWJfKOsEfuZNBqAb5UVO5pUYy5DNrh7uSTdqKDH7e'),
(4, 'pet_name', 'What is your pet''s name?', '$2y$12$8wHDEXUQeR93h9bBnoIHN.K1YE3XD5aRozdPkQgEDznOO/CWZ/YWi'),
(4, 'birth_city', 'What city were you born in?', '$2y$12$LyupIN7fM4YzAAKxKewbT.U98jUnTlAwUEQvz6gsimRCQLxSey.wG'),
(4, 'mother_maiden', 'What is your mother''s maiden name?', '$2y$12$Xc.SUfnbSlgAQ8Nf0gxX0.Bpe839wlkyTzTDJzHA9gVtk.4OqD9JW');

INSERT INTO patients
(user_id, middle_name, birth_date, sex, address,
 contact_number, blood_type, emergency_contact)
VALUES
(NULL, 'M.', '1994-04-10', 'Female', 'Barangay Magtanggol',
 '09170000101', 'O+', 'Pedro Dela Cruz'),
(NULL, 'R.', '1981-11-22', 'Male', 'Barangay Magtanggol',
 '09170000102', 'A+', 'Maria Santos'),
(NULL, 'L.', '2004-07-05', 'Female', 'Barangay Magtanggol',
 '09170000103', 'B+', 'Jose Ramos'),
(NULL, 'T.', '1967-02-18', 'Male', 'Barangay Magtanggol',
 '09170000104', 'O-', 'Lina Torres');

INSERT INTO medicine_categories (category_name) VALUES
('Analgesics'),
('Antibiotic'),
('Antihypertensives'),
('Antidiabetics'),
('Antihistamines'),
('Gastrointestinal'),
('Vitamins & Supplements'),
('Respiratory'),
('Other');

INSERT INTO medicines
(medicine_name, generic_name, category_id, status, dosage, unit,
 stock_units, reorder_level, expiration_date, batch_number, supplier)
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
    DATE_ADD(CURDATE(), INTERVAL 90 DAY),
    'TMP-001',
    'Health Supplies Co.'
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
    DATE_ADD(CURDATE(), INTERVAL 12 DAY),
    'TMP-002',
    'Health Supplies Co.'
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
    DATE_ADD(CURDATE(), INTERVAL 180 DAY),
    'TMP-003',
    'Medical Depot'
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
    DATE_SUB(CURDATE(), INTERVAL 7 DAY),
    'TMP-004',
    'Medical Depot'
);

INSERT INTO consultations
(patient_id, medicine_id, diagnosis, frequency, duration,
 quantity, instructions, consultation_date, type)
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

INSERT INTO prescriptions
(consultation_id, medicine_id, dosage, frequency, duration)
VALUES
(1, 1, '500mg', '3 times daily', '3 days'),
(2, 3, '5mg', 'Once daily', '30 days'),
(3, 2, '500mg', '3 times daily', '7 days'),
(4, 1, '500mg', '3 times daily', '3 days'),
(5, 3, '5mg', 'Once daily', '30 days'),
(6, 1, '500mg', 'As needed', '2 days'),
(7, 2, '500mg', '3 times daily', '7 days'),
(8, 3, '5mg', 'Once daily', '30 days');

INSERT INTO inventory_transactions
(medicine_id, user_id, transaction_type, quantity_changed,
 transaction_date, remarks)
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

INSERT INTO stock_counts
(count_date, counted_by, status, notes)
VALUES
(
    DATE_SUB(CURDATE(), INTERVAL 2 DAY),
    3,
    'Completed',
    'Weekly physical stock count'
);

INSERT INTO stock_count_items
(stock_count_id, medicine_id, system_quantity, counted_quantity)
VALUES
(1, 1, 10, 9),
(1, 2, 80, 80),
(1, 3, 60, 59),
(1, 4, 15, 15);

INSERT INTO document_types
(document_name, description)
VALUES
(
    'Child Immunization Record',
    'Child immunization record'
);

INSERT INTO request_natures
(nature_name)
VALUES
('Personal'),
('Immediate Family');

INSERT INTO document_requests
(patient_id, document_type_id, nature_id, request_date, status,
 processed_by, processed_date, remarks)
 requester_first_name, requester_last_name, requester_middle_name,
 requester_address, requester_contact, requester_email, copies,
 id_front_path, id_back_path)
VALUES
(
    1,
    1,
    1,
    DATE_SUB(NOW(), INTERVAL 5 DAY),
    'Approved',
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
    2,
    NOW(),
    'Approved for immediate family request'
);

    NOW(),
    'Pending',
    'Juan',
    'Dela Cruz',
    'M.',
    'Barangay Magtanggol, Science City of Munoz, Nueva Ecija',
    '09171234567',
    'juan.delacruz@example.test',
    1,
    'uploads/request-ids/test-front.png',
    'uploads/request-ids/test-back.png'
);



INSERT INTO audit_logs
(user_id, activity, timestamp)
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

