-- ╔══════════════════════════════════════════════════════════╗
-- ║   SECURE ATTENDANCE SYSTEM — جامعة الشيخ الطوسي         ║
-- ║   استيراد هذا الملف في phpMyAdmin                        ║
-- ╚══════════════════════════════════════════════════════════╝

CREATE DATABASE IF NOT EXISTS `attendance_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `attendance_db`;

-- ══ جدول المستخدمين ══
CREATE TABLE IF NOT EXISTS `users` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `username`   VARCHAR(100) NOT NULL UNIQUE,
  `password`   VARCHAR(255) NOT NULL COMMENT 'bcrypt hashed',
  `role`       ENUM('admin','teacher') NOT NULL DEFAULT 'admin',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- كلمة المرور الافتراضية: 12345678
INSERT INTO `users` (`username`, `password`, `role`) VALUES
('محمد نصيف', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- ══ جدول الطلاب ══
CREATE TABLE IF NOT EXISTS `students` (
  `id`              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id`      VARCHAR(50)  NOT NULL UNIQUE COMMENT 'الرقم الجامعي',
  `full_name`       VARCHAR(200) NOT NULL,
  `face_descriptor` TEXT         NULL COMMENT 'Float32Array as JSON',
  `face_thumb`      MEDIUMTEXT   NULL COMMENT 'base64 JPEG thumbnail',
  `registered_at`   TIMESTAMP    NULL,
  `created_at`      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- بيانات الطلاب المعروفين
INSERT INTO `students` (`student_id`, `full_name`) VALUES
('564572024',     'سجاد صلاح عبد المهدي'),
('5645720242025', 'سجاد صلاح عبد المهدي'),
('200581112498',  'سجاد صلاح عبد المهدي');

-- ══ جدول سجلات الحضور ══
CREATE TABLE IF NOT EXISTS `attendance_logs` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id`  VARCHAR(50)  NOT NULL,
  `full_name`   VARCHAR(200) NOT NULL,
  `status`      ENUM('حاضر','تلاعب','غائب') NOT NULL,
  `method`      VARCHAR(100) NOT NULL DEFAULT '',
  `attempts`    TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `cred_status` VARCHAR(255) NOT NULL DEFAULT '',
  `session_id`  VARCHAR(100) NOT NULL DEFAULT '',
  `logged_at`   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_student` (`student_id`),
  INDEX `idx_status`  (`status`),
  INDEX `idx_date`    (`logged_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ══ جدول الجلسات ══
CREATE TABLE IF NOT EXISTS `auth_sessions` (
  `token`      VARCHAR(128) NOT NULL PRIMARY KEY,
  `user_id`    INT UNSIGNED NOT NULL,
  `expires_at` TIMESTAMP NOT NULL,
  INDEX `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
