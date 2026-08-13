-- =====================================================================
-- SPARK GYM - Complete Database Schema
-- Engine: InnoDB | Charset: utf8mb4
-- =====================================================================

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
CREATE DATABASE IF NOT EXISTS `gym_management_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `gym_management_db`;

-- =====================================================================
-- Clear out any old tables first (keeps the database itself, just resets
-- its contents) so this single file can be re-imported safely at any time.
-- =====================================================================
DROP TABLE IF EXISTS `activity_log`;
DROP TABLE IF EXISTS `attendance`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `clients`;
DROP TABLE IF EXISTS `trainers`;
DROP TABLE IF EXISTS `membership_plans`;
DROP TABLE IF EXISTS `banners`;
DROP TABLE IF EXISTS `gallery`;
DROP TABLE IF EXISTS `testimonials`;
DROP TABLE IF EXISTS `why_choose_us`;
DROP TABLE IF EXISTS `site_statistics`;
DROP TABLE IF EXISTS `about_content`;
DROP TABLE IF EXISTS `contact_messages`;
DROP TABLE IF EXISTS `site_settings`;
DROP TABLE IF EXISTS `notices`;
DROP TABLE IF EXISTS `users`;

-- =====================================================================
-- TABLE: users  (Admin login only - single admin account)
-- =====================================================================
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role` ENUM('admin') NOT NULL DEFAULT 'admin',
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `phone` VARCHAR(20) DEFAULT NULL,
  `password` VARCHAR(255) NOT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `reset_token` VARCHAR(255) DEFAULT NULL,
  `reset_expires` DATETIME DEFAULT NULL,
  `remember_token` VARCHAR(255) DEFAULT NULL,
  `last_login` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
-- TABLE: trainers (standalone content entries - no login account)
-- =====================================================================
CREATE TABLE `trainers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `designation` VARCHAR(100) DEFAULT NULL,
  `specialty` VARCHAR(150) DEFAULT NULL,
  `experience_years` INT DEFAULT 0,
  `bio` TEXT,
  `facebook` VARCHAR(255) DEFAULT NULL,
  `instagram` VARCHAR(255) DEFAULT NULL,
  `twitter` VARCHAR(255) DEFAULT NULL,
  `linkedin` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('active','inactive') DEFAULT 'active',
  `display_order` INT DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
-- TABLE: membership_plans
-- =====================================================================
CREATE TABLE `membership_plans` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `duration_months` INT NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `features` TEXT COMMENT 'newline separated feature list',
  `is_featured` TINYINT(1) DEFAULT 0,
  `status` ENUM('active','inactive') DEFAULT 'active',
  `display_order` INT DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
-- TABLE: clients
-- =====================================================================
CREATE TABLE `clients` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_code` VARCHAR(20) NOT NULL UNIQUE,
  `image` VARCHAR(255) DEFAULT NULL,
  `name` VARCHAR(100) NOT NULL,
  `father_name` VARCHAR(100) DEFAULT NULL,
  `gender` ENUM('Male','Female','Other') DEFAULT 'Male',
  `age` INT DEFAULT NULL,
  `cnic` VARCHAR(20) DEFAULT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `email` VARCHAR(150) DEFAULT NULL,
  `address` TEXT,
  `plan_id` INT UNSIGNED DEFAULT NULL,
  `assigned_trainer_id` INT UNSIGNED DEFAULT NULL COMMENT 'personal trainer hired, references trainers.id',
  `trainer_fee` DECIMAL(10,2) DEFAULT 0.00 COMMENT 'additional fee for personal trainer, added to fee_amount',
  `admission_date` DATE NOT NULL,
  `renew_date` DATE DEFAULT NULL,
  `expiry_date` DATE DEFAULT NULL,
  `fee_amount` DECIMAL(10,2) DEFAULT 0.00,
  `paid_amount` DECIMAL(10,2) DEFAULT 0.00,
  `remaining_amount` DECIMAL(10,2) GENERATED ALWAYS AS (`fee_amount` - `paid_amount`) STORED,
  `payment_status` ENUM('Paid','Unpaid','Partial') DEFAULT 'Unpaid',
  `active_status` ENUM('Active','Inactive') DEFAULT 'Active',
  `medical_notes` TEXT,
  `emergency_contact` VARCHAR(20) DEFAULT NULL,
  `attendance_count` INT DEFAULT 0,
  `remarks` TEXT,
  `added_by` INT UNSIGNED DEFAULT NULL COMMENT 'user id of admin/trainer who added',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_client_plan` (`plan_id`),
  KEY `fk_client_trainer` (`assigned_trainer_id`),
  KEY `fk_client_added_by` (`added_by`),
  KEY `idx_active_status` (`active_status`),
  KEY `idx_payment_status` (`payment_status`),
  CONSTRAINT `fk_client_plan` FOREIGN KEY (`plan_id`) REFERENCES `membership_plans`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_client_trainer` FOREIGN KEY (`assigned_trainer_id`) REFERENCES `trainers`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_client_added_by` FOREIGN KEY (`added_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
-- TABLE: attendance
-- =====================================================================
CREATE TABLE `attendance` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id` INT UNSIGNED NOT NULL,
  `attendance_date` DATE NOT NULL,
  `status` ENUM('Present','Absent','Late') NOT NULL DEFAULT 'Present',
  `marked_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_client_date` (`client_id`,`attendance_date`),
  KEY `fk_att_marked_by` (`marked_by`),
  CONSTRAINT `fk_att_client` FOREIGN KEY (`client_id`) REFERENCES `clients`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_att_marked_by` FOREIGN KEY (`marked_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
-- TABLE: payments
-- =====================================================================
CREATE TABLE `payments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id` INT UNSIGNED NOT NULL,
  `receipt_no` VARCHAR(30) NOT NULL UNIQUE,
  `amount` DECIMAL(10,2) NOT NULL,
  `payment_method` ENUM('Cash','Card','Bank Transfer','Online') DEFAULT 'Cash',
  `payment_date` DATE NOT NULL,
  `status` ENUM('Paid','Pending','Overdue') DEFAULT 'Paid',
  `notes` VARCHAR(255) DEFAULT NULL,
  `received_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_pay_client` (`client_id`),
  KEY `fk_pay_received_by` (`received_by`),
  CONSTRAINT `fk_pay_client` FOREIGN KEY (`client_id`) REFERENCES `clients`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pay_received_by` FOREIGN KEY (`received_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
-- TABLE: banners (hero slider - admin managed)
-- =====================================================================
CREATE TABLE `banners` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `heading` VARCHAR(200) NOT NULL,
  `description` TEXT,
  `image` VARCHAR(255) DEFAULT NULL,
  `video_url` VARCHAR(255) DEFAULT NULL,
  `button_text` VARCHAR(50) DEFAULT NULL,
  `button_link` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('active','inactive') DEFAULT 'active',
  `display_order` INT DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
-- TABLE: gallery
-- =====================================================================
CREATE TABLE `gallery` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(150) DEFAULT NULL,
  `category` ENUM('Gym','Equipment','Workout','Cardio','Bodybuilding') NOT NULL DEFAULT 'Gym',
  `image` VARCHAR(255) NOT NULL,
  `status` ENUM('active','inactive') DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
-- TABLE: testimonials
-- =====================================================================
CREATE TABLE `testimonials` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `designation` VARCHAR(100) DEFAULT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `review` TEXT NOT NULL,
  `rating` TINYINT DEFAULT 5,
  `status` ENUM('active','inactive') DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
-- TABLE: why_choose_us
-- =====================================================================
CREATE TABLE `why_choose_us` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `icon` VARCHAR(50) NOT NULL COMMENT 'font-awesome class',
  `title` VARCHAR(150) NOT NULL,
  `description` TEXT,
  `display_order` INT DEFAULT 0,
  `status` ENUM('active','inactive') DEFAULT 'active',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
-- TABLE: site_statistics (animated counters)
-- =====================================================================
CREATE TABLE `site_statistics` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `label` VARCHAR(100) NOT NULL,
  `value` INT NOT NULL DEFAULT 0,
  `icon` VARCHAR(50) DEFAULT NULL,
  `display_order` INT DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
-- TABLE: about_content (single-row editable content block)
-- =====================================================================
CREATE TABLE `about_content` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) DEFAULT NULL,
  `content` TEXT,
  `image` VARCHAR(255) DEFAULT NULL,
  `mission` TEXT,
  `vision` TEXT,
  `story` TEXT,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
-- TABLE: contact_messages
-- =====================================================================
CREATE TABLE `contact_messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `email` VARCHAR(150) DEFAULT NULL,
  `preferred_plan` VARCHAR(100) DEFAULT NULL,
  `message` TEXT DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `is_contacted` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
-- TABLE: site_settings (key-value)
-- =====================================================================
CREATE TABLE `site_settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL UNIQUE,
  `setting_value` TEXT,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
-- TABLE: activity_log (recent activity feed for admin dashboard)
-- =====================================================================
CREATE TABLE `activity_log` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `action` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_log_user` (`user_id`),
  CONSTRAINT `fk_log_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- SAMPLE / SEED DATA
-- =====================================================================

-- Default Admin (password: Admin@123) - this is the ONLY login account in the system
INSERT INTO `users` (`role`,`name`,`email`,`phone`,`password`,`status`) VALUES
('admin','Spark Admin','admin@sparkgym.com','03000000000','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','active');
-- NOTE: hash above corresponds to password "Admin@123" (bcrypt). Verify/regenerate via password_hash() if needed.

-- Trainers are content-only entries (no login) - shown on the public Home/About page
INSERT INTO `trainers` (`name`,`designation`,`specialty`,`experience_years`,`bio`,`facebook`,`instagram`,`twitter`,`display_order`) VALUES
('John Carter','Head Strength Coach','Powerlifting & Strength',8,'John has helped hundreds of members build serious strength safely.','#','#','#',1),
('Sarah Khan','Yoga & Flexibility Coach','Yoga, Mobility',6,'Sarah blends mindfulness with movement for a balanced training approach.','#','#','#',2),
('Ali Raza','Cardio & HIIT Specialist','HIIT, Cardio Conditioning',5,'Ali designs high-intensity programs that torch fat fast.','#','#','#',3);

INSERT INTO `membership_plans` (`name`,`duration_months`,`price`,`features`,`is_featured`,`display_order`) VALUES
('Monthly',1,4999,'Full Gym Access\nLocker Facility\n1 Free Session with Trainer\nFitness Assessment',0,1),
('Quarterly',3,12999,'Full Gym Access\nLocker Facility\n3 Free Sessions with Trainer\nDiet Consultation\nFitness Assessment',1,2),
('Half Year',6,22999,'Full Gym Access\nLocker Facility\n6 Free Sessions with Trainer\nDiet & Nutrition Plan\nPriority Booking',0,3),
('Yearly',12,39999,'Full Gym Access\nPersonal Locker\nUnlimited Trainer Sessions\nCustom Diet Plan\nFree Merchandise\nPriority Booking',1,4);

INSERT INTO `site_statistics` (`label`,`value`,`icon`,`display_order`) VALUES
('Total Clients',0,'fa-users',1),
('Total Trainers',0,'fa-user-tie',2),
('Years Experience',12,'fa-medal',3);

INSERT INTO `about_content` (`title`,`content`,`image`,`mission`,`vision`,`story`) VALUES
('About Spark Gym','Spark Gym is a premium fitness facility dedicated to transforming lives through strength, discipline, and community. Our state-of-the-art equipment and expert trainers help every member reach their full potential.','about.jpg',
'To empower every member with the tools, guidance, and motivation needed to achieve lasting fitness results.',
'To be the most trusted and results-driven gym in the region, building a community that lives stronger and healthier.',
'Founded over a decade ago, Spark Gym began as a small local gym with a big vision. Today, we serve thousands of members across the city with premium facilities and a passionate team.');

INSERT INTO `why_choose_us` (`icon`,`title`,`description`,`display_order`) VALUES
('fa-dumbbell','Modern Equipment','State-of-the-art machines and free weights maintained to the highest standard.',1),
('fa-user-tie','Expert Trainers','Certified professionals dedicated to your personal fitness journey.',2),
('fa-clock','Flexible Hours','Open early to late so you can train on your own schedule.',3),
('fa-heartbeat','Health Tracking','Regular fitness assessments to track your progress.',4);

INSERT INTO `banners` (`heading`,`description`,`image`,`button_text`,`button_link`,`display_order`) VALUES
('Unleash Your Inner Strength','Join Spark Gym and transform your body with expert coaching and premium facilities.','banner1.jpg','Join Now','contact.php',1),
('Train Hard. Stay Strong.','State-of-the-art equipment and certified trainers to help you smash your goals.','banner2.jpg','Explore Plans','index.php#plans',2);

INSERT INTO `gallery` (`title`,`category`,`image`) VALUES
('Main Gym Floor','Gym','gallery1.jpg'),
('Free Weights Area','Equipment','gallery2.jpg'),
('Group Workout Session','Workout','gallery3.jpg'),
('Cardio Zone','Cardio','gallery4.jpg'),
('Bodybuilding Corner','Bodybuilding','gallery5.jpg'),
('Personal Training','Workout','gallery6.jpg');

INSERT INTO `site_settings` (`setting_key`,`setting_value`) VALUES
('site_name','Spark Gym'),
('logo','logo.png'),
('favicon','favicon.png'),
('contact_phone','+1 234 567 8900'),
('contact_email','info@sparkgym.com'),
('address','123 Fitness Street, Downtown, City'),
('google_map','https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d1000!2d0!3d0'),
('facebook','#'),('instagram','#'),('twitter','#'),('youtube','#'),
('meta_title','Spark Gym - Premium Fitness Club'),
('meta_description','Spark Gym offers premium fitness training, expert coaches, and modern equipment.');

INSERT INTO `clients` (`client_code`,`name`,`father_name`,`gender`,`age`,`cnic`,`phone`,`email`,`address`,`plan_id`,`admission_date`,`renew_date`,`expiry_date`,`fee_amount`,`paid_amount`,`payment_status`,`active_status`,`emergency_contact`,`attendance_count`,`added_by`) VALUES
('SG-0001','Usman Tariq','Tariq Mehmood','Male',28,'35202-1234567-1','03011234567','usman@example.com','Street 12, City',1,'2026-06-01','2026-06-01','2026-07-01',4999,4999,'Paid','Active','03019876543',18,1),
('SG-0002','Ayesha Malik','Malik Farooq','Female',24,'35202-7654321-2','03021234567','ayesha@example.com','Street 5, City',2,'2026-05-15',NULL,'2026-08-15',12999,8000,'Partial','Active','03029876543',22,1),
('SG-0003','Hassan Iqbal','Iqbal Ahmed','Male',31,'35202-1112223-3','03031234567',NULL,'Street 9, City',4,'2026-01-10',NULL,'2027-01-10',39999,39999,'Paid','Active',NULL,120,1);

INSERT INTO `payments` (`client_id`,`receipt_no`,`amount`,`payment_method`,`payment_date`,`status`,`received_by`) VALUES
(1,'RCPT-0001',4999,'Cash','2026-06-01','Paid',1),
(2,'RCPT-0002',8000,'Card','2026-05-15','Paid',1),
(3,'RCPT-0003',39999,'Bank Transfer','2026-01-10','Paid',1);

INSERT INTO `activity_log` (`user_id`,`action`) VALUES
(1,'Logged into admin panel'),
(1,'Added new client Usman Tariq'),
(1,'Updated membership plan Quarterly');
