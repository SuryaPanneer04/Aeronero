18/11/26
travel table to add the rows
INSERT INTO `travel_master` (`id`, `travel_type`, `created_by`, `created_on`) VALUES ('1', 'By Bike', '1', '2022-06-24 14:50:18'), ('2', 'By Public Transport', '1', '2022-06-24 14:50:28'), ('3', 'Others', '1', '2022-06-24 14:50:32'), ('4', 'Car', '1', '2022-06-24 14:50:32')


Award menu alter table query
-------------------------------

ALTER TABLE awards_master
  ADD COLUMN IF NOT EXISTS `start_date` DATE NULL DEFAULT NULL AFTER `id`,
  DROP COLUMN IF EXISTS `category`,
  DROP COLUMN IF EXISTS `applied_by`,
  MODIFY COLUMN `deadline` DATE NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `status` ENUM('submitted','not selected','on process') NOT NULL DEFAULT 'on process' AFTER `deadline`,
  ADD COLUMN IF NOT EXISTS `remarks` TEXT NULL DEFAULT NULL AFTER `status`,
  ADD COLUMN IF NOT EXISTS `award_received` ENUM('yes','no') NOT NULL DEFAULT 'no' AFTER `remarks`,
  ADD COLUMN IF NOT EXISTS `award_images` TEXT NULL DEFAULT NULL AFTER `award_received`,
  ADD COLUMN IF NOT EXISTS `contact_name` VARCHAR(255) NULL DEFAULT NULL AFTER `award_images`,
  ADD COLUMN IF NOT EXISTS `contact_no` VARCHAR(50) NULL DEFAULT NULL AFTER `contact_name`,
  ADD COLUMN IF NOT EXISTS `email` VARCHAR(255) NULL DEFAULT NULL AFTER `contact_no`,
  ADD COLUMN IF NOT EXISTS `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  ADD COLUMN IF NOT EXISTS `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

grants menu alter query
---------------------

ALTER TABLE grants_master
  ADD COLUMN IF NOT EXISTS `start_date` DATE NULL DEFAULT NULL AFTER `id`,
  ADD COLUMN IF NOT EXISTS `country` VARCHAR(150) NULL DEFAULT NULL AFTER `grant_name`,
  DROP COLUMN IF EXISTS `project_applied`,
  DROP COLUMN IF EXISTS `applied_by`,
  MODIFY COLUMN `amount` DECIMAL(15,2) NULL DEFAULT 0.00,
  MODIFY COLUMN `deadline` DATE NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `remarks` TEXT NULL DEFAULT NULL AFTER `deadline`,
  MODIFY COLUMN `status` ENUM('submitted','not selected','on process') NOT NULL DEFAULT 'on process',
  ADD COLUMN IF NOT EXISTS `contact_name` VARCHAR(255) NULL DEFAULT NULL AFTER `amount`,
  ADD COLUMN IF NOT EXISTS `contact_no` VARCHAR(50) NULL DEFAULT NULL AFTER `contact_name`,
  ADD COLUMN IF NOT EXISTS `email` VARCHAR(255) NULL DEFAULT NULL AFTER `contact_no`,
  ADD COLUMN IF NOT EXISTS `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  ADD COLUMN IF NOT EXISTS `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;


  csr menu alter query
  ---------------------

  ALTER TABLE z_csr
ADD COLUMN contact_person VARCHAR(150) NULL,
ADD COLUMN contact_email VARCHAR(255) NULL; 


