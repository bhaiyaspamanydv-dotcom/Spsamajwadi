CREATE DATABASE IF NOT EXISTS sp_samajwadi_party CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sp_samajwadi_party;

CREATE TABLE IF NOT EXISTS members (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  member_id VARCHAR(40) UNIQUE,
  name VARCHAR(150) NOT NULL,
  father_name VARCHAR(150) NOT NULL,
  gender VARCHAR(30) NULL,
  mother_name VARCHAR(150) NULL,
  dob DATE NOT NULL,
  age INT NULL,
  mobile VARCHAR(10) NOT NULL UNIQUE,
  email VARCHAR(180) NULL,
  marital_status VARCHAR(60) NULL,
  blood_group VARCHAR(10) NULL,
  aadhaar VARCHAR(20) NULL,
  occupation VARCHAR(150) NULL,
  address TEXT NOT NULL,
  city_village VARCHAR(150) NULL,
  pincode VARCHAR(10) NULL,
  state VARCHAR(100) NOT NULL,
  district VARCHAR(100) NOT NULL,
  assembly VARCHAR(150) NOT NULL,
  membership_type VARCHAR(80) NOT NULL DEFAULT 'सक्रिय सदस्य',
  party_affiliation VARCHAR(150) NULL,
  join_reason TEXT NULL,
  previous_party VARCHAR(30) NULL,
  previous_party_name VARCHAR(150) NULL,
  learned_from VARCHAR(150) NULL,
  reference_person VARCHAR(150) NULL,
  consent TINYINT(1) NOT NULL DEFAULT 0,
  status VARCHAR(20) NOT NULL DEFAULT 'submitted',
  rejection_reason TEXT NULL,
  reviewed_at DATETIME NULL,
  photo_path VARCHAR(255) NOT NULL,
  username VARCHAR(80) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  issue_date DATE NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_state (state),
  INDEX idx_district (district),
  INDEX idx_assembly (assembly)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS media_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  description TEXT NULL,
  type VARCHAR(20) NOT NULL,
  url TEXT NULL,
  file_path VARCHAR(255) NULL,
  mime VARCHAR(120) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_media_type(type),
  INDEX idx_media_created(created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS member_messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  member_id BIGINT UNSIGNED NOT NULL,
  sender_type VARCHAR(20) NOT NULL DEFAULT 'admin',
  subject VARCHAR(200) NULL,
  message TEXT NOT NULL,
  image_path VARCHAR(255) NULL,
  image_mime VARCHAR(120) NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_msg_member(member_id,is_read),
  INDEX idx_msg_created(created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
