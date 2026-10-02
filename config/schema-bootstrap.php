<?php
// Create tables introduced by the merged system when an existing iBHIMS database
// has not yet been rebuilt from config/database.sql. All statements are idempotent.
function ensureMergedFeatureTables(mysqli $connection): void
{
    $statements = [
        "CREATE TABLE IF NOT EXISTS otp (
            otp_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            otp VARCHAR(6) NOT NULL,
            expires_at DATETIME NOT NULL,
            email VARCHAR(255) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (otp_id),
            KEY otp_email_expiry (email, expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS activity_notifications (
            notification_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            actor_user_id INT DEFAULT NULL,
            actor_name VARCHAR(310) NOT NULL,
            entity_type VARCHAR(32) NOT NULL,
            entity_id INT NOT NULL,
            entity_name VARCHAR(310) NOT NULL,
            action VARCHAR(20) NOT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (notification_id),
            KEY activity_created (created_at, notification_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS security_questions (
            security_question_id INT NOT NULL AUTO_INCREMENT,
            user_id INT NOT NULL,
            question_type VARCHAR(50) NOT NULL,
            question VARCHAR(255) NOT NULL,
            answer_hash VARCHAR(255) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (security_question_id),
            UNIQUE KEY security_question_user_type (user_id, question_type),
            KEY security_question_user (user_id),
            CONSTRAINT security_questions_user_fk FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS document_types (
            document_type_id INT NOT NULL AUTO_INCREMENT,
            document_name VARCHAR(150) NOT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (document_type_id),
            KEY document_type_active (is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS request_natures (
            nature_id INT NOT NULL AUTO_INCREMENT,
            nature_name VARCHAR(100) NOT NULL,
            PRIMARY KEY (nature_id),
            UNIQUE KEY request_nature_name (nature_name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS document_requests (
            request_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            patient_id INT DEFAULT NULL,
            document_type_id INT NOT NULL,
            nature_id INT NOT NULL,
            requester_first_name VARCHAR(100) NOT NULL,
            requester_last_name VARCHAR(100) NOT NULL,
            requester_middle_name VARCHAR(100) DEFAULT NULL,
            requester_address VARCHAR(500) NOT NULL,
            requester_contact VARCHAR(30) DEFAULT NULL,
            proxy_first_name VARCHAR(100) DEFAULT NULL,
            proxy_last_name VARCHAR(100) DEFAULT NULL,
            copies INT UNSIGNED NOT NULL DEFAULT 1,
            id_front_path VARCHAR(255) NOT NULL,
            id_back_path VARCHAR(255) NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'Pending',
            request_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            processed_by INT DEFAULT NULL,
            processed_date DATETIME DEFAULT NULL,
            PRIMARY KEY (request_id),
            KEY document_request_patient (patient_id),
            KEY document_request_type (document_type_id),
            KEY document_request_nature (nature_id),
            KEY document_request_status_date (status, request_date),
            KEY document_request_processor (processed_by)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];

    foreach ($statements as $sql) {
        $connection->query($sql);
    }

    $connection->query("INSERT IGNORE INTO document_types (document_type_id, document_name, is_active) VALUES (1, 'Child Immunization Record', 1)");
    $connection->query("INSERT IGNORE INTO request_natures (nature_id, nature_name) VALUES (1, 'Personal'), (2, 'Immediate Family')");
}
