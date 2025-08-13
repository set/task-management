-- MySQL initialization script
-- This file is executed when the MySQL container starts for the first time

CREATE DATABASE IF NOT EXISTS task_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Grant privileges to the sail user
GRANT ALL PRIVILEGES ON task_management.* TO 'sail'@'%';
FLUSH PRIVILEGES;

-- Create test database
CREATE DATABASE IF NOT EXISTS task_management_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON task_management_test.* TO 'sail'@'%';
FLUSH PRIVILEGES;

-- Optimize MySQL for Laravel
SET GLOBAL sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO';
SET GLOBAL innodb_buffer_pool_size = 256M;
SET GLOBAL innodb_log_file_size = 64M;
