-- ============================================================
-- TechSolver Platform - Complete Database Schema
-- Run this on your AWS RDS MySQL Instance
-- ============================================================

CREATE DATABASE IF NOT EXISTS techsolver_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE techsolver_db;

-- Users Table
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    avatar VARCHAR(255) DEFAULT NULL,
    bio TEXT,
    role ENUM('user','moderator','admin') DEFAULT 'user',
    is_active TINYINT(1) DEFAULT 1,
    email_verified TINYINT(1) DEFAULT 0,
    verification_token VARCHAR(100),
    reset_token VARCHAR(100),
    reset_expires DATETIME,
    reputation INT DEFAULT 0,
    theme_preference ENUM('light','dark','system') DEFAULT 'system',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    INDEX idx_email (email),
    INDEX idx_username (username),
    INDEX idx_role (role)
) ENGINE=InnoDB;

-- Categories (Menu Items)
CREATE TABLE categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    icon VARCHAR(50),
    color VARCHAR(20),
    parent_id INT UNSIGNED DEFAULT NULL,
    post_count INT DEFAULT 0,
    sort_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_slug (slug),
    INDEX idx_parent (parent_id)
) ENGINE=InnoDB;

-- Insert Default Categories
INSERT INTO categories (name, slug, description, icon, color, sort_order) VALUES
('DevOps Issues', 'devops', 'CI/CD, Docker, Kubernetes, Jenkins, Ansible, Terraform issues', 'terminal', '#f97316', 1),
('Developer Issues', 'developer', 'Programming bugs, code errors, framework issues across all languages', 'code', '#3b82f6', 2),
('Cybersecurity Issues', 'cybersecurity', 'Security vulnerabilities, penetration testing, network security', 'shield', '#ef4444', 3),
('Data Science Issues', 'data-science', 'ML/AI models, data processing, Python libraries, Jupyter issues', 'bar-chart-2', '#8b5cf6', 4),
('SAP Issues', 'sap', 'SAP modules, ABAP, BASIS, Fiori, S/4HANA configuration problems', 'layers', '#06b6d4', 5),
('Data Analyst Issues', 'data-analyst', 'SQL queries, Excel, Power BI, Tableau, data visualization problems', 'pie-chart', '#10b981', 6),
('System Administrator Issues', 'sysadmin', 'Linux/Windows server, network, Active Directory, DNS, DHCP issues', 'server', '#f59e0b', 7),
('Cloud Issues', 'cloud', 'AWS, Azure, GCP configuration and deployment problems', 'cloud', '#6366f1', 8),
('Database Issues', 'database', 'MySQL, PostgreSQL, MongoDB, Oracle, Redis issues', 'database', '#ec4899', 9),
('Networking Issues', 'networking', 'TCP/IP, routing, switching, firewall, VPN configuration problems', 'wifi', '#14b8a6', 10);

-- Posts / Problems Table
CREATE TABLE posts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(300) UNIQUE NOT NULL,
    problem_description LONGTEXT NOT NULL,
    solution LONGTEXT NOT NULL,
    environment TEXT COMMENT 'OS, versions, tools used',
    tags VARCHAR(500),
    status ENUM('draft','published','archived','flagged') DEFAULT 'published',
    is_featured TINYINT(1) DEFAULT 0,
    views INT DEFAULT 0,
    upvotes INT DEFAULT 0,
    downvotes INT DEFAULT 0,
    comment_count INT DEFAULT 0,
    difficulty ENUM('beginner','intermediate','advanced') DEFAULT 'intermediate',
    time_to_solve VARCHAR(50),
    thumbnail VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
    INDEX idx_slug (slug),
    INDEX idx_category (category_id),
    INDEX idx_user (user_id),
    INDEX idx_status (status),
    FULLTEXT INDEX ft_search (title, problem_description, solution, tags)
) ENGINE=InnoDB;

-- Comments Table
CREATE TABLE comments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    parent_id INT UNSIGNED DEFAULT NULL,
    content TEXT NOT NULL,
    upvotes INT DEFAULT 0,
    is_solution TINYINT(1) DEFAULT 0,
    is_flagged TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES comments(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Votes Table
CREATE TABLE votes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    post_id INT UNSIGNED DEFAULT NULL,
    comment_id INT UNSIGNED DEFAULT NULL,
    vote_type ENUM('up','down') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_post_vote (user_id, post_id),
    UNIQUE KEY unique_comment_vote (user_id, comment_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (comment_id) REFERENCES comments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Tags Table
CREATE TABLE tags (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) UNIQUE NOT NULL,
    slug VARCHAR(50) UNIQUE NOT NULL,
    post_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Post Tags Pivot
CREATE TABLE post_tags (
    post_id INT UNSIGNED NOT NULL,
    tag_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (post_id, tag_id),
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (tag_id) REFERENCES tags(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Notifications Table
CREATE TABLE notifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    type ENUM('comment','vote','mention','admin','system') NOT NULL,
    message TEXT NOT NULL,
    link VARCHAR(255),
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_read (user_id, is_read)
) ENGINE=InnoDB;

-- Bookmarks Table
CREATE TABLE bookmarks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    post_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_bookmark (user_id, post_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Admin Activity Log
CREATE TABLE activity_log (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED,
    action VARCHAR(100) NOT NULL,
    target_type VARCHAR(50),
    target_id INT UNSIGNED,
    details TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Site Settings Table
CREATE TABLE settings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type ENUM('text','number','boolean','json') DEFAULT 'text',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO settings (setting_key, setting_value, setting_type) VALUES
('site_name', 'TechSolver', 'text'),
('site_tagline', 'Share Problems. Share Solutions. Build Together.', 'text'),
('maintenance_mode', '0', 'boolean'),
('allow_registration', '1', 'boolean'),
('posts_per_page', '12', 'number'),
('require_approval', '0', 'boolean');

-- Default Admin User (password: Admin@2024)
INSERT INTO users (username, email, password, full_name, role, is_active, email_verified)
VALUES ('admin', 'admin@techsolver.com', '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYz6TtxMaJobH3s0FNX8lHUOfqj0mGq6', 'Platform Admin', 'admin', 1, 1);
