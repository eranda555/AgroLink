-- AgroLink | MySQL 8.0.16+ | Import into a new database before seed.sql.
CREATE DATABASE IF NOT EXISTS agrolink CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE agrolink;

CREATE TABLE users (
    user_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('administrator','farmer','buyer','investor') NOT NULL,
    phone VARCHAR(20) NULL,
    account_status ENUM('active','suspended','deactivated') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE farmer_profiles (
    farmer_profile_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    address VARCHAR(255) NULL,
    district VARCHAR(100) NULL,
    description TEXT NULL,
    FOREIGN KEY (user_id) REFERENCES users (user_id)
) ENGINE=InnoDB;

CREATE TABLE buyer_profiles (
    buyer_profile_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    buyer_type ENUM('individual','business') NOT NULL,
    business_name VARCHAR(150) NULL,
    business_address VARCHAR(255) NULL,
    FOREIGN KEY (user_id) REFERENCES users (user_id)
) ENGINE=InnoDB;

CREATE TABLE farms (
    farm_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    farmer_id INT UNSIGNED NOT NULL,
    farm_name VARCHAR(150) NOT NULL,
    location VARCHAR(255) NOT NULL,
    district VARCHAR(100) NULL,
    land_area DECIMAL(10,2) NOT NULL CHECK (land_area > 0),
    land_area_unit ENUM('acre','hectare') NOT NULL DEFAULT 'acre',
    description TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE (farm_id, farmer_id),
    INDEX (district),
    FOREIGN KEY (farmer_id) REFERENCES users (user_id)
) ENGINE=InnoDB;

CREATE TABLE categories (
    category_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE products (
    product_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    farmer_id INT UNSIGNED NOT NULL,
    farm_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    product_name VARCHAR(150) NOT NULL,
    description TEXT NULL,
    unit VARCHAR(30) NOT NULL,
    price DECIMAL(12,2) NOT NULL CHECK (price > 0),
    available_quantity DECIMAL(12,3) NOT NULL DEFAULT 0 CHECK (available_quantity >= 0),
    image_path VARCHAR(255) NULL,
    listing_status ENUM('draft','active','inactive','sold_out') NOT NULL DEFAULT 'draft',
    approval_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX public_listing (approval_status, listing_status, product_id),
    FOREIGN KEY (farmer_id) REFERENCES users (user_id),
    FOREIGN KEY (farm_id, farmer_id) REFERENCES farms (farm_id, farmer_id),
    FOREIGN KEY (category_id) REFERENCES categories (category_id)
) ENGINE=InnoDB;

CREATE TABLE harvest_listings (
    harvest_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    farmer_id INT UNSIGNED NOT NULL,
    farm_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    crop_name VARCHAR(150) NOT NULL,
    estimated_quantity DECIMAL(12,3) NOT NULL CHECK (estimated_quantity > 0),
    quantity_unit VARCHAR(30) NOT NULL,
    expected_harvest_date DATE NOT NULL,
    location VARCHAR(255) NOT NULL,
    district VARCHAR(100) NULL,
    indicative_price DECIMAL(12,2) NULL CHECK (indicative_price >= 0),
    status ENUM('draft','pending','published','closed','rejected') NOT NULL DEFAULT 'draft',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (farmer_id) REFERENCES users (user_id),
    FOREIGN KEY (farm_id, farmer_id) REFERENCES farms (farm_id, farmer_id),
    FOREIGN KEY (category_id) REFERENCES categories (category_id)
) ENGINE=InnoDB;

CREATE TABLE procurement_requests (
    request_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    buyer_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NULL,
    crop_name VARCHAR(150) NOT NULL,
    required_quantity DECIMAL(12,3) NOT NULL CHECK (required_quantity > 0),
    quantity_unit VARCHAR(30) NOT NULL,
    preferred_min_price DECIMAL(12,2) NULL CHECK (preferred_min_price >= 0),
    preferred_max_price DECIMAL(12,2) NULL CHECK (preferred_max_price >= 0),
    location VARCHAR(255) NOT NULL,
    district VARCHAR(100) NULL,
    required_date DATE NOT NULL,
    request_status ENUM('open','closed','fulfilled','cancelled') NOT NULL DEFAULT 'open',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CHECK (preferred_max_price >= preferred_min_price),
    FOREIGN KEY (buyer_id) REFERENCES users (user_id),
    FOREIGN KEY (category_id) REFERENCES categories (category_id)
) ENGINE=InnoDB;

CREATE TABLE procurement_offers (
    offer_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    request_id INT UNSIGNED NOT NULL,
    farmer_id INT UNSIGNED NOT NULL,
    offered_quantity DECIMAL(12,3) NOT NULL CHECK (offered_quantity > 0),
    offered_price DECIMAL(12,2) NOT NULL CHECK (offered_price > 0),
    comments TEXT NULL,
    offer_status ENUM('pending','accepted','rejected','withdrawn') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    -- Only accepted rows produce a non-null key, so pending offers can coexist.
    accepted_request_id INT UNSIGNED GENERATED ALWAYS AS
        (CASE WHEN offer_status = 'accepted' THEN request_id END) STORED,
    UNIQUE (accepted_request_id),
    FOREIGN KEY (request_id) REFERENCES procurement_requests (request_id),
    FOREIGN KEY (farmer_id) REFERENCES users (user_id)
) ENGINE=InnoDB;

CREATE TABLE orders (
    order_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(30) NOT NULL UNIQUE,
    buyer_id INT UNSIGNED NOT NULL,
    farmer_id INT UNSIGNED NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL CHECK (subtotal > 0),
    total_amount DECIMAL(12,2) NOT NULL CHECK (total_amount > 0),
    order_status ENUM('pending','accepted','rejected','processing','ready','completed','cancelled') NOT NULL DEFAULT 'pending',
    buyer_note TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (buyer_id) REFERENCES users (user_id),
    FOREIGN KEY (farmer_id) REFERENCES users (user_id)
) ENGINE=InnoDB;

CREATE TABLE order_items (
    order_item_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    product_name_snapshot VARCHAR(150) NOT NULL,
    unit VARCHAR(30) NOT NULL,
    unit_price DECIMAL(12,2) NOT NULL CHECK (unit_price > 0),
    quantity DECIMAL(12,3) NOT NULL CHECK (quantity > 0),
    line_total DECIMAL(12,2) NOT NULL CHECK (line_total > 0),
    FOREIGN KEY (order_id) REFERENCES orders (order_id),
    FOREIGN KEY (product_id) REFERENCES products (product_id)
) ENGINE=InnoDB;

CREATE TABLE cultivation_plans (
    plan_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    farmer_id INT UNSIGNED NOT NULL,
    farm_id INT UNSIGNED NOT NULL,
    crop_name VARCHAR(150) NOT NULL,
    land_area DECIMAL(10,2) NOT NULL CHECK (land_area > 0),
    land_area_unit ENUM('acre','hectare') NOT NULL DEFAULT 'acre',
    planting_date DATE NOT NULL,
    expected_harvest_date DATE NOT NULL,
    expected_yield DECIMAL(12,3) NOT NULL CHECK (expected_yield > 0),
    yield_unit VARCHAR(30) NOT NULL,
    expected_selling_price DECIMAL(12,2) NOT NULL CHECK (expected_selling_price >= 0),
    total_estimated_expenses DECIMAL(12,2) NOT NULL DEFAULT 0 CHECK (total_estimated_expenses >= 0),
    estimated_revenue DECIMAL(12,2) NOT NULL DEFAULT 0 CHECK (estimated_revenue >= 0),
    estimated_profit_loss DECIMAL(12,2) NOT NULL DEFAULT 0,
    plan_status ENUM('draft','active','completed','cancelled') NOT NULL DEFAULT 'draft',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE (plan_id, farmer_id),
    CHECK (expected_harvest_date >= planting_date),
    FOREIGN KEY (farmer_id) REFERENCES users (user_id),
    FOREIGN KEY (farm_id, farmer_id) REFERENCES farms (farm_id, farmer_id)
) ENGINE=InnoDB;

CREATE TABLE cultivation_expenses (
    expense_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    plan_id INT UNSIGNED NOT NULL,
    description VARCHAR(255) NOT NULL,
    expense_category ENUM('seeds','fertiliser','labour','water','equipment','transport','other') NOT NULL DEFAULT 'other',
    estimated_amount DECIMAL(12,2) NOT NULL CHECK (estimated_amount >= 0),
    expense_date DATE NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (plan_id) REFERENCES cultivation_plans (plan_id)
) ENGINE=InnoDB;

CREATE TABLE funding_proposals (
    proposal_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    farmer_id INT UNSIGNED NOT NULL,
    plan_id INT UNSIGNED NOT NULL,
    project_description TEXT NOT NULL,
    crop_name VARCHAR(150) NOT NULL,
    funding_purpose TEXT NOT NULL,
    requested_amount DECIMAL(12,2) NOT NULL CHECK (requested_amount > 0),
    expected_duration_months SMALLINT UNSIGNED NOT NULL CHECK (expected_duration_months > 0),
    estimated_cost DECIMAL(12,2) NOT NULL CHECK (estimated_cost >= 0),
    proposed_terms TEXT NOT NULL,
    proposal_status ENUM('draft','pending_review','approved','rejected','published','closed') NOT NULL DEFAULT 'draft',
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (farmer_id) REFERENCES users (user_id),
    FOREIGN KEY (plan_id, farmer_id) REFERENCES cultivation_plans (plan_id, farmer_id),
    FOREIGN KEY (reviewed_by) REFERENCES users (user_id)
) ENGINE=InnoDB;

CREATE TABLE funding_offers (
    funding_offer_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    proposal_id INT UNSIGNED NOT NULL,
    investor_id INT UNSIGNED NOT NULL,
    offered_amount DECIMAL(12,2) NOT NULL CHECK (offered_amount > 0),
    proposed_arrangement ENUM('profit_sharing','loan','produce_sponsorship','grant','other') NOT NULL,
    proposed_terms TEXT NOT NULL,
    offer_status ENUM('pending','accepted','rejected','withdrawn') NOT NULL DEFAULT 'pending',
    submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (proposal_id) REFERENCES funding_proposals (proposal_id),
    FOREIGN KEY (investor_id) REFERENCES users (user_id)
) ENGINE=InnoDB;

CREATE TABLE funding_agreements (
    agreement_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    funding_offer_id INT UNSIGNED NOT NULL UNIQUE,
    agreed_amount DECIMAL(12,2) NOT NULL CHECK (agreed_amount > 0),
    agreed_terms TEXT NOT NULL,
    agreement_status ENUM('awaiting_investor_acceptance','active','completed','terminated') NOT NULL DEFAULT 'awaiting_investor_acceptance',
    farmer_accepted_at DATETIME NOT NULL,
    investor_accepted_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CHECK (agreement_status <> 'active' OR investor_accepted_at IS NOT NULL),
    FOREIGN KEY (funding_offer_id) REFERENCES funding_offers (funding_offer_id)
) ENGINE=InnoDB;

CREATE TABLE project_updates (
    update_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    agreement_id INT UNSIGNED NOT NULL,
    posted_by INT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    progress_percentage DECIMAL(5,2) NULL,
    image_path VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK (progress_percentage BETWEEN 0 AND 100),
    FOREIGN KEY (agreement_id) REFERENCES funding_agreements (agreement_id),
    FOREIGN KEY (posted_by) REFERENCES users (user_id)
) ENGINE=InnoDB;

-- Reserved for the proposed subscription extension. No live billing.
CREATE TABLE subscription_plans (
    subscription_plan_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    plan_code VARCHAR(40) NOT NULL UNIQUE,
    plan_name VARCHAR(100) NOT NULL,
    description TEXT NULL,
    eligible_role ENUM('farmer','buyer','investor','all') NOT NULL,
    price_lkr DECIMAL(12,2) NOT NULL DEFAULT 0.00 CHECK (price_lkr >= 0),
    billing_period ENUM('none','monthly','yearly') NOT NULL DEFAULT 'none',
    plan_status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE plan_features (
    plan_feature_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    subscription_plan_id INT UNSIGNED NOT NULL,
    feature_code VARCHAR(60) NOT NULL,
    feature_name VARCHAR(120) NOT NULL,
    is_enabled BOOLEAN NOT NULL DEFAULT TRUE,
    usage_limit INT UNSIGNED NULL,
    usage_period ENUM('none','monthly','yearly') NOT NULL DEFAULT 'none',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (subscription_plan_id, feature_code),
    FOREIGN KEY (subscription_plan_id) REFERENCES subscription_plans (subscription_plan_id)
) ENGINE=InnoDB;

CREATE TABLE user_subscriptions (
    user_subscription_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    subscription_plan_id INT UNSIGNED NOT NULL,
    subscription_status ENUM('pending','active','rejected','cancelled','expired') NOT NULL DEFAULT 'pending',
    requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    start_date DATE NULL,
    end_date DATE NULL,
    reviewed_by INT UNSIGNED NULL,
    activated_at DATETIME NULL,
    cancelled_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CHECK (end_date >= start_date),
    FOREIGN KEY (user_id) REFERENCES users (user_id),
    FOREIGN KEY (subscription_plan_id) REFERENCES subscription_plans (subscription_plan_id),
    FOREIGN KEY (reviewed_by) REFERENCES users (user_id)
) ENGINE=InnoDB;

CREATE TABLE notifications (
    notification_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    notification_type ENUM('order_update','procurement_offer','offer_decision','funding_offer','project_update','subscription_change','general') NOT NULL DEFAULT 'general',
    related_entity_type VARCHAR(50) NULL,
    related_entity_id INT UNSIGNED NULL,
    is_read BOOLEAN NOT NULL DEFAULT FALSE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    read_at DATETIME NULL,
    INDEX (user_id, is_read, created_at),
    FOREIGN KEY (user_id) REFERENCES users (user_id)
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
    audit_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(80) NOT NULL,
    entity_id INT UNSIGNED NULL,
    details JSON NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (entity_type, entity_id),
    FOREIGN KEY (user_id) REFERENCES users (user_id)
) ENGINE=InnoDB;
