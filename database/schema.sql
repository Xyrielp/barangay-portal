-- BPIDMS Complete Database Schema
CREATE DATABASE IF NOT EXISTS barangay_db;
USE barangay_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS survey_responses, surveys, aid_releases, beneficiaries, immunizations, health_profiles, lupon_sessions, cases, procurements, disbursements, budgets, attachments, audit_logs, announcements, incidents, projects, payments, clearance_requests, user_roles, users, residents, households, role_permissions, permissions, roles, certificate_types, barangays;
SET FOREIGN_KEY_CHECKS = 1;

-- Reference Tablesxa
CREATE TABLE barangays (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    name VARCHAR(100) NOT NULL,
    city_municipality VARCHAR(100) NOT NULL,
    province VARCHAR(100) NOT NULL,
    region VARCHAR(50) NOT NULL,
    psgc_code VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE certificate_types (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    code VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    requirements_json JSON,
    fee_amount DECIMAL(10,2) DEFAULT 0,
    validity_days INT DEFAULT 365,
    is_active BOOLEAN DEFAULT true
);

CREATE TABLE roles (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    name VARCHAR(50) UNIQUE NOT NULL,
    description TEXT
);

CREATE TABLE permissions (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    code VARCHAR(100) UNIQUE NOT NULL,
    description TEXT
);

CREATE TABLE role_permissions (
    role_id VARCHAR(36),
    permission_id VARCHAR(36),
    PRIMARY KEY (role_id, permission_id),
    FOREIGN KEY (role_id) REFERENCES roles(id),
    FOREIGN KEY (permission_id) REFERENCES permissions(id)
);

-- Households and Residents
CREATE TABLE households (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    barangay_id VARCHAR(36) NOT NULL,
    household_no VARCHAR(50) UNIQUE NOT NULL,
    address_line TEXT NOT NULL,
    purok VARCHAR(50),
    lat DECIMAL(10,8),
    lng DECIMAL(11,8),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (barangay_id) REFERENCES barangays(id)
);

CREATE TABLE residents (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    household_id VARCHAR(36),
    barangay_id VARCHAR(36) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    middle_name VARCHAR(100),
    last_name VARCHAR(100) NOT NULL,
    suffix VARCHAR(20),
    sex ENUM('Male','Female','Other'),
    birthdate DATE NOT NULL,
    civil_status VARCHAR(20),
    education VARCHAR(50),
    occupation VARCHAR(100),
    mobile VARCHAR(20),
    email VARCHAR(100),
    national_id_no VARCHAR(50),
    address TEXT,
    qr_code VARCHAR(100) UNIQUE,
    status VARCHAR(20) DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (household_id) REFERENCES households(id),
    FOREIGN KEY (barangay_id) REFERENCES barangays(id)
);

-- Users and Authentication
CREATE TABLE users (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    resident_id VARCHAR(36),
    is_active BOOLEAN DEFAULT true,
    last_login_at TIMESTAMP NULL,
    mfa_enabled BOOLEAN DEFAULT false,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (resident_id) REFERENCES residents(id)
);

CREATE TABLE user_roles (
    user_id VARCHAR(36),
    role_id VARCHAR(36),
    PRIMARY KEY (user_id, role_id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (role_id) REFERENCES roles(id)
);

-- Clearances and Certificates
CREATE TABLE clearance_requests (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    resident_id VARCHAR(36) NOT NULL,
    certificate_type_id VARCHAR(36) NOT NULL,
    purpose TEXT,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    tracking_no VARCHAR(50) UNIQUE NOT NULL,
    requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    approved_by VARCHAR(36),
    approved_at TIMESTAMP NULL,
    released_at TIMESTAMP NULL,
    remarks TEXT,
    FOREIGN KEY (resident_id) REFERENCES residents(id),
    FOREIGN KEY (certificate_type_id) REFERENCES certificate_types(id),
    FOREIGN KEY (approved_by) REFERENCES users(id)
);

CREATE TABLE payments (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    clearance_request_id VARCHAR(36),
    amount DECIMAL(10,2) NOT NULL,
    method ENUM('cash','gcash','card'),
    or_no VARCHAR(50),
    paid_by VARCHAR(100),
    paid_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (clearance_request_id) REFERENCES clearance_requests(id)
);

-- Projects and Finance
CREATE TABLE projects (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    barangay_id VARCHAR(36) NOT NULL,
    title VARCHAR(200) NOT NULL,
    category VARCHAR(50),
    owner_user_id VARCHAR(36),
    status VARCHAR(20) DEFAULT 'planned',
    start_date DATE,
    end_date DATE,
    summary TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (barangay_id) REFERENCES barangays(id),
    FOREIGN KEY (owner_user_id) REFERENCES users(id)
);

-- Incidents and Cases
CREATE TABLE incidents (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    barangay_id VARCHAR(36) NOT NULL,
    type VARCHAR(50),
    date_time TIMESTAMP NOT NULL,
    location_text TEXT,
    lat DECIMAL(10,8),
    lng DECIMAL(11,8),
    reported_by_resident_id VARCHAR(36),
    description TEXT,
    status VARCHAR(20) DEFAULT 'open',
    created_by VARCHAR(36),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (barangay_id) REFERENCES barangays(id),
    FOREIGN KEY (reported_by_resident_id) REFERENCES residents(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Communications
CREATE TABLE announcements (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    barangay_id VARCHAR(36) NOT NULL,
    title VARCHAR(200) NOT NULL,
    content_md TEXT,
    audience VARCHAR(20) DEFAULT 'public',
    publish_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expire_at TIMESTAMP NULL,
    created_by VARCHAR(36),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (barangay_id) REFERENCES barangays(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Audit Trail
CREATE TABLE audit_logs (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    actor_user_id VARCHAR(36),
    action VARCHAR(50) NOT NULL,
    entity VARCHAR(50) NOT NULL,
    entity_id VARCHAR(36),
    before_json JSON,
    after_json JSON,
    ip VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    sig VARCHAR(255),
    FOREIGN KEY (actor_user_id) REFERENCES users(id)
);

-- Health & Social Services
CREATE TABLE health_profiles (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    resident_id VARCHAR(36) NOT NULL,
    blood_type VARCHAR(5),
    allergies TEXT,
    chronic_conditions TEXT,
    last_checkup_at DATE,
    philhealth_no VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (resident_id) REFERENCES residents(id)
);

CREATE TABLE immunizations (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    resident_id VARCHAR(36) NOT NULL,
    vaccine VARCHAR(100) NOT NULL,
    dose_no INT,
    date_administered DATE NOT NULL,
    provider VARCHAR(100),
    lot_no VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (resident_id) REFERENCES residents(id)
);

CREATE TABLE beneficiaries (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    resident_id VARCHAR(36) NOT NULL,
    program ENUM('Senior','PWD','SoloParent','4Ps','Others') NOT NULL,
    id_no VARCHAR(50),
    status VARCHAR(20) DEFAULT 'active',
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (resident_id) REFERENCES residents(id)
);

CREATE TABLE aid_releases (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    beneficiary_id VARCHAR(36) NOT NULL,
    date DATE NOT NULL,
    amount DECIMAL(10,2),
    purpose VARCHAR(200),
    released_by VARCHAR(36),
    ack_file VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (beneficiary_id) REFERENCES beneficiaries(id),
    FOREIGN KEY (released_by) REFERENCES users(id)
);

-- Lupon Cases
CREATE TABLE cases (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    incident_id VARCHAR(36),
    case_no VARCHAR(50) UNIQUE NOT NULL,
    complainant_resident_id VARCHAR(36),
    respondent_resident_id VARCHAR(36),
    status ENUM('filed','scheduled','settled','referred','dismissed') DEFAULT 'filed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (incident_id) REFERENCES incidents(id),
    FOREIGN KEY (complainant_resident_id) REFERENCES residents(id),
    FOREIGN KEY (respondent_resident_id) REFERENCES residents(id)
);

CREATE TABLE lupon_sessions (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    case_id VARCHAR(36) NOT NULL,
    schedule_at TIMESTAMP NOT NULL,
    venue VARCHAR(200),
    mediator_user_id VARCHAR(36),
    notes TEXT,
    outcome ENUM('settled','failed','referred'),
    minutes_file VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (case_id) REFERENCES cases(id),
    FOREIGN KEY (mediator_user_id) REFERENCES users(id)
);

-- Budgets and Disbursements
CREATE TABLE budgets (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    project_id VARCHAR(36) NOT NULL,
    fiscal_year INT NOT NULL,
    source ENUM('IRA','20% Dev Fund','Others') DEFAULT 'IRA',
    amount_allocated DECIMAL(15,2),
    amount_revised DECIMAL(15,2),
    approved_by VARCHAR(36),
    approved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id),
    FOREIGN KEY (approved_by) REFERENCES users(id)
);

CREATE TABLE disbursements (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    project_id VARCHAR(36) NOT NULL,
    date DATE NOT NULL,
    payee VARCHAR(200),
    amount DECIMAL(15,2) NOT NULL,
    mop ENUM('cash','transfer','check') DEFAULT 'cash',
    dv_no VARCHAR(50),
    ors_no VARCHAR(50),
    particulars TEXT,
    attachment_id VARCHAR(36),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id)
);

CREATE TABLE procurements (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    project_id VARCHAR(36) NOT NULL,
    mode ENUM('SVP','Public Bidding','Shopping','Others') DEFAULT 'SVP',
    pr_no VARCHAR(50),
    po_no VARCHAR(50),
    supplier VARCHAR(200),
    status VARCHAR(50),
    award_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id)
);

-- Communications & Surveys
CREATE TABLE surveys (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    announcement_id VARCHAR(36),
    title VARCHAR(200) NOT NULL,
    questions_json JSON,
    status ENUM('draft','active','closed') DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (announcement_id) REFERENCES announcements(id)
);

CREATE TABLE survey_responses (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    survey_id VARCHAR(36) NOT NULL,
    resident_id VARCHAR(36),
    answers_json JSON,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (survey_id) REFERENCES surveys(id),
    FOREIGN KEY (resident_id) REFERENCES residents(id)
);

-- Attachments
CREATE TABLE attachments (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    file_name VARCHAR(255) NOT NULL,
    mime_type VARCHAR(100),
    size_bytes INT,
    path VARCHAR(500),
    hash_sha256 VARCHAR(64),
    uploaded_by VARCHAR(36),
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (uploaded_by) REFERENCES users(id)
);

-- Sample Data
INSERT INTO barangays (id, name, city_municipality, province, region, psgc_code) VALUES 
('550e8400-e29b-41d4-a716-446655440000', 'Sample Barangay', 'Sample City', 'Sample Province', 'NCR', '137404001');

INSERT INTO certificate_types (id, code, name, fee_amount, requirements_json) VALUES 
('550e8400-e29b-41d4-a716-446655440001', 'BRGY_CLEAR', 'Barangay Clearance', 50.00, '{"requirements": ["Valid ID", "Proof of Residency"]}'),
('550e8400-e29b-41d4-a716-446655440002', 'INDIGENCY', 'Certificate of Indigency', 0.00, '{"requirements": ["Valid ID", "Barangay ID"]}'),
('550e8400-e29b-41d4-a716-446655440003', 'RESIDENCY', 'Certificate of Residency', 30.00, '{"requirements": ["Valid ID", "Proof of Address"]}'),
('550e8400-e29b-41d4-a716-446655440009', 'BUSINESS_PERMIT', 'Business Permit', 100.00, '{"requirements": ["Business Registration", "Valid ID"]}'),
('550e8400-e29b-41d4-a716-446655440010', 'GOOD_MORAL', 'Good Moral Certificate', 25.00, '{"requirements": ["Valid ID", "Character Reference"]}');

INSERT INTO roles (id, name, description) VALUES 
('550e8400-e29b-41d4-a716-446655440004', 'admin', 'System Administrator'),
('550e8400-e29b-41d4-a716-446655440005', 'captain', 'Barangay Captain'),
('550e8400-e29b-41d4-a716-446655440006', 'secretary', 'Barangay Secretary'),
('550e8400-e29b-41d4-a716-446655440007', 'staff', 'Barangay Staff'),
('550e8400-e29b-41d4-a716-446655440011', 'treasurer', 'Barangay Treasurer'),
('550e8400-e29b-41d4-a716-446655440012', 'kagawad', 'Barangay Kagawad'),
('550e8400-e29b-41d4-a716-446655440013', 'lupon', 'Lupon Member'),
('550e8400-e29b-41d4-a716-446655440014', 'sk', 'SK Official'),
('550e8400-e29b-41d4-a716-446655440015', 'resident', 'Resident');

-- Permissions System
INSERT INTO permissions (id, code, description) VALUES 
('perm-001', 'residents.create', 'Create residents'),
('perm-002', 'residents.read', 'View residents'),
('perm-003', 'residents.update', 'Update residents'),
('perm-004', 'residents.delete', 'Delete residents'),
('perm-005', 'clearances.create', 'Create clearance requests'),
('perm-006', 'clearances.read', 'View clearances'),
('perm-007', 'clearances.approve', 'Approve clearances'),
('perm-008', 'projects.create', 'Create projects'),
('perm-009', 'projects.read', 'View projects'),
('perm-010', 'finance.read', 'View financial records'),
('perm-011', 'finance.create', 'Create financial records'),
('perm-012', 'incidents.create', 'Create incidents'),
('perm-013', 'incidents.read', 'View incidents'),
('perm-014', 'announcements.create', 'Create announcements'),
('perm-015', 'announcements.read', 'View announcements');

-- Role Permissions (after roles and permissions are created)
INSERT INTO role_permissions (role_id, permission_id) VALUES 
-- Admin permissions
('550e8400-e29b-41d4-a716-446655440004', 'perm-001'),
('550e8400-e29b-41d4-a716-446655440004', 'perm-002'),
('550e8400-e29b-41d4-a716-446655440004', 'perm-003'),
('550e8400-e29b-41d4-a716-446655440004', 'perm-004'),
('550e8400-e29b-41d4-a716-446655440004', 'perm-005'),
('550e8400-e29b-41d4-a716-446655440004', 'perm-006'),
('550e8400-e29b-41d4-a716-446655440004', 'perm-007'),
('550e8400-e29b-41d4-a716-446655440004', 'perm-008'),
('550e8400-e29b-41d4-a716-446655440004', 'perm-009'),
('550e8400-e29b-41d4-a716-446655440004', 'perm-010'),
('550e8400-e29b-41d4-a716-446655440004', 'perm-011'),
('550e8400-e29b-41d4-a716-446655440004', 'perm-012'),
('550e8400-e29b-41d4-a716-446655440004', 'perm-013'),
('550e8400-e29b-41d4-a716-446655440004', 'perm-014'),
('550e8400-e29b-41d4-a716-446655440004', 'perm-015'),
-- Captain permissions
('550e8400-e29b-41d4-a716-446655440005', 'perm-002'),
('550e8400-e29b-41d4-a716-446655440005', 'perm-006'),
('550e8400-e29b-41d4-a716-446655440005', 'perm-007'),
('550e8400-e29b-41d4-a716-446655440005', 'perm-009'),
('550e8400-e29b-41d4-a716-446655440005', 'perm-010'),
('550e8400-e29b-41d4-a716-446655440005', 'perm-013'),
('550e8400-e29b-41d4-a716-446655440005', 'perm-014'),
-- Staff permissions
('550e8400-e29b-41d4-a716-446655440007', 'perm-001'),
('550e8400-e29b-41d4-a716-446655440007', 'perm-002'),
('550e8400-e29b-41d4-a716-446655440007', 'perm-003'),
('550e8400-e29b-41d4-a716-446655440007', 'perm-005'),
('550e8400-e29b-41d4-a716-446655440007', 'perm-006'),
('550e8400-e29b-41d4-a716-446655440007', 'perm-008'),
('550e8400-e29b-41d4-a716-446655440007', 'perm-009'),
('550e8400-e29b-41d4-a716-446655440007', 'perm-012'),
('550e8400-e29b-41d4-a716-446655440007', 'perm-013'),
('550e8400-e29b-41d4-a716-446655440007', 'perm-014'),
('550e8400-e29b-41d4-a716-446655440007', 'perm-015');

INSERT INTO users (id, username, password_hash, email, is_active) VALUES 
('550e8400-e29b-41d4-a716-446655440008', 'admin', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'admin@barangay.gov.ph', true);

INSERT INTO user_roles (user_id, role_id) VALUES 
('550e8400-e29b-41d4-a716-446655440008', '550e8400-e29b-41d4-a716-446655440004');

-- Sample Household and Residents
INSERT INTO households (id, barangay_id, household_no, address_line, purok) VALUES 
('house-001', '550e8400-e29b-41d4-a716-446655440000', 'HH-001', '123 Main Street', 'Purok 1'),
('house-002', '550e8400-e29b-41d4-a716-446655440000', 'HH-002', '456 Oak Avenue', 'Purok 2');

INSERT INTO residents (id, household_id, barangay_id, first_name, last_name, sex, birthdate, qr_code) VALUES 
('res-001', 'house-001', '550e8400-e29b-41d4-a716-446655440000', 'Juan', 'Dela Cruz', 'Male', '1980-01-15', 'QR20241215001'),
('res-002', 'house-001', '550e8400-e29b-41d4-a716-446655440000', 'Maria', 'Dela Cruz', 'Female', '1985-03-20', 'QR20241215002'),
('res-003', 'house-002', '550e8400-e29b-41d4-a716-446655440000', 'Pedro', 'Santos', 'Male', '1975-07-10', 'QR20241215003');

-- Sample Projects
INSERT INTO projects (id, barangay_id, title, category, status, summary) VALUES 
('proj-001', '550e8400-e29b-41d4-a716-446655440000', 'Road Improvement Project', 'Infrastructure', 'ongoing', 'Concrete road construction in Purok 1-3'),
('proj-002', '550e8400-e29b-41d4-a716-446655440000', 'Health Center Renovation', 'Health', 'planned', 'Renovation of barangay health center facilities');

-- Sample Announcements
INSERT INTO announcements (id, barangay_id, title, content_md, created_by) VALUES 
('ann-001', '550e8400-e29b-41d4-a716-446655440000', 'Community Assembly Meeting', 'All residents are invited to attend the monthly community assembly on December 20, 2024 at 7:00 PM at the Barangay Hall.', '550e8400-e29b-41d4-a716-446655440008'),
('ann-002', '550e8400-e29b-41d4-a716-446655440000', 'Vaccination Drive', 'Free vaccination for children will be conducted on December 22, 2024 from 8:00 AM to 5:00 PM at the Health Center.', '550e8400-e29b-41d4-a716-446655440008');