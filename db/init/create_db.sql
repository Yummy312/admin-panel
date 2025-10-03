SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;


CREATE TABLE IF NOT EXISTS users (
    id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    role VARCHAR(20) NOT NULL DEFAULT 'user', 
    login VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    personal_data TEXT,
    created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- adding test entries
INSERT INTO users (login, password, personal_data, role, created_at) VALUES 
('qwerty', '$2y$10$x3qdLdEak9tLeXP1er7DQ.11JoNCkPFrkJygouFUOgGvn/lA8fAOu', 'admin of system', 'admin', NOW()),-- password:123
('test_user', '111', 'simple user', 'user', NOW());