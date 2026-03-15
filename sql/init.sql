SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;

USE new_leave_online;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    position VARCHAR(100),
    role ENUM('staff','head','deputy','hr','doctor') NOT NULL DEFAULT 'staff',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wfh_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    requester_role VARCHAR(20) NULL,
    written_at VARCHAR(200) DEFAULT 'สำนักงานสาธารณสุขจังหวัดนนทบุรี',
    written_date DATE,
    requester_name VARCHAR(100) NOT NULL,
    requester_position VARCHAR(100),
    department VARCHAR(100),
    reason VARCHAR(200) NULL,
    custom_reason VARCHAR(500) NULL,
    from_date DATE NOT NULL,
    to_date DATE NOT NULL,
    days_count INT DEFAULT 1,
    working_days INT NULL,
    phone VARCHAR(50),
    line_id VARCHAR(100),
    other_app VARCHAR(200),
    status ENUM('pending','head_approved','hr_review','deputy_review','doctor_review','approved','rejected') DEFAULT 'pending',
    head_user_id INT NULL,
    head_name VARCHAR(100),
    head_position VARCHAR(100),
    head_approved_at DATETIME NULL,
    head_note TEXT,
    deputy_user_id INT NULL,
    deputy_name VARCHAR(100),
    deputy_position VARCHAR(100),
    deputy_result TINYINT(1) NULL,
    deputy_approved_at DATETIME NULL,
    deputy_note TEXT,
    hr_user_id INT NULL,
    hr_note TEXT NULL,
    hr_assigned_at DATETIME NULL,
    assigned_deputy_id INT NULL,
    doctor_user_id INT NULL,
    doctor_result TINYINT(1) NULL,
    doctor_approved_at DATETIME NULL,
    doctor_note TEXT NULL,
    doctor_name VARCHAR(100) NULL,
    doctor_position VARCHAR(100) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (head_user_id) REFERENCES users(id),
    FOREIGN KEY (deputy_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
