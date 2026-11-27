-- =====================================================================
--  BantayPass Pass Desk  ·  MySQL schema export
--  IT0049 Midterm Project (The Cyber Cipher) · Laravel 12/13
--
--  Generated from the Laravel migrations in database/migrations.
--  Core IT0049 tables: products, customers, users, sales (same foreign keys
--  as the required schema). BantayPass extras: passes, face_templates,
--  audit_logs.
--
--  How to use (XAMPP / phpMyAdmin):
--    1. Import this file. It creates the `bantaypass` database and tables.
--    2. Run:  php artisan db:seed     (demo staff, pass types, visitors, a week of sales)
--  Or skip this file and run:  php artisan migrate --seed
--
--  Demo data is created by the seeder, not stored here, because each
--  install signs its own passes and audit chain with its own keys.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `bantaypass` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `bantaypass`;
SET FOREIGN_KEY_CHECKS = 0;

-- 0001_01_01_000000_create_users_table.php
CREATE TABLE IF NOT EXISTS `users` (`id` int unsigned not null auto_increment primary key, `username` varchar(50) not null, `full_name` varchar(100) not null, `password` varchar(255) not null, `avatar` varchar(255) null, `role` varchar(20) not null default 'guard', `remember_token` varchar(100) null, `created_at` datetime not null default CURRENT_TIMESTAMP, `updated_at` datetime null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `users` add unique `users_username_unique`(`username`);
CREATE TABLE IF NOT EXISTS `sessions` (`id` varchar(255) not null, `user_id` int unsigned null, `ip_address` varchar(45) null, `user_agent` text null, `payload` longtext not null, `last_activity` int not null, primary key (`id`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `sessions` add index `sessions_user_id_index`(`user_id`);
alter table `sessions` add index `sessions_last_activity_index`(`last_activity`);

-- 0001_01_01_000001_create_cache_table.php
CREATE TABLE IF NOT EXISTS `cache` (`key` varchar(255) not null, `value` mediumtext not null, `expiration` bigint not null, primary key (`key`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `cache` add index `cache_expiration_index`(`expiration`);
CREATE TABLE IF NOT EXISTS `cache_locks` (`key` varchar(255) not null, `owner` varchar(255) not null, `expiration` bigint not null, primary key (`key`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `cache_locks` add index `cache_locks_expiration_index`(`expiration`);

-- 0001_01_01_000002_create_jobs_table.php
CREATE TABLE IF NOT EXISTS `jobs` (`id` bigint unsigned not null auto_increment primary key, `queue` varchar(255) not null, `payload` longtext not null, `attempts` smallint unsigned not null, `reserved_at` int unsigned null, `available_at` int unsigned not null, `created_at` int unsigned not null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `jobs` add index `jobs_queue_index`(`queue`);
CREATE TABLE IF NOT EXISTS `job_batches` (`id` varchar(255) not null, `name` varchar(255) not null, `total_jobs` int not null, `pending_jobs` int not null, `failed_jobs` int not null, `failed_job_ids` longtext not null, `options` mediumtext null, `cancelled_at` int null, `created_at` int not null, `finished_at` int null, primary key (`id`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
CREATE TABLE IF NOT EXISTS `failed_jobs` (`id` bigint unsigned not null auto_increment primary key, `uuid` varchar(255) not null, `connection` varchar(255) not null, `queue` varchar(255) not null, `payload` longtext not null, `exception` longtext not null, `failed_at` timestamp not null default CURRENT_TIMESTAMP) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `failed_jobs` add index `failed_jobs_connection_queue_failed_at_index`(`connection`, `queue`, `failed_at`);
alter table `failed_jobs` add unique `failed_jobs_uuid_unique`(`uuid`);

-- 2026_11_27_000100_create_products_table.php
CREATE TABLE IF NOT EXISTS `products` (`id` int unsigned not null auto_increment primary key, `name` varchar(100) not null, `price` decimal(10, 2) not null, `stock_quantity` int not null default '0', `image` varchar(255) null, `validity_hours` smallint unsigned not null default '24', `created_at` datetime not null default CURRENT_TIMESTAMP, `updated_at` datetime null, `deleted_at` datetime null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `products` add index `products_deleted_at_index`(`deleted_at`);

-- 2026_11_27_000200_create_customers_table.php
CREATE TABLE IF NOT EXISTS `customers` (`id` int unsigned not null auto_increment primary key, `full_name` varchar(100) not null, `email` varchar(100) not null, `phone` varchar(20) null, `created_at` datetime not null default CURRENT_TIMESTAMP, `updated_at` datetime null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `customers` add unique `customers_email_unique`(`email`);

-- 2026_11_27_000300_create_sales_table.php
CREATE TABLE IF NOT EXISTS `sales` (`id` int unsigned not null auto_increment primary key, `product_id` int unsigned not null, `customer_id` int unsigned null, `sold_by` int unsigned not null, `quantity` int not null, `unit_price` decimal(10, 2) not null, `total_price` decimal(10, 2) not null, `created_at` datetime not null default CURRENT_TIMESTAMP) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `sales` add constraint `sales_product_id_foreign` foreign key (`product_id`) references `products` (`id`);
alter table `sales` add constraint `sales_customer_id_foreign` foreign key (`customer_id`) references `customers` (`id`) on delete set null;
alter table `sales` add constraint `sales_sold_by_foreign` foreign key (`sold_by`) references `users` (`id`);
alter table `sales` add index `sales_created_at_index`(`created_at`);

-- 2026_11_27_000400_create_passes_table.php
CREATE TABLE IF NOT EXISTS `passes` (`id` int unsigned not null auto_increment primary key, `sale_id` int unsigned not null, `pass_code` char(32) not null, `admits` smallint unsigned not null, `valid_from` datetime not null, `valid_until` datetime not null, `signature` varchar(128) not null, `status` varchar(16) not null default 'active', `checked_in_at` datetime null, `checked_in_by` int unsigned null, `verification_method` varchar(20) null, `checked_out_at` datetime null, `checked_out_by` int unsigned null, `revoked_at` datetime null, `revoked_by` int unsigned null, `revoke_reason` varchar(255) null, `created_at` datetime not null default CURRENT_TIMESTAMP, `updated_at` datetime null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `passes` add constraint `passes_sale_id_foreign` foreign key (`sale_id`) references `sales` (`id`) on delete cascade;
alter table `passes` add constraint `passes_checked_in_by_foreign` foreign key (`checked_in_by`) references `users` (`id`);
alter table `passes` add constraint `passes_checked_out_by_foreign` foreign key (`checked_out_by`) references `users` (`id`);
alter table `passes` add constraint `passes_revoked_by_foreign` foreign key (`revoked_by`) references `users` (`id`);
alter table `passes` add unique `passes_sale_id_unique`(`sale_id`);
alter table `passes` add unique `passes_pass_code_unique`(`pass_code`);
alter table `passes` add index `passes_status_index`(`status`);

-- 2026_11_27_000500_create_face_templates_table.php
CREATE TABLE IF NOT EXISTS `face_templates` (`id` int unsigned not null auto_increment primary key, `customer_id` int unsigned not null, `descriptor` text not null, `consented_at` datetime not null, `enrolled_by` int unsigned not null, `created_at` datetime not null default CURRENT_TIMESTAMP, `updated_at` datetime null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `face_templates` add constraint `face_templates_customer_id_foreign` foreign key (`customer_id`) references `customers` (`id`) on delete cascade;
alter table `face_templates` add constraint `face_templates_enrolled_by_foreign` foreign key (`enrolled_by`) references `users` (`id`);
alter table `face_templates` add unique `face_templates_customer_id_unique`(`customer_id`);

-- 2026_11_27_000600_create_audit_logs_table.php
CREATE TABLE IF NOT EXISTS `audit_logs` (`id` bigint unsigned not null auto_increment primary key, `user_id` int unsigned null, `actor` varchar(50) not null, `action` varchar(60) not null, `subject_type` varchar(60) null, `subject_id` bigint unsigned null, `details` text null, `ip_address` varchar(45) null, `created_at` datetime not null, `prev_hash` char(64) not null, `hash` char(64) not null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
alter table `audit_logs` add index `audit_logs_user_id_index`(`user_id`);
alter table `audit_logs` add index `audit_logs_action_index`(`action`);
alter table `audit_logs` add unique `audit_logs_hash_unique`(`hash`);
-- Laravel migration bookkeeping, so `php artisan migrate` sees these as done.
CREATE TABLE IF NOT EXISTS `migrations` (`id` int unsigned not null auto_increment primary key, `migration` varchar(255) not null, `batch` int not null) default character set utf8mb4 collate 'utf8mb4_unicode_ci' engine = InnoDB;
INSERT INTO `migrations` (`migration`, `batch`) VALUES ('0001_01_01_000000_create_users_table', 1);
INSERT INTO `migrations` (`migration`, `batch`) VALUES ('0001_01_01_000001_create_cache_table', 1);
INSERT INTO `migrations` (`migration`, `batch`) VALUES ('0001_01_01_000002_create_jobs_table', 1);
INSERT INTO `migrations` (`migration`, `batch`) VALUES ('2026_11_27_000100_create_products_table', 1);
INSERT INTO `migrations` (`migration`, `batch`) VALUES ('2026_11_27_000200_create_customers_table', 1);
INSERT INTO `migrations` (`migration`, `batch`) VALUES ('2026_11_27_000300_create_sales_table', 1);
INSERT INTO `migrations` (`migration`, `batch`) VALUES ('2026_11_27_000400_create_passes_table', 1);
INSERT INTO `migrations` (`migration`, `batch`) VALUES ('2026_11_27_000500_create_face_templates_table', 1);
INSERT INTO `migrations` (`migration`, `batch`) VALUES ('2026_11_27_000600_create_audit_logs_table', 1);

SET FOREIGN_KEY_CHECKS = 1;
