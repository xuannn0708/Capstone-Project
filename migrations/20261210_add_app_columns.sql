-- BlueBook compatibility migration for existing MySQL databases.
-- Each ALTER runs only if its column is missing; safe to run more than once.
SET @bluebook_schema = DATABASE();

SET @bluebook_sql = IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @bluebook_schema AND TABLE_NAME = 'sessions' AND COLUMN_NAME = 'location') = 0,
  'ALTER TABLE `sessions` ADD COLUMN `location` VARCHAR(255) DEFAULT NULL',
  'SELECT ''sessions.location already exists'''
);
PREPARE bluebook_stmt FROM @bluebook_sql;
EXECUTE bluebook_stmt;
DEALLOCATE PREPARE bluebook_stmt;

SET @bluebook_sql = IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @bluebook_schema AND TABLE_NAME = 'messages' AND COLUMN_NAME = 'is_read') = 0,
  'ALTER TABLE `messages` ADD COLUMN `is_read` TINYINT(1) NOT NULL DEFAULT 0',
  'SELECT ''messages.is_read already exists'''
);
PREPARE bluebook_stmt FROM @bluebook_sql;
EXECUTE bluebook_stmt;
DEALLOCATE PREPARE bluebook_stmt;