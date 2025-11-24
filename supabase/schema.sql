-- ESPHO CMS Database Schema
-- Run this in Supabase SQL Editor

-- Enable UUID extension
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    email VARCHAR(255) UNIQUE,
    mobile_number VARCHAR(20) UNIQUE,
    telegram_id VARCHAR(255) UNIQUE,
    full_name VARCHAR(255) NOT NULL,
    password_hash TEXT,
    auth_provider VARCHAR(50) DEFAULT 'email', -- email, mobile, telegram, google, linkedin
    preferred_language VARCHAR(5) DEFAULT 'en',
    profile_image TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    email_verified BOOLEAN DEFAULT FALSE,
    mobile_verified BOOLEAN DEFAULT FALSE,
    role_id UUID,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW(),
    last_login TIMESTAMP
);

-- Permissions table
CREATE TABLE IF NOT EXISTS permissions (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    name VARCHAR(100) UNIQUE NOT NULL,
    display_name VARCHAR(255) NOT NULL,
    description TEXT,
    permission_group VARCHAR(50) NOT NULL, -- content_management, user_management, finance, system_settings, publications
    created_at TIMESTAMP DEFAULT NOW()
);

-- Roles table
CREATE TABLE IF NOT EXISTS roles (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    name VARCHAR(100) UNIQUE NOT NULL,
    display_name VARCHAR(255) NOT NULL,
    description TEXT,
    is_system_role BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- Role Permissions (many-to-many)
CREATE TABLE IF NOT EXISTS role_permissions (
    role_id UUID REFERENCES roles(id) ON DELETE CASCADE,
    permission_id UUID REFERENCES permissions(id) ON DELETE CASCADE,
    PRIMARY KEY (role_id, permission_id),
    created_at TIMESTAMP DEFAULT NOW()
);

-- User Permission Overrides (for specific user customizations)
CREATE TABLE IF NOT EXISTS user_permission_overrides (
    user_id UUID REFERENCES users(id) ON DELETE CASCADE,
    permission_id UUID REFERENCES permissions(id) ON DELETE CASCADE,
    is_granted BOOLEAN NOT NULL, -- true to grant, false to revoke
    PRIMARY KEY (user_id, permission_id),
    created_at TIMESTAMP DEFAULT NOW()
);

-- Add foreign key for users.role_id
ALTER TABLE users ADD CONSTRAINT fk_user_role 
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE SET NULL;

-- Content table (for pages, blogs, news, events)
CREATE TABLE IF NOT EXISTS content (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    title_en VARCHAR(500) NOT NULL,
    title_am VARCHAR(500),
    content_en TEXT NOT NULL,
    content_am TEXT,
    content_type VARCHAR(50) NOT NULL, -- page, blog, news, event, announcement
    status VARCHAR(50) DEFAULT 'draft', -- draft, published, archived
    slug VARCHAR(255) UNIQUE NOT NULL,
    featured_image TEXT,
    meta_description_en TEXT,
    meta_description_am TEXT,
    tags TEXT[], -- Array of tags
    author_id UUID REFERENCES users(id) ON DELETE SET NULL,
    views INTEGER DEFAULT 0,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW(),
    published_at TIMESTAMP
);

-- Publications table
CREATE TABLE IF NOT EXISTS publications (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    title_en VARCHAR(500) NOT NULL,
    title_am VARCHAR(500),
    content_en TEXT NOT NULL,
    content_am TEXT,
    authors TEXT[], -- Array of author names
    publication_date TIMESTAMP,
    journal_name VARCHAR(255),
    doi VARCHAR(255),
    pdf_url TEXT,
    featured_image TEXT,
    tags TEXT[],
    approval_status VARCHAR(50) DEFAULT 'pending_approval', -- pending_approval, approved, rejected
    reviewer_comments TEXT,
    submitter_id UUID REFERENCES users(id) ON DELETE SET NULL,
    reviewer_id UUID REFERENCES users(id) ON DELETE SET NULL,
    views INTEGER DEFAULT 0,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW(),
    reviewed_at TIMESTAMP
);

-- Events table (extended from content)
CREATE TABLE IF NOT EXISTS events (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    content_id UUID REFERENCES content(id) ON DELETE CASCADE,
    event_date TIMESTAMP NOT NULL,
    event_end_date TIMESTAMP,
    location_en VARCHAR(255),
    location_am VARCHAR(255),
    event_type VARCHAR(50), -- conference, workshop, webinar, meeting
    registration_link TEXT,
    max_participants INTEGER,
    created_at TIMESTAMP DEFAULT NOW()
);

-- Forms table
CREATE TABLE IF NOT EXISTS forms (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    title_en VARCHAR(255) NOT NULL,
    title_am VARCHAR(255),
    description_en TEXT,
    description_am TEXT,
    form_schema JSONB NOT NULL, -- Stores form field definitions
    is_active BOOLEAN DEFAULT TRUE,
    created_by UUID REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- Form Submissions table
CREATE TABLE IF NOT EXISTS form_submissions (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    form_id UUID REFERENCES forms(id) ON DELETE CASCADE,
    user_id UUID REFERENCES users(id) ON DELETE SET NULL,
    submission_data JSONB NOT NULL,
    submitted_at TIMESTAMP DEFAULT NOW()
);

-- Donations table
CREATE TABLE IF NOT EXISTS donations (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    donor_name VARCHAR(255),
    donor_email VARCHAR(255),
    donor_phone VARCHAR(20),
    amount DECIMAL(10, 2) NOT NULL,
    currency VARCHAR(10) DEFAULT 'ETB',
    payment_method VARCHAR(50), -- chapa, telebirr
    payment_status VARCHAR(50) DEFAULT 'pending', -- pending, completed, failed
    transaction_id VARCHAR(255),
    message TEXT,
    is_anonymous BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT NOW(),
    completed_at TIMESTAMP
);

-- Membership Plans table
CREATE TABLE IF NOT EXISTS membership_plans (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    name_en VARCHAR(255) NOT NULL,
    name_am VARCHAR(255),
    description_en TEXT,
    description_am TEXT,
    price DECIMAL(10, 2) NOT NULL,
    duration_months INTEGER NOT NULL,
    features JSONB,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- User Memberships table
CREATE TABLE IF NOT EXISTS user_memberships (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    user_id UUID REFERENCES users(id) ON DELETE CASCADE,
    plan_id UUID REFERENCES membership_plans(id) ON DELETE SET NULL,
    start_date TIMESTAMP NOT NULL,
    end_date TIMESTAMP NOT NULL,
    payment_status VARCHAR(50) DEFAULT 'pending',
    transaction_id VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT NOW()
);

-- Site Settings table
CREATE TABLE IF NOT EXISTS site_settings (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    key VARCHAR(100) UNIQUE NOT NULL,
    value TEXT,
    description TEXT,
    updated_at TIMESTAMP DEFAULT NOW(),
    updated_by UUID REFERENCES users(id) ON DELETE SET NULL
);

-- Audit Logs table
CREATE TABLE IF NOT EXISTS audit_logs (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    user_id UUID REFERENCES users(id) ON DELETE SET NULL,
    action VARCHAR(100) NOT NULL,
    resource_type VARCHAR(50),
    resource_id UUID,
    details JSONB,
    ip_address VARCHAR(50),
    created_at TIMESTAMP DEFAULT NOW()
);

-- OTP table for mobile/email verification
CREATE TABLE IF NOT EXISTS otp_codes (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    identifier VARCHAR(255) NOT NULL, -- email or mobile number
    otp_code VARCHAR(10) NOT NULL,
    purpose VARCHAR(50) NOT NULL, -- registration, login, reset_password
    expires_at TIMESTAMP NOT NULL,
    is_used BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT NOW()
);

-- Insert default permissions
INSERT INTO permissions (name, display_name, description, permission_group) VALUES
-- Content Management
('create_blog', 'Create Blog', 'Create new blog posts', 'content_management'),
('edit_blog', 'Edit Blog', 'Edit existing blog posts', 'content_management'),
('delete_blog', 'Delete Blog', 'Delete blog posts', 'content_management'),
('publish_blog', 'Publish Blog', 'Publish blog posts', 'content_management'),
('create_event', 'Create Event', 'Create new events', 'content_management'),
('edit_event', 'Edit Event', 'Edit existing events', 'content_management'),
('delete_event', 'Delete Event', 'Delete events', 'content_management'),
('create_page', 'Create Page', 'Create new pages', 'content_management'),
('edit_page', 'Edit Page', 'Edit existing pages', 'content_management'),
('delete_page', 'Delete Page', 'Delete pages', 'content_management'),
('manage_publications', 'Manage Publications', 'Manage all publications', 'content_management'),
('create_announcement', 'Create Announcement', 'Create announcements', 'content_management'),

-- User Management
('view_users', 'View Users', 'View user list', 'user_management'),
('edit_users', 'Edit Users', 'Edit user information', 'user_management'),
('delete_users', 'Delete Users', 'Delete user accounts', 'user_management'),
('assign_roles', 'Assign Roles', 'Assign roles to users', 'user_management'),
('view_audit_logs', 'View Audit Logs', 'View system audit logs', 'user_management'),

-- Finance
('view_donations', 'View Donations', 'View donation records', 'finance'),
('manage_memberships', 'Manage Memberships', 'Manage membership plans', 'finance'),
('view_payments', 'View Payments', 'View payment transactions', 'finance'),
('export_financial_reports', 'Export Financial Reports', 'Export financial data', 'finance'),

-- System Settings
('manage_roles', 'Manage Roles', 'Create and edit roles', 'system_settings'),
('manage_permissions', 'Manage Permissions', 'Assign permissions to roles', 'system_settings'),
('upload_logo', 'Upload Logo', 'Upload site logo', 'system_settings'),
('edit_layout', 'Edit Layout', 'Edit site layout', 'system_settings'),
('manage_translations', 'Manage Translations', 'Manage language translations', 'system_settings'),
('manage_site_settings', 'Manage Site Settings', 'Manage general site settings', 'system_settings'),

-- Publications
('submit_publication', 'Submit Publication', 'Submit publications for review', 'publications'),
('review_publication', 'Review Publication', 'Review submitted publications', 'publications'),
('approve_publication', 'Approve Publication', 'Approve publications', 'publications'),
('reject_publication', 'Reject Publication', 'Reject publications', 'publications')
ON CONFLICT (name) DO NOTHING;

-- Insert default roles
INSERT INTO roles (name, display_name, description, is_system_role) VALUES
('visitor', 'Visitor', 'Public visitor with view-only access', TRUE),
('member', 'Member', 'Registered member with basic access', TRUE),
('editor', 'Editor', 'Content editor with publishing rights', TRUE),
('admin', 'Admin', 'Administrator with full access', TRUE)
ON CONFLICT (name) DO NOTHING;

-- Assign permissions to Admin role (gets all permissions)
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id 
FROM roles r, permissions p 
WHERE r.name = 'admin'
ON CONFLICT DO NOTHING;

-- Assign permissions to Editor role
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id 
FROM roles r, permissions p 
WHERE r.name = 'editor' AND p.name IN (
    'create_blog', 'edit_blog', 'delete_blog', 'publish_blog',
    'create_event', 'edit_event', 'delete_event',
    'create_page', 'edit_page',
    'create_announcement',
    'review_publication', 'approve_publication', 'reject_publication'
)
ON CONFLICT DO NOTHING;

-- Assign permissions to Member role
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id 
FROM roles r, permissions p 
WHERE r.name = 'member' AND p.name IN (
    'submit_publication'
)
ON CONFLICT DO NOTHING;

-- Insert default site settings
INSERT INTO site_settings (key, value, description) VALUES
('site_name_en', 'Ethiopian Society of Pediatric Hemato-Oncologists', 'Site name in English'),
('site_name_am', 'የኢትዮጵያ የህፃናት ሄማቶ-ኦንኮሎጂስቶች ማኅበር', 'Site name in Amharic'),
('site_logo', '', 'Site logo URL'),
('primary_color', '#2563eb', 'Primary brand color'),
('secondary_color', '#7c3aed', 'Secondary brand color')
ON CONFLICT (key) DO NOTHING;

-- Create indexes for better performance
CREATE INDEX IF NOT EXISTS idx_users_email ON users(email);
CREATE INDEX IF NOT EXISTS idx_users_mobile ON users(mobile_number);
CREATE INDEX IF NOT EXISTS idx_users_telegram ON users(telegram_id);
CREATE INDEX IF NOT EXISTS idx_users_role ON users(role_id);
CREATE INDEX IF NOT EXISTS idx_content_type ON content(content_type);
CREATE INDEX IF NOT EXISTS idx_content_status ON content(status);
CREATE INDEX IF NOT EXISTS idx_content_author ON content(author_id);
CREATE INDEX IF NOT EXISTS idx_publications_status ON publications(approval_status);
CREATE INDEX IF NOT EXISTS idx_audit_logs_user ON audit_logs(user_id);
CREATE INDEX IF NOT EXISTS idx_otp_identifier ON otp_codes(identifier);
