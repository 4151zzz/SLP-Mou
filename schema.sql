CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  fullname VARCHAR(150) NOT NULL,
  position VARCHAR(150) NOT NULL DEFAULT '',
  role VARCHAR(50) NOT NULL DEFAULT 'teacher',
  signature_data LONGTEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mou_records (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  academic_year VARCHAR(4) NOT NULL,
  student_code VARCHAR(20) NOT NULL,
  student_title VARCHAR(20) NOT NULL DEFAULT '',
  student_name VARCHAR(150) NOT NULL,
  class_room VARCHAR(30) NOT NULL,
  student_no VARCHAR(10) NOT NULL DEFAULT '',
  parent_title VARCHAR(20) NOT NULL DEFAULT '',
  parent_name VARCHAR(150) NOT NULL,
  parent_phone VARCHAR(20) NOT NULL,
  form_data LONGTEXT NULL,
  student_sig LONGTEXT NULL,
  parent_sig LONGTEXT NULL,
  teacher_id INT UNSIGNED NOT NULL,
  advisor2_id INT UNSIGNED NULL,
  grade_head_id INT UNSIGNED NULL,
  head_discipline_id INT UNSIGNED NULL,
  head_affairs_id INT UNSIGNED NULL,
  deputy_director_id INT UNSIGNED NULL,
  director_id INT UNSIGNED NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'pending_parent',
  approved_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_mou_status (status),
  INDEX idx_mou_student (student_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pk_records (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pk_type VARCHAR(10) NOT NULL,
  doc_number VARCHAR(50) NOT NULL,
  student_code VARCHAR(20) NOT NULL,
  student_title VARCHAR(20) NOT NULL DEFAULT '',
  student_name VARCHAR(150) NOT NULL,
  class_room VARCHAR(30) NOT NULL,
  student_no VARCHAR(10) NOT NULL DEFAULT '',
  form_data LONGTEXT NULL,
  student_sig LONGTEXT NULL,
  parent_sig LONGTEXT NULL,
  recorder_id INT UNSIGNED NOT NULL,
  advisor2_id INT UNSIGNED NULL,
  grade_head_id INT UNSIGNED NULL,
  head_discipline_id INT UNSIGNED NULL,
  head_affairs_id INT UNSIGNED NULL,
  deputy_director_id INT UNSIGNED NULL,
  director_id INT UNSIGNED NULL,
  head_approved_at DATETIME NULL,
  director_approved_at DATETIME NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'draft',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_pk_type_status (pk_type, status),
  INDEX idx_pk_student (student_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS custom_advisors (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  fullname VARCHAR(150) NOT NULL UNIQUE,
  position VARCHAR(150) NOT NULL DEFAULT 'ครูที่ปรึกษา',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
