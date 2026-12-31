ALTER TABLE users
ADD COLUMN username VARCHAR(50)
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci
    NULL AFTER id,
ADD UNIQUE KEY uq_users_username (username);