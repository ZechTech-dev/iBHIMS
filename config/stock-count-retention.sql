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
