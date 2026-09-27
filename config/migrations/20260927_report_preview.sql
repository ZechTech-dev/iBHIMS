-- Run after 20260926_monthly_reports.sql in the existing database.
CREATE TABLE IF NOT EXISTS report_group_assignments (
    user_id INT NOT NULL,
    report_group ENUM('BHW','BNS') NOT NULL,
    purok_id INT NOT NULL,
    PRIMARY KEY (user_id, report_group, purok_id),
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    FOREIGN KEY (purok_id) REFERENCES report_puroks(purok_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Store verified monthly cells independently from patient and service lists.
CREATE TABLE IF NOT EXISTS report_verified_metrics (
    report_group ENUM('BHW','BNS') NOT NULL,
    purok_id INT NOT NULL,
    report_month DATE NOT NULL,
    metric_code VARCHAR(80) NOT NULL,
    total INT UNSIGNED NULL,
    verified_by INT NOT NULL,
    verified_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (report_group, purok_id, report_month, metric_code),
    FOREIGN KEY (purok_id) REFERENCES report_puroks(purok_id),
    FOREIGN KEY (verified_by) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Keep measured nutrition observations separate from consultation counts.
CREATE TABLE IF NOT EXISTS report_nutrition_measurements (
    measurement_id INT AUTO_INCREMENT PRIMARY KEY,
    source_reference VARCHAR(150) NOT NULL UNIQUE,
    purok_id INT NOT NULL,
    measured_on DATE NOT NULL,
    child_name VARCHAR(150) NOT NULL,
    residence VARCHAR(255) NULL,
    caregiver_name VARCHAR(150) NULL,
    ip_group ENUM('YES','NO') NULL,
    sex ENUM('M','F') NULL,
    birth_date DATE NULL,
    weight_kg DECIMAL(6,2) NULL,
    height_cm DECIMAL(6,2) NULL,
    weight_age_status VARCHAR(20) NULL,
    height_age_status VARCHAR(20) NULL,
    weight_height_status VARCHAR(20) NULL,
    edema ENUM('NONE','+1','+2','+3') NULL,
    disability ENUM('YES','NO') NULL,
    muac_cm DECIMAL(5,2) NULL,
    muac_status VARCHAR(40) NULL,
    recorded_by INT NOT NULL,
    FOREIGN KEY (purok_id) REFERENCES report_puroks(purok_id),
    FOREIGN KEY (recorded_by) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Keep BNS pregnancy observations dated without inferring pregnancy from patient sex.
CREATE TABLE IF NOT EXISTS report_pregnancy_observations (
    observation_id INT AUTO_INCREMENT PRIMARY KEY,
    source_reference VARCHAR(150) NOT NULL UNIQUE,
    purok_id INT NOT NULL,
    observed_on DATE NOT NULL,
    client_name VARCHAR(150) NOT NULL,
    birth_date DATE NULL,
    remarks VARCHAR(500) NULL,
    recorded_by INT NOT NULL,
    FOREIGN KEY (purok_id) REFERENCES report_puroks(purok_id),
    FOREIGN KEY (recorded_by) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
