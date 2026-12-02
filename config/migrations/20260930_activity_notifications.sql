CREATE TABLE IF NOT EXISTS activity_notifications (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
