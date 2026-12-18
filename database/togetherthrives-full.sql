-- ============================================================
-- TogetherThrives - COMPLETE DATABASE IN ONE FILE
-- Group 23
--
-- Import this ONE file in phpMyAdmin (Import tab) or with:
--     mysql -u root < togetherthrives-full.sql
-- It creates the `togetherthrives` database, all tables, the six
-- demo accounts and the demo content. Nothing else needs to be run.
--
-- Contents, in order:
--   PART 1  schema.sql  - all tables. Every file in migrations/ is
--                         already folded into it, so the migrations
--                         are NOT repeated here. Running them again
--                         would fail with "Duplicate column".
--   PART 2  seeds/seed.sql - districts, cities, reuse categories,
--                         default blood screening questions, and the
--                         six demo accounts with their profile rows.
--   PART 3  demo content - campaigns, camps, requests, reuse
--                         listings, chats, notifications and logs for
--                         the six accounts. Every date is written
--                         relative to CURDATE(), so the demo is current
--                         on whatever day it is imported. Photo rows
--                         point at storage/uploads/*/demo-*.jpg; the
--                         files are added by hand.
--
-- Demo accounts - password for all six:  Password@123
--   admin@togetherthrives.com   Platform Super Admin
--   keerthy@test.com            Keerthy Ganesh (community)
--   janindu@test.com            Janindu Perera (community)
--   hope@test.com               Hope Foundation Lanka (organization)
--   ajmal@test.com              Ajmal Riyaz (Grama Niladhari)
--   bank@test.com               National Blood Bank Colombo (blood bank)
--
-- For a FRESH database only. If `togetherthrives` already has its
-- tables, the import stops at the first CREATE TABLE with "table
-- already exists" and changes nothing. To start over, drop the
-- database in phpMyAdmin first.
--
-- Generated 2026-09-19 from schema.sql + seeds/seed.sql. This is now
-- the ONLY SQL file in database/ - schema.sql, seed.sql, migrations/
-- and the two upgrade files are all merged into it (2026-10-09).
--
-- Schema changes already folded in below:
--   2026-09-21  cleanup_events.event_end_date, cleanup_events.waste_plan,
--               event_registrations.attend_dates, waste_records.description
--               (waste_type and quantity_kg nullable)
--   2026-10     blood_impacts, cleanup_priorities,
--               cleanup_events.auto_group_chat / gn_confirmed_by /
--               gn_confirmed_at, dengue_risk_districts.recommendation,
--               reuse_items.admin_selects, payments.purpose / user_id
--               (fund_donation_id nullable)
--   2026-12     waste_record_images
--
-- An EXISTING database from before any of these: drop it in
-- phpMyAdmin and import this file again.
-- ============================================================

-- ############################################################
-- PART 1 - SCHEMA (schema.sql)
-- ############################################################

-- ============================================================
-- TogetherThrives - FULL SCHEMA
-- Run this ONCE in week 1. Do not alter tables mid-project
-- without telling the whole group.
-- ============================================================
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS togetherthrives
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE togetherthrives;

-- ---------- LOCATION ----------
CREATE TABLE districts (
  id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL UNIQUE,
  province VARCHAR(40) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE cities (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  district_id INT UNSIGNED NOT NULL,
  name        VARCHAR(80) NOT NULL,
  INDEX idx_city_district (district_id),
  FOREIGN KEY (district_id) REFERENCES districts(id)
) ENGINE=InnoDB;

-- ---------- IDENTITY ----------
CREATE TABLE users (
  id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name      VARCHAR(120) NOT NULL,
  email          VARCHAR(150) NOT NULL UNIQUE,
  phone          VARCHAR(15),
  nic            VARCHAR(15),
  -- Scan of the applicant's NIC, uploaded at community registration. Added by
  -- migration 2026_08_07; folded in here so a fresh import needs no migration.
  nic_document_path VARCHAR(255) NULL,
  password_hash  VARCHAR(255) NOT NULL,
  role           ENUM('community','organization','grama_niladhari','blood_bank','admin')
                 NOT NULL DEFAULT 'community',
  status         ENUM('pending','active','rejected','suspended') NOT NULL DEFAULT 'pending',
  city_id        INT UNSIGNED,
  -- Where the member lives, for the reuse module: a GS letter is issued by the
  -- officer of the division the requester actually lives in. `grama_niladharis`
  -- holds the same two names, but that table describes the OFFICER who holds a
  -- division, not a resident of one. Added by migration 2026_08_27; folded in
  -- here so a fresh import needs no migration.
  ds_division    VARCHAR(120) NULL,
  gn_division    VARCHAR(120) NULL,
  blood_group    ENUM('A+','A-','B+','B-','O+','O-','AB+','AB-'),
  avatar_path    VARCHAR(255),
  locale         ENUM('en','si','ta') NOT NULL DEFAULT 'en',
  email_verified_at DATETIME NULL,
  last_login_at  DATETIME NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NULL,
  deleted_at     DATETIME NULL,
  INDEX idx_users_role   (role),
  INDEX idx_users_status (status),
  INDEX idx_users_city   (city_id),
  FOREIGN KEY (city_id) REFERENCES cities(id)
) ENGINE=InnoDB;

CREATE TABLE organizations (
  id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id        BIGINT UNSIGNED NOT NULL UNIQUE,
  org_name       VARCHAR(150) NOT NULL,
  reg_number     VARCHAR(60)  NOT NULL,
  org_type       ENUM('non_profit','blood_bank','community_group') NOT NULL DEFAULT 'non_profit',
  address        VARCHAR(255),
  city_id        INT UNSIGNED,
  website        VARCHAR(180),
  description    TEXT,
  logo_path      VARCHAR(255),
  document_path  VARCHAR(255),
  verified_at    DATETIME NULL,
  verified_by    BIGINT UNSIGNED NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NULL,
  deleted_at     DATETIME NULL,
  FOREIGN KEY (user_id)    REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (city_id)    REFERENCES cities(id),
  FOREIGN KEY (verified_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE grama_niladharis (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id       BIGINT UNSIGNED NOT NULL UNIQUE,
  gn_division   VARCHAR(120) NOT NULL,
  division_code VARCHAR(30)  NOT NULL,
  ds_division   VARCHAR(120),
  district_id   INT UNSIGNED NOT NULL,
  office_phone  VARCHAR(15),
  document_path VARCHAR(255),
  verified_at   DATETIME NULL,
  verified_by   BIGINT UNSIGNED NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NULL,
  deleted_at    DATETIME NULL,
  FOREIGN KEY (user_id)     REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (district_id) REFERENCES districts(id)
) ENGINE=InnoDB;

CREATE TABLE blood_banks (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id       BIGINT UNSIGNED NOT NULL UNIQUE,
  bank_name     VARCHAR(150) NOT NULL,
  license_no    VARCHAR(60)  NOT NULL,
  hospital_name VARCHAR(150),
  address       VARCHAR(255),
  city_id       INT UNSIGNED,
  hotline       VARCHAR(15),
  document_path VARCHAR(255),
  verified_at   DATETIME NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NULL,
  deleted_at    DATETIME NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (city_id) REFERENCES cities(id)
) ENGINE=InnoDB;

CREATE TABLE password_resets (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email      VARCHAR(150) NOT NULL,
  token      VARCHAR(255) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at    DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_reset_token (token)
) ENGINE=InnoDB;

CREATE TABLE email_verifications (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    BIGINT UNSIGNED NOT NULL,
  token      VARCHAR(255) NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_verify_token (token),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- MEMBER 1: CLEANUP ----------
CREATE TABLE disaster_reports (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reporter_id BIGINT UNSIGNED NOT NULL,
  title       VARCHAR(160) NOT NULL,
  disaster_type ENUM('flood','landslide','cyclone','fire','accident','other') NOT NULL,
  description TEXT NOT NULL,
  location    VARCHAR(255) NOT NULL,
  city_id     INT UNSIGNED NOT NULL,
  severity    ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
  status      ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  reviewed_by BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  reject_reason VARCHAR(255),
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NULL,
  deleted_at  DATETIME NULL,
  INDEX idx_disaster_status (status),
  FOREIGN KEY (reporter_id) REFERENCES users(id),
  FOREIGN KEY (city_id)     REFERENCES cities(id)
) ENGINE=InnoDB;

CREATE TABLE disaster_report_photos (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  report_id  BIGINT UNSIGNED NOT NULL,
  file_path  VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (report_id) REFERENCES disaster_reports(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cleanup_events (
  id                 BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  organization_id    BIGINT UNSIGNED NOT NULL,
  disaster_report_id BIGINT UNSIGNED NULL,
  title              VARCHAR(160) NOT NULL,
  description        TEXT NOT NULL,
  category           ENUM('river','beach','urban','disaster_relief','dengue','other') NOT NULL,
  event_date         DATE NOT NULL,
  event_end_date     DATE NULL,
  start_time         TIME NOT NULL,
  end_time           TIME NOT NULL,
  meeting_point      VARCHAR(255) NOT NULL,
  city_id            INT UNSIGNED NOT NULL,
  volunteer_limit    INT UNSIGNED NOT NULL DEFAULT 50,
  equipment_provided TEXT,
  safety_guidelines  TEXT NOT NULL,
  waste_plan         TEXT NULL,
  cover_image        VARCHAR(255),
  -- Volunteers join the campaign's group chat when approved. Added 2026-10.
  auto_group_chat    TINYINT(1) NOT NULL DEFAULT 1,
  status             ENUM('draft','published','ongoing','completed','cancelled') NOT NULL DEFAULT 'draft',
  cancel_reason      VARCHAR(255),
  -- The division's Grama Niladhari confirms the campaign. Added 2026-10.
  gn_confirmed_by    BIGINT UNSIGNED NULL,
  gn_confirmed_at    DATETIME NULL,
  created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         DATETIME NULL,
  deleted_at         DATETIME NULL,
  INDEX idx_event_status (status),
  INDEX idx_event_city   (city_id),
  INDEX idx_event_date   (event_date),
  FOREIGN KEY (organization_id)    REFERENCES organizations(id),
  FOREIGN KEY (disaster_report_id) REFERENCES disaster_reports(id),
  FOREIGN KEY (city_id)            REFERENCES cities(id),
  CONSTRAINT fk_event_gn_confirmed FOREIGN KEY (gn_confirmed_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE event_registrations (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id     BIGINT UNSIGNED NOT NULL,
  user_id      BIGINT UNSIGNED NOT NULL,
  emergency_contact_name  VARCHAR(120),
  emergency_contact_phone VARCHAR(15),
  skills       VARCHAR(255),
  attend_dates VARCHAR(255) NULL,
  status       ENUM('pending','confirmed','cancelled') NOT NULL DEFAULT 'pending',
  work_area_id BIGINT UNSIGNED NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NULL,
  deleted_at   DATETIME NULL,
  UNIQUE KEY uq_event_user (event_id, user_id),
  FOREIGN KEY (event_id) REFERENCES cleanup_events(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)  REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE work_areas (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id   BIGINT UNSIGNED NOT NULL,
  name       VARCHAR(120) NOT NULL,
  team_leader_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL,
  FOREIGN KEY (event_id) REFERENCES cleanup_events(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE attendance (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  registration_id BIGINT UNSIGNED NOT NULL UNIQUE,
  checked_in_at   DATETIME NULL,
  checked_out_at  DATETIME NULL,
  marked_by       BIGINT UNSIGNED NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (registration_id) REFERENCES event_registrations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE waste_records (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id    BIGINT UNSIGNED NOT NULL,
  description TEXT NULL,
  waste_type  VARCHAR(80) NULL,
  quantity_kg DECIMAL(10,2) NULL,
  disposal_status ENUM('pending','scheduled','disposed') NOT NULL DEFAULT 'pending',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  deleted_at  DATETIME NULL,
  FOREIGN KEY (event_id) REFERENCES cleanup_events(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE waste_record_images (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  waste_record_id BIGINT UNSIGNED NOT NULL,
  file_path       VARCHAR(255) NOT NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (waste_record_id) REFERENCES waste_records(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE event_photos (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id   BIGINT UNSIGNED NOT NULL,
  file_path  VARCHAR(255) NOT NULL,
  photo_type ENUM('before','after','during') NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (event_id) REFERENCES cleanup_events(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- What a Grama Niladhari officer asks organisers to clean up in their
-- division. Added 2026-10.
CREATE TABLE cleanup_priorities (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  gn_user_id  BIGINT UNSIGNED NOT NULL,
  city_id     INT UNSIGNED NOT NULL,
  area        VARCHAR(160) NOT NULL,
  reason      TEXT NOT NULL,
  urgency     ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
  status      ENUM('open','addressed','withdrawn') NOT NULL DEFAULT 'open',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NULL,
  deleted_at  DATETIME NULL,
  INDEX idx_prio_city (city_id, status),
  FOREIGN KEY (gn_user_id) REFERENCES users(id),
  FOREIGN KEY (city_id)    REFERENCES cities(id)
) ENGINE=InnoDB;

CREATE TABLE cleanup_impacts (
  id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id          BIGINT UNSIGNED NOT NULL UNIQUE,
  volunteers_attended INT UNSIGNED NOT NULL DEFAULT 0,
  total_waste_kg    DECIMAL(10,2) NOT NULL DEFAULT 0,
  summary           TEXT,
  published_at      DATETIME NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (event_id) REFERENCES cleanup_events(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE certificates (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id         BIGINT UNSIGNED NOT NULL,
  event_id        BIGINT UNSIGNED NULL,
  campaign_id     BIGINT UNSIGNED NULL,
  certificate_no  VARCHAR(60) NOT NULL UNIQUE,
  file_path       VARCHAR(255),
  issued_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE event_feedback (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id   BIGINT UNSIGNED NOT NULL,
  user_id    BIGINT UNSIGNED NOT NULL,
  rating     TINYINT UNSIGNED NOT NULL,
  safety_rating TINYINT UNSIGNED,
  comment    TEXT,
  is_anonymous TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL,
  UNIQUE KEY uq_feedback (event_id, user_id),
  FOREIGN KEY (event_id) REFERENCES cleanup_events(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)  REFERENCES users(id)
) ENGINE=InnoDB;

-- ---------- MEMBER 2: DONATION ----------
CREATE TABLE donation_requests (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  requester_id    BIGINT UNSIGNED NOT NULL,
  requester_type  ENUM('grama_niladhari','organization','admin') NOT NULL,
  request_type    ENUM('items','funds') NOT NULL,
  title           VARCHAR(160) NOT NULL,
  description     TEXT NOT NULL,
  disaster_details TEXT,
  affected_area   VARCHAR(255) NOT NULL,
  city_id         INT UNSIGNED NOT NULL,
  pickup_point    VARCHAR(255),
  target_amount   DECIMAL(12,2) NULL,
  collected_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  starts_on       DATE NOT NULL,
  ends_on         DATE NOT NULL,
  cover_image     VARCHAR(255),
  status          ENUM('pending','open','fulfilled','expired','rejected','cancelled') NOT NULL DEFAULT 'pending',
  reviewed_by     BIGINT UNSIGNED NULL,
  reviewed_at     DATETIME NULL,
  reject_reason   VARCHAR(255),
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NULL,
  deleted_at      DATETIME NULL,
  INDEX idx_dr_status (status),
  INDEX idx_dr_city   (city_id),
  FOREIGN KEY (requester_id) REFERENCES users(id),
  FOREIGN KEY (city_id)      REFERENCES cities(id)
) ENGINE=InnoDB;

CREATE TABLE requested_items (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id   BIGINT UNSIGNED NOT NULL,
  item_name    VARCHAR(120) NOT NULL,
  unit         VARCHAR(30) NOT NULL,
  qty_required INT UNSIGNED NOT NULL,
  qty_reserved INT UNSIGNED NOT NULL DEFAULT 0,
  qty_received INT UNSIGNED NOT NULL DEFAULT 0,
  deleted_at   DATETIME NULL,
  FOREIGN KEY (request_id) REFERENCES donation_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE item_reservations (
  id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  requested_item_id BIGINT UNSIGNED NOT NULL,
  donor_id       BIGINT UNSIGNED NOT NULL,
  quantity       INT UNSIGNED NOT NULL,
  status         ENUM('reserved','delivered','confirmed','cancelled') NOT NULL DEFAULT 'reserved',
  confirmed_by   BIGINT UNSIGNED NULL,
  confirmed_at   DATETIME NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NULL,
  deleted_at     DATETIME NULL,
  FOREIGN KEY (requested_item_id) REFERENCES requested_items(id) ON DELETE CASCADE,
  FOREIGN KEY (donor_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE fund_donations (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id  BIGINT UNSIGNED NOT NULL,
  donor_id    BIGINT UNSIGNED NULL,
  amount      DECIMAL(12,2) NOT NULL,
  fee         DECIMAL(10,2) NOT NULL DEFAULT 0,
  is_anonymous TINYINT(1) NOT NULL DEFAULT 0,
  status      ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NULL,
  deleted_at  DATETIME NULL,
  FOREIGN KEY (request_id) REFERENCES donation_requests(id),
  FOREIGN KEY (donor_id)   REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE payments (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  -- NULL for a donation to the platform itself, which has no fund request
  -- behind it; `purpose` says which, and `user_id` is the payer. 2026-10.
  fund_donation_id BIGINT UNSIGNED NULL,
  purpose         ENUM('fund','platform') NOT NULL DEFAULT 'fund',
  user_id         BIGINT UNSIGNED NULL,
  gateway         VARCHAR(40) NOT NULL DEFAULT 'payhere_sandbox',
  transaction_ref VARCHAR(120) NOT NULL,
  receipt_no      VARCHAR(60) UNIQUE,
  amount          DECIMAL(12,2) NOT NULL,
  status          ENUM('initiated','success','failed') NOT NULL DEFAULT 'initiated',
  raw_response    TEXT,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (fund_donation_id) REFERENCES fund_donations(id),
  CONSTRAINT fk_payment_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE donation_impacts (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id   BIGINT UNSIGNED NOT NULL UNIQUE,
  families_helped INT UNSIGNED,
  summary      TEXT,
  published_at DATETIME NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (request_id) REFERENCES donation_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- MEMBER 3: BLOOD ----------
CREATE TABLE blood_campaigns (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  organizer_id    BIGINT UNSIGNED NOT NULL,
  organizer_type  ENUM('organization','blood_bank') NOT NULL,
  title           VARCHAR(160) NOT NULL,
  description     TEXT NOT NULL,
  venue           VARCHAR(255) NOT NULL,
  -- Street address of the venue. `venue` is a place name and `city_id` the
  -- city; neither tells a donor which door to walk through. Added by migration
  -- 2026_08_18; folded in here so a fresh import needs no migration.
  address         VARCHAR(255) NULL,
  city_id         INT UNSIGNED NOT NULL,
  campaign_date   DATE NOT NULL,
  -- Closing day of a multi-day camp. Added by migration 2026_08_18.
  campaign_end_date DATE NULL,
  start_time      TIME NOT NULL,
  end_time        TIME NOT NULL,
  target_donors   INT UNSIGNED DEFAULT 0,
  contact_phone   VARCHAR(15),
  cover_image     VARCHAR(255),
  auto_group_chat TINYINT(1) NOT NULL DEFAULT 1,
  status          ENUM('pending','published','ongoing','completed','rejected','cancelled') NOT NULL DEFAULT 'pending',
  reviewed_by     BIGINT UNSIGNED NULL,
  reviewed_at     DATETIME NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NULL,
  deleted_at      DATETIME NULL,
  INDEX idx_bc_status (status),
  INDEX idx_bc_city   (city_id),
  FOREIGN KEY (organizer_id) REFERENCES users(id),
  FOREIGN KEY (city_id)      REFERENCES cities(id)
) ENGINE=InnoDB;

CREATE TABLE critical_blood_requests (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  requester_id  BIGINT UNSIGNED NOT NULL,
  patient_name  VARCHAR(120),
  blood_group   ENUM('A+','A-','B+','B-','O+','O-','AB+','AB-') NOT NULL,
  units_needed  INT UNSIGNED NOT NULL DEFAULT 1,
  -- How hard the administrator queue and the request card should shout. Added
  -- by migration 2026_08_18.
  priority      ENUM('urgent','high','normal') NOT NULL DEFAULT 'normal',
  hospital      VARCHAR(160) NOT NULL,
  -- Street address of the hospital. Added by migration 2026_08_18.
  address       VARCHAR(255) NULL,
  -- "Ward 12, Bed 4". Free text, optional. Added by migration 2026_08_18.
  ward          VARCHAR(60) NULL,
  city_id       INT UNSIGNED NOT NULL,
  needed_by     DATETIME NOT NULL,
  contact_phone VARCHAR(15) NOT NULL,
  notes         TEXT,
  status        ENUM('pending','published','fulfilled','expired','rejected') NOT NULL DEFAULT 'pending',
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NULL,
  deleted_at    DATETIME NULL,
  INDEX idx_cbr_group (blood_group),
  FOREIGN KEY (requester_id) REFERENCES users(id),
  FOREIGN KEY (city_id)      REFERENCES cities(id)
) ENGINE=InnoDB;

CREATE TABLE screening_questions (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  campaign_id   BIGINT UNSIGNED NULL,
  question      VARCHAR(255) NOT NULL,
  answer_type   ENUM('yes_no','number','text') NOT NULL DEFAULT 'yes_no',
  disqualifying_answer VARCHAR(40),
  sort_order    INT UNSIGNED DEFAULT 0,
  is_default    TINYINT(1) NOT NULL DEFAULT 0,
  deleted_at    DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE screening_responses (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  campaign_id  BIGINT UNSIGNED NULL,
  critical_request_id BIGINT UNSIGNED NULL,
  donor_id     BIGINT UNSIGNED NOT NULL,
  answers_json JSON NOT NULL,
  result       ENUM('eligible','ineligible','deferred') NOT NULL,
  reason       VARCHAR(255),
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (donor_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE blood_donation_records (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  donor_id    BIGINT UNSIGNED NOT NULL,
  campaign_id BIGINT UNSIGNED NULL,
  donated_at  DATE NOT NULL,
  units       DECIMAL(4,2) NOT NULL DEFAULT 1,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  deleted_at  DATETIME NULL,
  FOREIGN KEY (donor_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- A camp's published outcome. Units are counted from
-- blood_donation_records, so only the summary is stored. Added 2026-10.
CREATE TABLE blood_impacts (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  campaign_id  BIGINT UNSIGNED NOT NULL UNIQUE,
  summary      TEXT NOT NULL,
  published_at DATETIME NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NULL,
  FOREIGN KEY (campaign_id) REFERENCES blood_campaigns(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- MEMBER 4: REUSE ----------
CREATE TABLE item_categories (
  id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE reuse_items (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  donor_id     BIGINT UNSIGNED NOT NULL,
  category_id  INT UNSIGNED NOT NULL,
  title        VARCHAR(160) NOT NULL,
  description  TEXT NOT NULL,
  item_condition ENUM('new','good','fair','usable') NOT NULL DEFAULT 'good',
  quantity     INT UNSIGNED NOT NULL DEFAULT 1,
  city_id      INT UNSIGNED NOT NULL,
  pickup_note  VARCHAR(255),
  -- The donor handed the choice of recipient to an administrator. 2026-10.
  admin_selects TINYINT(1) NOT NULL DEFAULT 0,
  -- 'pending' is the default: a listing waits for an administrator before the
  -- public sees it, like every other post on the platform. 'rejected' is the
  -- refusal. Both added by migration 2026_08_18.
  status       ENUM('pending','available','reserved','donated','removed','rejected')
               NOT NULL DEFAULT 'pending',
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NULL,
  deleted_at   DATETIME NULL,
  INDEX idx_ri_status   (status),
  INDEX idx_ri_category (category_id),
  INDEX idx_ri_city     (city_id),
  FOREIGN KEY (donor_id)    REFERENCES users(id),
  FOREIGN KEY (category_id) REFERENCES item_categories(id),
  FOREIGN KEY (city_id)     REFERENCES cities(id)
) ENGINE=InnoDB;

CREATE TABLE item_images (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  item_id    BIGINT UNSIGNED NOT NULL,
  file_path  VARCHAR(255) NOT NULL,
  is_primary TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (item_id) REFERENCES reuse_items(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE gs_verifications (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     BIGINT UNSIGNED NOT NULL,
  letter_path VARCHAR(255) NOT NULL,
  gn_division VARCHAR(120),
  status      ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  valid_until DATE NULL,
  reviewed_by BIGINT UNSIGNED NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  deleted_at  DATETIME NULL,
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE item_requests (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  item_id      BIGINT UNSIGNED NOT NULL,
  requester_id BIGINT UNSIGNED NOT NULL,
  reason       TEXT,
  is_disaster_affected TINYINT(1) NOT NULL DEFAULT 0,
  gs_verification_id BIGINT UNSIGNED NULL,
  financial_statement_path VARCHAR(255),
  status       ENUM('pending','selected','rejected','withdrawn') NOT NULL DEFAULT 'pending',
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NULL,
  deleted_at   DATETIME NULL,
  UNIQUE KEY uq_item_requester (item_id, requester_id),
  FOREIGN KEY (item_id)      REFERENCES reuse_items(id) ON DELETE CASCADE,
  FOREIGN KEY (requester_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE distribution_cooldowns (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id       BIGINT UNSIGNED NOT NULL,
  category_id   INT UNSIGNED NOT NULL,
  received_at   DATETIME NOT NULL,
  cooldown_until DATETIME NOT NULL,
  INDEX idx_cooldown_user (user_id),
  FOREIGN KEY (user_id)     REFERENCES users(id),
  FOREIGN KEY (category_id) REFERENCES item_categories(id)
) ENGINE=InnoDB;

CREATE TABLE reuse_feedback (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  item_id      BIGINT UNSIGNED NOT NULL,
  recipient_id BIGINT UNSIGNED NOT NULL,
  rating       TINYINT UNSIGNED NOT NULL,
  comment      TEXT,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  deleted_at   DATETIME NULL,
  FOREIGN KEY (item_id)      REFERENCES reuse_items(id) ON DELETE CASCADE,
  FOREIGN KEY (recipient_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- ---------- CHAT ----------
CREATE TABLE conversations (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type       ENUM('direct','group') NOT NULL DEFAULT 'direct',
  title      VARCHAR(160),
  context_type ENUM('cleanup','donation','blood','reuse') NULL,
  context_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE conversation_members (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  conversation_id BIGINT UNSIGNED NOT NULL,
  user_id         BIGINT UNSIGNED NOT NULL,
  last_read_at    DATETIME NULL,
  joined_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_conv_user (conversation_id, user_id),
  FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)         REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE messages (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  conversation_id BIGINT UNSIGNED NOT NULL,
  sender_id       BIGINT UNSIGNED NOT NULL,
  body            TEXT,
  message_type    ENUM('text','image','audio','file') NOT NULL DEFAULT 'text',
  attachment_path VARCHAR(255),
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  deleted_at      DATETIME NULL,
  INDEX idx_msg_conv (conversation_id, created_at),
  FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
  FOREIGN KEY (sender_id)       REFERENCES users(id)
) ENGINE=InnoDB;

-- ---------- SYSTEM ----------
CREATE TABLE notifications (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     BIGINT UNSIGNED NOT NULL,
  title       VARCHAR(160) NOT NULL,
  body        VARCHAR(500),
  category    ENUM('campaign','donation','volunteer','verification','blood','system') NOT NULL DEFAULT 'system',
  link        VARCHAR(255),
  read_at     DATETIME NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_notif_user (user_id, read_at),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reports (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reporter_id   BIGINT UNSIGNED NOT NULL,
  content_type  ENUM('user','cleanup_event','donation_request','blood_campaign','reuse_item','message') NOT NULL,
  content_id    BIGINT UNSIGNED NOT NULL,
  reason        VARCHAR(120) NOT NULL,
  details       TEXT,
  status        ENUM('open','reviewing','resolved','dismissed') NOT NULL DEFAULT 'open',
  handled_by    BIGINT UNSIGNED NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_report_content (content_type, content_id),
  FOREIGN KEY (reporter_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- `address` and `description` added 2026-09-18 by
-- migrations/2026_09_18_add_details_and_photos_to_dengue.sql. A district is
-- 25 rows wide and does not say which lane to go and look at; the description
-- is what the reporter saw. Both nullable - an alert read off a ministry
-- figure has neither.
CREATE TABLE dengue_risk_districts (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  district_id INT UNSIGNED NOT NULL,
  risk_level  ENUM('low','medium','high') NOT NULL DEFAULT 'high',
  address     VARCHAR(255) NULL,
  description TEXT NULL,
  -- The cleanup an administrator recommends for the district. 2026-10.
  recommendation TEXT NULL,
  case_count  INT UNSIGNED,
  source_file VARCHAR(255),
  reported_on DATE NOT NULL,
  added_by    BIGINT UNSIGNED NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (district_id) REFERENCES districts(id)
) ENGINE=InnoDB;

-- Photos of one alert. Same shape as item_images with the key repointed: no
-- `updated_at`, so Model::update() cannot be used on it, and no `is_primary` -
-- the list shows the first photo and the alert shows them all.
CREATE TABLE dengue_alert_images (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  alert_id   BIGINT UNSIGNED NOT NULL,
  file_path  VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (alert_id) REFERENCES dengue_risk_districts(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE announcements (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title      VARCHAR(160) NOT NULL,
  body       TEXT NOT NULL,
  audience   ENUM('all','community','organization','grama_niladhari','blood_bank') NOT NULL DEFAULT 'all',
  published_at DATETIME NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    BIGINT UNSIGNED NULL,
  action     VARCHAR(120) NOT NULL,
  entity     VARCHAR(60),
  entity_id  BIGINT UNSIGNED NULL,
  ip_address VARCHAR(45),
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_audit_user (user_id, created_at)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;


-- ############################################################
-- PART 2 - SEED DATA (seeds/seed.sql)
-- ############################################################

USE togetherthrives;

INSERT INTO districts (name, province) VALUES
('Colombo','Western'),('Gampaha','Western'),('Kalutara','Western'),
('Kandy','Central'),('Matale','Central'),('Nuwara Eliya','Central'),
('Galle','Southern'),('Matara','Southern'),('Hambantota','Southern'),
('Jaffna','Northern'),('Kilinochchi','Northern'),('Mannar','Northern'),
('Vavuniya','Northern'),('Mullaitivu','Northern'),
('Batticaloa','Eastern'),('Ampara','Eastern'),('Trincomalee','Eastern'),
('Kurunegala','North Western'),('Puttalam','North Western'),
('Anuradhapura','North Central'),('Polonnaruwa','North Central'),
('Badulla','Uva'),('Monaragala','Uva'),
('Ratnapura','Sabaragamuwa'),('Kegalle','Sabaragamuwa');

-- One row per district, named after it.
--
-- This table used to hold 37 sub-district cities, and only 13 of the 25
-- districts had any - a donor in Mannar had nothing to pick. The group could
-- not list every city in the country, so every form asks for a DISTRICT now.
-- schema.sql is frozen and six tables carry a NOT NULL `city_id` foreign key,
-- so the column stays; what changed is that `cities` now mirrors `districts`
-- one for one. Existing databases are converted by
-- migrations/2026_08_27_districts_replace_cities.sql.
INSERT INTO cities (district_id, name)
SELECT id, name FROM districts ORDER BY id;

INSERT INTO item_categories (name) VALUES
('Furniture'),('Home Appliances'),('Electronics'),('Clothing'),
('Books'),('Baby & Kids'),('Sports'),('Medical Equipment'),
('Kitchenware'),('Stationery'),('Other');

-- Default medical screening questions (campaign_id NULL = global defaults)
INSERT INTO screening_questions (campaign_id, question, answer_type, disqualifying_answer, sort_order, is_default) VALUES
(NULL,'Are you between 18 and 60 years of age?','yes_no','no',1,1),
(NULL,'Is your body weight at least 50 kg?','yes_no','no',2,1),
(NULL,'Have you donated blood within the last 4 months?','yes_no','yes',3,1),
(NULL,'Do you currently have a fever, cough or infection?','yes_no','yes',4,1),
(NULL,'Are you currently taking antibiotics?','yes_no','yes',5,1),
(NULL,'Have you had surgery in the past 6 months?','yes_no','yes',6,1),
(NULL,'Do you have diabetes, heart disease or high blood pressure under treatment?','yes_no','yes',7,1),
(NULL,'Have you consumed alcohol in the last 24 hours?','yes_no','yes',8,1);

-- ---------------------------------------------------------------------------
-- Demo accounts - one per role, plus a second community member.
--
-- All six arrive ACTIVE and already admin-verified, so a fresh machine can be
-- demonstrated straight after the import with no clicking through the approval
-- queue. The same list is shown on the sign-in page (see AuthController's
-- DEMO_ACCOUNTS const); keep the two in step if you change an email here.
--
-- Password: Password@123 for ALL SIX, the admin included (2026-09-13). They were
-- two passwords before and the one that differed was the admin's, which is the
-- account a demo starts on.
-- Regenerate a hash with: php -r "echo password_hash('YourPassword', PASSWORD_DEFAULT);"
--
-- IDs are explicit because organizations / grama_niladharis / blood_banks below
-- reference them by user_id, and an auto-increment would not be reproducible.
--
-- document_path / nic_document_path stay NULL on purpose. The real registrations
-- uploaded PDFs that exist on one laptop only; a path pointing at a missing file
-- would 404 through FileController, and NULL renders as "not submitted" instead.
-- ---------------------------------------------------------------------------
-- `city_id` is a DISTRICT since 2026-08-27 - `cities` holds one row per district.
-- The first community member was city 4, which used to be Nugegoda and is now
-- the fourth district (Kandy); they are Colombo like the rest of the seed, so
-- city 1.
--
-- Three of the six were renamed on 2026-09-13 and every address moved from .lk
-- to .com. The accounts, the ids and the profile rows are otherwise the same
-- six; nothing else in the tree keys on a name or an address except
-- AuthController::DEMO_ACCOUNTS, which is kept in step.
INSERT INTO users (id, full_name, email, phone, nic, password_hash, role, status, city_id, blood_group, email_verified_at) VALUES
(1,'Platform Super Admin','admin@togetherthrives.com','0771234567',NULL,
   '$2y$10$yQg5hW5a/tbJ4HHBzGTdFugVTOZ/GpdE5mKMjBf4XdlELGQK7CgFm','admin','active',1,NULL,NOW()),
(2,'Hope Foundation Lanka','hope@test.com','0114455667',NULL,
   '$2y$10$tGA9UlCcB5Kq6UMYv/wUCuTzseJrdzBZfLaxGahX2.t5MK4szv2YO','organization','active',1,NULL,NOW()),
(3,'Ajmal Riyaz','ajmal@test.com','0712223344','198512345V',
   '$2y$10$9600zNO1Va3aO2g4bTx4NuVzyYTq5rpRJBqKpaYs.D8KII63cATCu','grama_niladhari','active',1,NULL,NOW()),
(4,'National Blood Bank Colombo','bank@test.com','0119876543',NULL,
   '$2y$10$deWox8Efs44hU6d7St9R4OzrbV2vViZxbxeYFZit18yU/Mp63GKxG','blood_bank','active',1,NULL,NOW()),
(5,'Keerthy Ganesh','keerthy@test.com','0776665544','199234567V',
   '$2y$10$PyyrT2oObGzGHGLEZoAcz.ic5z43B26WtCkN1bKTek0vkzSZmvzMe','community','active',1,'O+',NOW()),
(6,'Janindu Perera','janindu@test.com','0773334455','199645678V',
   '$2y$10$xkQdocCzCyIpHjHj7JkuhuEtYOHi6GQglQp27WlhskwSH8QEl4EEG','community','active',1,'B+',NOW());

-- Role profiles.  verified_by = 1 is the Platform Super Admin above.
INSERT INTO organizations (user_id, org_name, reg_number, org_type, address, city_id, website, description, verified_at, verified_by)
VALUES (2,'Hope Foundation Lanka','NGO/2019/4471','non_profit','114 Galle Road, Colombo 03',1,
        'https://hope.lk','We coordinate disaster relief across the Western Province.',NOW(),1);

INSERT INTO grama_niladharis (user_id, gn_division, division_code, ds_division, district_id, office_phone, verified_at, verified_by)
VALUES (3,'Kirulapone North','GN/COL/0421','Thimbirigasyaya',1,'0712223344',NOW(),1);

INSERT INTO blood_banks (user_id, bank_name, license_no, hospital_name, address, city_id, hotline, verified_at)
VALUES (4,'National Blood Bank Colombo','BB/2020/117','National Hospital of Sri Lanka',
        'Elvitigala Mawatha, Narahenpita, Colombo 05',1,'0119876543',NOW());

-- ============================================================
-- PART 3  Demo content (added 2026-12-18, user decision)
-- ============================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

INSERT INTO organizations (id, user_id, org_name, reg_number, org_type, address, city_id, website, description, logo_path, document_path, verified_at, verified_by, created_at, updated_at, deleted_at) VALUES
(2,3,'Kirulapone North GN Division Office','GN/COL/0421','community_group',NULL,1,NULL,'Cleanup and volunteering campaigns hosted by this Grama Niladhari division.',NULL,NULL,TIMESTAMP(CURDATE() + INTERVAL -54 DAY, '12:17:38'),NULL,TIMESTAMP(CURDATE() + INTERVAL -14 DAY, '12:17:38'),NULL,NULL);

INSERT INTO cleanup_events (id, organization_id, disaster_report_id, title, description, category, event_date, event_end_date, start_time, end_time, meeting_point, city_id, volunteer_limit, equipment_provided, safety_guidelines, waste_plan, cover_image, auto_group_chat, status, cancel_reason, gn_confirmed_by, gn_confirmed_at, created_at, updated_at, deleted_at) VALUES
(1,1,NULL,'Kirulapone Canal Flood Debris Cleanup','Two days of clearing mud, plastic and broken timber from the canal banks and the lanes beside them after the flooding. We will work house by house with the families who live there.','disaster_relief',(CURDATE() + INTERVAL -23 DAY),(CURDATE() + INTERVAL -22 DAY),'07:30:00','13:00:00','Kirulapone Junction bus stop',1,40,'Gloves, rakes, shovels, sacks and drinking water','Wear closed shoes and long trousers. Do not enter the canal. Report any cut at once - first aid is at the meeting point.','Plastic is bagged separately for recycling. Mud and timber go to the CMC truck at the junction at 12:30 each day.','events/demo-event-1.jpg',1,'completed',NULL,3,TIMESTAMP(CURDATE() + INTERVAL -25 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -26 DAY, '12:17:38'),NULL,NULL),
(2,1,NULL,'Mount Lavinia Beach Cleanup','A morning on the beach between the hotel and the railway station, picking up plastic, fishing line and glass before the holiday season.','beach',(CURDATE() + INTERVAL 9 DAY),NULL,'06:30:00','10:00:00','Mount Lavinia railway station, sea side',1,60,'Gloves, sacks and drinking water','Keep out of the water. Children under 16 must come with an adult. Hand any syringe or sharp object to a team leader instead of picking it up.','Sorted into plastic, glass and general waste and collected by the Dehiwala-Mount Lavinia council.','events/demo-event-2.jpg',1,'published',NULL,3,TIMESTAMP(CURDATE() + INTERVAL -17 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -19 DAY, '12:17:38'),NULL,NULL),
(3,2,NULL,'Dengue Breeding Site Clearance - Kirulapone North','Our division has had 46 dengue cases this month. We will go garden to garden clearing blocked drains, coconut shells, tyres and anything else that holds water.','dengue',(CURDATE() + INTERVAL 3 DAY),NULL,'08:00:00','12:00:00','Kirulapone North GN office',1,25,'Gloves, garbage bags and larvicide (applied by the PHI only)','Use the mosquito repellent provided. Do not handle larvicide - the PHI team does that.','Collected containers go to the CMC compactor at 12:00.','events/demo-event-3.jpg',1,'published',NULL,NULL,NULL,TIMESTAMP(CURDATE() + INTERVAL -18 DAY, '12:17:38'),NULL,NULL),
(4,1,NULL,'Beira Lake Shoreline Cleanup','Clearing floating plastic and litter from the walkway along Beira Lake, working from the Seema Malaka end towards Gangaramaya.','urban',(CURDATE() + INTERVAL 6 DAY),NULL,'07:00:00','11:00:00','Seema Malaka entrance',1,30,'Gloves, litter pickers and sacks','Stay on the walkway. Nobody goes onto the lake.','Bagged waste is collected by the CMC from the walkway entrance.','events/demo-event-4.jpg',1,'draft',NULL,NULL,NULL,TIMESTAMP(CURDATE() + INTERVAL -15 DAY, '12:17:38'),NULL,NULL),
(5,1,NULL,'Galle Face Green Plastic Sweep','An evening sweep of Galle Face Green after the weekend crowds.','urban',(CURDATE() + INTERVAL -8 DAY),NULL,'16:00:00','18:30:00','Galle Face Hotel end of the green',1,50,'Gloves and sacks','Stay off the promenade wall.',NULL,'events/demo-event-5.jpg',1,'cancelled','The date clashes with a municipal event at the venue. Please choose another weekend and resubmit.',NULL,NULL,TIMESTAMP(CURDATE() + INTERVAL -21 DAY, '12:17:38'),NULL,NULL),
(6,1,NULL,'Hikkaduwa Beach and Reef Cleanup','Plastic and fishing nets wash up on Hikkaduwa beach after every monsoon and tangle on the reef. We will clear the beach from the bus stand to Narigama and sort what we collect so the recyclable plastic goes to a recycler, not the landfill.','beach',(CURDATE() + INTERVAL 10 DAY),NULL,'06:30:00','10:30:00','Hikkaduwa bus stand, beach side',7,80,'Gloves, sacks, sorting bins and drinking water','Wear a cap and closed shoes. Keep out of the water. Children under 16 must come with an adult.','Sorted into plastic, glass, nets and general waste. Plastic goes to the Galle recycling centre; the rest is collected by the Hikkaduwa Urban Council.','events/demo-event-6.jpg',1,'published',NULL,NULL,NULL,TIMESTAMP(CURDATE() + INTERVAL -6 DAY, '10:20:00'),TIMESTAMP(CURDATE() + INTERVAL -5 DAY, '09:00:00'),NULL),
(7,1,NULL,'Kelani River Bank Cleanup - Wattala','The floods left plastic, clothes and broken furniture caught in the trees along the Kelani river at Wattala. We will work along the bank behind the Hendala bridge and bag what can be carried out.','river',(CURDATE() + INTERVAL 17 DAY),(CURDATE() + INTERVAL 18 DAY),'07:00:00','12:00:00','Hendala bridge, Wattala side',2,50,'Gloves, rakes, sacks and drinking water','Stay on the bank and never step into the river. Wear long trousers and closed shoes.','Bagged waste is taken by the Wattala-Mabola Urban Council truck at noon each day.','events/demo-event-7.jpg',1,'published',NULL,NULL,NULL,TIMESTAMP(CURDATE() + INTERVAL -4 DAY, '15:40:00'),TIMESTAMP(CURDATE() + INTERVAL -3 DAY, '11:00:00'),NULL),
(8,2,NULL,'Kirulapone Drain Desilting Day','The side drains on Siripala Lane and Canal Road are still full of silt from the flood, and water stands in them for days. Residents and volunteers will clear them together, lane by lane, before the next rain.','urban',(CURDATE() + INTERVAL 5 DAY),NULL,'07:30:00','11:30:00','Kirulapone North GN office',1,30,'Shovels, buckets, gloves and boots in common sizes','Wear boots. Wash your hands before eating. Do not lift drain covers alone.','Silt is piled at the lane ends and removed by the CMC tractor the same afternoon.','events/demo-event-8.jpg',1,'published',NULL,3,TIMESTAMP(CURDATE() + INTERVAL -2 DAY, '09:30:00'),TIMESTAMP(CURDATE() + INTERVAL -3 DAY, '08:15:00'),TIMESTAMP(CURDATE() + INTERVAL -2 DAY, '09:30:00'),NULL);

INSERT INTO cleanup_priorities (id, gn_user_id, city_id, area, reason, urgency, status, created_at, updated_at, deleted_at) VALUES
(1,3,1,'Drain behind Kirulapone Public Market','The drain is blocked with market waste and has standing water. Three dengue cases this month came from the houses beside it.','high','open',TIMESTAMP(CURDATE() + INTERVAL -18 DAY, '12:17:38'),NULL,NULL),
(2,3,1,'Vacant land on Pamankada Lane','An empty plot that people have been using as a dump. Old tyres and containers hold rain water.','medium','open',TIMESTAMP(CURDATE() + INTERVAL -24 DAY, '12:17:38'),NULL,NULL),
(3,3,1,'Kirulapone canal banks','Flood debris along both banks after the overflow.','high','addressed',TIMESTAMP(CURDATE() + INTERVAL -27 DAY, '12:17:38'),NULL,NULL),
(4,3,1,'Side drains on Siripala Lane','Silt from the flood is still in the drains and water stands for days, which is breeding mosquitoes.','high','addressed',TIMESTAMP(CURDATE() + INTERVAL -6 DAY, '09:00:00'),TIMESTAMP(CURDATE() + INTERVAL -3 DAY, '08:15:00'),NULL);

INSERT INTO event_registrations (id, event_id, user_id, emergency_contact_name, emergency_contact_phone, skills, attend_dates, status, work_area_id, created_at, updated_at, deleted_at) VALUES
(1,1,5,'Ganesh Kumar','0771122334','First aid, Tamil and Sinhala',CONCAT_WS(',',(CURDATE() + INTERVAL -23 DAY),(CURDATE() + INTERVAL -22 DAY)),'confirmed',1,TIMESTAMP(CURDATE() + INTERVAL -25 DAY, '12:17:38'),NULL,NULL),
(2,1,6,'Sunethra Perera','0712233445','Can drive a three-wheeler for supplies',(CURDATE() + INTERVAL -23 DAY),'confirmed',2,TIMESTAMP(CURDATE() + INTERVAL -25 DAY, '12:17:38'),NULL,NULL),
(3,2,5,'Ganesh Kumar','0771122334','First aid',NULL,'confirmed',NULL,TIMESTAMP(CURDATE() + INTERVAL -16 DAY, '12:17:38'),NULL,NULL),
(4,2,6,'Sunethra Perera','0712233445','Photography',NULL,'pending',NULL,TIMESTAMP(CURDATE() + INTERVAL -15 DAY, '12:17:38'),NULL,NULL),
(5,3,6,'Sunethra Perera','0712233445','Knows every lane in the division',NULL,'confirmed',NULL,TIMESTAMP(CURDATE() + INTERVAL -17 DAY, '12:17:38'),NULL,NULL),
(6,6,5,'Ganesh Kumar','0771122334','Swimming, first aid',NULL,'pending',NULL,TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '19:05:00'),NULL,NULL),
(7,8,6,'Sunethra Perera','0712233445','Lives on Siripala Lane, knows where the drains block',NULL,'confirmed',NULL,TIMESTAMP(CURDATE() + INTERVAL -2 DAY, '17:45:00'),TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '08:10:00'),NULL);

INSERT INTO attendance (id, registration_id, checked_in_at, checked_out_at, marked_by, created_at) VALUES
(1,1,TIMESTAMP(CURDATE() + INTERVAL -23 DAY, '07:25:00'),TIMESTAMP(CURDATE() + INTERVAL -23 DAY, '13:05:00'),2,TIMESTAMP(CURDATE() + INTERVAL -23 DAY, '07:25:00')),
(2,2,TIMESTAMP(CURDATE() + INTERVAL -23 DAY, '07:40:00'),TIMESTAMP(CURDATE() + INTERVAL -23 DAY, '12:50:00'),2,TIMESTAMP(CURDATE() + INTERVAL -23 DAY, '07:40:00'));

INSERT INTO work_areas (id, event_id, name, team_leader_id, created_at, deleted_at) VALUES
(1,1,'Canal Road - north bank',NULL,TIMESTAMP(CURDATE() + INTERVAL -24 DAY, '12:17:38'),NULL),
(2,1,'Siripala Lane houses',NULL,TIMESTAMP(CURDATE() + INTERVAL -24 DAY, '12:17:38'),NULL);

INSERT INTO event_feedback (id, event_id, user_id, rating, safety_rating, comment, is_anonymous, created_at, deleted_at) VALUES
(1,1,5,5,5,'Very well organised. The team leaders knew exactly which houses needed help first.',0,TIMESTAMP(CURDATE() + INTERVAL -20 DAY, '12:17:38'),NULL),
(2,1,6,4,4,'Good work, but we ran short of sacks in the second hour.',0,TIMESTAMP(CURDATE() + INTERVAL -20 DAY, '12:17:38'),NULL);

INSERT INTO certificates (id, user_id, event_id, campaign_id, certificate_no, file_path, issued_at) VALUES
(1,5,1,NULL,'TT-CL-1-5',NULL,TIMESTAMP(CURDATE() + INTERVAL -20 DAY, '12:17:38')),
(2,6,1,NULL,'TT-CL-1-6',NULL,TIMESTAMP(CURDATE() + INTERVAL -19 DAY, '12:17:38')),
(3,5,NULL,1,'TT-BD-1-5',NULL,TIMESTAMP(CURDATE() + INTERVAL -31 DAY, '12:17:38'));

INSERT INTO waste_records (id, event_id, description, waste_type, quantity_kg, disposal_status, created_at, deleted_at) VALUES
(1,1,'38 sacks of plastic bottles and polythene from the canal bank, handed to the Kirulapone recycling centre.',NULL,NULL,'disposed',TIMESTAMP(CURDATE() + INTERVAL -23 DAY, '13:10:00'),NULL),
(2,1,'Waterlogged furniture, mattresses and broken timber from eleven houses, piled at the junction for the CMC truck.',NULL,NULL,'scheduled',TIMESTAMP(CURDATE() + INTERVAL -22 DAY, '13:15:00'),NULL);

INSERT INTO waste_record_images (id, waste_record_id, file_path, created_at) VALUES
(1,1,'waste/demo-waste-1.jpg',TIMESTAMP(CURDATE() + INTERVAL -23 DAY, '13:10:00')),
(2,2,'waste/demo-waste-2.jpg',TIMESTAMP(CURDATE() + INTERVAL -22 DAY, '13:15:00'));

INSERT INTO event_photos (id, event_id, file_path, photo_type, created_at) VALUES
(1,1,'events/demo-photo-1.jpg','before',TIMESTAMP(CURDATE() + INTERVAL -23 DAY, '12:17:38')),
(2,1,'events/demo-photo-2.jpg','during',TIMESTAMP(CURDATE() + INTERVAL -23 DAY, '12:17:38')),
(3,1,'events/demo-photo-3.jpg','after',TIMESTAMP(CURDATE() + INTERVAL -22 DAY, '12:17:38'));

INSERT INTO cleanup_impacts (id, event_id, volunteers_attended, total_waste_kg, summary, published_at, created_at) VALUES
(1,1,2,0.00,'Over two mornings the team cleared both banks of the canal from the junction to the Siripala Lane bridge and helped eleven families carry ruined furniture out of their homes. The plastic has gone for recycling; the CMC is collecting the rest this week. Thank you to everyone who came.',TIMESTAMP(CURDATE() + INTERVAL -21 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -21 DAY, '12:17:38'));

INSERT INTO blood_campaigns (id, organizer_id, organizer_type, title, description, venue, address, city_id, campaign_date, campaign_end_date, start_time, end_time, target_donors, contact_phone, cover_image, auto_group_chat, status, reviewed_by, reviewed_at, created_at, updated_at, deleted_at) VALUES
(1,4,'blood_bank','Monthly Blood Drive - National Blood Centre','Our regular monthly drive. Stocks of O and B groups are low after the flood season.','National Blood Centre','Elvitigala Mawatha, Narahenpita, Colombo 05',1,(CURDATE() + INTERVAL -34 DAY),NULL,'08:30:00','15:30:00',80,'0119876543',NULL,1,'completed',1,TIMESTAMP(CURDATE() + INTERVAL -41 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -42 DAY, '12:17:38'),NULL,NULL),
(2,4,'blood_bank','Christmas Blood Donation Camp - Narahenpita','A two-day camp before the holidays, when hospital demand is at its highest and regular donors are away.','National Blood Centre, main hall','Elvitigala Mawatha, Narahenpita, Colombo 05',1,(CURDATE() + INTERVAL 0 DAY),(CURDATE() + INTERVAL 1 DAY),'08:30:00','16:00:00',150,'0119876543',NULL,1,'published',1,TIMESTAMP(CURDATE() + INTERVAL -18 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -19 DAY, '12:17:38'),NULL,NULL),
(3,2,'organization','Hope Foundation Community Blood Camp - Wellawatte','Organised with the National Blood Centre, whose staff will run the screening and collection.','Ramakrishna Mission Hall','40 Ramakrishna Road, Wellawatte, Colombo 06',1,(CURDATE() + INTERVAL 12 DAY),NULL,'09:00:00','14:00:00',60,'0114455667',NULL,1,'published',1,TIMESTAMP(CURDATE() + INTERVAL -20 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -21 DAY, '12:17:38'),NULL,NULL),
(4,3,'organization','Kirulapone North Blood Camp','A first blood camp for the division, held at the community hall with a mobile team from the National Blood Centre.','Kirulapone Community Hall','Siripala Lane, Kirulapone, Colombo 06',1,(CURDATE() + INTERVAL 11 DAY),NULL,'09:00:00','13:00:00',40,'0712223344',NULL,1,'pending',NULL,NULL,TIMESTAMP(CURDATE() + INTERVAL -15 DAY, '12:17:38'),NULL,NULL),
(5,4,'blood_bank','Mobile Blood Camp - Colombo Fort','Mobile bus outside the railway station for office workers.','Colombo Fort railway station','Olcott Mawatha, Colombo 11',1,(CURDATE() + INTERVAL -9 DAY),NULL,'10:00:00','15:00:00',50,'0119876543',NULL,1,'rejected',1,TIMESTAMP(CURDATE() + INTERVAL -16 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -17 DAY, '12:17:38'),NULL,NULL),
(6,4,'blood_bank','Kandy General Hospital Blood Camp','A one-day camp at the hospital auditorium. The hospital blood bank is short of A and O groups before the festive season.','Kandy General Hospital auditorium','William Gopallawa Mawatha, Kandy',4,(CURDATE() + INTERVAL 15 DAY),NULL,'08:30:00','15:00:00',100,'0119876543',NULL,1,'published',1,TIMESTAMP(CURDATE() + INTERVAL -3 DAY, '10:00:00'),TIMESTAMP(CURDATE() + INTERVAL -4 DAY, '14:00:00'),NULL,NULL),
(7,4,'blood_bank','New Year Blood Drive - Maharagama','Start the year by giving blood. Staff from the National Blood Centre will run the camp at the Maharagama Youth Centre.','Maharagama Youth Centre','High Level Road, Maharagama',1,(CURDATE() + INTERVAL 22 DAY),NULL,'09:00:00','16:00:00',120,'0119876543',NULL,1,'published',1,TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '11:30:00'),TIMESTAMP(CURDATE() + INTERVAL -2 DAY, '09:45:00'),NULL,NULL),
(8,2,'organization','Hope Foundation Blood Camp - Hikkaduwa','Held with the Karapitiya Teaching Hospital blood bank, on the same weekend as our beach cleanup so volunteers can do both.','Hikkaduwa Community Centre','Galle Road, Hikkaduwa',7,(CURDATE() + INTERVAL 11 DAY),NULL,'09:00:00','14:00:00',50,'0114455667',NULL,1,'pending',NULL,NULL,TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '16:20:00'),NULL,NULL);

INSERT INTO blood_impacts (id, campaign_id, summary, published_at, created_at, updated_at) VALUES
(1,1,'Thank you to every donor who came. The units collected went straight to the National Hospital and Lady Ridgeway, where O and B stocks had fallen below a week\'s supply.',TIMESTAMP(CURDATE() + INTERVAL -32 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -32 DAY, '12:17:38'),NULL);

INSERT INTO critical_blood_requests (id, requester_id, patient_name, blood_group, units_needed, priority, hospital, address, ward, city_id, needed_by, contact_phone, notes, status, created_at, updated_at, deleted_at) VALUES
(1,4,'Nimali Jayasinghe','B+',2,'urgent','National Hospital of Sri Lanka','Regent Street, Colombo 10','Ward 44, ICU',1,TIMESTAMP(CURDATE() + INTERVAL 2 DAY, '12:00:00'),'0119876543','Post-surgery bleeding. Donors please come to the blood bank counter and give the patient\'s name.','published',TIMESTAMP(CURDATE() + INTERVAL -15 DAY, '12:17:38'),NULL,NULL),
(2,2,'Rizwan Mohamed','O-',4,'high','Lady Ridgeway Hospital for Children','Dr Danister de Silva Mawatha, Colombo 08','Ward 3',1,TIMESTAMP(CURDATE() + INTERVAL 5 DAY, '10:00:00'),'0114455667','Seven-year-old with thalassaemia who needs a scheduled transfusion.','published',TIMESTAMP(CURDATE() + INTERVAL -16 DAY, '12:17:38'),NULL,NULL),
(3,4,'Suresh Rajapaksha','B+',1,'normal','Colombo South Teaching Hospital','Kalubowila, Dehiwala','Ward 12',1,TIMESTAMP(CURDATE() + INTERVAL -142 DAY, '12:17:38'),'0119876543','Planned knee surgery.','fulfilled',TIMESTAMP(CURDATE() + INTERVAL -147 DAY, '12:17:38'),NULL,NULL),
(4,2,'Fathima Nazeer','AB+',2,'high','Castle Street Hospital for Women','Castle Street, Colombo 08','Ward 7',1,TIMESTAMP(CURDATE() + INTERVAL 4 DAY, '09:00:00'),'0114455667','Caesarean delivery planned for this week.','pending',TIMESTAMP(CURDATE() + INTERVAL -14 DAY, '09:17:38'),NULL,NULL),
(5,4,'Kamal Wickramasinghe','A+',3,'urgent','Teaching Hospital Karapitiya','Karapitiya, Galle','Ward 18, Surgical ICU',7,TIMESTAMP(CURDATE() + INTERVAL 1 DAY, '18:00:00'),'0119876543','Road accident patient in surgery. Please go straight to the hospital blood bank and mention the patient name.','published',TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '07:40:00'),NULL,NULL),
(6,2,'Sanduni Herath','O+',2,'high','National Hospital Kandy','William Gopallawa Mawatha, Kandy','Ward 9',4,TIMESTAMP(CURDATE() + INTERVAL 3 DAY, '10:00:00'),'0114455667','Twelve-year-old girl with dengue haemorrhagic fever. Her platelets are falling.','published',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '13:10:00'),NULL,NULL);

INSERT INTO screening_questions (id, campaign_id, question, answer_type, disqualifying_answer, sort_order, is_default, deleted_at) VALUES
(9,2,'Have you had a tattoo or body piercing in the last 6 months?','yes_no','yes',9,0,NULL);

INSERT INTO screening_responses (id, campaign_id, critical_request_id, donor_id, answers_json, result, reason, created_at) VALUES
(1,1,NULL,5,'[{\"id\":1,\"question\":\"Are you between 18 and 60 years of age?\",\"answer\":\"yes\"},{\"id\":2,\"question\":\"Is your body weight at least 50 kg?\",\"answer\":\"yes\"},{\"id\":3,\"question\":\"Have you donated blood within the last 4 months?\",\"answer\":\"no\"},{\"id\":4,\"question\":\"Do you currently have a fever, cough or infection?\",\"answer\":\"no\"},{\"id\":5,\"question\":\"Are you currently taking antibiotics?\",\"answer\":\"no\"},{\"id\":6,\"question\":\"Have you had surgery in the past 6 months?\",\"answer\":\"no\"},{\"id\":7,\"question\":\"Do you have diabetes, heart disease or high blood pressure under treatment?\",\"answer\":\"no\"},{\"id\":8,\"question\":\"Have you consumed alcohol in the last 24 hours?\",\"answer\":\"no\"}]','eligible','Cleared to donate. Bring your NIC to the venue.',TIMESTAMP(CURDATE() + INTERVAL -36 DAY, '12:17:38')),
(2,1,NULL,6,'[{\"id\":1,\"question\":\"Are you between 18 and 60 years of age?\",\"answer\":\"yes\"},{\"id\":2,\"question\":\"Is your body weight at least 50 kg?\",\"answer\":\"yes\"},{\"id\":3,\"question\":\"Have you donated blood within the last 4 months?\",\"answer\":\"no\"},{\"id\":4,\"question\":\"Do you currently have a fever, cough or infection?\",\"answer\":\"no\"},{\"id\":5,\"question\":\"Are you currently taking antibiotics?\",\"answer\":\"yes\"},{\"id\":6,\"question\":\"Have you had surgery in the past 6 months?\",\"answer\":\"no\"},{\"id\":7,\"question\":\"Do you have diabetes, heart disease or high blood pressure under treatment?\",\"answer\":\"no\"},{\"id\":8,\"question\":\"Have you consumed alcohol in the last 24 hours?\",\"answer\":\"no\"}]','deferred','Are you currently taking antibiotics? - this answer defers you for now.',TIMESTAMP(CURDATE() + INTERVAL -35 DAY, '12:17:38')),
(3,2,NULL,6,'[{\"id\":1,\"question\":\"Are you between 18 and 60 years of age?\",\"answer\":\"yes\"},{\"id\":2,\"question\":\"Is your body weight at least 50 kg?\",\"answer\":\"yes\"},{\"id\":3,\"question\":\"Have you donated blood within the last 4 months?\",\"answer\":\"no\"},{\"id\":4,\"question\":\"Do you currently have a fever, cough or infection?\",\"answer\":\"no\"},{\"id\":5,\"question\":\"Are you currently taking antibiotics?\",\"answer\":\"no\"},{\"id\":6,\"question\":\"Have you had surgery in the past 6 months?\",\"answer\":\"no\"},{\"id\":7,\"question\":\"Do you have diabetes, heart disease or high blood pressure under treatment?\",\"answer\":\"no\"},{\"id\":8,\"question\":\"Have you consumed alcohol in the last 24 hours?\",\"answer\":\"no\"},{\"id\":9,\"question\":\"Have you had a tattoo or body piercing in the last 6 months?\",\"answer\":\"no\"}]','eligible','Cleared to donate. Bring your NIC to the venue.',TIMESTAMP(CURDATE() + INTERVAL -17 DAY, '12:17:38')),
(4,3,NULL,5,'[{\"id\":1,\"question\":\"Are you between 18 and 60 years of age?\",\"answer\":\"yes\"},{\"id\":2,\"question\":\"Is your body weight at least 50 kg?\",\"answer\":\"yes\"},{\"id\":3,\"question\":\"Have you donated blood within the last 4 months?\",\"answer\":\"yes\"},{\"id\":4,\"question\":\"Do you currently have a fever, cough or infection?\",\"answer\":\"no\"},{\"id\":5,\"question\":\"Are you currently taking antibiotics?\",\"answer\":\"no\"},{\"id\":6,\"question\":\"Have you had surgery in the past 6 months?\",\"answer\":\"no\"},{\"id\":7,\"question\":\"Do you have diabetes, heart disease or high blood pressure under treatment?\",\"answer\":\"no\"},{\"id\":8,\"question\":\"Have you consumed alcohol in the last 24 hours?\",\"answer\":\"no\"}]','deferred','Have you donated blood within the last 4 months? - this answer defers you for now.',TIMESTAMP(CURDATE() + INTERVAL -19 DAY, '12:17:38')),
(5,NULL,1,6,'[{\"id\":1,\"question\":\"Are you between 18 and 60 years of age?\",\"answer\":\"yes\"},{\"id\":2,\"question\":\"Is your body weight at least 50 kg?\",\"answer\":\"yes\"},{\"id\":3,\"question\":\"Have you donated blood within the last 4 months?\",\"answer\":\"no\"},{\"id\":4,\"question\":\"Do you currently have a fever, cough or infection?\",\"answer\":\"no\"},{\"id\":5,\"question\":\"Are you currently taking antibiotics?\",\"answer\":\"no\"},{\"id\":6,\"question\":\"Have you had surgery in the past 6 months?\",\"answer\":\"no\"},{\"id\":7,\"question\":\"Do you have diabetes, heart disease or high blood pressure under treatment?\",\"answer\":\"no\"},{\"id\":8,\"question\":\"Have you consumed alcohol in the last 24 hours?\",\"answer\":\"no\"}]','eligible','Cleared to donate. Bring your NIC to the venue.',TIMESTAMP(CURDATE() + INTERVAL -15 DAY, '16:17:38')),
(6,NULL,3,6,'[{\"id\":1,\"question\":\"Are you between 18 and 60 years of age?\",\"answer\":\"yes\"},{\"id\":2,\"question\":\"Is your body weight at least 50 kg?\",\"answer\":\"yes\"},{\"id\":3,\"question\":\"Have you donated blood within the last 4 months?\",\"answer\":\"no\"},{\"id\":4,\"question\":\"Do you currently have a fever, cough or infection?\",\"answer\":\"no\"},{\"id\":5,\"question\":\"Are you currently taking antibiotics?\",\"answer\":\"no\"},{\"id\":6,\"question\":\"Have you had surgery in the past 6 months?\",\"answer\":\"no\"},{\"id\":7,\"question\":\"Do you have diabetes, heart disease or high blood pressure under treatment?\",\"answer\":\"no\"},{\"id\":8,\"question\":\"Have you consumed alcohol in the last 24 hours?\",\"answer\":\"no\"}]','eligible','Cleared to donate. Bring your NIC to the venue.',TIMESTAMP(CURDATE() + INTERVAL -145 DAY, '12:17:38'));

INSERT INTO blood_donation_records (id, donor_id, campaign_id, donated_at, units, created_at, deleted_at) VALUES
(1,5,1,(CURDATE() + INTERVAL -34 DAY),1.00,TIMESTAMP(CURDATE() + INTERVAL -34 DAY, '12:17:38'),NULL),
(2,6,NULL,(CURDATE() + INTERVAL -144 DAY),1.00,TIMESTAMP(CURDATE() + INTERVAL -144 DAY, '12:17:38'),NULL);

INSERT INTO donation_requests (id, requester_id, requester_type, request_type, title, description, disaster_details, affected_area, city_id, pickup_point, target_amount, collected_amount, starts_on, ends_on, cover_image, status, reviewed_by, reviewed_at, reject_reason, created_at, updated_at, deleted_at) VALUES
(1,2,'organization','items','Dry Rations for Flood-Affected Families - Kirulapone','Sixty families along the Kirulapone canal lost their stored food to the flood. We are putting together two weeks of dry rations for each household.','Canal overflow after two nights of monsoon rain.','Canal Road and Siripala Lane, Kirulapone North',1,'Hope Foundation office, 114 Galle Road, Colombo 03 (9 am - 5 pm)',NULL,0.00,(CURDATE() + INTERVAL -26 DAY),(CURDATE() + INTERVAL 4 DAY),'donations/demo-donation-1.jpg','open',1,TIMESTAMP(CURDATE() + INTERVAL -26 DAY, '12:17:38'),NULL,TIMESTAMP(CURDATE() + INTERVAL -27 DAY, '12:17:38'),NULL,NULL),
(2,2,'organization','funds','Emergency Fund - Aranayake Landslide Relief','Thirty-five families are sheltering in the temple hall after the landslide warning. The fund pays for meals, mats, medicine and transport back home once the slopes are declared safe.','Red landslide warning from the NBRO; two estate roads cracked.','Aranayake DS division',25,NULL,500000.00,7500.00,(CURDATE() + INTERVAL -22 DAY),(CURDATE() + INTERVAL 8 DAY),'donations/demo-donation-2.jpg','open',1,TIMESTAMP(CURDATE() + INTERVAL -22 DAY, '12:17:38'),NULL,TIMESTAMP(CURDATE() + INTERVAL -23 DAY, '12:17:38'),NULL,NULL),
(3,3,'grama_niladhari','items','School Supplies for Kirulapone North Children','Many children in the division lost their books and bags in the flood, and the new school term starts in January. We are collecting supplies for 50 students.','Books and bags damaged in the canal overflow.','Kirulapone North GN division',1,'Kirulapone North GN office (weekdays 8.30 am - 4 pm)',NULL,0.00,(CURDATE() + INTERVAL -20 DAY),(CURDATE() + INTERVAL 11 DAY),'donations/demo-donation-3.jpg','open',1,TIMESTAMP(CURDATE() + INTERVAL -20 DAY, '12:17:38'),NULL,TIMESTAMP(CURDATE() + INTERVAL -21 DAY, '12:17:38'),NULL,NULL),
(4,1,'admin','funds','Repair the Kirulapone Community Hall Roof','The community hall is the division\'s evacuation centre. Its roof leaked through the flood and needs new sheets before the next rain.',NULL,'Kirulapone North',1,NULL,25000.00,25000.00,(CURDATE() + INTERVAL -44 DAY),(CURDATE() + INTERVAL -19 DAY),'donations/demo-donation-4.jpg','fulfilled',1,TIMESTAMP(CURDATE() + INTERVAL -44 DAY, '12:17:38'),NULL,TIMESTAMP(CURDATE() + INTERVAL -44 DAY, '12:17:38'),NULL,NULL),
(5,2,'organization','items','Baby Care Kits for the Aranayake Evacuation Centre','Eight families at the temple hall have infants. We need nappies and formula for the next three weeks.','Families displaced by the landslide warning.','Aranayake temple hall',25,'Hope Foundation office, 114 Galle Road, Colombo 03',NULL,0.00,(CURDATE() + INTERVAL -14 DAY),(CURDATE() + INTERVAL 7 DAY),'donations/demo-donation-5.jpg','pending',NULL,NULL,NULL,TIMESTAMP(CURDATE() + INTERVAL -14 DAY, '10:17:38'),NULL,NULL),
(6,3,'grama_niladhari','funds','Division Drain Repair Fund','Funds to repair the broken drain covers in the division.',NULL,'Kirulapone North',1,NULL,300000.00,0.00,(CURDATE() + INTERVAL -17 DAY),(CURDATE() + INTERVAL 13 DAY),'donations/demo-donation-6.jpg','rejected',1,TIMESTAMP(CURDATE() + INTERVAL -16 DAY, '12:17:38'),'Drain repair is the municipal council\'s work. Please attach the council\'s reply and a cost breakdown, then resubmit.',TIMESTAMP(CURDATE() + INTERVAL -17 DAY, '12:17:38'),NULL,NULL),
(7,2,'organization','items','School Shoes for Grade 1 Children - Aranayake','Forty children from the families in the temple hall start school in January with no shoes. We need new shoes and socks in small sizes.','Families moved out after the red landslide warning.','Aranayake temple hall',25,'Hope Foundation office, 114 Galle Road, Colombo 03 (9 am - 5 pm)',NULL,0,(CURDATE() + INTERVAL -3 DAY),(CURDATE() + INTERVAL 20 DAY),'donations/demo-donation-7.jpg','open',1,TIMESTAMP(CURDATE() + INTERVAL -2 DAY, '10:30:00'),NULL,TIMESTAMP(CURDATE() + INTERVAL -3 DAY, '09:15:00'),NULL,NULL),
(8,2,'organization','funds','Clean Drinking Water for Flood-Hit Homes - Wattala','Wells in the low-lying lanes of Wattala are contaminated after the flood. The fund buys water filters and chlorine for 150 homes.','Kelani river flood water entered the wells.','Hendala and Mabola, Wattala',2,NULL,150000,3000,(CURDATE() + INTERVAL -5 DAY),(CURDATE() + INTERVAL 25 DAY),'donations/demo-donation-8.jpg','open',1,TIMESTAMP(CURDATE() + INTERVAL -4 DAY, '11:00:00'),NULL,TIMESTAMP(CURDATE() + INTERVAL -5 DAY, '10:00:00'),NULL,NULL);

INSERT INTO requested_items (id, request_id, item_name, unit, qty_required, qty_reserved, qty_received, deleted_at) VALUES
(1,1,'Rice (5 kg bag)','bags',120,10,10,NULL),
(2,1,'Dhal','kg',80,0,0,NULL),
(3,1,'Drinking water (5 L bottle)','bottles',200,20,0,NULL),
(4,1,'Sanitary care packs','packs',60,0,0,NULL),
(5,3,'Exercise books (120 pages)','books',300,50,0,NULL),
(6,3,'School bags','bags',50,0,0,NULL),
(7,3,'Blue pens','pens',400,0,0,NULL),
(8,5,'Baby nappies (size M)','packs',100,0,0,NULL),
(9,5,'Infant formula (400 g)','tins',40,0,0,NULL),
(10,7,'School shoes (sizes 28-32)','pairs',40,0,0,NULL),
(11,7,'White school socks','pairs',80,10,0,NULL);

INSERT INTO item_reservations (id, requested_item_id, donor_id, quantity, status, confirmed_by, confirmed_at, created_at, updated_at, deleted_at) VALUES
(1,1,5,10,'confirmed',2,TIMESTAMP(CURDATE() + INTERVAL -22 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -25 DAY, '12:17:38'),NULL,NULL),
(2,3,6,20,'reserved',NULL,NULL,TIMESTAMP(CURDATE() + INTERVAL -16 DAY, '12:17:38'),NULL,NULL),
(3,5,5,50,'reserved',NULL,NULL,TIMESTAMP(CURDATE() + INTERVAL -15 DAY, '12:17:38'),NULL,NULL),
(4,11,5,10,'reserved',NULL,NULL,TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '20:30:00'),NULL,NULL);

INSERT INTO fund_donations (id, request_id, donor_id, amount, fee, is_anonymous, status, created_at, updated_at, deleted_at) VALUES
(1,2,5,5000.00,125.00,0,'paid',TIMESTAMP(CURDATE() + INTERVAL -21 DAY, '12:17:38'),NULL,NULL),
(2,2,6,2500.00,62.50,1,'paid',TIMESTAMP(CURDATE() + INTERVAL -18 DAY, '12:17:38'),NULL,NULL),
(3,4,5,15000.00,375.00,0,'paid',TIMESTAMP(CURDATE() + INTERVAL -39 DAY, '12:17:38'),NULL,NULL),
(4,4,6,10000.00,250.00,0,'paid',TIMESTAMP(CURDATE() + INTERVAL -34 DAY, '12:17:38'),NULL,NULL),
(5,8,6,3000,75,0,'paid',TIMESTAMP(CURDATE() + INTERVAL -2 DAY, '18:22:00'),NULL,NULL);

INSERT INTO payments (id, fund_donation_id, purpose, user_id, gateway, transaction_ref, receipt_no, amount, status, raw_response, created_at) VALUES
(1,1,'fund',NULL,'payhere_sandbox','PH-SBX-3F9A1C7E20','TT-RCPT-2026-000001',5000.00,'success','{\"sandbox\":true,\"note\":\"No card was collected and no money moved.\"}',TIMESTAMP(CURDATE() + INTERVAL -21 DAY, '12:17:38')),
(2,2,'fund',NULL,'payhere_sandbox','PH-SBX-8B24D0E6A1','TT-RCPT-2026-000002',2500.00,'success','{\"sandbox\":true,\"note\":\"No card was collected and no money moved.\"}',TIMESTAMP(CURDATE() + INTERVAL -18 DAY, '12:17:38')),
(3,3,'fund',NULL,'payhere_sandbox','PH-SBX-C71E5F0B93','TT-RCPT-2026-000003',15000.00,'success','{\"sandbox\":true,\"note\":\"No card was collected and no money moved.\"}',TIMESTAMP(CURDATE() + INTERVAL -39 DAY, '12:17:38')),
(4,4,'fund',NULL,'payhere_sandbox','PH-SBX-1D6A9B4C58','TT-RCPT-2026-000004',10000.00,'success','{\"sandbox\":true,\"note\":\"No card was collected and no money moved.\"}',TIMESTAMP(CURDATE() + INTERVAL -34 DAY, '12:17:38')),
(5,NULL,'platform',5,'payhere_sandbox','PH-SBX-5E0F2A8D71','TT-SUP-2026-000005',1000.00,'success','{\"sandbox\":true,\"note\":\"No card was collected and no money moved.\"}',TIMESTAMP(CURDATE() + INTERVAL -29 DAY, '12:17:38')),
(6,NULL,'platform',6,'payhere_sandbox','PH-SBX-A93C7B1E04','TT-SUP-2026-000006',500.00,'success','{\"sandbox\":true,\"note\":\"No card was collected and no money moved.\"}',TIMESTAMP(CURDATE() + INTERVAL -24 DAY, '12:17:38')),
(7,NULL,'platform',2,'payhere_sandbox','PH-SBX-6C1B8E3F2D','TT-SUP-2026-000007',10000.00,'success','{\"sandbox\":true,\"note\":\"No card was collected and no money moved.\"}',TIMESTAMP(CURDATE() + INTERVAL -17 DAY, '12:17:38')),
(8,NULL,'platform',5,'payhere_sandbox','PH-SBX-8CEC6ECA04','TT-SUP-2026-000008',2500.00,'success','{\"sandbox\":true,\"note\":\"No card was collected and no money moved.\"}',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '10:55:00')),
(9,5,'fund',NULL,'payhere_sandbox','PH-SBX-4B7D2E9A61','TT-RCPT-2026-000009',3000,'success','{"sandbox":true,"note":"No card was collected and no money moved."}',TIMESTAMP(CURDATE() + INTERVAL -2 DAY, '18:22:00'));

INSERT INTO donation_impacts (id, request_id, families_helped, summary, published_at, created_at) VALUES
(1,4,60,'Twenty-four new roofing sheets were fitted to the community hall in one weekend by volunteers from the division. The hall is dry again and ready to shelter the 60 families who used it during the flood.',TIMESTAMP(CURDATE() + INTERVAL -18 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -18 DAY, '12:17:38'));

INSERT INTO reuse_items (id, donor_id, category_id, title, description, item_condition, quantity, city_id, pickup_note, admin_selects, status, created_at, updated_at, deleted_at) VALUES
(1,5,1,'Wooden Study Table','Solid teak study table with one drawer, 120 x 60 cm. A few scratches on the top, otherwise sturdy.','good',1,1,'Pickup from Kirulapone, evenings after 5 pm. You will need a three-wheeler.',0,'available',TIMESTAMP(CURDATE() + INTERVAL -24 DAY, '12:17:38'),NULL,NULL),
(2,5,5,'Grade 10-11 O/L Textbooks (Sinhala medium)','Full set of government textbooks for grades 10 and 11 - maths, science, history, Sinhala and English. Some pencil notes inside.','good',12,1,'Pickup from Kirulapone, or I can drop them near Havelock Town.',0,'donated',TIMESTAMP(CURDATE() + INTERVAL -39 DAY, '12:17:38'),NULL,NULL),
(3,6,6,'Baby Cot with Mattress','Wooden baby cot with a foam mattress. One side rail is loose but can be tightened with a screwdriver.','fair',1,1,'Pickup from Pamankada. Comes apart into flat pieces.',0,'reserved',TIMESTAMP(CURDATE() + INTERVAL -22 DAY, '12:17:38'),NULL,NULL),
(4,6,2,'Rice Cooker 1.8 L','Works perfectly - we were given a second one as a gift. The inner pot has no scratches.','good',1,1,'Pickup from Pamankada any weekend.',0,'available',TIMESTAMP(CURDATE() + INTERVAL -20 DAY, '12:17:38'),NULL,NULL),
(5,5,8,'Foldable Wheelchair','Steel foldable wheelchair used for two months after my father\'s operation. Tyres and brakes work.','usable',1,1,'Pickup from Kirulapone.',0,'pending',TIMESTAMP(CURDATE() + INTERVAL -14 DAY, '07:17:38'),NULL,NULL),
(6,6,4,'School Uniform Material - sell cheap','White uniform material, 10 metres. Rs. 1500 or best offer.','new',1,1,'Call me.',0,'rejected',TIMESTAMP(CURDATE() + INTERVAL -18 DAY, '12:17:38'),NULL,NULL),
(7,5,7,'Cricket Bat and Batting Pads','Size 5 bat and youth pads, good for a 10-13 year old.','good',1,1,'Pickup from Kirulapone.',0,'available',TIMESTAMP(CURDATE() + INTERVAL -17 DAY, '12:17:38'),NULL,NULL),
(8,6,2,'Ceiling Fan with Regulator','Three-blade 56 inch ceiling fan with its wall regulator. We moved to a house with a fan already fitted.','good',1,1,'Pickup from Pamankada. Bring a bag for the blades.',0,'available',TIMESTAMP(CURDATE() + INTERVAL -9 DAY, '10:00:00'),NULL,NULL),
(9,5,6,'Children\'s Bicycle (16 inch)','Red 16 inch bicycle with training wheels, for ages 4-7. New tyres fitted last month.','good',1,1,'Pickup from Kirulapone, weekends.',0,'available',TIMESTAMP(CURDATE() + INTERVAL -7 DAY, '10:00:00'),NULL,NULL),
(10,6,2,'Singer Sewing Machine (manual)','Hand-operated Singer machine in its wooden case. Sews well; the bobbin case was replaced this year.','fair',1,1,'Pickup from Pamankada. Heavy - two people needed.',0,'available',TIMESTAMP(CURDATE() + INTERVAL -6 DAY, '10:00:00'),NULL,NULL),
(11,5,1,'Four Plastic Chairs','Set of four green plastic chairs, no cracks. Good for a family that lost furniture in the flood.','good',1,1,'Pickup from Kirulapone. They stack, so a three-wheeler is enough.',0,'available',TIMESTAMP(CURDATE() + INTERVAL -4 DAY, '10:00:00'),NULL,NULL),
(12,6,11,'Mosquito Nets (3 double-bed nets)','Three white double-bed nets, washed and in good condition. Useful with the dengue cases this month.','good',1,1,'Pickup from Pamankada, or I can drop them at the GN office.',0,'available',TIMESTAMP(CURDATE() + INTERVAL -3 DAY, '10:00:00'),NULL,NULL),
(13,5,9,'Two-Burner Gas Cooker','Glass-top two-burner gas cooker with regulator. Hose is new. Gas cylinder not included.','good',1,1,'Pickup from Kirulapone after 5 pm.',0,'available',TIMESTAMP(CURDATE() + INTERVAL -2 DAY, '10:00:00'),NULL,NULL);

INSERT INTO item_images (id, item_id, file_path, is_primary, created_at) VALUES
(1,1,'items/demo-item-1.jpg',1,TIMESTAMP(CURDATE() + INTERVAL -24 DAY, '12:17:38')),
(2,2,'items/demo-item-2.jpg',1,TIMESTAMP(CURDATE() + INTERVAL -39 DAY, '12:17:38')),
(3,3,'items/demo-item-3.jpg',1,TIMESTAMP(CURDATE() + INTERVAL -22 DAY, '12:17:38')),
(4,4,'items/demo-item-4.jpg',1,TIMESTAMP(CURDATE() + INTERVAL -20 DAY, '12:17:38')),
(5,5,'items/demo-item-5.jpg',1,TIMESTAMP(CURDATE() + INTERVAL -14 DAY, '07:17:38')),
(6,7,'items/demo-item-7.jpg',1,TIMESTAMP(CURDATE() + INTERVAL -17 DAY, '12:17:38')),
(7,6,'items/demo-item-6.jpg',1,TIMESTAMP(CURDATE() + INTERVAL -18 DAY, '12:00:00')),
(8,8,'items/demo-item-8.jpg',1,TIMESTAMP(CURDATE() + INTERVAL -9 DAY, '10:00:00')),
(9,9,'items/demo-item-9.jpg',1,TIMESTAMP(CURDATE() + INTERVAL -7 DAY, '10:00:00')),
(10,10,'items/demo-item-10.jpg',1,TIMESTAMP(CURDATE() + INTERVAL -6 DAY, '10:00:00')),
(11,11,'items/demo-item-11.jpg',1,TIMESTAMP(CURDATE() + INTERVAL -4 DAY, '10:00:00')),
(12,12,'items/demo-item-12.jpg',1,TIMESTAMP(CURDATE() + INTERVAL -3 DAY, '10:00:00')),
(13,13,'items/demo-item-13.jpg',1,TIMESTAMP(CURDATE() + INTERVAL -2 DAY, '10:00:00'));

INSERT INTO item_requests (id, item_id, requester_id, reason, is_disaster_affected, gs_verification_id, financial_statement_path, status, created_at, updated_at, deleted_at) VALUES
(1,1,6,'My younger brother starts A/Ls next year and studies on the floor. A table would help him a lot.',0,NULL,NULL,'pending',TIMESTAMP(CURDATE() + INTERVAL -16 DAY, '12:17:38'),NULL,NULL),
(2,2,6,'My sister is sitting O/Ls next year and we could not afford the full set.',0,NULL,NULL,'selected',TIMESTAMP(CURDATE() + INTERVAL -36 DAY, '12:17:38'),NULL,NULL),
(3,3,5,'My cousin is expecting in January and their cot was damaged in the flood.',0,NULL,NULL,'selected',TIMESTAMP(CURDATE() + INTERVAL -20 DAY, '12:17:38'),NULL,NULL),
(4,4,5,'Ours stopped working after the power surge during the storm.',0,NULL,NULL,'pending',TIMESTAMP(CURDATE() + INTERVAL -15 DAY, '12:17:38'),NULL,NULL),
(5,10,5,'My mother sews school uniforms for families in our lane and her machine broke in the flood water.',0,NULL,NULL,'pending',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '09:40:00'),NULL,NULL),
(6,9,6,'For my nephew, who is six. His bicycle was washed away when the canal overflowed.',0,NULL,NULL,'pending',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '18:15:00'),NULL,NULL);

INSERT INTO reuse_feedback (id, item_id, recipient_id, rating, comment, created_at, deleted_at) VALUES
(1,2,6,5,'The books were in great condition and Keerthy even dropped them off near our home. Thank you!',TIMESTAMP(CURDATE() + INTERVAL -31 DAY, '12:17:38'),NULL);

INSERT INTO distribution_cooldowns (id, user_id, category_id, received_at, cooldown_until) VALUES
(1,6,5,TIMESTAMP(CURDATE() + INTERVAL -32 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -4 DAY, '12:17:38'));

INSERT INTO conversations (id, type, title, context_type, context_id, created_at, deleted_at) VALUES
(1,'group','Kirulapone Canal Flood Debris Cleanup','cleanup',1,TIMESTAMP(CURDATE() + INTERVAL -24 DAY, '12:17:38'),NULL),
(2,'group','Mount Lavinia Beach Cleanup','cleanup',2,TIMESTAMP(CURDATE() + INTERVAL -16 DAY, '12:17:38'),NULL),
(3,'group','Dengue Breeding Site Clearance - Kirulapone North','cleanup',3,TIMESTAMP(CURDATE() + INTERVAL -17 DAY, '12:17:38'),NULL),
(4,'group','Monthly Blood Drive - National Blood Centre','blood',1,TIMESTAMP(CURDATE() + INTERVAL -36 DAY, '12:17:38'),NULL),
(5,'group','Christmas Blood Donation Camp - Narahenpita','blood',2,TIMESTAMP(CURDATE() + INTERVAL -17 DAY, '12:17:38'),NULL),
(6,'direct','Grade 10-11 O/L Textbooks (Sinhala medium)','reuse',2,TIMESTAMP(CURDATE() + INTERVAL -35 DAY, '12:17:38'),NULL),
(7,'direct','Baby Cot with Mattress','reuse',3,TIMESTAMP(CURDATE() + INTERVAL -19 DAY, '12:17:38'),NULL),
(8,'direct','Wooden Study Table','reuse',1,TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '10:52:51'),NULL),
(9,'group','Hikkaduwa Beach and Reef Cleanup','cleanup',6,TIMESTAMP(CURDATE() + INTERVAL -5 DAY, '09:30:00'),NULL),
(10,'group','Kelani River Bank Cleanup - Wattala','cleanup',7,TIMESTAMP(CURDATE() + INTERVAL -3 DAY, '09:30:00'),NULL),
(11,'group','Kirulapone Drain Desilting Day','cleanup',8,TIMESTAMP(CURDATE() + INTERVAL -2 DAY, '09:30:00'),NULL),
(12,'group','Kandy General Hospital Blood Camp','blood',6,TIMESTAMP(CURDATE() + INTERVAL -3 DAY, '09:30:00'),NULL),
(13,'group','New Year Blood Drive - Maharagama','blood',7,TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '09:30:00'),NULL);

INSERT INTO conversation_members (id, conversation_id, user_id, last_read_at, joined_at) VALUES
(1,1,2,TIMESTAMP(CURDATE() + INTERVAL -14 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -24 DAY, '12:17:38')),
(2,1,5,TIMESTAMP(CURDATE() + INTERVAL -14 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -24 DAY, '12:17:38')),
(3,1,6,TIMESTAMP(CURDATE() + INTERVAL -22 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -24 DAY, '12:17:38')),
(4,2,2,TIMESTAMP(CURDATE() + INTERVAL -14 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -16 DAY, '12:17:38')),
(5,2,5,TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '10:53:40'),TIMESTAMP(CURDATE() + INTERVAL -16 DAY, '12:17:38')),
(6,3,3,TIMESTAMP(CURDATE() + INTERVAL -14 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -17 DAY, '12:17:38')),
(7,3,6,TIMESTAMP(CURDATE() + INTERVAL -16 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -17 DAY, '12:17:38')),
(8,4,4,TIMESTAMP(CURDATE() + INTERVAL -14 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -36 DAY, '12:17:38')),
(9,4,5,TIMESTAMP(CURDATE() + INTERVAL -14 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -36 DAY, '12:17:38')),
(10,5,4,TIMESTAMP(CURDATE() + INTERVAL -14 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -17 DAY, '12:17:38')),
(11,5,6,NULL,TIMESTAMP(CURDATE() + INTERVAL -17 DAY, '12:17:38')),
(12,6,5,TIMESTAMP(CURDATE() + INTERVAL -14 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -35 DAY, '12:17:38')),
(13,6,6,TIMESTAMP(CURDATE() + INTERVAL -14 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -35 DAY, '12:17:38')),
(14,7,5,TIMESTAMP(CURDATE() + INTERVAL -8 DAY, '17:40:51'),TIMESTAMP(CURDATE() + INTERVAL -19 DAY, '12:17:38')),
(15,7,6,TIMESTAMP(CURDATE() + INTERVAL -14 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -19 DAY, '12:17:38')),
(16,8,5,TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '10:53:13'),TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '10:52:51')),
(17,8,6,TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '10:53:24'),TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '10:52:51')),
(101,9,2,TIMESTAMP(CURDATE() + INTERVAL -5 DAY, '09:30:00'),TIMESTAMP(CURDATE() + INTERVAL -5 DAY, '09:30:00')),
(102,10,2,TIMESTAMP(CURDATE() + INTERVAL -3 DAY, '09:30:00'),TIMESTAMP(CURDATE() + INTERVAL -3 DAY, '09:30:00')),
(103,11,3,TIMESTAMP(CURDATE() + INTERVAL -2 DAY, '09:30:00'),TIMESTAMP(CURDATE() + INTERVAL -2 DAY, '09:30:00')),
(104,11,6,TIMESTAMP(CURDATE() + INTERVAL -2 DAY, '09:30:00'),TIMESTAMP(CURDATE() + INTERVAL -2 DAY, '09:30:00')),
(105,12,4,TIMESTAMP(CURDATE() + INTERVAL -3 DAY, '09:30:00'),TIMESTAMP(CURDATE() + INTERVAL -3 DAY, '09:30:00')),
(106,13,4,TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '09:30:00'),TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '09:30:00'));

INSERT INTO messages (id, conversation_id, sender_id, body, message_type, attachment_path, created_at, deleted_at) VALUES
(1,1,2,'Welcome, everyone. We meet at the Kirulapone Junction bus stop at 7.30 am. Please wear closed shoes.','text',NULL,TIMESTAMP(CURDATE() + INTERVAL -24 DAY, '12:17:38'),NULL),
(2,1,5,'Thanks! Should we bring our own gloves or will there be enough?','text',NULL,TIMESTAMP(CURDATE() + INTERVAL -24 DAY, '13:17:38'),NULL),
(3,1,2,'We have 60 pairs, so no need. Bring a water bottle and a cap.','text',NULL,TIMESTAMP(CURDATE() + INTERVAL -24 DAY, '14:17:38'),NULL),
(4,1,6,'I can bring my three-wheeler on day one to move sacks to the junction.','text',NULL,TIMESTAMP(CURDATE() + INTERVAL -24 DAY, '15:17:38'),NULL),
(5,1,2,'Great work today - both banks cleared up to the bridge. See you tomorrow at the same time.','text',NULL,TIMESTAMP(CURDATE() + INTERVAL -23 DAY, '12:17:38'),NULL),
(6,1,2,'The impact report is up. Thank you all, and please leave your feedback on the campaign page.','text',NULL,TIMESTAMP(CURDATE() + INTERVAL -21 DAY, '12:17:38'),NULL),
(7,2,2,'Hi Keerthy, you are confirmed for the beach cleanup. We start at 6.30 am sharp to beat the heat.','text',NULL,TIMESTAMP(CURDATE() + INTERVAL -16 DAY, '12:17:38'),NULL),
(8,2,2,'Reminder: high tide is at 8 am that day, so we will work the upper beach first.','text',NULL,TIMESTAMP(CURDATE() + INTERVAL -14 DAY, '07:17:38'),NULL),
(9,3,3,'Thank you for joining. We will split into two teams at the GN office - one for Siripala Lane and one for the market area.','text',NULL,TIMESTAMP(CURDATE() + INTERVAL -17 DAY, '12:17:38'),NULL),
(10,3,6,'Noted. Do I need to bring anything?','text',NULL,TIMESTAMP(CURDATE() + INTERVAL -16 DAY, '11:17:38'),NULL),
(11,3,3,'Just repellent and a hat. The PHI team brings everything else.','text',NULL,TIMESTAMP(CURDATE() + INTERVAL -15 DAY, '12:17:38'),NULL),
(12,4,4,'Please eat a proper meal and drink plenty of water before you come to donate.','text',NULL,TIMESTAMP(CURDATE() + INTERVAL -35 DAY, '12:17:38'),NULL),
(13,4,5,'Will do. Is there parking at the centre?','text',NULL,TIMESTAMP(CURDATE() + INTERVAL -35 DAY, '13:17:38'),NULL),
(14,4,4,'Yes, use the rear gate on Elvitigala Mawatha.','text',NULL,TIMESTAMP(CURDATE() + INTERVAL -35 DAY, '14:17:38'),NULL),
(15,5,4,'You are registered for the Christmas camp. Bring your NIC and come any time between 8.30 am and 4 pm.','text',NULL,TIMESTAMP(CURDATE() + INTERVAL -14 DAY, '09:17:38'),NULL),
(16,6,6,'Hi Keerthy, thank you for choosing us. When can I collect the books?','text',NULL,TIMESTAMP(CURDATE() + INTERVAL -35 DAY, '12:17:38'),NULL),
(17,6,5,'I am near Havelock Town on Saturday morning. Shall I bring them to the Havelock Road bus stop at 10?','text',NULL,TIMESTAMP(CURDATE() + INTERVAL -35 DAY, '13:17:38'),NULL),
(18,6,6,'Perfect, see you there.','text',NULL,TIMESTAMP(CURDATE() + INTERVAL -35 DAY, '14:17:38'),NULL),
(19,6,6,'Got them all. My sister is very happy. Thank you!','text',NULL,TIMESTAMP(CURDATE() + INTERVAL -32 DAY, '12:17:38'),NULL),
(20,7,6,'Hi Keerthy, the cot is yours. It comes apart into flat pieces, so a three-wheeler is enough.','text',NULL,TIMESTAMP(CURDATE() + INTERVAL -19 DAY, '12:17:38'),NULL),
(21,7,5,'Thank you so much! Could I come on Sunday afternoon?','text',NULL,TIMESTAMP(CURDATE() + INTERVAL -18 DAY, '11:17:38'),NULL),
(22,7,6,'Sunday after 3 pm works. I will send you the house number nearer the time.','text',NULL,TIMESTAMP(CURDATE() + INTERVAL -15 DAY, '12:17:38'),NULL),
(23,8,5,'hi, can u elaboruate your request reasoning?','text',NULL,TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '10:53:12'),NULL),
(101,11,3,'Thank you for joining. Meet at the GN office at 7.30 am. Boots and gloves are provided.','text',NULL,TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '08:15:00'),NULL),
(102,11,6,'I will be there. The worst block is near house number 42 on Siripala Lane.','text',NULL,TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '09:02:00'),NULL);

INSERT INTO notifications (id, user_id, title, body, category, link, read_at, created_at) VALUES
(1,2,'Flood relief in Kirulapone - how you can help','Hope Foundation Lanka is collecting dry rations and the Kirulapone North GN office is collecting school supplies. Both appeals are open under Donations.','system','',TIMESTAMP(CURDATE() + INTERVAL -24 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -25 DAY, '12:17:38')),
(2,3,'Flood relief in Kirulapone - how you can help','Hope Foundation Lanka is collecting dry rations and the Kirulapone North GN office is collecting school supplies. Both appeals are open under Donations.','system','',TIMESTAMP(CURDATE() + INTERVAL -24 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -25 DAY, '12:17:38')),
(3,4,'Flood relief in Kirulapone - how you can help','Hope Foundation Lanka is collecting dry rations and the Kirulapone North GN office is collecting school supplies. Both appeals are open under Donations.','system','',NULL,TIMESTAMP(CURDATE() + INTERVAL -25 DAY, '12:17:38')),
(4,5,'Flood relief in Kirulapone - how you can help','Hope Foundation Lanka is collecting dry rations and the Kirulapone North GN office is collecting school supplies. Both appeals are open under Donations.','system','',TIMESTAMP(CURDATE() + INTERVAL -24 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -25 DAY, '12:17:38')),
(5,6,'Flood relief in Kirulapone - how you can help','Hope Foundation Lanka is collecting dry rations and the Kirulapone North GN office is collecting school supplies. Both appeals are open under Donations.','system','',NULL,TIMESTAMP(CURDATE() + INTERVAL -25 DAY, '12:17:38')),
(6,5,'Dengue: clear standing water every week','The risk level for Colombo is high. Please clear standing water around your home every week and join a breeding-site cleanup near you.','system','',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '10:53:52'),TIMESTAMP(CURDATE() + INTERVAL -17 DAY, '12:17:38')),
(7,6,'Dengue: clear standing water every week','The risk level for Colombo is high. Please clear standing water around your home every week and join a breeding-site cleanup near you.','system','',NULL,TIMESTAMP(CURDATE() + INTERVAL -17 DAY, '12:17:38')),
(8,4,'Blood stocks are low before the holidays','Please plan camps for the last two weeks of December, when hospital demand is highest.','system','',NULL,TIMESTAMP(CURDATE() + INTERVAL -20 DAY, '12:17:38')),
(9,2,'Dengue alert in Colombo','High risk dengue alert was published for Colombo, the district you work in.','system','/dengue',NULL,TIMESTAMP(CURDATE() + INTERVAL -17 DAY, '12:17:38')),
(10,3,'Dengue alert in Colombo','High risk dengue alert was published for Colombo, the district you work in.','system','/dengue',NULL,TIMESTAMP(CURDATE() + INTERVAL -17 DAY, '12:17:38')),
(11,2,'Cleanup Campaign approved','\"Kirulapone Canal Flood Debris Cleanup\" has been verified and is now visible on the platform.','verification','/org/cleanup/1',TIMESTAMP(CURDATE() + INTERVAL -25 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -25 DAY, '12:17:38')),
(12,2,'Cleanup Campaign not approved','The date clashes with a municipal event at the venue. Please choose another weekend and resubmit.','verification','/org/cleanup/5',TIMESTAMP(CURDATE() + INTERVAL -20 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -20 DAY, '12:17:38')),
(13,2,'New volunteer registration','Keerthy Ganesh signed up for Mount Lavinia Beach Cleanup. They are waiting for your approval.','volunteer','/org/cleanup/2/volunteers',TIMESTAMP(CURDATE() + INTERVAL -16 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -16 DAY, '12:17:38')),
(14,2,'New volunteer registration','Janindu Perera signed up for Mount Lavinia Beach Cleanup. They are waiting for your approval.','volunteer','/org/cleanup/2/volunteers',NULL,TIMESTAMP(CURDATE() + INTERVAL -15 DAY, '12:17:38')),
(15,2,'A donation arrived','An anonymous donor gave LKR 2,500.00 to Emergency Fund - Aranayake Landslide Relief.','donation','/my/donations/2',NULL,TIMESTAMP(CURDATE() + INTERVAL -18 DAY, '12:17:38')),
(16,3,'Disaster Report approved','\"Kirulapone canal overflow after monsoon rain\" has been verified and is now visible on the platform.','verification','/gn/disasters/1',TIMESTAMP(CURDATE() + INTERVAL -27 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -27 DAY, '12:17:38')),
(17,3,'Donation Request not approved','Drain repair is the municipal council\'s work. Please attach the council\'s reply and a cost breakdown, then resubmit.','verification','/my/donations/6',NULL,TIMESTAMP(CURDATE() + INTERVAL -16 DAY, '12:17:38')),
(18,4,'Blood Campaign approved','\"Christmas Blood Donation Camp - Narahenpita\" has been verified and is now visible on the platform.','verification','/my/blood/2',TIMESTAMP(CURDATE() + INTERVAL -18 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -18 DAY, '12:17:38')),
(19,4,'Blood Campaign not approved','The railway authority has not given permission to use the station forecourt.','verification','/my/blood/5',NULL,TIMESTAMP(CURDATE() + INTERVAL -16 DAY, '12:17:38')),
(20,5,'Campaign outcome published','\"Kirulapone Canal Flood Debris Cleanup\" is complete. See what was achieved and share your feedback.','volunteer','/cleanup/1',TIMESTAMP(CURDATE() + INTERVAL -20 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -21 DAY, '12:17:38')),
(21,6,'Campaign outcome published','\"Kirulapone Canal Flood Debris Cleanup\" is complete. See what was achieved and share your feedback.','volunteer','/cleanup/1',TIMESTAMP(CURDATE() + INTERVAL -20 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -21 DAY, '12:17:38')),
(22,5,'A cleanup campaign near you','\"Dengue Breeding Site Clearance - Kirulapone North\" is now open in your district.','volunteer','/cleanup/3',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '10:53:52'),TIMESTAMP(CURDATE() + INTERVAL -17 DAY, '12:17:38')),
(23,6,'A blood donation camp near you','\"Christmas Blood Donation Camp - Narahenpita\" is now open in your district.','blood','/blood/2',TIMESTAMP(CURDATE() + INTERVAL -17 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -18 DAY, '12:17:38')),
(24,6,'An urgent blood request near you','\"Nimali Jayasinghe\" is now open in your district.','blood','/blood/critical/1',TIMESTAMP(CURDATE() + INTERVAL -15 DAY, '16:17:38'),TIMESTAMP(CURDATE() + INTERVAL -15 DAY, '12:17:38')),
(25,5,'Your request was accepted','The donor has selected you for \"Baby Cot with Mattress\". Arrange pickup with the donor.','donation','/reuse/3',TIMESTAMP(CURDATE() + INTERVAL -18 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -19 DAY, '12:17:38')),
(26,5,'New request for your item','Someone has asked for \"Wooden Study Table\".','donation','/my/reuse/1/requests',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '10:52:32'),TIMESTAMP(CURDATE() + INTERVAL -16 DAY, '12:17:38')),
(27,6,'Donation completed','The donor marked \"Grade 10-11 O/L Textbooks (Sinhala medium)\" as handed over. A 4-week cooldown now applies to this category.','donation','/reuse/2',TIMESTAMP(CURDATE() + INTERVAL -31 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -32 DAY, '12:17:38')),
(28,6,'New request for your item','Someone has asked for \"Rice Cooker 1.8 L\".','donation','/my/reuse/4/requests',NULL,TIMESTAMP(CURDATE() + INTERVAL -15 DAY, '12:17:38')),
(29,6,'Reuse Listing not approved','Items on the reuse board are given free of charge. Please remove the price and list it again.','verification','/reuse/6',NULL,TIMESTAMP(CURDATE() + INTERVAL -17 DAY, '12:17:38')),
(30,5,'You received a review','A recipient rated your donation of \"Grade 10-11 O/L Textbooks (Sinhala medium)\" 5 out of 5.','donation','/reuse/donor/5',TIMESTAMP(CURDATE() + INTERVAL -30 DAY, '12:17:38'),TIMESTAMP(CURDATE() + INTERVAL -31 DAY, '12:17:38')),
(31,6,'New message','hi, can u elaboruate your request reasoning?','system','/reuse/requests/1/messages',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '10:53:21'),TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '10:53:12')),
(101,2,'Cleanup Campaign approved','"Hikkaduwa Beach and Reef Cleanup" has been verified and is now visible on the platform.','verification','/org/cleanup/6',TIMESTAMP(CURDATE() + INTERVAL -5 DAY, '10:00:00'),TIMESTAMP(CURDATE() + INTERVAL -5 DAY, '10:00:00')),
(102,2,'Cleanup Campaign approved','"Kelani River Bank Cleanup - Wattala" has been verified and is now visible on the platform.','verification','/org/cleanup/7',NULL,TIMESTAMP(CURDATE() + INTERVAL -3 DAY, '10:00:00')),
(103,2,'New volunteer registration','Keerthy Ganesh registered for "Hikkaduwa Beach and Reef Cleanup".','volunteer','/org/cleanup/6/volunteers',NULL,TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '19:05:00')),
(104,3,'New volunteer registration','Janindu Perera registered for "Kirulapone Drain Desilting Day".','volunteer','/org/cleanup/8/volunteers',TIMESTAMP(CURDATE() + INTERVAL -2 DAY, '17:45:00'),TIMESTAMP(CURDATE() + INTERVAL -2 DAY, '17:45:00')),
(105,6,'Registration confirmed','Your place on "Kirulapone Drain Desilting Day" is confirmed.','volunteer','/cleanup/8',NULL,TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '08:10:00')),
(106,4,'Blood Campaign approved','"Kandy General Hospital Blood Camp" has been verified and is now visible on the platform.','verification','/my/blood/6',TIMESTAMP(CURDATE() + INTERVAL -3 DAY, '10:00:00'),TIMESTAMP(CURDATE() + INTERVAL -3 DAY, '10:00:00')),
(107,4,'Blood Campaign approved','"New Year Blood Drive - Maharagama" has been verified and is now visible on the platform.','verification','/my/blood/7',NULL,TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '11:30:00')),
(108,2,'An item was reserved','Keerthy Ganesh reserved 10 pairs of White school socks.','donation','/my/donations/7',NULL,TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '20:30:00')),
(109,2,'A donation arrived','Janindu Perera gave LKR 3,000 to "Clean Drinking Water for Flood-Hit Homes - Wattala".','donation','/my/donations/8',NULL,TIMESTAMP(CURDATE() + INTERVAL -2 DAY, '18:22:00')),
(110,6,'New request for your item','Keerthy Ganesh asked for "Singer Sewing Machine (manual)".','donation','/my/reuse/10/requests',NULL,TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '09:40:00')),
(111,5,'New request for your item','Janindu Perera asked for "Children\'s Bicycle (16 inch)".','donation','/my/reuse/9/requests',NULL,TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '18:15:00')),
(112,3,'Disaster Report approved','"Strong winds damage roofs in Kirulapone North" has been verified and is now visible on the platform.','verification','/gn/disasters/6',TIMESTAMP(CURDATE() + INTERVAL -4 DAY, '09:00:00'),TIMESTAMP(CURDATE() + INTERVAL -4 DAY, '09:00:00')),
(113,2,'Christmas blood camp at Narahenpita','The National Blood Centre runs a two-day camp at Narahenpita over Christmas week.','system',NULL,NULL,TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '09:00:00')),
(114,3,'Christmas blood camp at Narahenpita','The National Blood Centre runs a two-day camp at Narahenpita over Christmas week.','system',NULL,NULL,TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '09:00:00')),
(115,4,'Christmas blood camp at Narahenpita','The National Blood Centre runs a two-day camp at Narahenpita over Christmas week.','system',NULL,TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '09:00:00'),TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '09:00:00')),
(116,5,'Christmas blood camp at Narahenpita','The National Blood Centre runs a two-day camp at Narahenpita over Christmas week.','system',NULL,NULL,TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '09:00:00')),
(117,6,'Christmas blood camp at Narahenpita','The National Blood Centre runs a two-day camp at Narahenpita over Christmas week.','system',NULL,NULL,TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '09:00:00')),
(118,5,'An urgent blood request near you','A patient at Teaching Hospital Karapitiya needs A+ blood.','blood','/blood/critical/5',NULL,TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '07:45:00'));

INSERT INTO disaster_reports (id, reporter_id, title, disaster_type, description, location, city_id, severity, status, reviewed_by, reviewed_at, reject_reason, created_at, updated_at, deleted_at) VALUES
(1,3,'Kirulapone canal overflow after monsoon rain','flood','Heavy rain over two nights pushed the Kirulapone canal over its banks. About 60 houses along the canal had water inside, and the lane beside the canal is covered in mud, plastic and broken timber. Families have returned home but need help clearing debris.','Canal Road and Siripala Lane, Kirulapone North',1,'high','approved',1,TIMESTAMP(CURDATE() + INTERVAL -27 DAY, '12:17:38'),NULL,TIMESTAMP(CURDATE() + INTERVAL -28 DAY, '12:17:38'),NULL,NULL),
(2,3,'Fallen tree blocking Pamankada Road','other','A large rain tree came down across Pamankada Road near the junction and brought a power line with it. The CEB has made the line safe; the trunk still blocks one lane.','Pamankada Road, near the Kirulapone junction',1,'medium','approved',1,TIMESTAMP(CURDATE() + INTERVAL -19 DAY, '12:17:38'),NULL,TIMESTAMP(CURDATE() + INTERVAL -20 DAY, '12:17:38'),NULL,NULL),
(3,3,'Garbage fire at the Kirulapone market yard','fire','Waste piled behind the market caught fire in the early morning. The fire brigade put it out within an hour. Nobody was hurt, but smoke reached the houses on the eastern side.','Behind Kirulapone Public Market',1,'medium','pending',NULL,NULL,NULL,TIMESTAMP(CURDATE() + INTERVAL -15 DAY, '12:17:38'),NULL,NULL),
(4,1,'Landslide warning for Aranayake slopes','landslide','The NBRO has issued a red landslide warning for the Aranayake area after 150 mm of rain in 24 hours. Cracks have appeared on two estate roads and 35 families have moved to the temple hall.','Aranayake DS division, Kegalle',25,'critical','approved',1,TIMESTAMP(CURDATE() + INTERVAL -23 DAY, '12:17:38'),NULL,TIMESTAMP(CURDATE() + INTERVAL -23 DAY, '12:17:38'),NULL,NULL),
(5,3,'Canal overflow - Kirulapone','flood','Water over the canal banks at Kirulapone.','Kirulapone',1,'high','rejected',1,TIMESTAMP(CURDATE() + INTERVAL -26 DAY, '12:17:38'),'This is the same event as an earlier report from your division, which is already approved.',TIMESTAMP(CURDATE() + INTERVAL -27 DAY, '12:17:38'),NULL,NULL),
(6,3,'Strong winds damage roofs in Kirulapone North','cyclone','A sudden storm last night blew off roofing sheets from 14 houses on Siripala Lane and Canal Road. Two families are staying with neighbours.','Siripala Lane and Canal Road, Kirulapone North',1,'medium','approved',1,TIMESTAMP(CURDATE() + INTERVAL -4 DAY, '09:00:00'),NULL,TIMESTAMP(CURDATE() + INTERVAL -5 DAY, '07:30:00'),NULL,NULL),
(7,1,'Gin Ganga floods low-lying areas near Galle','flood','The Gin Ganga has risen above the minor flood level. Homes in Baddegama and Nagoda are under knee-deep water and the DMC has opened two relief centres.','Baddegama and Nagoda, Galle district',7,'high','approved',1,TIMESTAMP(CURDATE() + INTERVAL -2 DAY, '08:00:00'),NULL,TIMESTAMP(CURDATE() + INTERVAL -2 DAY, '08:00:00'),NULL,NULL);

INSERT INTO disaster_report_photos (id, report_id, file_path, created_at) VALUES
(1,1,'disasters/demo-disaster-1.jpg',TIMESTAMP(CURDATE() + INTERVAL -28 DAY, '12:17:38')),
(2,2,'disasters/demo-disaster-2.jpg',TIMESTAMP(CURDATE() + INTERVAL -20 DAY, '12:17:38')),
(3,3,'disasters/demo-disaster-3.jpg',TIMESTAMP(CURDATE() + INTERVAL -15 DAY, '12:17:38')),
(4,4,'disasters/demo-disaster-4.jpg',TIMESTAMP(CURDATE() + INTERVAL -23 DAY, '12:17:38')),
(5,6,'disasters/demo-disaster-6.jpg',TIMESTAMP(CURDATE() + INTERVAL -5 DAY, '07:30:00')),
(6,7,'disasters/demo-disaster-7.jpg',TIMESTAMP(CURDATE() + INTERVAL -2 DAY, '08:00:00'));

INSERT INTO dengue_risk_districts (id, district_id, risk_level, address, description, recommendation, case_count, source_file, reported_on, added_by, created_at) VALUES
(1,1,'high','Kirulapone, Pamankada and Havelock Town','Standing water left by the flood in blocked drains, discarded containers and empty plots. The MOH reports a sharp rise in cases since the canal overflowed.','Clear drains and empty every container that holds water once a week. Organisers in Colombo are asked to run breeding-site cleanups in the affected divisions.',46,NULL,(CURDATE() + INTERVAL -17 DAY),1,TIMESTAMP(CURDATE() + INTERVAL -17 DAY, '12:17:38')),
(2,2,'medium','Kelaniya and Wattala','Cases are rising around construction sites along the Kelani river, where water collects in foundations.','Construction sites should cover or drain water tanks and foundation pits.',21,NULL,(CURDATE() + INTERVAL -20 DAY),1,TIMESTAMP(CURDATE() + INTERVAL -20 DAY, '12:17:38')),
(3,4,'low','Kandy town and Peradeniya','A small number of cases near the university. No cluster identified.','Keep compounds clean and report clusters to the PHI.',7,NULL,(CURDATE() + INTERVAL -26 DAY),1,TIMESTAMP(CURDATE() + INTERVAL -26 DAY, '12:17:38')),
(4,10,'medium','Jaffna town','Cases reported after the north-east monsoon rains.',NULL,15,NULL,(CURDATE() + INTERVAL -59 DAY),1,TIMESTAMP(CURDATE() + INTERVAL -59 DAY, '12:17:38'));

INSERT INTO dengue_alert_images (id, alert_id, file_path, created_at) VALUES
(1,1,'dengue/demo-dengue-1.jpg',TIMESTAMP(CURDATE() + INTERVAL -17 DAY, '12:17:38')),
(2,2,'dengue/demo-dengue-2.jpg',TIMESTAMP(CURDATE() + INTERVAL -20 DAY, '12:17:38'));

INSERT INTO announcements (id, title, body, audience, published_at, created_by, created_at, deleted_at) VALUES
(1,'Flood relief in Kirulapone - how you can help','Hope Foundation Lanka is collecting dry rations and the Kirulapone North GN office is collecting school supplies. Both appeals are open under Donations. Thank you to everyone who has already given.','all',TIMESTAMP(CURDATE() + INTERVAL -25 DAY, '12:17:38'),1,TIMESTAMP(CURDATE() + INTERVAL -25 DAY, '12:17:38'),NULL),
(2,'Dengue: clear standing water every week','The risk level for Colombo is high. Please clear standing water around your home every week and join a breeding-site cleanup near you.','community',TIMESTAMP(CURDATE() + INTERVAL -17 DAY, '12:17:38'),1,TIMESTAMP(CURDATE() + INTERVAL -17 DAY, '12:17:38'),NULL),
(3,'Blood stocks are low before the holidays','Please plan camps for the last two weeks of December, when hospital demand is highest.','blood_bank',TIMESTAMP(CURDATE() + INTERVAL -20 DAY, '12:17:38'),1,TIMESTAMP(CURDATE() + INTERVAL -20 DAY, '12:17:38'),NULL),
(4,'Christmas blood camp at Narahenpita','The National Blood Centre runs a two-day camp at Narahenpita over Christmas week. If you are eligible, please book a slot from the Blood Donation page.','all',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '09:00:00'),1,TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '09:00:00'),NULL);

INSERT INTO reports (id, reporter_id, content_type, content_id, reason, details, status, handled_by, created_at) VALUES
(1,6,'user',6,'Profile photo will not upload from my phone','My account or sign-in\n\nI chose a photo on my phone and the page reloaded, but the photo did not change.','resolved',1,TIMESTAMP(CURDATE() + INTERVAL -28 DAY, '12:17:38')),
(2,5,'user',5,'A reuse listing is asking for money','Inappropriate or false content\n\nI saw a listing for uniform material with a price on it. I thought reuse items were free.','open',NULL,TIMESTAMP(CURDATE() + INTERVAL -17 DAY, '12:17:38')),
(3,2,'user',2,'When do we receive the funds raised?','Item or fund donation\n\nWe would like to know how the money raised for our Aranayake appeal is passed on to us.','reviewing',1,TIMESTAMP(CURDATE() + INTERVAL -16 DAY, '12:17:38'));

INSERT INTO audit_logs (id, user_id, action, entity, entity_id, ip_address, created_at) VALUES
(1,3,'Disaster report 1 filed by user 3','disaster_reports',1,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -28 DAY, '12:17:38')),
(2,1,'Admin 1 approved disaster 1','disaster_reports',1,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -27 DAY, '12:17:38')),
(3,2,'Donation request 1 created by user 2','donation_requests',1,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -27 DAY, '12:17:38')),
(4,2,'Cleanup campaign 1 created by user 2','cleanup_events',1,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -26 DAY, '12:17:38')),
(5,1,'Admin 1 approved cleanup 1','cleanup_events',1,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -25 DAY, '12:17:38')),
(6,3,'Cleanup campaign 1 confirmed by user 3','cleanup_events',1,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -25 DAY, '12:17:38')),
(7,5,'Platform donation 5 of 1000 by user 5','payments',5,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -29 DAY, '12:17:38')),
(8,4,'Outcome published for blood campaign 1','blood_impacts',1,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -32 DAY, '12:17:38')),
(9,5,'Item 2 handed over to user 6',NULL,NULL,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -32 DAY, '12:17:38')),
(10,6,'Feedback 5/5 left by user 6 on item 2',NULL,NULL,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -31 DAY, '12:17:38')),
(11,2,'Impact report published for cleanup campaign 1','cleanup_impacts',1,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -21 DAY, '12:17:38')),
(12,1,'Admin 1 approved blood 2','blood_campaigns',2,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -18 DAY, '12:17:38')),
(13,1,'Outcome published for donation request 4','donation_impacts',4,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -18 DAY, '12:17:38')),
(14,1,'Admin 1 rejected donation 6: Drain repair is the municipal council\'s work.','donation_requests',6,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -16 DAY, '12:17:38')),
(15,5,'Reuse item 5 listed by user 5',NULL,NULL,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -14 DAY, '07:17:38')),
(16,1,'User 1 (admin) logged in','users',1,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -15 DAY, '12:17:38')),
(17,5,'User 5 (community) logged in','users',5,'::1',TIMESTAMP(CURDATE() + INTERVAL -10 DAY, '22:59:12')),
(18,5,'User 5 (community) logged in','users',5,'::1',TIMESTAMP(CURDATE() + INTERVAL -8 DAY, '17:40:45')),
(19,6,'User 6 (community) logged in','users',6,'::1',TIMESTAMP(CURDATE() + INTERVAL -8 DAY, '17:40:56')),
(20,1,'User 1 (admin) logged in','users',1,'::1',TIMESTAMP(CURDATE() + INTERVAL -8 DAY, '17:41:00')),
(21,5,'User 5 (community) logged in','users',5,'::1',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '10:49:55')),
(22,5,'User 5 logged out','users',5,'::1',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '10:52:24')),
(23,5,'User 5 (community) logged in','users',5,'::1',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '10:52:27')),
(24,5,'Conversation 8 opened between user 5 and user 6 on reuse 1',NULL,NULL,'::1',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '10:52:51')),
(25,5,'User 5 logged out','users',5,'::1',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '10:53:14')),
(26,6,'User 6 (community) logged in','users',6,'::1',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '10:53:17')),
(27,6,'User 6 logged out','users',6,'::1',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '10:53:31')),
(28,5,'User 5 (community) logged in','users',5,'::1',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '10:53:34')),
(29,5,'Platform donation 8 of 2500 by user 5','payments',8,'::1',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '10:55:00')),
(30,5,'User 5 logged out','users',5,'::1',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '10:57:07')),
(31,1,'User 1 (admin) logged in','users',1,'::1',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '10:58:06')),
(32,1,'User 1 logged out','users',1,'::1',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '11:00:17')),
(33,2,'User 2 (organization) logged in','users',2,'::1',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '11:00:25')),
(34,2,'User 2 logged out','users',2,'::1',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '11:01:33')),
(35,5,'User 5 (community) logged in','users',5,'::1',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '11:51:17')),
(36,5,'User 5 (community) logged in','users',5,'::1',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '12:09:49')),
(37,5,'User 5 logged out','users',5,'::1',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '12:09:59')),
(38,5,'User 5 (community) logged in','users',5,'::1',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '12:23:55')),
(39,5,'User 5 logged out','users',5,'::1',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '12:42:46')),
(40,3,'User 3 (grama_niladhari) logged in','users',3,'::1',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '12:42:51')),
(41,3,'User 3 logged out','users',3,'::1',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '12:43:48')),
(42,1,'User 1 (admin) logged in','users',1,'::1',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '12:43:52')),
(43,1,'User 1 logged out','users',1,'::1',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '12:47:52')),
(44,1,'User 1 (admin) logged in','users',1,'::1',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '12:52:12')),
(45,1,'User 1 logged out','users',1,'::1',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '12:53:27')),
(46,5,'User 5 (community) logged in','users',5,'::1',TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '23:06:51')),
(47,5,'User 5 logged out','users',5,'::1',TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '23:06:57')),
(48,6,'User 6 (community) logged in','users',6,'::1',TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '23:07:00')),
(49,6,'User 6 logged out','users',6,'::1',TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '23:08:45')),
(50,3,'User 3 (grama_niladhari) logged in','users',3,'::1',TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '23:09:52')),
(51,3,'User 3 logged out','users',3,'::1',TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '23:10:00')),
(52,1,'User 1 (admin) logged in','users',1,'::1',TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '23:10:04')),
(53,1,'User 1 logged out','users',1,'::1',TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '23:16:30')),
(54,1,'User 1 (admin) logged in','users',1,'::1',TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '23:20:47')),
(101,3,'Disaster report 6 filed by user 3','disaster_reports',6,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -5 DAY, '07:30:00')),
(102,1,'Admin 1 approved disaster 6','disaster_reports',6,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -4 DAY, '09:00:00')),
(103,2,'Cleanup campaign 6 created by user 2','cleanup_events',6,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -6 DAY, '10:20:00')),
(104,1,'Admin 1 approved cleanup 6','cleanup_events',6,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -5 DAY, '09:00:00')),
(105,2,'Donation request 8 created by user 2','donation_requests',8,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -5 DAY, '10:00:00')),
(106,1,'Admin 1 approved donation 8','donation_requests',8,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -4 DAY, '11:00:00')),
(107,2,'Cleanup campaign 7 created by user 2','cleanup_events',7,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -4 DAY, '15:40:00')),
(108,4,'Blood campaign 6 created by user 4','blood_campaigns',6,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -4 DAY, '14:00:00')),
(109,1,'Admin 1 approved cleanup 7','cleanup_events',7,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -3 DAY, '11:00:00')),
(110,1,'Admin 1 approved blood 6','blood_campaigns',6,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -3 DAY, '10:00:00')),
(111,2,'Donation request 7 created by user 2','donation_requests',7,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -3 DAY, '09:15:00')),
(112,3,'Cleanup campaign 8 created by user 3','cleanup_events',8,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -3 DAY, '08:15:00')),
(113,1,'Admin 1 approved donation 7','donation_requests',7,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -2 DAY, '10:30:00')),
(114,1,'Disaster report 7 filed by user 1','disaster_reports',7,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -2 DAY, '08:00:00')),
(115,4,'Blood campaign 7 created by user 4','blood_campaigns',7,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -2 DAY, '09:45:00')),
(116,1,'Admin 1 approved blood 7','blood_campaigns',7,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '11:30:00')),
(117,5,'Request 5 raised by user 5 for item 10','item_requests',5,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '09:40:00')),
(118,6,'Request 6 raised by user 6 for item 9','item_requests',6,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -1 DAY, '18:15:00')),
(119,4,'Critical blood request 5 created by user 4','critical_blood_requests',5,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '07:40:00')),
(120,6,'Reuse item 8 listed by user 6','reuse_items',8,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -9 DAY, '10:00:00')),
(121,5,'Reuse item 9 listed by user 5','reuse_items',9,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -7 DAY, '10:00:00')),
(122,6,'Reuse item 10 listed by user 6','reuse_items',10,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -6 DAY, '10:00:00')),
(123,5,'Reuse item 11 listed by user 5','reuse_items',11,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -4 DAY, '10:00:00')),
(124,6,'Reuse item 12 listed by user 6','reuse_items',12,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -3 DAY, '10:00:00')),
(125,5,'Reuse item 13 listed by user 5','reuse_items',13,'127.0.0.1',TIMESTAMP(CURDATE() + INTERVAL -2 DAY, '10:00:00'));

UPDATE users SET ds_division = 'Thimbirigasyaya', gn_division = 'Kirulapone North' WHERE id = 5;
UPDATE users SET ds_division = 'Thimbirigasyaya', gn_division = 'Pamankada East' WHERE id = 6;

SET FOREIGN_KEY_CHECKS = 1;
