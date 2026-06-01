-- Terra Invest Co. full XAMPP/phpMyAdmin setup
-- Import this file in phpMyAdmin or run it with the MySQL client.

CREATE DATABASE IF NOT EXISTS terra_invest CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE terra_invest;

CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    id INT GENERATED ALWAYS AS (user_id) VIRTUAL UNIQUE,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(180) NOT NULL UNIQUE,
    phone VARCHAR(30) NULL,
    password VARCHAR(255) NOT NULL,
    account_status ENUM('active','suspended') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_users_email (email),
    INDEX idx_users_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admins (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(180) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admins_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default XAMPP admin: admin@terrainvest.local / TerraAdmin@123
INSERT INTO admins (name, email, password)
SELECT 'Terra Admin', 'admin@terrainvest.local', '$2y$12$P50s6R7rtqPt8ifF6jHTNuheQKnjiAdwesS2Y5TnHGO1csGICWM5a'
WHERE NOT EXISTS (SELECT 1 FROM admins WHERE email = 'admin@terrainvest.local');

CREATE TABLE IF NOT EXISTS properties (
    property_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    title VARCHAR(180) NOT NULL,
    property_type VARCHAR(80) NOT NULL,
    price DECIMAL(15,2) NOT NULL,
    area DECIMAL(15,2) NOT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    amenities TEXT NULL,
    is_verified TINYINT(1) NOT NULL DEFAULT 0,
    is_site_inspected TINYINT(1) NOT NULL DEFAULT 0,
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('active','archived','deleted') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_properties_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_properties_user_id (user_id),
    INDEX idx_properties_city_state (city, state),
    INDEX idx_properties_status (status),
    INDEX idx_properties_featured (is_featured),
    INDEX idx_properties_verified (is_verified),
    FULLTEXT KEY ft_properties_search (title, description, amenities, city, state)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- App-compatible listing table used by existing upload/search pages.
CREATE TABLE IF NOT EXISTS listings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(180) NOT NULL,
    price DECIMAL(15,2) NOT NULL,
    area DECIMAL(15,2) NOT NULL,
    location VARCHAR(220) NOT NULL,
    property_type VARCHAR(80) NOT NULL,
    description TEXT NOT NULL,
    amenities TEXT NULL,
    images JSON NULL,
    video VARCHAR(255) NULL,
    subscription_type ENUM('basic','premium','featured') NOT NULL DEFAULT 'basic',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_listings_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_listings_user_id (user_id),
    INDEX idx_listings_created_at (created_at),
    INDEX idx_listings_subscription (subscription_type),
    FULLTEXT KEY ft_listings_search (title, description, amenities, location, property_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS property_images (
    image_id INT AUTO_INCREMENT PRIMARY KEY,
    property_id INT NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_property_images_property FOREIGN KEY (property_id) REFERENCES properties(property_id) ON DELETE CASCADE,
    INDEX idx_property_images_property_id (property_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS property_documents (
    document_id INT AUTO_INCREMENT PRIMARY KEY,
    property_id INT NOT NULL,
    document_type ENUM('7_12','ferfar','title_report') NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_property_documents_property FOREIGN KEY (property_id) REFERENCES properties(property_id) ON DELETE CASCADE,
    UNIQUE KEY uq_property_document_type (property_id, document_type),
    INDEX idx_property_documents_property_id (property_id),
    INDEX idx_property_documents_type (document_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS listing_documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    listing_id INT NOT NULL,
    doc_type VARCHAR(64) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    verification_status VARCHAR(64) NOT NULL DEFAULT 'Available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_listing_documents_listing FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE,
    INDEX idx_listing_documents_listing_id (listing_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS subscriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    plan_type ENUM('basic','premium','featured') NOT NULL DEFAULT 'basic',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_subscriptions_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_subscriptions_user_id (user_id),
    INDEX idx_subscriptions_plan_type (plan_type),
    INDEX idx_subscriptions_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inquiries (
    inquiry_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    property_id INT NOT NULL,
    message TEXT NOT NULL,
    status ENUM('pending','active','site_visit_scheduled','closed') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_inquiries_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_inquiries_listing FOREIGN KEY (property_id) REFERENCES listings(id) ON DELETE CASCADE,
    INDEX idx_inquiries_user_id (user_id),
    INDEX idx_inquiries_property_id (property_id),
    INDEX idx_inquiries_status (status),
    INDEX idx_inquiries_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS conversations (
    conversation_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    property_id INT NOT NULL,
    inquiry_id INT NULL,
    status ENUM('pending','active','site_visit_scheduled','closed') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_conversations_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_conversations_listing FOREIGN KEY (property_id) REFERENCES listings(id) ON DELETE CASCADE,
    CONSTRAINT fk_conversations_inquiry FOREIGN KEY (inquiry_id) REFERENCES inquiries(inquiry_id) ON DELETE SET NULL,
    UNIQUE KEY uq_conversation_user_property (user_id, property_id),
    INDEX idx_conversations_user_id (user_id),
    INDEX idx_conversations_property_id (property_id),
    INDEX idx_conversations_status (status),
    INDEX idx_conversations_updated_at (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS messages (
    message_id INT AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT NOT NULL,
    sender_type ENUM('user','admin') NOT NULL,
    sender_id INT NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_messages_conversation FOREIGN KEY (conversation_id) REFERENCES conversations(conversation_id) ON DELETE CASCADE,
    INDEX idx_messages_conversation_id (conversation_id),
    INDEX idx_messages_sender (sender_type, sender_id),
    INDEX idx_messages_read (is_read),
    INDEX idx_messages_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS saved_properties (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    property_id INT NULL,
    listing_id INT NOT NULL,
    saved_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_saved_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_saved_listing FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE,
    CONSTRAINT fk_saved_property FOREIGN KEY (property_id) REFERENCES properties(property_id) ON DELETE SET NULL,
    UNIQUE KEY uq_saved_user_listing (user_id, listing_id),
    INDEX idx_saved_user_id (user_id),
    INDEX idx_saved_property_id (property_id),
    INDEX idx_saved_listing_id (listing_id),
    INDEX idx_saved_saved_at (saved_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS recently_viewed (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    property_id INT NULL,
    listing_id INT NOT NULL,
    viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_recent_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_recent_listing FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE,
    CONSTRAINT fk_recent_property FOREIGN KEY (property_id) REFERENCES properties(property_id) ON DELETE SET NULL,
    UNIQUE KEY uq_recently_viewed_user_listing (user_id, listing_id),
    INDEX idx_recent_user_id (user_id),
    INDEX idx_recent_property_id (property_id),
    INDEX idx_recent_listing_id (listing_id),
    INDEX idx_recent_viewed_at (viewed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_visit_requests (
    visit_id INT AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT NOT NULL,
    user_id INT NOT NULL,
    property_id INT NOT NULL,
    requested_at DATETIME NOT NULL,
    scheduled_at DATETIME NULL,
    status ENUM('pending','approved','rejected','rescheduled') NOT NULL DEFAULT 'pending',
    admin_note TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_visits_conversation FOREIGN KEY (conversation_id) REFERENCES conversations(conversation_id) ON DELETE CASCADE,
    CONSTRAINT fk_visits_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_visits_listing FOREIGN KEY (property_id) REFERENCES listings(id) ON DELETE CASCADE,
    INDEX idx_visits_conversation_id (conversation_id),
    INDEX idx_visits_user_id (user_id),
    INDEX idx_visits_property_id (property_id),
    INDEX idx_visits_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_inquiries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(80) NOT NULL,
    email VARCHAR(120) NOT NULL,
    phone VARCHAR(24) NOT NULL,
    subject VARCHAR(120) NOT NULL,
    inquiry_type ENUM('Buying','Selling','Verification','Investment','Legal','Other') NOT NULL,
    message TEXT NOT NULL,
    property_id INT NULL,
    property_title VARCHAR(180) NULL,
    property_location VARCHAR(220) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_contact_inquiries_email (email),
    INDEX idx_contact_inquiries_property_id (property_id),
    INDEX idx_contact_inquiries_inquiry_type (inquiry_type),
    INDEX idx_contact_inquiries_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
