-- SQL Schema for texasconnect_sales
-- Generated on 2026-02-10 11:06:09

SET FOREIGN_KEY_CHECKS=0;

--
-- Table structure for table `disputes`
--

CREATE TABLE `disputes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `disputable_id` bigint(20) unsigned NOT NULL,
  `disputable_type` varchar(255) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `status` enum('open','resolved','rejected') NOT NULL DEFAULT 'open',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `disputes_user_id_foreign` (`user_id`),
  CONSTRAINT `disputes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `failed_jobs`
--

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

--
-- Table structure for table `flight_bookings`
--

CREATE TABLE `flight_bookings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `client_type` varchar(255) DEFAULT NULL,
  `agent` varchar(255) DEFAULT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `care_of` varchar(255) DEFAULT NULL,
  `supplier` varchar(255) DEFAULT NULL,
  `from_location` varchar(255) NOT NULL,
  `to_location` varchar(255) NOT NULL,
  `payment_method` varchar(255) NOT NULL,
  `payment_status` varchar(255) DEFAULT 'pending',
  `processing_status` varchar(255) NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `flight_bookings_user_id_foreign` (`user_id`),
  CONSTRAINT `flight_bookings_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `flight_passengers`
--

CREATE TABLE `flight_passengers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `flight_booking_id` bigint(20) unsigned NOT NULL,
  `prefix` varchar(255) DEFAULT NULL,
  `passenger_name` varchar(255) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `supplier_cost` decimal(10,3) DEFAULT 0.000,
  `profit` decimal(10,3) DEFAULT 0.000,
  PRIMARY KEY (`id`),
  KEY `flight_passengers_flight_booking_id_foreign` (`flight_booking_id`),
  CONSTRAINT `flight_passengers_flight_booking_id_foreign` FOREIGN KEY (`flight_booking_id`) REFERENCES `flight_bookings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `heads`
--

CREATE TABLE `heads` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `user_id` varchar(255) DEFAULT NULL,
  `type` varchar(255) NOT NULL DEFAULT 'customer',
  `first_name` varchar(255) DEFAULT NULL,
  `last_name` varchar(255) DEFAULT NULL,
  `mobile_no` varchar(20) NOT NULL,
  `email` varchar(255) NOT NULL,
  `nationality` varchar(255) NOT NULL,
  `balance` decimal(10,3) NOT NULL DEFAULT 0.000,
  `address` text NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `heads_email_unique` (`email`),
  UNIQUE KEY `heads_user_id_unique` (`user_id`),
  KEY `heads_created_by_foreign` (`created_by`),
  CONSTRAINT `heads_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `holiday_packages`
--

CREATE TABLE `holiday_packages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `client_type` varchar(255) DEFAULT NULL,
  `agent` varchar(255) DEFAULT NULL,
  `booking_id` varchar(255) NOT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `head_id` bigint(20) unsigned DEFAULT NULL,
  `prefix` varchar(255) NOT NULL,
  `passenger_name` varchar(255) NOT NULL,
  `supplier` varchar(255) NOT NULL,
  `country` varchar(255) NOT NULL,
  `days` int(11) NOT NULL,
  `amount` decimal(10,3) NOT NULL,
  `payment_mode` varchar(255) NOT NULL,
  `payment_proof` varchar(255) DEFAULT NULL,
  `payment_status` varchar(255) DEFAULT 'pending',
  `processing_status` varchar(255) NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `supplier_cost` decimal(10,3) DEFAULT 0.000,
  `profit` decimal(10,3) DEFAULT 0.000,
  PRIMARY KEY (`id`),
  UNIQUE KEY `holiday_packages_booking_id_unique` (`booking_id`),
  KEY `holiday_packages_created_by_foreign` (`created_by`),
  KEY `holiday_packages_head_id_foreign` (`head_id`),
  CONSTRAINT `holiday_packages_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `holiday_packages_head_id_foreign` FOREIGN KEY (`head_id`) REFERENCES `heads` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `hotel_bookings`
--

CREATE TABLE `hotel_bookings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `client_type` varchar(255) DEFAULT NULL,
  `agent` varchar(255) DEFAULT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `prefix` varchar(255) DEFAULT NULL,
  `guest_name` varchar(255) NOT NULL,
  `care_of` varchar(255) DEFAULT NULL,
  `supplier` varchar(255) DEFAULT NULL,
  `supplier_cost` decimal(10,2) NOT NULL DEFAULT 0.00,
  `country` varchar(255) NOT NULL,
  `days` int(11) NOT NULL DEFAULT 1,
  `check_in_date` date NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(255) NOT NULL,
  `payment_status` varchar(255) DEFAULT 'pending',
  `processing_status` varchar(255) NOT NULL DEFAULT 'pending',
  `order_status` varchar(255) NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `profit` decimal(10,3) DEFAULT 0.000,
  PRIMARY KEY (`id`),
  KEY `hotel_bookings_user_id_foreign` (`user_id`),
  CONSTRAINT `hotel_bookings_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `other_services`
--

CREATE TABLE `other_services` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `client_type` varchar(255) DEFAULT NULL,
  `agent` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `prefix` varchar(255) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `care_of` varchar(255) DEFAULT NULL,
  `supplier` varchar(255) DEFAULT NULL,
  `service_name` varchar(255) DEFAULT NULL,
  `narration` text DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(255) NOT NULL,
  `payment_status` varchar(255) DEFAULT 'pending',
  `processing_status` varchar(255) NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `supplier_cost` decimal(10,3) DEFAULT 0.000,
  `profit` decimal(10,3) DEFAULT 0.000,
  PRIMARY KEY (`id`),
  KEY `other_services_created_by_foreign` (`created_by`),
  CONSTRAINT `other_services_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  KEY `password_resets_email_index` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `personal_access_tokens`
--

CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `receipts`
--

CREATE TABLE `receipts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `receipt_id` varchar(255) NOT NULL,
  `head_id` bigint(20) unsigned NOT NULL,
  `narration` varchar(255) NOT NULL,
  `service` varchar(255) NOT NULL,
  `amount` decimal(10,3) NOT NULL,
  `payment_mode` enum('cash','online') NOT NULL,
  `payment_proof` varchar(255) DEFAULT NULL,
  `status` enum('pending','collection','collected','success') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `receipts_receipt_id_unique` (`receipt_id`),
  KEY `receipts_head_id_foreign` (`head_id`),
  KEY `receipts_created_by_foreign` (`created_by`),
  CONSTRAINT `receipts_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `receipts_head_id_foreign` FOREIGN KEY (`head_id`) REFERENCES `heads` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `sales_visa_applicants`
--

CREATE TABLE `sales_visa_applicants` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sales_visa_application_id` bigint(20) unsigned NOT NULL,
  `visa_app_id` varchar(255) DEFAULT NULL,
  `prefix` varchar(255) DEFAULT NULL,
  `f_name` varchar(255) NOT NULL,
  `l_name` varchar(255) NOT NULL,
  `dob` date DEFAULT NULL,
  `nationality` varchar(255) NOT NULL,
  `care_of` varchar(255) DEFAULT NULL,
  `contact_no` varchar(255) NOT NULL,
  `email_id` varchar(255) NOT NULL,
  `passport_no` varchar(255) NOT NULL,
  `iqama_hotel_no` varchar(255) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `unpaid_amount` decimal(10,2) DEFAULT NULL,
  `bank_doc` varchar(255) DEFAULT NULL,
  `passport_front` varchar(255) DEFAULT NULL,
  `passport_back` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `payment_reference` varchar(255) DEFAULT NULL,
  `payment_method` varchar(255) DEFAULT NULL,
  `payment_status` varchar(255) DEFAULT 'pending',
  `payment_proof` varchar(255) DEFAULT NULL,
  `processed_by` bigint(20) unsigned DEFAULT NULL,
  `payment_confirmed_by` bigint(20) unsigned DEFAULT NULL,
  `supplier_cost` decimal(10,3) DEFAULT 0.000,
  `profit` decimal(10,3) DEFAULT 0.000,
  PRIMARY KEY (`id`),
  KEY `sales_visa_applicants_sales_visa_application_id_foreign` (`sales_visa_application_id`),
  CONSTRAINT `sales_visa_applicants_sales_visa_application_id_foreign` FOREIGN KEY (`sales_visa_application_id`) REFERENCES `sales_visa_applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `sales_visa_applications`
--

CREATE TABLE `sales_visa_applications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `country_id` int(11) NOT NULL,
  `visa_pack_id` int(11) NOT NULL,
  `client_type` varchar(255) NOT NULL DEFAULT 'customer',
  `agent` varchar(255) DEFAULT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `payment_status` varchar(255) DEFAULT 'pending',
  `processing_status` varchar(255) NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `visa_document` varchar(255) DEFAULT NULL,
  `approval_note` text DEFAULT NULL,
  `rejection_document` varchar(255) DEFAULT NULL,
  `rejection_note` text DEFAULT NULL,
  `refund_note` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sales_visa_applications_user_id_foreign` (`user_id`),
  CONSTRAINT `sales_visa_applications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `transportations`
--

CREATE TABLE `transportations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `client_type` varchar(255) DEFAULT NULL,
  `agent` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `prefix` varchar(255) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `care_of` varchar(255) DEFAULT NULL,
  `supplier` varchar(255) DEFAULT NULL,
  `pickup` varchar(255) DEFAULT NULL,
  `drop` varchar(255) DEFAULT NULL,
  `drop_date` date DEFAULT NULL,
  `drop_time` time DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(255) NOT NULL,
  `vehicle` varchar(255) DEFAULT NULL,
  `payment_status` varchar(255) DEFAULT 'pending',
  `processing_status` varchar(255) NOT NULL DEFAULT 'pending',
  `is_edited` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `supplier_cost` decimal(10,3) DEFAULT 0.000,
  `profit` decimal(10,3) DEFAULT 0.000,
  PRIMARY KEY (`id`),
  KEY `transportations_created_by_foreign` (`created_by`),
  CONSTRAINT `transportations_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `user_type` varchar(255) NOT NULL DEFAULT 'Salesman',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `last_login_at` timestamp NULL DEFAULT NULL,
  `last_login_ip` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `vfs_appointments`
--

CREATE TABLE `vfs_appointments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `client_type` varchar(255) DEFAULT NULL,
  `agent` varchar(255) DEFAULT NULL,
  `vfs_id` varchar(255) NOT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `head_id` bigint(20) unsigned DEFAULT NULL,
  `prefix` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `supplier` varchar(255) NOT NULL,
  `country` varchar(255) NOT NULL,
  `visa_type` varchar(255) NOT NULL,
  `amount` decimal(10,3) NOT NULL,
  `payment_mode` varchar(255) NOT NULL,
  `payment_proof` varchar(255) DEFAULT NULL,
  `payment_status` varchar(255) DEFAULT 'pending',
  `processing_status` varchar(255) NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `supplier_cost` decimal(10,3) DEFAULT 0.000,
  `profit` decimal(10,3) DEFAULT 0.000,
  PRIMARY KEY (`id`),
  UNIQUE KEY `vfs_appointments_vfs_id_unique` (`vfs_id`),
  KEY `vfs_appointments_created_by_foreign` (`created_by`),
  KEY `vfs_appointments_head_id_foreign` (`head_id`),
  CONSTRAINT `vfs_appointments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `vfs_appointments_head_id_foreign` FOREIGN KEY (`head_id`) REFERENCES `heads` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS=1;
