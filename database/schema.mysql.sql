-- MAYSİ Merkezi Akademik Yönetim Sistemi
-- MySQL 8 / MariaDB 10.5+ Veritabanı Şeması (v1)

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE IF NOT EXISTS schema_migrations (
    version VARCHAR(64) NOT NULL PRIMARY KEY,
    applied_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS units (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(80) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    short_name VARCHAR(80) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    unit_id INT UNSIGNED NOT NULL,
    name VARCHAR(150) NOT NULL,
    username VARCHAR(80) NOT NULL UNIQUE,
    email VARCHAR(190) NOT NULL UNIQUE,
    phone VARCHAR(60) NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user', 'staff', 'sks', 'admin') NOT NULL DEFAULT 'user',
    status ENUM('active', 'passive') NOT NULL DEFAULT 'active',
    force_password_change TINYINT(1) NOT NULL DEFAULT 0,
    password_changed_at DATETIME NULL,
    theme ENUM('light', 'dark', 'system') NOT NULL DEFAULT 'light',
    locale VARCHAR(10) NOT NULL DEFAULT 'tr',
    timezone VARCHAR(64) NOT NULL DEFAULT 'Europe/Istanbul',
    notify_request_status TINYINT(1) NOT NULL DEFAULT 1,
    notify_event_reminder TINYINT(1) NOT NULL DEFAULT 1,
    notify_report_reminder TINYINT(1) NOT NULL DEFAULT 1,
    last_login_at DATETIME NULL,
    last_login_ip VARCHAR(45) NULL,
    last_login_agent VARCHAR(255) NULL,
    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    KEY idx_users_unit (unit_id),
    KEY idx_users_role_status (role, status),
    CONSTRAINT fk_users_unit FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE RESTRICT,
    CONSTRAINT fk_users_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_sessions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    session_id VARCHAR(128) NULL,
    remember_selector VARCHAR(32) NULL UNIQUE,
    remember_token_hash CHAR(64) NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    last_active_at DATETIME NOT NULL,
    expires_at DATETIME NULL,
    revoked_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    KEY idx_user_sessions_user (user_id, revoked_at),
    KEY idx_user_sessions_sid (session_id),
    CONSTRAINT fk_user_sessions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS halls (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(80) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    campus VARCHAR(100) NOT NULL,
    capacity INT UNSIGNED NOT NULL,
    features_json TEXT NOT NULL,
    equipment_keys_json TEXT NOT NULL,
    hours_label VARCHAR(120) NOT NULL DEFAULT 'Hafta içi 09.00 – 18.00',
    open_time CHAR(5) NOT NULL DEFAULT '09:00',
    close_time CHAR(5) NOT NULL DEFAULT '18:00',
    photo VARCHAR(255) NOT NULL DEFAULT '',
    is_accessible TINYINT(1) NOT NULL DEFAULT 1,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    KEY idx_halls_campus_active (campus, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hall_requests (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(32) NOT NULL UNIQUE,
    hall_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    unit_id INT UNSIGNED NOT NULL,
    title VARCHAR(200) NOT NULL,
    event_type ENUM('panel', 'seminar', 'conference', 'workshop', 'meeting') NOT NULL,
    expected_attendees INT UNSIGNED NOT NULL,
    description TEXT NOT NULL,
    event_date DATE NOT NULL,
    start_time CHAR(5) NOT NULL,
    end_time CHAR(5) NOT NULL,
    contact_name VARCHAR(150) NOT NULL,
    contact_unit_id INT UNSIGNED NULL,
    contact_unit_name VARCHAR(150) NOT NULL,
    contact_email VARCHAR(190) NOT NULL,
    contact_phone VARCHAR(60) NOT NULL,
    equipment_json TEXT NOT NULL,
    notes TEXT NULL,
    terms_accepted TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('draft', 'pending', 'approved', 'rejected', 'cancelled', 'completed') NOT NULL DEFAULT 'draft',
    submitted_at DATETIME NULL,
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    decision_note TEXT NULL,
    cancelled_at DATETIME NULL,
    completed_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    KEY idx_hall_requests_slot (hall_id, event_date, status),
    KEY idx_hall_requests_user (user_id, status),
    KEY idx_hall_requests_queue (status, submitted_at),
    KEY idx_hall_requests_date (event_date, status),
    CONSTRAINT fk_hall_requests_hall FOREIGN KEY (hall_id) REFERENCES halls(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hall_requests_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hall_requests_unit FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE RESTRICT,
    CONSTRAINT fk_hall_requests_contact_unit FOREIGN KEY (contact_unit_id) REFERENCES units(id) ON DELETE SET NULL,
    CONSTRAINT fk_hall_requests_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS request_attachments (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    request_id INT UNSIGNED NOT NULL,
    uploaded_by INT UNSIGNED NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    stored_path VARCHAR(255) NOT NULL,
    mime_type VARCHAR(120) NOT NULL,
    file_size INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    KEY idx_request_attachments_req (request_id),
    CONSTRAINT fk_request_attachments_req FOREIGN KEY (request_id) REFERENCES hall_requests(id) ON DELETE CASCADE,
    CONSTRAINT fk_request_attachments_user FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS event_reports (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    request_id INT UNSIGNED NOT NULL UNIQUE,
    user_id INT UNSIGNED NOT NULL,
    actual_attendees INT UNSIGNED NULL,
    actual_duration VARCHAR(60) NULL,
    outcome TEXT NULL,
    feedback TEXT NULL,
    status ENUM('draft', 'submitted') NOT NULL DEFAULT 'draft',
    submitted_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    KEY idx_event_reports_status (status),
    CONSTRAINT fk_event_reports_req FOREIGN KEY (request_id) REFERENCES hall_requests(id) ON DELETE CASCADE,
    CONSTRAINT fk_event_reports_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS report_attachments (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    report_id INT UNSIGNED NOT NULL,
    uploaded_by INT UNSIGNED NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    stored_path VARCHAR(255) NOT NULL,
    mime_type VARCHAR(120) NOT NULL,
    file_size INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    KEY idx_report_attachments_rep (report_id),
    CONSTRAINT fk_report_attachments_rep FOREIGN KEY (report_id) REFERENCES event_reports(id) ON DELETE CASCADE,
    CONSTRAINT fk_report_attachments_user FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS folders (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    unit_id INT UNSIGNED NOT NULL,
    parent_id INT UNSIGNED NULL,
    name VARCHAR(150) NOT NULL,
    scope ENUM('unit', 'shared', 'all') NOT NULL DEFAULT 'unit',
    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    KEY idx_folders_unit (unit_id, scope),
    CONSTRAINT fk_folders_unit FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE RESTRICT,
    CONSTRAINT fk_folders_parent FOREIGN KEY (parent_id) REFERENCES folders(id) ON DELETE SET NULL,
    CONSTRAINT fk_folders_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS documents (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(32) NOT NULL UNIQUE,
    folder_id INT UNSIGNED NULL,
    unit_id INT UNSIGNED NOT NULL,
    uploaded_by INT UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    stored_path VARCHAR(255) NOT NULL,
    file_ext VARCHAR(16) NOT NULL,
    mime_type VARCHAR(120) NOT NULL,
    file_size INT UNSIGNED NOT NULL,
    page_count INT UNSIGNED NULL,
    version VARCHAR(20) NOT NULL DEFAULT '1.0',
    access_scope ENUM('all', 'unit') NOT NULL DEFAULT 'unit',
    tags VARCHAR(255) NULL,
    ai_summary_json TEXT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    KEY idx_documents_unit_scope (unit_id, access_scope),
    KEY idx_documents_folder (folder_id),
    KEY idx_documents_updated (updated_at),
    CONSTRAINT fk_documents_folder FOREIGN KEY (folder_id) REFERENCES folders(id) ON DELETE SET NULL,
    CONSTRAINT fk_documents_unit FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE RESTRICT,
    CONSTRAINT fk_documents_uploader FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS document_shares (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    document_id INT UNSIGNED NOT NULL,
    shared_with_user_id INT UNSIGNED NULL,
    shared_with_unit_id INT UNSIGNED NULL,
    shared_by INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    KEY idx_document_shares_doc (document_id),
    KEY idx_document_shares_user (shared_with_user_id),
    KEY idx_document_shares_unit (shared_with_unit_id),
    CONSTRAINT fk_document_shares_doc FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE,
    CONSTRAINT fk_document_shares_user FOREIGN KEY (shared_with_user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_document_shares_unit FOREIGN KEY (shared_with_unit_id) REFERENCES units(id) ON DELETE CASCADE,
    CONSTRAINT fk_document_shares_by FOREIGN KEY (shared_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS document_stars (
    user_id INT UNSIGNED NOT NULL,
    document_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (user_id, document_id),
    CONSTRAINT fk_document_stars_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_document_stars_doc FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    type VARCHAR(40) NOT NULL,
    title VARCHAR(190) NOT NULL,
    body TEXT NULL,
    link VARCHAR(255) NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    read_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    KEY idx_notifications_user_read (user_id, is_read, created_at),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    actor_id INT UNSIGNED NULL,
    actor_name VARCHAR(150) NOT NULL,
    action VARCHAR(60) NOT NULL,
    entity_type VARCHAR(40) NOT NULL,
    entity_id INT UNSIGNED NULL,
    summary VARCHAR(255) NOT NULL,
    meta_json TEXT NULL,
    ip_address VARCHAR(45) NULL,
    created_at DATETIME NOT NULL,
    KEY idx_audit_logs_entity (entity_type, entity_id, created_at),
    KEY idx_audit_logs_created (created_at),
    CONSTRAINT fk_audit_logs_actor FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
