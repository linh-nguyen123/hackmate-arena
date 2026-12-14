-- Bootstrap databases cho HackMate Arena (dev: hackmate, phpunit: hackmate_testing)
CREATE DATABASE IF NOT EXISTS hackmate
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE DATABASE IF NOT EXISTS hackmate_testing
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE USER IF NOT EXISTS 'hackmate'@'localhost' IDENTIFIED BY 'hackmate123';
CREATE USER IF NOT EXISTS 'hackmate'@'127.0.0.1' IDENTIFIED BY 'hackmate123';
CREATE USER IF NOT EXISTS 'hackmate'@'%' IDENTIFIED BY 'hackmate123';

GRANT ALL PRIVILEGES ON hackmate.* TO 'hackmate'@'localhost';
GRANT ALL PRIVILEGES ON hackmate.* TO 'hackmate'@'127.0.0.1';
GRANT ALL PRIVILEGES ON hackmate.* TO 'hackmate'@'%';

GRANT ALL PRIVILEGES ON hackmate_testing.* TO 'hackmate'@'localhost';
GRANT ALL PRIVILEGES ON hackmate_testing.* TO 'hackmate'@'127.0.0.1';
GRANT ALL PRIVILEGES ON hackmate_testing.* TO 'hackmate'@'%';

FLUSH PRIVILEGES;
