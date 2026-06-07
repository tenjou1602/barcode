-- Run in phpMyAdmin if your email is not in users table yet
USE pos_db;

INSERT INTO users (name, email, password, role)
VALUES ('System Admin', 'marojvillanue909@gmail.com', '', 'admin')
ON DUPLICATE KEY UPDATE email = email;

-- Or update existing admin email:
-- UPDATE users SET email = 'your@gmail.com' WHERE role = 'admin';
INSERT INTO staff (user_id, name, email)
VALUES (1, 'staff', 'marojvillanue909@gmail.com')
ON DUPLICATE KEY UPDATE email = email;

-- Or update existing staff email:
-- UPDATE staff SET email = '
INSERT INTO manager (user_id, name, email)
VALUES (1, 'manager', 'marojvillanue909@gmail.com')
ON DUPLICATE KEY UPDATE email = email;
