-- Run this in phpMyAdmin → SQL tab to add missing columns

-- Patient: age + emergency contact
ALTER TABLE patients
  ADD COLUMN IF NOT EXISTS age INT DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS emergency_contact_name VARCHAR(100) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS emergency_contact_phone VARCHAR(20) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS dosha_type VARCHAR(50) DEFAULT NULL;

-- Appointments table (if not already created)
CREATE TABLE IF NOT EXISTS appointments (
  appointment_id   INT AUTO_INCREMENT PRIMARY KEY,
  patient_id       INT NOT NULL,
  doctor_id        INT NOT NULL,
  appointment_date DATETIME NOT NULL,
  therapy_type     VARCHAR(100) DEFAULT NULL,
  status           VARCHAR(30)  DEFAULT 'pending',
  duration         VARCHAR(50)  DEFAULT NULL,
  room             VARCHAR(50)  DEFAULT NULL,
  notes            TEXT         DEFAULT NULL,
  created_at       TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- If table already exists, add missing columns
ALTER TABLE appointments
  ADD COLUMN IF NOT EXISTS duration VARCHAR(50) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS room     VARCHAR(50) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS notes    TEXT        DEFAULT NULL;

-- Doctor: experience, license, education
ALTER TABLE doctors
  ADD COLUMN IF NOT EXISTS experience VARCHAR(50) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS license_number VARCHAR(50) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS education VARCHAR(200) DEFAULT NULL;

-- Admin: role_title, department
ALTER TABLE admins
  ADD COLUMN IF NOT EXISTS role_title VARCHAR(100) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS department VARCHAR(100) DEFAULT NULL;

-- Therapy Plans table
CREATE TABLE IF NOT EXISTS therapy_plans (
  plan_id          INT AUTO_INCREMENT PRIMARY KEY,
  patient_id       INT NOT NULL,
  doctor_id        INT NOT NULL,
  therapy_type     VARCHAR(100) NOT NULL,
  duration_days    INT NOT NULL,
  total_sessions   INT NOT NULL,
  notes            TEXT,
  status           ENUM('active', 'completed', 'cancelled') DEFAULT 'active',
  created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
