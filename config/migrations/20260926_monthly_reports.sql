-- Select your existing iBHIMS database before running this migration.
-- Add report tables without dropping or changing existing records.
CREATE TABLE IF NOT EXISTS report_puroks (
    purok_id INT AUTO_INCREMENT PRIMARY KEY,
    purok_name VARCHAR(100) NOT NULL UNIQUE,
    bhw_user_id INT NULL,
    FOREIGN KEY (bhw_user_id) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Keep one report per purok and month, with a revision for safe editing.
CREATE TABLE IF NOT EXISTS monthly_reports (
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    purok_id INT NOT NULL,
    report_month DATE NOT NULL,
    revision INT NOT NULL DEFAULT 0,
    updated_by INT NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_purok_month (purok_id, report_month),
    FOREIGN KEY (purok_id) REFERENCES report_puroks(purok_id),
    FOREIGN KEY (updated_by) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- A missing row means not encoded; a saved zero means a confirmed zero.
CREATE TABLE IF NOT EXISTS monthly_report_values (
    report_id INT NOT NULL,
    indicator_code VARCHAR(50) NOT NULL,
    total INT UNSIGNED NOT NULL,
    PRIMARY KEY (report_id, indicator_code),
    FOREIGN KEY (report_id) REFERENCES monthly_reports(report_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Store the supporting lists separately from the numerical totals.
CREATE TABLE IF NOT EXISTS monthly_report_details (
    detail_id INT AUTO_INCREMENT PRIMARY KEY,
    report_id INT NOT NULL,
    program VARCHAR(40) NOT NULL,
    client_name VARCHAR(150) NOT NULL,
    visit_date DATE NULL,
    service VARCHAR(500) NOT NULL,
    referred_to VARCHAR(150) NOT NULL DEFAULT '',
    remarks VARCHAR(500) NOT NULL DEFAULT '',
    FOREIGN KEY (report_id) REFERENCES monthly_reports(report_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
