/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `approval_workflow_levels`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `approval_workflow_levels` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `approval_workflow_id` bigint(20) unsigned NOT NULL,
  `level` tinyint(3) unsigned NOT NULL,
  `department_id` bigint(20) unsigned NOT NULL,
  `position_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`position_ids`)),
  `rule` varchar(3) NOT NULL DEFAULT 'any',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `approval_workflow_levels_approval_workflow_id_level_unique` (`approval_workflow_id`,`level`),
  CONSTRAINT `approval_workflow_levels_approval_workflow_id_foreign` FOREIGN KEY (`approval_workflow_id`) REFERENCES `approval_workflows` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `approval_workflows`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `approval_workflows` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint(20) unsigned DEFAULT NULL,
  `department_id` bigint(20) unsigned NOT NULL,
  `request_type` varchar(30) NOT NULL,
  `requires_approval` tinyint(1) NOT NULL DEFAULT 1,
  `hr_final` tinyint(1) NOT NULL DEFAULT 1,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `approval_workflows_department_id_request_type_unique` (`department_id`,`request_type`),
  KEY `approval_workflows_company_id_index` (`company_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `attendance_qr_sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `attendance_qr_sessions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `created_by` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'active',
  `revoked_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `attendance_qr_sessions_created_by_foreign` (`created_by`),
  KEY `attendance_qr_sessions_status_starts_at_ends_at_index` (`status`,`starts_at`,`ends_at`),
  CONSTRAINT `attendance_qr_sessions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `attendance_qr_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `attendance_qr_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `attendance_qr_session_id` bigint(20) unsigned NOT NULL,
  `token_hash` varchar(255) NOT NULL,
  `issued_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL,
  `revoked_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `attendance_qr_tokens_token_hash_unique` (`token_hash`),
  KEY `attendance_qr_tokens_attendance_qr_session_id_expires_at_index` (`attendance_qr_session_id`,`expires_at`),
  CONSTRAINT `attendance_qr_tokens_attendance_qr_session_id_foreign` FOREIGN KEY (`attendance_qr_session_id`) REFERENCES `attendance_qr_sessions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `attendance_scans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `attendance_scans` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `attendance_qr_session_id` bigint(20) unsigned DEFAULT NULL,
  `attendance_qr_token_id` bigint(20) unsigned DEFAULT NULL,
  `time_log_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `result` varchar(255) NOT NULL,
  `scanned_at` datetime NOT NULL,
  `rejection_reason` varchar(255) DEFAULT NULL,
  `device_info` varchar(255) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `attendance_scans_attendance_qr_token_id_foreign` (`attendance_qr_token_id`),
  KEY `attendance_scans_employee_id_scanned_at_index` (`employee_id`,`scanned_at`),
  KEY `attendance_scans_attendance_qr_session_id_result_index` (`attendance_qr_session_id`,`result`),
  KEY `attendance_scans_time_log_id_action_index` (`time_log_id`,`action`),
  CONSTRAINT `attendance_scans_attendance_qr_session_id_foreign` FOREIGN KEY (`attendance_qr_session_id`) REFERENCES `attendance_qr_sessions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `attendance_scans_attendance_qr_token_id_foreign` FOREIGN KEY (`attendance_qr_token_id`) REFERENCES `attendance_qr_tokens` (`id`) ON DELETE SET NULL,
  CONSTRAINT `attendance_scans_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),
  CONSTRAINT `attendance_scans_time_log_id_foreign` FOREIGN KEY (`time_log_id`) REFERENCES `time_logs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `companies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `companies` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `admin_id` bigint(20) unsigned NOT NULL,
  `company_name` varchar(255) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `companies_admin_id_foreign` (`admin_id`),
  CONSTRAINT `companies_admin_id_foreign` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `company_calendar_event_locations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `company_calendar_event_locations` (
  `company_calendar_event_id` bigint(20) unsigned NOT NULL,
  `location_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`company_calendar_event_id`,`location_id`),
  KEY `calendar_event_location_location_fk` (`location_id`),
  CONSTRAINT `calendar_event_location_event_fk` FOREIGN KEY (`company_calendar_event_id`) REFERENCES `company_calendar_events` (`id`) ON DELETE CASCADE,
  CONSTRAINT `calendar_event_location_location_fk` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `company_calendar_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `company_calendar_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `event_date` date NOT NULL,
  `event_time` time DEFAULT NULL,
  `description` text DEFAULT NULL,
  `applies_to` varchar(255) NOT NULL DEFAULT 'all_locations',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_calendar_events_user_id_foreign` (`user_id`),
  KEY `company_calendar_events_company_id_event_date_index` (`company_id`,`event_date`),
  CONSTRAINT `company_calendar_events_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  CONSTRAINT `company_calendar_events_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `company_location`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `company_location` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint(20) unsigned NOT NULL,
  `location_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `company_location_company_id_location_id_unique` (`company_id`,`location_id`),
  KEY `company_location_location_id_foreign` (`location_id`),
  CONSTRAINT `company_location_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `company_location_location_id_foreign` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `contact_information`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contact_information` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `email` varchar(255) NOT NULL,
  `mobile` varchar(255) DEFAULT NULL,
  `residential_address` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `contact_information_employee_id_foreign` (`employee_id`),
  CONSTRAINT `contact_information_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `contact_person`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contact_person` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `relationship` varchar(255) NOT NULL,
  `contact_number` varchar(255) NOT NULL,
  `address` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `contact_person_employee_id_foreign` (`employee_id`),
  CONSTRAINT `contact_person_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `contribution_change_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contribution_change_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `contribution_type_id` bigint(20) unsigned NOT NULL,
  `contribution_rate_schedule_id` bigint(20) unsigned DEFAULT NULL,
  `company_id` bigint(20) unsigned DEFAULT NULL,
  `entity_type` varchar(50) NOT NULL,
  `entity_id` bigint(20) unsigned NOT NULL,
  `action` enum('created','updated','deactivated','versioned','deleted') NOT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `reason` text DEFAULT NULL,
  `changed_by` bigint(20) unsigned NOT NULL,
  `actor_name` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ccl_type_date_idx` (`contribution_type_id`,`created_at`),
  KEY `ccl_schedule_idx` (`contribution_rate_schedule_id`),
  KEY `ccl_company_idx` (`company_id`),
  KEY `ccl_entity_idx` (`entity_type`,`entity_id`),
  KEY `ccl_changed_by_idx` (`changed_by`),
  CONSTRAINT `ccl_company_fk` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  CONSTRAINT `ccl_schedule_fk` FOREIGN KEY (`contribution_rate_schedule_id`) REFERENCES `contribution_rate_schedules` (`id`),
  CONSTRAINT `ccl_type_fk` FOREIGN KEY (`contribution_type_id`) REFERENCES `contribution_types` (`id`),
  CONSTRAINT `ccl_user_fk` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `contribution_deduction_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contribution_deduction_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint(20) unsigned NOT NULL,
  `contribution_type_id` bigint(20) unsigned NOT NULL,
  `first_cutoff_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `second_cutoff_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `is_status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `contribution_deduction_unique` (`company_id`,`contribution_type_id`,`effective_from`),
  KEY `contribution_deduction_settings_contribution_type_id_foreign` (`contribution_type_id`),
  KEY `contribution_deduction_effective_idx` (`company_id`,`contribution_type_id`,`effective_from`),
  CONSTRAINT `contribution_deduction_settings_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  CONSTRAINT `contribution_deduction_settings_contribution_type_id_foreign` FOREIGN KEY (`contribution_type_id`) REFERENCES `contribution_types` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `contribution_rate_brackets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contribution_rate_brackets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `contribution_rate_schedule_id` bigint(20) unsigned NOT NULL,
  `salary_from` decimal(12,2) NOT NULL,
  `salary_to` decimal(12,2) DEFAULT NULL,
  `monthly_salary_credit` decimal(12,2) DEFAULT NULL,
  `employee_rate` decimal(8,5) DEFAULT NULL,
  `employer_rate` decimal(8,5) DEFAULT NULL,
  `employee_amount` decimal(12,2) DEFAULT NULL,
  `employer_amount` decimal(12,2) DEFAULT NULL,
  `employer_ec_amount` decimal(12,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `contribution_bracket_salary_idx` (`contribution_rate_schedule_id`,`salary_from`),
  CONSTRAINT `contribution_rate_brackets_contribution_rate_schedule_id_foreign` FOREIGN KEY (`contribution_rate_schedule_id`) REFERENCES `contribution_rate_schedules` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `contribution_rate_schedules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contribution_rate_schedules` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `contribution_type_id` bigint(20) unsigned NOT NULL,
  `calculation_method` enum('percentage','bracket','fixed') NOT NULL,
  `salary_basis` varchar(255) DEFAULT NULL,
  `employee_rate` decimal(8,5) DEFAULT NULL,
  `employer_rate` decimal(8,5) DEFAULT NULL,
  `employee_amount` decimal(12,2) DEFAULT NULL,
  `employer_amount` decimal(12,2) DEFAULT NULL,
  `frequency` varchar(30) DEFAULT NULL,
  `minimum_salary_base` decimal(12,2) DEFAULT NULL,
  `maximum_salary_base` decimal(12,2) DEFAULT NULL,
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `is_status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `contribution_rate_effective_idx` (`contribution_type_id`,`effective_from`,`effective_to`),
  CONSTRAINT `contribution_rate_schedules_contribution_type_id_foreign` FOREIGN KEY (`contribution_type_id`) REFERENCES `contribution_types` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `contribution_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contribution_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `contribution_code` varchar(255) NOT NULL,
  `contribution_name` varchar(255) NOT NULL,
  `provider` varchar(255) NOT NULL,
  `is_status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `contribution_types_contribution_code_unique` (`contribution_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `department_approvers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `department_approvers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `department_id` bigint(20) unsigned NOT NULL,
  `employee_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `department_approvers_department_id_employee_id_unique` (`department_id`,`employee_id`),
  KEY `department_approvers_employee_id_foreign` (`employee_id`),
  CONSTRAINT `department_approvers_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `department_approvers_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `department_request_approvals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `department_request_approvals` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `request_type` varchar(20) NOT NULL,
  `request_id` bigint(20) unsigned NOT NULL,
  `department_id` bigint(20) unsigned DEFAULT NULL,
  `level` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `rule` varchar(3) NOT NULL DEFAULT 'all',
  `employee_id` bigint(20) unsigned DEFAULT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `approver_name` varchar(255) NOT NULL,
  `approver_position` varchar(255) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `acted_at` timestamp NULL DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `department_request_approvals_unique` (`request_type`,`request_id`,`employee_id`),
  KEY `department_request_approvals_department_id_foreign` (`department_id`),
  KEY `department_request_approvals_employee_id_foreign` (`employee_id`),
  KEY `department_request_approvals_user_status` (`user_id`,`status`),
  CONSTRAINT `department_request_approvals_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `department_request_approvals_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `department_request_approvals_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `departments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `admin_id` bigint(20) unsigned NOT NULL,
  `head_employee_id` bigint(20) unsigned DEFAULT NULL,
  `company_id` bigint(20) unsigned NOT NULL,
  `department_name` varchar(255) NOT NULL,
  `department_code` varchar(50) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `departments_company_id_department_code_unique` (`company_id`,`department_code`),
  KEY `departments_admin_id_foreign` (`admin_id`),
  KEY `departments_head_employee_id_foreign` (`head_employee_id`),
  CONSTRAINT `departments_admin_id_foreign` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`),
  CONSTRAINT `departments_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  CONSTRAINT `departments_head_employee_id_foreign` FOREIGN KEY (`head_employee_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `employment_document_id` bigint(20) unsigned NOT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `documents_employee_id_employment_document_id_unique` (`employee_id`,`employment_document_id`),
  KEY `documents_employment_document_id_foreign` (`employment_document_id`),
  CONSTRAINT `documents_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `documents_employment_document_id_foreign` FOREIGN KEY (`employment_document_id`) REFERENCES `employment_documents` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `drivers_info`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `drivers_info` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employment_id` bigint(20) unsigned NOT NULL,
  `licence_no` varchar(255) DEFAULT NULL,
  `drivers_code` varchar(255) DEFAULT NULL,
  `expire_date` date NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `drivers_info_employment_id_unique` (`employment_id`),
  UNIQUE KEY `drivers_info_licence_no_unique` (`licence_no`),
  UNIQUE KEY `drivers_info_drivers_code_unique` (`drivers_code`),
  KEY `drivers_info_expire_date_index` (`expire_date`),
  KEY `drivers_info_status_index` (`status`),
  CONSTRAINT `drivers_info_employment_id_foreign` FOREIGN KEY (`employment_id`) REFERENCES `employments` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `employee_allowance`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employee_allowance` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `salary_setup_id` bigint(20) unsigned NOT NULL,
  `allowance_name` varchar(100) NOT NULL,
  `allowance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `emp_allowance_unique` (`salary_setup_id`,`allowance_name`),
  CONSTRAINT `employee_allowance_salary_setup_id_foreign` FOREIGN KEY (`salary_setup_id`) REFERENCES `salary_setups` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `employee_departments_transfer`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employee_departments_transfer` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `from_department_id` bigint(20) unsigned NOT NULL,
  `to_department_id` bigint(20) unsigned NOT NULL,
  `effective_date` date NOT NULL,
  `reason` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `created_by` bigint(20) unsigned NOT NULL,
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `review_remarks` text DEFAULT NULL,
  `applied_by` bigint(20) unsigned DEFAULT NULL,
  `applied_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `employee_departments_transfer_from_department_id_foreign` (`from_department_id`),
  KEY `employee_departments_transfer_to_department_id_foreign` (`to_department_id`),
  KEY `employee_departments_transfer_created_by_foreign` (`created_by`),
  KEY `employee_departments_transfer_reviewed_by_foreign` (`reviewed_by`),
  KEY `employee_departments_transfer_applied_by_foreign` (`applied_by`),
  KEY `employee_departments_transfer_employee_id_status_index` (`employee_id`,`status`),
  KEY `employee_departments_transfer_effective_date_status_index` (`effective_date`,`status`),
  CONSTRAINT `employee_departments_transfer_applied_by_foreign` FOREIGN KEY (`applied_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `employee_departments_transfer_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `employee_departments_transfer_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),
  CONSTRAINT `employee_departments_transfer_from_department_id_foreign` FOREIGN KEY (`from_department_id`) REFERENCES `departments` (`id`),
  CONSTRAINT `employee_departments_transfer_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `employee_departments_transfer_to_department_id_foreign` FOREIGN KEY (`to_department_id`) REFERENCES `departments` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `employee_lifecycle_milestones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employee_lifecycle_milestones` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `lifecycle_stage_id` bigint(20) unsigned NOT NULL,
  `due_date` datetime NOT NULL,
  `status` enum('pending','completed') NOT NULL DEFAULT 'pending',
  `remarks` text DEFAULT NULL,
  `evaluation_document_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `emp_lifecycle_unique` (`employee_id`,`lifecycle_stage_id`),
  KEY `employee_lifecycle_milestones_lifecycle_stage_id_foreign` (`lifecycle_stage_id`),
  KEY `employee_lifecycle_milestones_evaluation_document_id_foreign` (`evaluation_document_id`),
  CONSTRAINT `employee_lifecycle_milestones_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `employee_lifecycle_milestones_evaluation_document_id_foreign` FOREIGN KEY (`evaluation_document_id`) REFERENCES `lifecycle_evaluation_documents` (`id`) ON DELETE SET NULL,
  CONSTRAINT `employee_lifecycle_milestones_lifecycle_stage_id_foreign` FOREIGN KEY (`lifecycle_stage_id`) REFERENCES `employee_lifecycle_stages` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `employee_lifecycle_policies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employee_lifecycle_policies` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `employment_type_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `employee_lifecycle_policies_user_id_foreign` (`user_id`),
  KEY `employee_lifecycle_policies_employment_type_id_foreign` (`employment_type_id`),
  CONSTRAINT `employee_lifecycle_policies_employment_type_id_foreign` FOREIGN KEY (`employment_type_id`) REFERENCES `employment_types` (`id`) ON DELETE SET NULL,
  CONSTRAINT `employee_lifecycle_policies_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `employee_lifecycle_stages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employee_lifecycle_stages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `lifecycle_policy_id` bigint(20) unsigned NOT NULL,
  `stage_name` varchar(255) NOT NULL,
  `stage_code` varchar(255) NOT NULL,
  `months_after_hire` int(10) unsigned NOT NULL,
  `end_month_after_hire` int(10) unsigned DEFAULT NULL,
  `is_managed_regularization` tinyint(1) NOT NULL DEFAULT 0,
  `requires_attachment` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `employee_lifecycle_stages_lifecycle_policy_id_stage_code_unique` (`lifecycle_policy_id`,`stage_code`),
  CONSTRAINT `employee_lifecycle_stages_lifecycle_policy_id_foreign` FOREIGN KEY (`lifecycle_policy_id`) REFERENCES `employee_lifecycle_policies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `employee_loan_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employee_loan_transactions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_loan_id` bigint(20) unsigned NOT NULL,
  `payroll_id` bigint(20) unsigned DEFAULT NULL,
  `transaction_type` enum('payroll_deduction','manual_payment','adjustment','reversal') NOT NULL,
  `amount_delta` decimal(12,2) NOT NULL,
  `transaction_date` date NOT NULL,
  `reference_no` varchar(255) NOT NULL,
  `remarks` text DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `employee_loan_transactions_reference_no_unique` (`reference_no`),
  KEY `employee_loan_transactions_created_by_foreign` (`created_by`),
  KEY `loan_txn_date_idx` (`employee_loan_id`,`transaction_date`),
  KEY `loan_txn_payroll_idx` (`payroll_id`,`transaction_type`),
  CONSTRAINT `employee_loan_transactions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `employee_loan_transactions_employee_loan_id_foreign` FOREIGN KEY (`employee_loan_id`) REFERENCES `employee_loans` (`id`),
  CONSTRAINT `employee_loan_transactions_payroll_id_foreign` FOREIGN KEY (`payroll_id`) REFERENCES `payrolls` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `employee_loans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employee_loans` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `loan_type_id` bigint(20) unsigned NOT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `loan_reference_no` varchar(255) DEFAULT NULL,
  `principal_amount` decimal(12,2) NOT NULL,
  `total_payable_amount` decimal(12,2) NOT NULL,
  `opening_balance` decimal(12,2) NOT NULL,
  `deduction_amount` decimal(12,2) NOT NULL,
  `first_cutoff_percent` decimal(5,2) NOT NULL DEFAULT 100.00,
  `second_cutoff_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `term_months` smallint(5) unsigned DEFAULT NULL,
  `loan_date` date DEFAULT NULL,
  `deduction_start_date` date NOT NULL,
  `remarks` text DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `employee_loans_created_by_foreign` (`created_by`),
  KEY `employee_loans_employee_id_status_index` (`employee_id`,`status`),
  KEY `employee_loans_loan_type_id_status_index` (`loan_type_id`,`status`),
  CONSTRAINT `employee_loans_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `employee_loans_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),
  CONSTRAINT `employee_loans_loan_type_id_foreign` FOREIGN KEY (`loan_type_id`) REFERENCES `loan_types` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `employee_offboardings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employee_offboardings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'Draft',
  `details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`details`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `employee_offboardings_employee_id_foreign` (`employee_id`),
  KEY `employee_offboardings_user_id_foreign` (`user_id`),
  CONSTRAINT `employee_offboardings_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),
  CONSTRAINT `employee_offboardings_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `employee_payroll_group_assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employee_payroll_group_assignments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `payroll_group_id` bigint(20) unsigned NOT NULL,
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `assigned_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `employee_payroll_group_assignments_assigned_by_foreign` (`assigned_by`),
  KEY `employee_group_dates_idx` (`employee_id`,`effective_from`,`effective_to`),
  KEY `payroll_group_start_idx` (`payroll_group_id`,`effective_from`),
  CONSTRAINT `employee_payroll_group_assignments_assigned_by_foreign` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `employee_payroll_group_assignments_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),
  CONSTRAINT `employee_payroll_group_assignments_payroll_group_id_foreign` FOREIGN KEY (`payroll_group_id`) REFERENCES `payroll_groups` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `employees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employees` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `department_id` bigint(20) unsigned DEFAULT NULL,
  `emp_id` int(10) unsigned NOT NULL,
  `biometric_no` varchar(50) DEFAULT NULL,
  `firstname` varchar(255) NOT NULL,
  `lastname` varchar(255) NOT NULL,
  `middlename` varchar(255) DEFAULT NULL,
  `suffix` varchar(255) DEFAULT NULL,
  `profile_photo` varchar(255) DEFAULT NULL,
  `age` int(11) DEFAULT NULL,
  `gender` varchar(255) DEFAULT NULL,
  `birthday` date NOT NULL,
  `civil_status` enum('Single','Married','Widowed','Separated','Annulled') DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `employees_emp_id_unique` (`emp_id`),
  UNIQUE KEY `employees_user_id_unique` (`user_id`),
  UNIQUE KEY `employees_biometric_no_unique` (`biometric_no`),
  KEY `employees_department_id_foreign` (`department_id`),
  KEY `perf_employees_status` (`status`),
  CONSTRAINT `employees_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `employees_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `employment_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employment_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `document_code` varchar(255) NOT NULL,
  `document_name` varchar(255) NOT NULL,
  `category` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `employment_documents_document_code_unique` (`document_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `employment_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employment_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `employment_types_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `employments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `employment_type_id` bigint(20) unsigned NOT NULL,
  `department_id` bigint(20) unsigned NOT NULL,
  `location_id` bigint(20) unsigned DEFAULT NULL,
  `position_id` bigint(20) unsigned NOT NULL,
  `work_schedule_id` bigint(20) unsigned DEFAULT NULL,
  `date_hired` date NOT NULL,
  `mobile` varchar(255) DEFAULT NULL,
  `residential_address` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `employments_employment_type_id_foreign` (`employment_type_id`),
  KEY `employments_department_id_foreign` (`department_id`),
  KEY `employments_location_id_foreign` (`location_id`),
  KEY `employments_position_id_foreign` (`position_id`),
  KEY `employments_work_schedule_id_foreign` (`work_schedule_id`),
  KEY `perf_employments_employee_id_id` (`employee_id`,`id`),
  CONSTRAINT `employments_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`),
  CONSTRAINT `employments_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `employments_employment_type_id_foreign` FOREIGN KEY (`employment_type_id`) REFERENCES `employment_types` (`id`),
  CONSTRAINT `employments_location_id_foreign` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`),
  CONSTRAINT `employments_position_id_foreign` FOREIGN KEY (`position_id`) REFERENCES `positions` (`id`),
  CONSTRAINT `employments_work_schedule_id_foreign` FOREIGN KEY (`work_schedule_id`) REFERENCES `work_schedules` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `evaluation_request_evaluators`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `evaluation_request_evaluators` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `evaluation_request_id` bigint(20) unsigned NOT NULL,
  `employee_id` bigint(20) unsigned NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `path` varchar(255) DEFAULT NULL,
  `original_name` varchar(255) DEFAULT NULL,
  `mime_type` varchar(255) DEFAULT NULL,
  `size` bigint(20) unsigned DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `reminded_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `eval_request_evaluator_unique` (`evaluation_request_id`,`employee_id`),
  KEY `evaluation_request_evaluators_employee_id_status_index` (`employee_id`,`status`),
  CONSTRAINT `evaluation_request_evaluators_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `evaluation_request_evaluators_evaluation_request_id_foreign` FOREIGN KEY (`evaluation_request_id`) REFERENCES `evaluation_requests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `evaluation_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `evaluation_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `reference_no` varchar(30) NOT NULL,
  `evaluation_template_id` bigint(20) unsigned DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `employee_id` bigint(20) unsigned NOT NULL,
  `instructions` text DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'open',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `evaluation_requests_reference_no_unique` (`reference_no`),
  KEY `evaluation_requests_evaluation_template_id_foreign` (`evaluation_template_id`),
  KEY `evaluation_requests_employee_id_foreign` (`employee_id`),
  KEY `evaluation_requests_created_by_foreign` (`created_by`),
  KEY `evaluation_requests_status_due_date_index` (`status`,`due_date`),
  CONSTRAINT `evaluation_requests_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `evaluation_requests_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `evaluation_requests_evaluation_template_id_foreign` FOREIGN KEY (`evaluation_template_id`) REFERENCES `evaluation_templates` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `evaluation_template_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `evaluation_template_categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `evaluation_template_categories_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `evaluation_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `evaluation_templates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `template_code` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `category` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `path` varchar(255) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `mime_type` varchar(255) NOT NULL,
  `size` bigint(20) unsigned NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `evaluation_templates_template_code_unique` (`template_code`),
  KEY `evaluation_templates_user_id_foreign` (`user_id`),
  CONSTRAINT `evaluation_templates_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `government_requirements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `government_requirements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `id_name` varchar(255) NOT NULL,
  `id_number` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `government_requirements_employee_id_foreign` (`employee_id`),
  CONSTRAINT `government_requirements_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `holiday_companies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `holiday_companies` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `holiday_id` bigint(20) unsigned NOT NULL,
  `company_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `holiday_companies_holiday_id_company_id_unique` (`holiday_id`,`company_id`),
  KEY `holiday_companies_company_id_foreign` (`company_id`),
  CONSTRAINT `holiday_companies_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `holiday_companies_holiday_id_foreign` FOREIGN KEY (`holiday_id`) REFERENCES `holidays` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `holiday_dates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `holiday_dates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `holiday_id` bigint(20) unsigned NOT NULL,
  `holiday_date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `holiday_dates_holiday_id_foreign` (`holiday_id`),
  CONSTRAINT `holiday_dates_holiday_id_foreign` FOREIGN KEY (`holiday_id`) REFERENCES `holidays` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `holiday_employee_coverage`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `holiday_employee_coverage` (
  `holiday_id` bigint(20) unsigned NOT NULL,
  `employee_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`holiday_id`,`employee_id`),
  KEY `holiday_employee_coverage_employee_id_foreign` (`employee_id`),
  CONSTRAINT `holiday_employee_coverage_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),
  CONSTRAINT `holiday_employee_coverage_holiday_id_foreign` FOREIGN KEY (`holiday_id`) REFERENCES `holidays` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `holiday_locations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `holiday_locations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `holiday_id` bigint(20) unsigned NOT NULL,
  `location_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `holiday_locations_holiday_id_location_id_unique` (`holiday_id`,`location_id`),
  KEY `holiday_locations_location_id_foreign` (`location_id`),
  CONSTRAINT `holiday_locations_holiday_id_foreign` FOREIGN KEY (`holiday_id`) REFERENCES `holidays` (`id`) ON DELETE CASCADE,
  CONSTRAINT `holiday_locations_location_id_foreign` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `holiday_pay_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `holiday_pay_rules` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `holiday_type_id` bigint(20) unsigned NOT NULL,
  `scenario` enum('unworked','worked','worked_overtime','rest_day_worked','rest_day_overtime') NOT NULL,
  `rate_percent` decimal(6,2) NOT NULL,
  `applies_to` enum('all','daily_paid','monthly_paid') NOT NULL DEFAULT 'all',
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `is_status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `holiday_pay_rules_unique` (`holiday_type_id`,`scenario`,`applies_to`,`effective_from`),
  CONSTRAINT `holiday_pay_rules_holiday_type_id_foreign` FOREIGN KEY (`holiday_type_id`) REFERENCES `holiday_types` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `holiday_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `holiday_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `type_code` varchar(255) NOT NULL,
  `type_name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `requires_prior_day_present` tinyint(1) NOT NULL DEFAULT 0,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `holiday_types_type_code_unique` (`type_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `holidays`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `holidays` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `holiday_type_id` bigint(20) unsigned NOT NULL,
  `holiday_name` varchar(255) NOT NULL,
  `holiday_date` date NOT NULL,
  `applies_to` varchar(255) NOT NULL DEFAULT 'all_locations',
  `is_working_day` tinyint(1) NOT NULL DEFAULT 0,
  `employee_coverage` varchar(255) NOT NULL DEFAULT 'all',
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `holidays_user_id_foreign` (`user_id`),
  KEY `holidays_company_id_holiday_date_status_index` (`company_id`,`holiday_date`,`status`),
  KEY `holidays_holiday_type_id_holiday_date_index` (`holiday_type_id`,`holiday_date`),
  CONSTRAINT `holidays_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  CONSTRAINT `holidays_holiday_type_id_foreign` FOREIGN KEY (`holiday_type_id`) REFERENCES `holiday_types` (`id`),
  CONSTRAINT `holidays_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `late_adjustments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `late_adjustments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `time_log_id` bigint(20) unsigned NOT NULL,
  `employee_id` bigint(20) unsigned NOT NULL,
  `requested_by` bigint(20) unsigned NOT NULL,
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `adjustment_type` enum('late','undertime') NOT NULL DEFAULT 'late',
  `original_time_in` datetime DEFAULT NULL,
  `original_time_out` datetime DEFAULT NULL,
  `requested_time_in` datetime DEFAULT NULL,
  `requested_time_out` datetime DEFAULT NULL,
  `raw_late_minutes` int(10) unsigned NOT NULL DEFAULT 0,
  `grace_period_minutes` int(10) unsigned NOT NULL DEFAULT 0,
  `chargeable_late_minutes` int(10) unsigned NOT NULL DEFAULT 0,
  `requested_waiver_minutes` int(10) unsigned NOT NULL DEFAULT 0,
  `approved_waiver_minutes` int(10) unsigned DEFAULT NULL,
  `final_late_minutes` int(10) unsigned DEFAULT NULL,
  `original_minutes` int(10) unsigned DEFAULT NULL,
  `requested_minutes` int(10) unsigned DEFAULT NULL,
  `approved_minutes` int(10) unsigned DEFAULT NULL,
  `final_undertime_minutes` int(10) unsigned DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `reason` text DEFAULT NULL,
  `review_remarks` text DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `late_adjustments_time_log_id_index` (`time_log_id`),
  KEY `late_adjustments_employee_id_index` (`employee_id`),
  KEY `late_adjustments_requested_by_index` (`requested_by`),
  KEY `late_adjustments_reviewed_by_index` (`reviewed_by`),
  KEY `late_adjustments_status_index` (`status`),
  KEY `perf_late_adjustments_employee_id_status` (`employee_id`,`status`),
  CONSTRAINT `late_adjustments_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),
  CONSTRAINT `late_adjustments_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`),
  CONSTRAINT `late_adjustments_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `late_adjustments_time_log_id_foreign` FOREIGN KEY (`time_log_id`) REFERENCES `time_logs` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `leave_credit_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `leave_credit_transactions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `leave_policy_id` bigint(20) unsigned NOT NULL,
  `leave_request_id` bigint(20) unsigned DEFAULT NULL,
  `transaction_type` enum('allocation','deduction','adjustment','carry_over','expiration','reversal') NOT NULL,
  `days_delta` decimal(8,2) NOT NULL,
  `cycle_start` date NOT NULL,
  `cycle_end` date NOT NULL,
  `effective_date` date NOT NULL,
  `reference_key` varchar(150) NOT NULL,
  `remarks` text DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `leave_credit_transactions_reference_key_unique` (`reference_key`),
  KEY `leave_credit_transactions_leave_policy_id_foreign` (`leave_policy_id`),
  KEY `leave_credit_transactions_leave_request_id_foreign` (`leave_request_id`),
  KEY `leave_credit_transactions_created_by_foreign` (`created_by`),
  KEY `leave_credit_emp_policy_cycle_idx` (`employee_id`,`leave_policy_id`,`cycle_start`,`cycle_end`),
  CONSTRAINT `leave_credit_transactions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `leave_credit_transactions_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),
  CONSTRAINT `leave_credit_transactions_leave_policy_id_foreign` FOREIGN KEY (`leave_policy_id`) REFERENCES `leave_policies` (`id`),
  CONSTRAINT `leave_credit_transactions_leave_request_id_foreign` FOREIGN KEY (`leave_request_id`) REFERENCES `leave_requests` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `leave_policies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `leave_policies` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `leave_type_id` bigint(20) unsigned NOT NULL,
  `employment_type_id` bigint(20) unsigned NOT NULL,
  `is_eligible` tinyint(1) NOT NULL DEFAULT 1,
  `is_paid` tinyint(1) NOT NULL DEFAULT 0,
  `annual_credits` decimal(8,2) NOT NULL DEFAULT 0.00,
  `min_service_months` int(10) unsigned NOT NULL DEFAULT 0,
  `allow_carry_over` tinyint(1) NOT NULL DEFAULT 0,
  `max_carry_over_days` decimal(8,2) NOT NULL DEFAULT 0.00,
  `requires_approval` tinyint(1) NOT NULL DEFAULT 1,
  `usage_window` varchar(255) NOT NULL,
  `validity_period` varchar(255) NOT NULL,
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `status` enum('pending','approved') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `leave_policies_leave_type_id_foreign` (`leave_type_id`),
  KEY `leave_policies_employment_type_id_foreign` (`employment_type_id`),
  CONSTRAINT `leave_policies_employment_type_id_foreign` FOREIGN KEY (`employment_type_id`) REFERENCES `employment_types` (`id`),
  CONSTRAINT `leave_policies_leave_type_id_foreign` FOREIGN KEY (`leave_type_id`) REFERENCES `leave_types` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `leave_request_dates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `leave_request_dates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `leave_request_id` bigint(20) unsigned NOT NULL,
  `leave_date` date NOT NULL,
  `day_type` enum('whole_day','half_day') NOT NULL,
  `day_value` decimal(3,2) NOT NULL DEFAULT 1.00,
  `requested_pay_type` enum('paid','unpaid') DEFAULT NULL,
  `approved_pay_type` enum('paid','unpaid') DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `leave_request_dates_leave_request_id_leave_date_unique` (`leave_request_id`,`leave_date`),
  KEY `perf_leave_request_dates_leave_date` (`leave_date`),
  CONSTRAINT `leave_request_dates_leave_request_id_foreign` FOREIGN KEY (`leave_request_id`) REFERENCES `leave_requests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `leave_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `leave_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `dept_head_id` bigint(20) unsigned DEFAULT NULL,
  `dept_head_status` varchar(20) NOT NULL DEFAULT 'skipped',
  `dept_head_acted_at` timestamp NULL DEFAULT NULL,
  `dept_head_remarks` text DEFAULT NULL,
  `leave_type_id` bigint(20) unsigned NOT NULL,
  `leave_request_id` bigint(20) unsigned DEFAULT NULL,
  `leave_policy_id` bigint(20) unsigned DEFAULT NULL,
  `request_no` varchar(255) NOT NULL,
  `request_date` date NOT NULL,
  `requested_pay_type` enum('paid','unpaid','mixed') NOT NULL,
  `approved_pay_type` enum('paid','unpaid','mixed') DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `leave_requests_request_no_unique` (`request_no`),
  KEY `leave_requests_dept_head_id_dept_head_status_index` (`dept_head_id`,`dept_head_status`),
  KEY `leave_requests_leave_type_id_foreign` (`leave_type_id`),
  KEY `leave_requests_leave_request_id_foreign` (`leave_request_id`),
  KEY `leave_requests_leave_policy_id_foreign` (`leave_policy_id`),
  KEY `leave_requests_approved_by_foreign` (`approved_by`),
  KEY `perf_leave_requests_employee_id_status` (`employee_id`,`status`),
  KEY `perf_leave_requests_status_dept_head_status` (`status`,`dept_head_status`),
  KEY `perf_leave_requests_created_at` (`created_at`),
  CONSTRAINT `leave_requests_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `leave_requests_dept_head_id_foreign` FOREIGN KEY (`dept_head_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `leave_requests_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),
  CONSTRAINT `leave_requests_leave_policy_id_foreign` FOREIGN KEY (`leave_policy_id`) REFERENCES `leave_policies` (`id`),
  CONSTRAINT `leave_requests_leave_request_id_foreign` FOREIGN KEY (`leave_request_id`) REFERENCES `leave_requests` (`id`) ON DELETE SET NULL,
  CONSTRAINT `leave_requests_leave_type_id_foreign` FOREIGN KEY (`leave_type_id`) REFERENCES `leave_types` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `leave_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `leave_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `leave_code` varchar(255) NOT NULL,
  `leave_name` varchar(255) NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `leave_types_leave_code_unique` (`leave_code`),
  KEY `leave_types_user_id_foreign` (`user_id`),
  CONSTRAINT `leave_types_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `lifecycle_employment_type_changes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lifecycle_employment_type_changes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `employment_id` bigint(20) unsigned NOT NULL,
  `changed_by` bigint(20) unsigned NOT NULL,
  `previous_type_id` bigint(20) unsigned NOT NULL,
  `new_type_id` bigint(20) unsigned NOT NULL,
  `previous_type_name` varchar(255) NOT NULL,
  `new_type_name` varchar(255) NOT NULL,
  `reason` text NOT NULL,
  `effective_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lifecycle_employment_type_changes_employee_id_foreign` (`employee_id`),
  KEY `lifecycle_employment_type_changes_employment_id_foreign` (`employment_id`),
  KEY `lifecycle_employment_type_changes_changed_by_foreign` (`changed_by`),
  KEY `lifecycle_employment_type_changes_previous_type_id_foreign` (`previous_type_id`),
  KEY `lifecycle_employment_type_changes_new_type_id_foreign` (`new_type_id`),
  CONSTRAINT `lifecycle_employment_type_changes_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`),
  CONSTRAINT `lifecycle_employment_type_changes_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),
  CONSTRAINT `lifecycle_employment_type_changes_employment_id_foreign` FOREIGN KEY (`employment_id`) REFERENCES `employments` (`id`),
  CONSTRAINT `lifecycle_employment_type_changes_new_type_id_foreign` FOREIGN KEY (`new_type_id`) REFERENCES `employment_types` (`id`),
  CONSTRAINT `lifecycle_employment_type_changes_previous_type_id_foreign` FOREIGN KEY (`previous_type_id`) REFERENCES `employment_types` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `lifecycle_evaluation_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lifecycle_evaluation_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `uploaded_by` bigint(20) unsigned NOT NULL,
  `path` varchar(255) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `mime_type` varchar(255) NOT NULL,
  `size` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lifecycle_evaluation_documents_employee_id_foreign` (`employee_id`),
  KEY `lifecycle_evaluation_documents_uploaded_by_foreign` (`uploaded_by`),
  CONSTRAINT `lifecycle_evaluation_documents_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),
  CONSTRAINT `lifecycle_evaluation_documents_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `loan_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `loan_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `loan_code` varchar(255) NOT NULL,
  `loan_name` varchar(255) NOT NULL,
  `provider` varchar(255) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `loan_types_loan_code_unique` (`loan_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `locations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `locations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `location_name` varchar(255) NOT NULL,
  `city` varchar(255) NOT NULL,
  `province` varchar(255) DEFAULT NULL,
  `region_code` varchar(12) DEFAULT NULL,
  `wage_classification` varchar(50) NOT NULL DEFAULT 'non_agriculture',
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `locations_location_name_city_unique` (`location_name`,`city`),
  KEY `locations_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` char(36) NOT NULL,
  `type` varchar(255) NOT NULL,
  `notifiable_type` varchar(255) NOT NULL,
  `notifiable_id` bigint(20) unsigned NOT NULL,
  `data` text NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`),
  KEY `perf_notifications_notifiable_id_read_at` (`notifiable_id`,`read_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `oba_employees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `oba_employees` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `oba_request_id` bigint(20) unsigned NOT NULL,
  `employee_id` bigint(20) unsigned NOT NULL,
  `employee_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `oba_employees_oba_request_id_employee_id_unique` (`oba_request_id`,`employee_id`),
  KEY `oba_employees_employee_id_foreign` (`employee_id`),
  CONSTRAINT `oba_employees_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `oba_employees_oba_request_id_foreign` FOREIGN KEY (`oba_request_id`) REFERENCES `oba_requests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `oba_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `oba_images` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `oba_request_id` bigint(20) unsigned NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `oba_images_oba_request_id_foreign` (`oba_request_id`),
  CONSTRAINT `oba_images_oba_request_id_foreign` FOREIGN KEY (`oba_request_id`) REFERENCES `oba_requests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `oba_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `oba_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `dept_head_id` bigint(20) unsigned DEFAULT NULL,
  `dept_head_acted_at` timestamp NULL DEFAULT NULL,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `reason` text NOT NULL,
  `destination` varchar(255) NOT NULL,
  `time_from` datetime NOT NULL,
  `time_to` datetime NOT NULL,
  `date_request` datetime NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `rejection_reason` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `oba_requests_approved_by_foreign` (`approved_by`),
  KEY `oba_requests_employee_id_time_from_time_to_index` (`employee_id`,`time_from`,`time_to`),
  KEY `oba_requests_dept_head_id_index` (`dept_head_id`),
  KEY `oba_requests_status_index` (`status`),
  KEY `perf_oba_requests_employee_id_status` (`employee_id`,`status`),
  CONSTRAINT `oba_requests_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `oba_requests_dept_head_id_foreign` FOREIGN KEY (`dept_head_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `oba_requests_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `overtime_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `overtime_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `dept_head_id` bigint(20) unsigned DEFAULT NULL,
  `dept_head_status` varchar(20) NOT NULL DEFAULT 'skipped',
  `dept_head_acted_at` timestamp NULL DEFAULT NULL,
  `dept_head_remarks` text DEFAULT NULL,
  `work_schedule_id` bigint(20) unsigned NOT NULL,
  `time_log_id` bigint(20) unsigned DEFAULT NULL,
  `request_no` varchar(255) NOT NULL,
  `ot_date` date NOT NULL,
  `start_at` datetime NOT NULL,
  `end_at` datetime NOT NULL,
  `reason` text DEFAULT NULL,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `overtime_requests_request_no_unique` (`request_no`),
  KEY `overtime_requests_dept_head_id_dept_head_status_index` (`dept_head_id`,`dept_head_status`),
  KEY `overtime_requests_work_schedule_id_foreign` (`work_schedule_id`),
  KEY `overtime_requests_time_log_id_foreign` (`time_log_id`),
  KEY `overtime_requests_approved_by_foreign` (`approved_by`),
  KEY `perf_overtime_requests_employee_id_status` (`employee_id`,`status`),
  KEY `perf_overtime_requests_status_dept_head_status` (`status`,`dept_head_status`),
  KEY `perf_overtime_requests_ot_date` (`ot_date`),
  CONSTRAINT `overtime_requests_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `overtime_requests_dept_head_id_foreign` FOREIGN KEY (`dept_head_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `overtime_requests_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),
  CONSTRAINT `overtime_requests_time_log_id_foreign` FOREIGN KEY (`time_log_id`) REFERENCES `time_logs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `overtime_requests_work_schedule_id_foreign` FOREIGN KEY (`work_schedule_id`) REFERENCES `work_schedules` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `payroll_contributions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payroll_contributions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `payroll_id` bigint(20) unsigned NOT NULL,
  `employee_id` bigint(20) unsigned NOT NULL,
  `contribution_type_id` bigint(20) unsigned NOT NULL,
  `contribution_rate_schedule_id` bigint(20) unsigned NOT NULL,
  `contribution_month` date NOT NULL,
  `salary_basis_amount` decimal(12,2) NOT NULL,
  `employee_share` decimal(12,2) NOT NULL,
  `employer_share` decimal(12,2) NOT NULL,
  `employer_ec_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `reference_key` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payroll_contribution_unique` (`payroll_id`,`contribution_type_id`,`contribution_month`),
  UNIQUE KEY `payroll_contributions_reference_key_unique` (`reference_key`),
  KEY `payroll_contributions_contribution_type_id_foreign` (`contribution_type_id`),
  KEY `payroll_contributions_contribution_rate_schedule_id_foreign` (`contribution_rate_schedule_id`),
  KEY `payroll_contribution_employee_month_idx` (`employee_id`,`contribution_month`),
  CONSTRAINT `payroll_contributions_contribution_rate_schedule_id_foreign` FOREIGN KEY (`contribution_rate_schedule_id`) REFERENCES `contribution_rate_schedules` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payroll_contributions_contribution_type_id_foreign` FOREIGN KEY (`contribution_type_id`) REFERENCES `contribution_types` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payroll_contributions_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),
  CONSTRAINT `payroll_contributions_payroll_id_foreign` FOREIGN KEY (`payroll_id`) REFERENCES `payrolls` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `payroll_groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payroll_groups` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `group_name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `frequency` varchar(30) NOT NULL DEFAULT 'semi_monthly',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payroll_groups_group_name_unique` (`group_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `payroll_holiday_pays`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payroll_holiday_pays` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `payroll_id` bigint(20) unsigned NOT NULL,
  `employee_id` bigint(20) unsigned NOT NULL,
  `holiday_id` bigint(20) unsigned NOT NULL,
  `holiday_pay_rule_id` bigint(20) unsigned DEFAULT NULL,
  `time_log_id` bigint(20) unsigned DEFAULT NULL,
  `holiday_date` date NOT NULL,
  `scenario` enum('unworked','worked','worked_overtime','rest_day_worked','rest_day_overtime') NOT NULL,
  `worked_minutes` int(10) unsigned NOT NULL DEFAULT 0,
  `overtime_minutes` int(10) unsigned NOT NULL DEFAULT 0,
  `daily_rate` decimal(12,2) NOT NULL,
  `rate_percent` decimal(6,2) NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payroll_holiday_pays_unique` (`payroll_id`,`holiday_id`,`holiday_date`),
  KEY `payroll_holiday_pays_holiday_id_foreign` (`holiday_id`),
  KEY `payroll_holiday_pays_holiday_pay_rule_id_foreign` (`holiday_pay_rule_id`),
  KEY `payroll_holiday_pays_time_log_id_foreign` (`time_log_id`),
  KEY `payroll_holiday_pays_employee_id_holiday_date_index` (`employee_id`,`holiday_date`),
  CONSTRAINT `payroll_holiday_pays_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),
  CONSTRAINT `payroll_holiday_pays_holiday_id_foreign` FOREIGN KEY (`holiday_id`) REFERENCES `holidays` (`id`),
  CONSTRAINT `payroll_holiday_pays_holiday_pay_rule_id_foreign` FOREIGN KEY (`holiday_pay_rule_id`) REFERENCES `holiday_pay_rules` (`id`) ON DELETE SET NULL,
  CONSTRAINT `payroll_holiday_pays_payroll_id_foreign` FOREIGN KEY (`payroll_id`) REFERENCES `payrolls` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payroll_holiday_pays_time_log_id_foreign` FOREIGN KEY (`time_log_id`) REFERENCES `time_logs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `payroll_period_activities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payroll_period_activities` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `payroll_period_id` bigint(20) unsigned NOT NULL,
  `action` varchar(40) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `user_name` varchar(255) DEFAULT NULL,
  `details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`details`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `payroll_period_activities_user_id_foreign` (`user_id`),
  KEY `payroll_period_activities_payroll_period_id_created_at_index` (`payroll_period_id`,`created_at`),
  CONSTRAINT `payroll_period_activities_payroll_period_id_foreign` FOREIGN KEY (`payroll_period_id`) REFERENCES `payroll_periods` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payroll_period_activities_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `payroll_periods`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payroll_periods` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `company_id` bigint(20) unsigned NOT NULL,
  `cutoff_number` tinyint(3) unsigned NOT NULL,
  `period_name` varchar(255) NOT NULL,
  `pay_period_start` date NOT NULL,
  `pay_period_end` date NOT NULL,
  `cutoff_start` date NOT NULL,
  `cutoff_end` date NOT NULL,
  `payment_date` date NOT NULL,
  `status` enum('draft','open','processing','closed','cancelled') NOT NULL DEFAULT 'draft',
  `opened_by` bigint(20) unsigned DEFAULT NULL,
  `opened_at` timestamp NULL DEFAULT NULL,
  `generated_by` bigint(20) unsigned DEFAULT NULL,
  `generated_at` timestamp NULL DEFAULT NULL,
  `finalized_by` bigint(20) unsigned DEFAULT NULL,
  `finalized_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payroll_periods_user_id_foreign` (`user_id`),
  KEY `payroll_periods_opened_by_foreign` (`opened_by`),
  KEY `payroll_periods_generated_by_foreign` (`generated_by`),
  KEY `payroll_periods_finalized_by_foreign` (`finalized_by`),
  KEY `payroll_period_company_cutoff_idx` (`company_id`,`cutoff_number`),
  KEY `payroll_period_company_pay_start_idx` (`company_id`,`pay_period_start`),
  CONSTRAINT `payroll_periods_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  CONSTRAINT `payroll_periods_finalized_by_foreign` FOREIGN KEY (`finalized_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `payroll_periods_generated_by_foreign` FOREIGN KEY (`generated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `payroll_periods_opened_by_foreign` FOREIGN KEY (`opened_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `payroll_periods_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `payroll_tax_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payroll_tax_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `apply_mwe_exemption` tinyint(1) NOT NULL DEFAULT 1,
  `main_allowance_taxable` tinyint(1) NOT NULL DEFAULT 1,
  `non_taxable_allowances` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`non_taxable_allowances`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `payrolls`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payrolls` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `payroll_group_id` bigint(20) unsigned NOT NULL,
  `payroll_period_id` bigint(20) unsigned NOT NULL,
  `salary_type_id` bigint(20) unsigned DEFAULT NULL,
  `basic_salary` decimal(12,2) NOT NULL,
  `allowance` decimal(12,2) DEFAULT NULL,
  `bank_name` varchar(255) NOT NULL,
  `account_name` varchar(255) NOT NULL,
  `account_number` varchar(255) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `daily_rate` decimal(12,2) NOT NULL DEFAULT 0.00,
  `days_worked` int(10) unsigned NOT NULL DEFAULT 0,
  `worked_minutes` int(10) unsigned NOT NULL DEFAULT 0,
  `basic_pay` decimal(12,2) NOT NULL DEFAULT 0.00,
  `allowance_pay` decimal(12,2) NOT NULL DEFAULT 0.00,
  `overtime_minutes` int(10) unsigned NOT NULL DEFAULT 0,
  `overtime_pay` decimal(12,2) NOT NULL DEFAULT 0.00,
  `late_minutes` int(10) unsigned NOT NULL DEFAULT 0,
  `late_deduction` decimal(12,2) NOT NULL DEFAULT 0.00,
  `undertime_minutes` int(10) unsigned NOT NULL DEFAULT 0,
  `undertime_deduction` decimal(12,2) NOT NULL DEFAULT 0.00,
  `unpaid_leave_days` decimal(6,2) NOT NULL DEFAULT 0.00,
  `unpaid_leave_deduction` decimal(12,2) NOT NULL DEFAULT 0.00,
  `holiday_pay` decimal(12,2) NOT NULL DEFAULT 0.00,
  `unpaid_holiday_days` decimal(5,2) NOT NULL DEFAULT 0.00,
  `unpaid_holiday_deduction` decimal(12,2) NOT NULL DEFAULT 0.00,
  `gross_pay` decimal(12,2) NOT NULL DEFAULT 0.00,
  `contributions_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `loan_deductions_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `withholding_tax` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_deductions` decimal(12,2) NOT NULL DEFAULT 0.00,
  `net_pay` decimal(12,2) NOT NULL DEFAULT 0.00,
  `breakdown` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`breakdown`)),
  `generated_by` bigint(20) unsigned DEFAULT NULL,
  `generated_at` timestamp NULL DEFAULT NULL,
  `finalized_by` bigint(20) unsigned DEFAULT NULL,
  `finalized_at` timestamp NULL DEFAULT NULL,
  `payslip_sent_at` timestamp NULL DEFAULT NULL,
  `payslip_sent_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payrolls_employee_id_payroll_period_id_unique` (`employee_id`,`payroll_period_id`),
  KEY `payrolls_payroll_group_id_foreign` (`payroll_group_id`),
  KEY `payrolls_salary_type_id_foreign` (`salary_type_id`),
  KEY `payrolls_generated_by_foreign` (`generated_by`),
  KEY `payrolls_finalized_by_foreign` (`finalized_by`),
  KEY `payrolls_payslip_sent_by_foreign` (`payslip_sent_by`),
  KEY `payrolls_employee_id_payslip_sent_at_index` (`employee_id`,`payslip_sent_at`),
  KEY `payrolls_payroll_period_id_status_index` (`payroll_period_id`,`status`),
  KEY `perf_payrolls_payroll_period_id_employee_id` (`payroll_period_id`,`employee_id`),
  CONSTRAINT `payrolls_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),
  CONSTRAINT `payrolls_finalized_by_foreign` FOREIGN KEY (`finalized_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `payrolls_generated_by_foreign` FOREIGN KEY (`generated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `payrolls_payroll_group_id_foreign` FOREIGN KEY (`payroll_group_id`) REFERENCES `payroll_groups` (`id`),
  CONSTRAINT `payrolls_payroll_period_id_foreign` FOREIGN KEY (`payroll_period_id`) REFERENCES `payroll_periods` (`id`),
  CONSTRAINT `payrolls_payslip_sent_by_foreign` FOREIGN KEY (`payslip_sent_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `payrolls_salary_type_id_foreign` FOREIGN KEY (`salary_type_id`) REFERENCES `salary_types` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `personal_access_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) unsigned NOT NULL,
  `name` text NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `plans` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(120) NOT NULL,
  `name` varchar(100) NOT NULL,
  `tagline` varchar(255) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `max_employees` int(10) unsigned NOT NULL DEFAULT 0,
  `highlights` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`highlights`)),
  `modules` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`modules`)),
  `is_popular` tinyint(1) NOT NULL DEFAULT 0,
  `badge` varchar(30) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `discount_percent` tinyint(3) unsigned DEFAULT NULL,
  `discount_label` varchar(100) DEFAULT NULL,
  `discount_ends_at` date DEFAULT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `plans_slug_unique` (`slug`),
  KEY `plans_is_active_sort_order_index` (`is_active`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `positions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `positions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `department_id` bigint(20) unsigned NOT NULL,
  `position` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `positions_department_id_foreign` (`department_id`),
  CONSTRAINT `positions_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `privileges`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `privileges` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `module` varchar(100) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `privileges_module_name_unique` (`module`,`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `request_demo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `request_demo` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `company_email` varchar(255) NOT NULL,
  `company_phone` varchar(255) NOT NULL,
  `company_name` varchar(255) NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `preferred_date` date NOT NULL,
  `preferred_time` datetime NOT NULL,
  `current_system` varchar(255) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `method` varchar(20) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `request_demo_company_email_unique` (`company_email`),
  KEY `request_demo_status_created_at_index` (`status`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `rest_day_switch_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `rest_day_switch_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `request_number` varchar(30) NOT NULL,
  `employee_id` bigint(20) unsigned NOT NULL,
  `employment_id` bigint(20) unsigned DEFAULT NULL,
  `work_schedule_id` bigint(20) unsigned DEFAULT NULL,
  `current_schedule` varchar(255) DEFAULT NULL,
  `current_rest_day` varchar(20) NOT NULL,
  `requested_rest_day` varchar(20) NOT NULL,
  `original_rest_date` date NOT NULL,
  `effective_date` date NOT NULL,
  `week_start` date NOT NULL,
  `week_end` date NOT NULL,
  `reason` text NOT NULL,
  `status` enum('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `requested_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `review_remarks` text DEFAULT NULL,
  `cancelled_by` bigint(20) unsigned DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `cancellation_reason` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `rest_day_switch_requests_request_number_unique` (`request_number`),
  KEY `rest_day_switch_requests_employment_id_foreign` (`employment_id`),
  KEY `rest_day_switch_requests_work_schedule_id_foreign` (`work_schedule_id`),
  KEY `rest_day_switch_requests_requested_by_foreign` (`requested_by`),
  KEY `rest_day_switch_requests_reviewed_by_foreign` (`reviewed_by`),
  KEY `rest_day_switch_requests_cancelled_by_foreign` (`cancelled_by`),
  KEY `rest_day_switch_requests_employee_id_week_start_status_index` (`employee_id`,`week_start`,`status`),
  KEY `rest_day_switch_requests_status_effective_date_index` (`status`,`effective_date`),
  KEY `perf_rest_day_switch_requests_employee_id_status` (`employee_id`,`status`),
  CONSTRAINT `rest_day_switch_requests_cancelled_by_foreign` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `rest_day_switch_requests_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),
  CONSTRAINT `rest_day_switch_requests_employment_id_foreign` FOREIGN KEY (`employment_id`) REFERENCES `employments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `rest_day_switch_requests_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `rest_day_switch_requests_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `rest_day_switch_requests_work_schedule_id_foreign` FOREIGN KEY (`work_schedule_id`) REFERENCES `work_schedules` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `role_privileges`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `role_privileges` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `role_id` bigint(20) unsigned NOT NULL,
  `privilege_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `role_privileges_unique` (`role_id`,`privilege_id`),
  KEY `role_privileges_privilege_id_foreign` (`privilege_id`),
  CONSTRAINT `role_privileges_privilege_id_foreign` FOREIGN KEY (`privilege_id`) REFERENCES `privileges` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_privileges_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `salary_adjustment_allowances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `salary_adjustment_allowances` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `salary_adjustment_id` bigint(20) unsigned NOT NULL,
  `allowance_name` varchar(100) NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sal_adj_allowance_unique` (`salary_adjustment_id`,`allowance_name`),
  CONSTRAINT `salary_adjustment_allowances_salary_adjustment_id_foreign` FOREIGN KEY (`salary_adjustment_id`) REFERENCES `salary_adjustments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `salary_adjustments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `salary_adjustments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `salary_setup_id` bigint(20) unsigned NOT NULL,
  `wage_order_id` bigint(20) unsigned DEFAULT NULL,
  `adjustment_type` varchar(255) NOT NULL,
  `previous_basic_salary` decimal(12,2) NOT NULL,
  `new_basic_salary` decimal(12,2) NOT NULL,
  `previous_allowance` decimal(12,2) DEFAULT NULL,
  `new_allowance` decimal(12,2) DEFAULT NULL,
  `effective_date` date NOT NULL,
  `reason` text DEFAULT NULL,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` date DEFAULT NULL,
  `applied_by` bigint(20) unsigned DEFAULT NULL,
  `applied_at` timestamp NULL DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `salary_adjustments_salary_setup_id_foreign` (`salary_setup_id`),
  KEY `salary_adjustments_approved_by_foreign` (`approved_by`),
  KEY `salary_adjustments_applied_by_foreign` (`applied_by`),
  KEY `salary_adjustments_employee_id_status_index` (`employee_id`,`status`),
  KEY `salary_adjustments_effective_date_index` (`effective_date`),
  KEY `salary_adjustments_wage_order_id_foreign` (`wage_order_id`),
  CONSTRAINT `salary_adjustments_applied_by_foreign` FOREIGN KEY (`applied_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `salary_adjustments_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `salary_adjustments_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),
  CONSTRAINT `salary_adjustments_salary_setup_id_foreign` FOREIGN KEY (`salary_setup_id`) REFERENCES `salary_setups` (`id`),
  CONSTRAINT `salary_adjustments_wage_order_id_foreign` FOREIGN KEY (`wage_order_id`) REFERENCES `wage_orders` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `salary_setups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `salary_setups` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `salary_type_id` bigint(20) unsigned DEFAULT NULL,
  `basic_salary` decimal(12,2) DEFAULT NULL,
  `allowance` decimal(12,2) DEFAULT NULL,
  `bank_name` varchar(255) DEFAULT NULL,
  `account_name` varchar(255) DEFAULT NULL,
  `account_number` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `salary_setups_employee_id_unique` (`employee_id`),
  KEY `salary_setups_salary_type_id_foreign` (`salary_type_id`),
  CONSTRAINT `salary_setups_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),
  CONSTRAINT `salary_setups_salary_type_id_foreign` FOREIGN KEY (`salary_type_id`) REFERENCES `salary_types` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `salary_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `salary_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `type_name` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `salary_types_type_name_unique` (`type_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `schedule_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `schedule_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `type_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `schedule_types_type_name_unique` (`type_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `super_admins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `super_admins` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login_at` timestamp NULL DEFAULT NULL,
  `last_login_ip` varchar(45) DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `super_admins_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `system_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `system_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `group` varchar(50) NOT NULL,
  `value` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`value`)),
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `system_settings_group_unique` (`group`),
  KEY `system_settings_updated_by_foreign` (`updated_by`),
  CONSTRAINT `system_settings_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `thirteenth_month_calculation_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `thirteenth_month_calculation_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `thirteenth_month_calculation_id` bigint(20) unsigned NOT NULL,
  `employee_id` bigint(20) unsigned DEFAULT NULL,
  `emp_id` varchar(255) DEFAULT NULL,
  `employee` varchar(255) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `department_id` bigint(20) unsigned DEFAULT NULL,
  `department` varchar(255) DEFAULT NULL,
  `position` varchar(255) DEFAULT NULL,
  `payrolls` int(10) unsigned NOT NULL DEFAULT 0,
  `months` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `last_cutoff` date DEFAULT NULL,
  `basic_pay` decimal(12,2) NOT NULL DEFAULT 0.00,
  `deductions` decimal(12,2) NOT NULL DEFAULT 0.00,
  `earned_basic` decimal(12,2) NOT NULL DEFAULT 0.00,
  `thirteenth_month` decimal(12,2) NOT NULL DEFAULT 0.00,
  `taxable_excess` decimal(12,2) NOT NULL DEFAULT 0.00,
  `breakdown` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`breakdown`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tm_items_calculation_fk` (`thirteenth_month_calculation_id`),
  KEY `thirteenth_month_calculation_items_employee_id_foreign` (`employee_id`),
  CONSTRAINT `thirteenth_month_calculation_items_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tm_items_calculation_fk` FOREIGN KEY (`thirteenth_month_calculation_id`) REFERENCES `thirteenth_month_calculations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `thirteenth_month_calculations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `thirteenth_month_calculations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint(20) unsigned NOT NULL,
  `payroll_group_id` bigint(20) unsigned DEFAULT NULL,
  `year` smallint(5) unsigned NOT NULL,
  `employees` int(10) unsigned NOT NULL DEFAULT 0,
  `basic_pay` decimal(14,2) NOT NULL DEFAULT 0.00,
  `deductions` decimal(14,2) NOT NULL DEFAULT 0.00,
  `earned_basic` decimal(14,2) NOT NULL DEFAULT 0.00,
  `thirteenth_month` decimal(14,2) NOT NULL DEFAULT 0.00,
  `taxable_excess` decimal(14,2) NOT NULL DEFAULT 0.00,
  `covered_until` date DEFAULT NULL,
  `year_complete` tinyint(1) NOT NULL DEFAULT 0,
  `coverage` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`coverage`)),
  `saved_by` bigint(20) unsigned DEFAULT NULL,
  `saved_by_name` varchar(255) DEFAULT NULL,
  `saved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `thirteenth_month_calculations_company_id_foreign` (`company_id`),
  KEY `thirteenth_month_calculations_payroll_group_id_foreign` (`payroll_group_id`),
  KEY `thirteenth_month_calculations_saved_by_foreign` (`saved_by`),
  KEY `thirteenth_month_calculations_year_company_id_index` (`year`,`company_id`),
  CONSTRAINT `thirteenth_month_calculations_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `thirteenth_month_calculations_payroll_group_id_foreign` FOREIGN KEY (`payroll_group_id`) REFERENCES `payroll_groups` (`id`) ON DELETE SET NULL,
  CONSTRAINT `thirteenth_month_calculations_saved_by_foreign` FOREIGN KEY (`saved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `time_log_correction_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `time_log_correction_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `time_log_id` bigint(20) unsigned NOT NULL,
  `employee_id` bigint(20) unsigned NOT NULL,
  `requested_by` bigint(20) unsigned NOT NULL,
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `correction_type` enum('time_in','time_out') NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `original_time_in` datetime DEFAULT NULL,
  `original_time_out` datetime DEFAULT NULL,
  `requested_time` time NOT NULL,
  `reason` text NOT NULL,
  `attachment_path` varchar(255) DEFAULT NULL,
  `review_remarks` text DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `applied_by` bigint(20) unsigned DEFAULT NULL,
  `applied_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `time_log_correction_requests_requested_by_foreign` (`requested_by`),
  KEY `time_log_correction_requests_reviewed_by_foreign` (`reviewed_by`),
  KEY `time_log_correction_requests_applied_by_foreign` (`applied_by`),
  KEY `time_log_correction_requests_time_log_id_status_index` (`time_log_id`,`status`),
  KEY `time_log_correction_requests_employee_id_created_at_index` (`employee_id`,`created_at`),
  KEY `perf_time_log_correction_requests_employee_id_status` (`employee_id`,`status`),
  CONSTRAINT `time_log_correction_requests_applied_by_foreign` FOREIGN KEY (`applied_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `time_log_correction_requests_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),
  CONSTRAINT `time_log_correction_requests_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`),
  CONSTRAINT `time_log_correction_requests_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `time_log_correction_requests_time_log_id_foreign` FOREIGN KEY (`time_log_id`) REFERENCES `time_logs` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `time_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `time_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `work_date` date NOT NULL,
  `time_in` datetime DEFAULT NULL,
  `time_out` datetime DEFAULT NULL,
  `break_out` datetime DEFAULT NULL,
  `break_in` datetime DEFAULT NULL,
  `late_minutes` int(10) unsigned NOT NULL DEFAULT 0,
  `undertime_minutes` int(10) unsigned NOT NULL DEFAULT 0,
  `worked_minutes` int(10) unsigned NOT NULL DEFAULT 0,
  `overtime_minutes` int(10) unsigned NOT NULL DEFAULT 0,
  `source` varchar(255) NOT NULL DEFAULT 'biometric_import',
  `remarks` text DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'incomplete',
  `work_schedule_id` bigint(20) unsigned DEFAULT NULL,
  `scheduled_time_in` datetime DEFAULT NULL,
  `scheduled_time_out` datetime DEFAULT NULL,
  `raw_late_minutes` int(10) unsigned DEFAULT NULL,
  `grace_period_minutes` int(10) unsigned DEFAULT NULL,
  `chargeable_late_minutes` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `time_logs_employee_id_work_date_index` (`employee_id`,`work_date`),
  KEY `perf_time_logs_work_date` (`work_date`),
  CONSTRAINT `time_logs_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `trip_ticket_passengers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trip_ticket_passengers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `trip_ticket_id` bigint(20) unsigned NOT NULL,
  `employee_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `trip_ticket_passenger_unique` (`trip_ticket_id`,`employee_id`),
  KEY `trip_ticket_passengers_employee_id_foreign` (`employee_id`),
  CONSTRAINT `trip_ticket_passengers_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),
  CONSTRAINT `trip_ticket_passengers_trip_ticket_id_foreign` FOREIGN KEY (`trip_ticket_id`) REFERENCES `trip_tickets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `trip_tickets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trip_tickets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ticket_no` varchar(255) NOT NULL,
  `requesting_department_id` bigint(20) unsigned NOT NULL,
  `requested_by` bigint(20) unsigned NOT NULL,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `trip_date` date NOT NULL,
  `scheduled_departure` time NOT NULL,
  `expected_return` time NOT NULL,
  `vehicle_mode` varchar(20) NOT NULL DEFAULT 'company',
  `vehicle_other` varchar(100) DEFAULT NULL,
  `driver_id` bigint(20) unsigned DEFAULT NULL,
  `vehicle_id` bigint(20) unsigned DEFAULT NULL,
  `destination` varchar(255) NOT NULL,
  `purpose` varchar(255) NOT NULL,
  `departed_at` time DEFAULT NULL,
  `returned_at` time DEFAULT NULL,
  `odometer_out` int(10) unsigned DEFAULT NULL,
  `odometer_in` int(10) unsigned DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'scheduled',
  `remarks` text DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `trip_tickets_ticket_no_unique` (`ticket_no`),
  KEY `trip_tickets_requesting_department_id_foreign` (`requesting_department_id`),
  KEY `trip_tickets_requested_by_foreign` (`requested_by`),
  KEY `trip_tickets_approved_by_foreign` (`approved_by`),
  KEY `trip_tickets_created_by_foreign` (`created_by`),
  KEY `trip_tickets_trip_date_status_index` (`trip_date`,`status`),
  KEY `trip_tickets_driver_id_trip_date_index` (`driver_id`,`trip_date`),
  KEY `trip_tickets_vehicle_id_trip_date_index` (`vehicle_id`,`trip_date`),
  CONSTRAINT `trip_tickets_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `employees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `trip_tickets_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `trip_tickets_driver_id_foreign` FOREIGN KEY (`driver_id`) REFERENCES `drivers_info` (`id`),
  CONSTRAINT `trip_tickets_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `employees` (`id`),
  CONSTRAINT `trip_tickets_requesting_department_id_foreign` FOREIGN KEY (`requesting_department_id`) REFERENCES `departments` (`id`),
  CONSTRAINT `trip_tickets_vehicle_id_foreign` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `undertime_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `undertime_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `dept_head_id` bigint(20) unsigned DEFAULT NULL,
  `dept_head_status` varchar(20) NOT NULL DEFAULT 'skipped',
  `dept_head_acted_at` timestamp NULL DEFAULT NULL,
  `dept_head_remarks` text DEFAULT NULL,
  `work_schedule_id` bigint(20) unsigned NOT NULL,
  `time_log_id` bigint(20) unsigned DEFAULT NULL,
  `request_no` varchar(255) NOT NULL,
  `undertime_date` date NOT NULL,
  `requested_time_out` datetime NOT NULL,
  `scheduled_time_out` datetime NOT NULL,
  `requested_minutes` int(10) unsigned NOT NULL,
  `reason` text NOT NULL,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `undertime_requests_request_no_unique` (`request_no`),
  KEY `undertime_requests_dept_head_id_dept_head_status_index` (`dept_head_id`,`dept_head_status`),
  KEY `undertime_requests_work_schedule_id_foreign` (`work_schedule_id`),
  KEY `undertime_requests_time_log_id_foreign` (`time_log_id`),
  KEY `undertime_requests_approved_by_foreign` (`approved_by`),
  KEY `perf_undertime_requests_employee_id_status` (`employee_id`,`status`),
  KEY `perf_undertime_requests_status_dept_head_status` (`status`,`dept_head_status`),
  KEY `perf_undertime_requests_undertime_date` (`undertime_date`),
  CONSTRAINT `undertime_requests_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `undertime_requests_dept_head_id_foreign` FOREIGN KEY (`dept_head_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `undertime_requests_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),
  CONSTRAINT `undertime_requests_time_log_id_foreign` FOREIGN KEY (`time_log_id`) REFERENCES `time_logs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `undertime_requests_work_schedule_id_foreign` FOREIGN KEY (`work_schedule_id`) REFERENCES `work_schedules` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `role_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `failed_login_attempts` smallint(5) unsigned NOT NULL DEFAULT 0,
  `locked_until` timestamp NULL DEFAULT NULL,
  `password_changed_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_role_id_foreign` (`role_id`),
  CONSTRAINT `users_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `vehicles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vehicles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `plate_no` varchar(255) NOT NULL,
  `description` varchar(255) NOT NULL,
  `vehicle_type` varchar(255) DEFAULT NULL,
  `capacity` smallint(5) unsigned NOT NULL DEFAULT 1,
  `status` varchar(255) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `vehicles_plate_no_unique` (`plate_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `wage_order_rates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `wage_order_rates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `wage_order_id` bigint(20) unsigned NOT NULL,
  `classification` varchar(50) NOT NULL,
  `daily_rate` decimal(10,2) NOT NULL,
  `cola` decimal(10,2) NOT NULL DEFAULT 0.00,
  `previous_rate` decimal(10,2) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `wage_order_rate_unique` (`wage_order_id`,`classification`),
  CONSTRAINT `wage_order_rates_wage_order_id_foreign` FOREIGN KEY (`wage_order_id`) REFERENCES `wage_orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `wage_orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `wage_orders` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `region_code` varchar(12) NOT NULL,
  `order_no` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `effective_date` date DEFAULT NULL,
  `issued_date` date DEFAULT NULL,
  `published_date` date DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `source` varchar(255) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `document_path` varchar(255) DEFAULT NULL,
  `document_name` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `wage_orders_order_no_unique` (`order_no`),
  KEY `wage_orders_created_by_foreign` (`created_by`),
  KEY `wage_orders_region_code_status_index` (`region_code`,`status`),
  CONSTRAINT `wage_orders_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `wfh_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `wfh_images` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `wfh_tracker_id` bigint(20) unsigned NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `original_name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `wfh_images_wfh_tracker_id_foreign` (`wfh_tracker_id`),
  CONSTRAINT `wfh_images_wfh_tracker_id_foreign` FOREIGN KEY (`wfh_tracker_id`) REFERENCES `wfh_tracker` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `wfh_tracker`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `wfh_tracker` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `work_from_home_id` bigint(20) unsigned NOT NULL,
  `date_attendance` date NOT NULL,
  `doc_path` varchar(255) DEFAULT NULL,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `remarks` text DEFAULT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `wfh_tracker_work_from_home_id_foreign` (`work_from_home_id`),
  KEY `wfh_tracker_approved_by_foreign` (`approved_by`),
  KEY `wfh_tracker_employee_id_date_attendance_index` (`employee_id`,`date_attendance`),
  CONSTRAINT `wfh_tracker_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `wfh_tracker_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `wfh_tracker_work_from_home_id_foreign` FOREIGN KEY (`work_from_home_id`) REFERENCES `work_from_home` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `withholding_tax_brackets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `withholding_tax_brackets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `withholding_tax_table_id` bigint(20) unsigned NOT NULL,
  `sort` smallint(5) unsigned NOT NULL DEFAULT 1,
  `over` decimal(14,2) NOT NULL,
  `up_to` decimal(14,2) DEFAULT NULL,
  `base_tax` decimal(14,2) NOT NULL DEFAULT 0.00,
  `rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `withholding_tax_brackets_withholding_tax_table_id_foreign` (`withholding_tax_table_id`),
  CONSTRAINT `withholding_tax_brackets_withholding_tax_table_id_foreign` FOREIGN KEY (`withholding_tax_table_id`) REFERENCES `withholding_tax_tables` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `withholding_tax_tables`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `withholding_tax_tables` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `frequency` varchar(20) NOT NULL,
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `reference` varchar(150) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `withholding_tax_tables_frequency_effective_from_index` (`frequency`,`effective_from`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `work_from_home`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `work_from_home` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `dept_head_id` bigint(20) unsigned DEFAULT NULL,
  `dept_head_status` varchar(20) NOT NULL DEFAULT 'skipped',
  `dept_head_acted_at` timestamp NULL DEFAULT NULL,
  `dept_head_remarks` text DEFAULT NULL,
  `request_no` varchar(255) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `number_of_days` int(10) unsigned NOT NULL,
  `reason` text NOT NULL,
  `supervisor_name` varchar(255) NOT NULL,
  `request_date` date NOT NULL,
  `remarks` varchar(255) DEFAULT NULL,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` date DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `work_from_home_request_no_unique` (`request_no`),
  KEY `work_from_home_dept_head_id_dept_head_status_index` (`dept_head_id`,`dept_head_status`),
  KEY `work_from_home_approved_by_foreign` (`approved_by`),
  KEY `work_from_home_employee_id_status_index` (`employee_id`,`status`),
  KEY `work_from_home_start_date_end_date_index` (`start_date`,`end_date`),
  KEY `perf_work_from_home_status_dept_head_status` (`status`,`dept_head_status`),
  CONSTRAINT `work_from_home_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `work_from_home_dept_head_id_foreign` FOREIGN KEY (`dept_head_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `work_from_home_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `work_schedule_days`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `work_schedule_days` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `work_schedule_id` bigint(20) unsigned NOT NULL,
  `day_of_week` enum('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday','Sat','Sun') NOT NULL,
  `is_working_day` tinyint(1) NOT NULL DEFAULT 1,
  `time_in` time DEFAULT NULL,
  `time_out` time DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `work_schedule_day_unique` (`work_schedule_id`,`day_of_week`),
  CONSTRAINT `work_schedule_days_work_schedule_id_foreign` FOREIGN KEY (`work_schedule_id`) REFERENCES `work_schedules` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `work_schedule_revision_days`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `work_schedule_revision_days` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `work_schedule_revision_id` bigint(20) unsigned NOT NULL,
  `day_of_week` varchar(10) NOT NULL,
  `is_working_day` tinyint(1) NOT NULL DEFAULT 1,
  `time_in` time DEFAULT NULL,
  `time_out` time DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `wsrd_revision_day_unique` (`work_schedule_revision_id`,`day_of_week`),
  CONSTRAINT `work_schedule_revision_days_work_schedule_revision_id_foreign` FOREIGN KEY (`work_schedule_revision_id`) REFERENCES `work_schedule_revisions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `work_schedule_revisions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `work_schedule_revisions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `work_schedule_id` bigint(20) unsigned NOT NULL,
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `required_work_hours` decimal(4,2) NOT NULL,
  `grace_period` smallint(5) unsigned NOT NULL DEFAULT 0,
  `break_start` time DEFAULT NULL,
  `break_end` time DEFAULT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `applied_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `wsr_schedule_effective_unique` (`work_schedule_id`,`effective_from`),
  KEY `work_schedule_revisions_created_by_foreign` (`created_by`),
  CONSTRAINT `work_schedule_revisions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `work_schedule_revisions_work_schedule_id_foreign` FOREIGN KEY (`work_schedule_id`) REFERENCES `work_schedules` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `work_schedules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `work_schedules` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `schedule_type_id` bigint(20) unsigned NOT NULL,
  `schedule_code` varchar(50) NOT NULL,
  `schedule_name` varchar(255) NOT NULL,
  `required_work_hours` decimal(4,2) NOT NULL,
  `grace_period` smallint(5) unsigned NOT NULL DEFAULT 0,
  `break_start` time DEFAULT NULL,
  `break_end` time DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `work_schedules_schedule_code_unique` (`schedule_code`),
  KEY `work_schedules_schedule_type_id_foreign` (`schedule_type_id`),
  CONSTRAINT `work_schedules_schedule_type_id_foreign` FOREIGN KEY (`schedule_type_id`) REFERENCES `schedule_types` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (1,'0001_01_00_000000_create_roles_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (2,'0001_01_01_000000_create_users_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (3,'0001_01_01_000001_create_cache_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (4,'0001_01_01_000002_create_jobs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (5,'2026_10_21_024400_create_companies_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (6,'2026_10_21_024404_create_departments_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (7,'2026_10_21_024848_create_employees_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (8,'2026_10_21_024853_create_government_requirements_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (9,'2026_10_21_025112_create_schedule_types_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (10,'2026_10_21_025203_create_positions_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (11,'2026_10_21_025210_create_employment_types_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (12,'2026_10_21_025211_create_contact_information_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (13,'2026_10_21_025212_create_work_schedules_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (14,'2026_10_21_025213_create_locations_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (15,'2026_10_21_025214_create_employments_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (16,'2026_10_21_025731_create_contact_people_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (17,'2026_10_21_031042_create_leave_types_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (18,'2026_10_21_031043_create_leave_policies_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (19,'2026_10_21_031044_create_leave_requests_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (20,'2026_10_21_031411_create_employee_lifecycle_policies_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (21,'2026_10_21_031412_create_employee_lifecycle_stages_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (22,'2026_10_21_031413_create_employee_lifecycle_milestones_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (23,'2026_10_21_031413_create_leave_request_dates_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (24,'2026_10_21_031751_create_time_logs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (25,'2026_10_21_031752_create_overtime_requests_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (26,'2026_10_21_031752_create_undertime_requests_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (27,'2026_10_21_032127_create_employment_documents_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (28,'2026_10_21_032128_create_documents_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (29,'2026_10_21_032128_create_payroll_groups_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (30,'2026_10_21_032128_create_payroll_periods_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (31,'2026_10_21_032128_create_salary_types_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (32,'2026_10_21_032129_create_payrolls_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (33,'2026_10_21_033200_create_holiday_types_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (34,'2026_10_21_033200_create_holidays_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (35,'2026_10_21_033201_create_holiday_companies_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (36,'2026_10_21_064457_create_personal_access_tokens_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (37,'2026_10_22_091253_create_salary_setups_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (38,'2026_10_27_090622_create_leave_credit_transactions_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (39,'2026_10_28_065010_create_loan_types_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (40,'2026_10_28_065032_create_employee_loans_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (41,'2026_10_28_065040_create_employee_loan_transactions_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (42,'2026_10_28_070216_create_contribution_types_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (43,'2026_10_28_070223_create_contribution_rate_schedules_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (44,'2026_10_28_070229_create_contribution_rate_brackets_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (45,'2026_10_28_070235_create_contribution_deduction_settings_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (46,'2026_10_28_070241_create_payroll_contributions_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (47,'2026_10_28_070846_create_work_from_homes_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (48,'2026_10_28_070854_create_wfh_tracker_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (49,'2026_10_28_070855_create_wfh_images_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (50,'2026_10_29_014726_create_work_schedule_days_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (51,'2026_10_30_151602_create_time_log_correction_requests_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (52,'2026_11_03_092653_create_salary_adjustments_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (53,'2026_11_03_094020_create_late_adjustments_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (54,'2026_11_03_162122_create_privileges_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (55,'2026_11_03_162129_create_role_privileges_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (56,'2026_11_04_013150_create_holiday_locations_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (57,'2026_11_04_080000_create_company_calendar_events',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (58,'2026_11_05_053802_create_employee_departments_transfer_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (59,'2026_11_05_070517_create_employee_payroll_group_assignments_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (60,'2026_11_05_113338_create_rest_day_switch_requests_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (61,'2026_11_07_032240_create_attendance_qr_sessions_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (62,'2026_11_07_032241_create_attendance_qr_tokens_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (63,'2026_11_07_032241_create_attendance_scans_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (64,'2026_11_09_023059_create_work_schedule_revisions_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (65,'2026_11_09_114500_create_drivers_info_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (66,'2026_11_09_114525_create_trip_tickets_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (67,'2026_11_10_070833_create_holiday_dates_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (68,'2026_11_10_080000_create_contribution_change_logs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (69,'2026_11_12_120000_create_lifecycle_evaluation_documents_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (70,'2026_11_12_150000_create_lifecycle_employment_type_changes',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (71,'2026_11_13_053834_create_holiday_pay_rules_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (72,'2026_11_13_053857_create_payroll_holiday_pays_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (73,'2026_11_13_140000_create_evaluation_templates_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (74,'2026_11_13_141500_create_evaluation_template_categories_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (75,'2026_11_14_084706_create_salary_adjustment_allowances_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (76,'2026_11_14_092153_create_employee_allowance_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (77,'2026_11_16_155837_create_notifications_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (78,'2026_11_17_090000_create_wage_orders_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (79,'2026_11_19_021144_create_oba_requests_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (80,'2026_11_19_021208_create_oba_employees_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (81,'2026_11_19_021217_create_oba_images_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (82,'2026_11_26_000000_create_department_approvers_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (83,'2026_11_26_000001_create_department_request_approvals_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (84,'2026_11_26_090000_create_withholding_tax_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (85,'2026_12_03_090000_create_system_settings_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (86,'2026_12_03_090000_create_thirteenth_month_calculations_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (87,'2026_12_03_120000_create_approval_workflow_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (88,'2026_12_04_090000_add_performance_indexes',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (89,'2026_12_09_120000_create_evaluation_requests_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (90,'2026_12_18_000000_create_super_admins_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (91,'2026_12_18_000001_create_request_demo_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (92,'2026_12_18_000002_create_plans_table',1);
