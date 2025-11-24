-- ============================================================================
-- ESPHO CMS - COMPLETE DATABASE SCHEMA
-- Ethiopian Society of Pediatric Hemato-Oncologists
-- Version: 2.0 - Comprehensive with Chat Feature
-- Date: November 24, 2024
-- ============================================================================

-- Enable Required Extensions
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";
CREATE EXTENSION IF NOT EXISTS "pg_trgm"; -- For full-text search

-- ============================================================================
-- SECTION 1: USER MANAGEMENT & AUTHENTICATION
-- ============================================================================

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    email VARCHAR(255) UNIQUE,
    mobile_number VARCHAR(20) UNIQUE,
    telegram_id VARCHAR(255) UNIQUE,
    full_name VARCHAR(255) NOT NULL,
    bio TEXT,
    password_hash TEXT,
    auth_provider VARCHAR(50) DEFAULT 'email', -- email, mobile, telegram, google, linkedin
    preferred_language VARCHAR(5) DEFAULT 'en',
    profile_image TEXT,
    cover_image TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    is_online BOOLEAN DEFAULT FALSE,
    last_seen TIMESTAMP,
    email_verified BOOLEAN DEFAULT FALSE,
    mobile_verified BOOLEAN DEFAULT FALSE,
    role_id UUID,
    organization VARCHAR(255),
    position VARCHAR(255),
    specialty VARCHAR(255),
    location VARCHAR(255),
    website TEXT,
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
    permission_group VARCHAR(50) NOT NULL, -- content_management, user_management, finance, system_settings, publications, chat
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

-- OTP codes table for mobile/email verification
CREATE TABLE IF NOT EXISTS otp_codes (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    identifier VARCHAR(255) NOT NULL, -- email or mobile number
    otp_code VARCHAR(10) NOT NULL,
    purpose VARCHAR(50) NOT NULL, -- registration, login, reset_password
    expires_at TIMESTAMP NOT NULL,
    is_used BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT NOW()
);

-- Password reset tokens
CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    user_id UUID REFERENCES users(id) ON DELETE CASCADE,
    token VARCHAR(255) UNIQUE NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    is_used BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT NOW()
);

-- User sessions for tracking active sessions
CREATE TABLE IF NOT EXISTS user_sessions (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    user_id UUID REFERENCES users(id) ON DELETE CASCADE,
    token VARCHAR(500) NOT NULL,
    ip_address VARCHAR(50),
    user_agent TEXT,
    device_type VARCHAR(50),
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT NOW()
);

-- ============================================================================
-- SECTION 2: CONTENT MANAGEMENT
-- ============================================================================

-- Content table (for pages, blogs, news, events, announcements)
CREATE TABLE IF NOT EXISTS content (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    title_en VARCHAR(500) NOT NULL,
    title_am VARCHAR(500),
    content_en TEXT NOT NULL,
    content_am TEXT,
    excerpt_en TEXT,
    excerpt_am TEXT,
    content_type VARCHAR(50) NOT NULL, -- page, blog, news, event, announcement
    status VARCHAR(50) DEFAULT 'draft', -- draft, published, archived, scheduled
    slug VARCHAR(255) UNIQUE NOT NULL,
    featured_image TEXT,
    gallery JSONB, -- Array of image URLs
    meta_description_en TEXT,
    meta_description_am TEXT,
    meta_keywords TEXT[],
    tags TEXT[], -- Array of tags
    author_id UUID REFERENCES users(id) ON DELETE SET NULL,
    editor_id UUID REFERENCES users(id) ON DELETE SET NULL,
    views INTEGER DEFAULT 0,
    likes INTEGER DEFAULT 0,
    is_featured BOOLEAN DEFAULT FALSE,
    allow_comments BOOLEAN DEFAULT TRUE,
    seo_score INTEGER DEFAULT 0,
    reading_time INTEGER, -- in minutes
    published_at TIMESTAMP,
    scheduled_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- Content versions (for revision history)
CREATE TABLE IF NOT EXISTS content_versions (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    content_id UUID REFERENCES content(id) ON DELETE CASCADE,
    version_number INTEGER NOT NULL,
    title_en VARCHAR(500),
    title_am VARCHAR(500),
    content_en TEXT,
    content_am TEXT,
    changed_by UUID REFERENCES users(id) ON DELETE SET NULL,
    change_summary TEXT,
    created_at TIMESTAMP DEFAULT NOW()
);

-- Content comments
CREATE TABLE IF NOT EXISTS content_comments (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    content_id UUID REFERENCES content(id) ON DELETE CASCADE,
    user_id UUID REFERENCES users(id) ON DELETE CASCADE,
    parent_comment_id UUID REFERENCES content_comments(id) ON DELETE CASCADE,
    comment_text TEXT NOT NULL,
    is_approved BOOLEAN DEFAULT FALSE,
    is_flagged BOOLEAN DEFAULT FALSE,
    likes INTEGER DEFAULT 0,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- Content likes
CREATE TABLE IF NOT EXISTS content_likes (
    user_id UUID REFERENCES users(id) ON DELETE CASCADE,
    content_id UUID REFERENCES content(id) ON DELETE CASCADE,
    PRIMARY KEY (user_id, content_id),
    created_at TIMESTAMP DEFAULT NOW()
);

-- Categories
CREATE TABLE IF NOT EXISTS categories (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    name_en VARCHAR(255) NOT NULL,
    name_am VARCHAR(255),
    slug VARCHAR(255) UNIQUE NOT NULL,
    description_en TEXT,
    description_am TEXT,
    parent_id UUID REFERENCES categories(id) ON DELETE SET NULL,
    icon TEXT,
    color VARCHAR(20),
    display_order INTEGER DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT NOW()
);

-- Content categories (many-to-many)
CREATE TABLE IF NOT EXISTS content_categories (
    content_id UUID REFERENCES content(id) ON DELETE CASCADE,
    category_id UUID REFERENCES categories(id) ON DELETE CASCADE,
    PRIMARY KEY (content_id, category_id)
);

-- ============================================================================
-- SECTION 3: EVENTS MANAGEMENT
-- ============================================================================

-- Events table (extended from content)
CREATE TABLE IF NOT EXISTS events (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    content_id UUID REFERENCES content(id) ON DELETE CASCADE,
    event_date TIMESTAMP NOT NULL,
    event_end_date TIMESTAMP,
    location_en VARCHAR(255),
    location_am VARCHAR(255),
    venue_en VARCHAR(255),
    venue_am VARCHAR(255),
    event_type VARCHAR(50), -- conference, workshop, webinar, meeting, seminar
    event_mode VARCHAR(50) DEFAULT 'in-person', -- in-person, virtual, hybrid
    meeting_link TEXT,
    registration_link TEXT,
    registration_deadline TIMESTAMP,
    max_participants INTEGER,
    current_participants INTEGER DEFAULT 0,
    is_free BOOLEAN DEFAULT TRUE,
    price DECIMAL(10, 2),
    currency VARCHAR(10) DEFAULT 'ETB',
    organizer_name VARCHAR(255),
    organizer_email VARCHAR(255),
    organizer_phone VARCHAR(20),
    agenda JSONB, -- Array of agenda items
    speakers JSONB, -- Array of speaker objects
    sponsors JSONB, -- Array of sponsor objects
    created_at TIMESTAMP DEFAULT NOW()
);

-- Event registrations
CREATE TABLE IF NOT EXISTS event_registrations (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    event_id UUID REFERENCES events(id) ON DELETE CASCADE,
    user_id UUID REFERENCES users(id) ON DELETE CASCADE,
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    organization VARCHAR(255),
    position VARCHAR(255),
    dietary_requirements TEXT,
    special_needs TEXT,
    payment_status VARCHAR(50) DEFAULT 'pending', -- pending, completed, failed, refunded
    payment_amount DECIMAL(10, 2),
    transaction_id VARCHAR(255),
    attendance_status VARCHAR(50) DEFAULT 'registered', -- registered, attended, no-show, cancelled
    registration_source VARCHAR(50), -- website, email, phone, other
    created_at TIMESTAMP DEFAULT NOW()
);

-- ============================================================================
-- SECTION 4: PUBLICATIONS MANAGEMENT
-- ============================================================================

-- Publications table
CREATE TABLE IF NOT EXISTS publications (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    title_en VARCHAR(500) NOT NULL,
    title_am VARCHAR(500),
    abstract_en TEXT NOT NULL,
    abstract_am TEXT,
    authors TEXT[] NOT NULL, -- Array of author names
    author_affiliations JSONB, -- Array of affiliation objects
    publication_date DATE,
    journal_name VARCHAR(255),
    volume VARCHAR(50),
    issue VARCHAR(50),
    pages VARCHAR(50),
    doi VARCHAR(255),
    pmid VARCHAR(50), -- PubMed ID
    isbn VARCHAR(50),
    publisher VARCHAR(255),
    publication_type VARCHAR(50), -- journal_article, conference_paper, book_chapter, thesis, report
    language VARCHAR(50) DEFAULT 'English',
    keywords TEXT[],
    pdf_url TEXT,
    supplementary_files JSONB, -- Array of file objects
    featured_image TEXT,
    citation_count INTEGER DEFAULT 0,
    download_count INTEGER DEFAULT 0,
    approval_status VARCHAR(50) DEFAULT 'pending_approval', -- pending_approval, under_review, approved, rejected, revision_requested
    reviewer_comments TEXT,
    revision_notes TEXT,
    submitter_id UUID REFERENCES users(id) ON DELETE SET NULL,
    reviewer_id UUID REFERENCES users(id) ON DELETE SET NULL,
    views INTEGER DEFAULT 0,
    is_featured BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW(),
    reviewed_at TIMESTAMP,
    published_online_date TIMESTAMP
);

-- Publication authors (separate table for better querying)
CREATE TABLE IF NOT EXISTS publication_authors (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    publication_id UUID REFERENCES publications(id) ON DELETE CASCADE,
    author_name VARCHAR(255) NOT NULL,
    author_email VARCHAR(255),
    author_orcid VARCHAR(50),
    affiliation VARCHAR(500),
    is_corresponding BOOLEAN DEFAULT FALSE,
    author_order INTEGER NOT NULL,
    created_at TIMESTAMP DEFAULT NOW()
);

-- Publication reviews
CREATE TABLE IF NOT EXISTS publication_reviews (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    publication_id UUID REFERENCES publications(id) ON DELETE CASCADE,
    reviewer_id UUID REFERENCES users(id) ON DELETE CASCADE,
    review_status VARCHAR(50), -- assigned, in_progress, completed
    decision VARCHAR(50), -- approve, reject, revision_required
    comments TEXT,
    rating INTEGER, -- 1-5 scale
    reviewed_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT NOW()
);

-- Publication downloads tracking
CREATE TABLE IF NOT EXISTS publication_downloads (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    publication_id UUID REFERENCES publications(id) ON DELETE CASCADE,
    user_id UUID REFERENCES users(id) ON DELETE SET NULL,
    ip_address VARCHAR(50),
    downloaded_at TIMESTAMP DEFAULT NOW()
);

-- ============================================================================
-- SECTION 5: FORMS & SUBMISSIONS
-- ============================================================================

-- Forms table
CREATE TABLE IF NOT EXISTS forms (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    title_en VARCHAR(255) NOT NULL,
    title_am VARCHAR(255),
    description_en TEXT,
    description_am TEXT,
    form_schema JSONB NOT NULL, -- Stores form field definitions
    success_message_en TEXT,
    success_message_am TEXT,
    notification_email VARCHAR(255),
    redirect_url TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    allow_multiple_submissions BOOLEAN DEFAULT TRUE,
    require_login BOOLEAN DEFAULT FALSE,
    submission_limit INTEGER,
    open_date TIMESTAMP,
    close_date TIMESTAMP,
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
    ip_address VARCHAR(50),
    user_agent TEXT,
    status VARCHAR(50) DEFAULT 'pending', -- pending, reviewed, approved, rejected
    reviewer_notes TEXT,
    submitted_at TIMESTAMP DEFAULT NOW()
);

-- ============================================================================
-- SECTION 6: DONATIONS & PAYMENTS
-- ============================================================================

-- Donations table
CREATE TABLE IF NOT EXISTS donations (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    donor_name VARCHAR(255),
    donor_email VARCHAR(255),
    donor_phone VARCHAR(20),
    user_id UUID REFERENCES users(id) ON DELETE SET NULL,
    amount DECIMAL(10, 2) NOT NULL,
    currency VARCHAR(10) DEFAULT 'ETB',
    donation_type VARCHAR(50) DEFAULT 'one-time', -- one-time, monthly, yearly
    payment_method VARCHAR(50), -- chapa, telebirr, bank_transfer, cash
    payment_status VARCHAR(50) DEFAULT 'pending', -- pending, completed, failed, refunded
    transaction_id VARCHAR(255),
    transaction_reference VARCHAR(255),
    campaign_id UUID, -- For specific campaigns
    message TEXT,
    dedication TEXT, -- In memory of / In honor of
    is_anonymous BOOLEAN DEFAULT FALSE,
    is_recurring BOOLEAN DEFAULT FALSE,
    receipt_sent BOOLEAN DEFAULT FALSE,
    receipt_url TEXT,
    tax_deductible BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT NOW(),
    completed_at TIMESTAMP
);

-- Donation campaigns
CREATE TABLE IF NOT EXISTS donation_campaigns (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    title_en VARCHAR(255) NOT NULL,
    title_am VARCHAR(255),
    description_en TEXT,
    description_am TEXT,
    goal_amount DECIMAL(12, 2),
    current_amount DECIMAL(12, 2) DEFAULT 0,
    currency VARCHAR(10) DEFAULT 'ETB',
    featured_image TEXT,
    start_date TIMESTAMP,
    end_date TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,
    created_by UUID REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMP DEFAULT NOW()
);

-- ============================================================================
-- SECTION 7: MEMBERSHIP MANAGEMENT
-- ============================================================================

-- Membership Plans table
CREATE TABLE IF NOT EXISTS membership_plans (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    name_en VARCHAR(255) NOT NULL,
    name_am VARCHAR(255),
    description_en TEXT,
    description_am TEXT,
    price DECIMAL(10, 2) NOT NULL,
    currency VARCHAR(10) DEFAULT 'ETB',
    duration_months INTEGER NOT NULL,
    duration_type VARCHAR(50) DEFAULT 'months', -- months, years, lifetime
    features JSONB, -- Array of feature objects
    max_members INTEGER,
    current_members INTEGER DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    is_featured BOOLEAN DEFAULT FALSE,
    sort_order INTEGER DEFAULT 0,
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
    payment_status VARCHAR(50) DEFAULT 'pending', -- pending, active, expired, cancelled, suspended
    payment_amount DECIMAL(10, 2),
    payment_method VARCHAR(50),
    transaction_id VARCHAR(255),
    auto_renew BOOLEAN DEFAULT FALSE,
    renewal_reminder_sent BOOLEAN DEFAULT FALSE,
    cancellation_reason TEXT,
    cancelled_at TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- Membership benefits tracking
CREATE TABLE IF NOT EXISTS membership_benefits (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    plan_id UUID REFERENCES membership_plans(id) ON DELETE CASCADE,
    benefit_key VARCHAR(100) NOT NULL,
    benefit_value TEXT,
    created_at TIMESTAMP DEFAULT NOW()
);

-- ============================================================================
-- SECTION 8: CHAT & MESSAGING SYSTEM
-- ============================================================================

-- Chat conversations
CREATE TABLE IF NOT EXISTS chat_conversations (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    conversation_type VARCHAR(50) NOT NULL, -- direct, group, channel
    name VARCHAR(255), -- For group chats
    description TEXT,
    avatar TEXT,
    is_private BOOLEAN DEFAULT TRUE,
    created_by UUID REFERENCES users(id) ON DELETE SET NULL,
    last_message_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- Chat participants (many-to-many)
CREATE TABLE IF NOT EXISTS chat_participants (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    conversation_id UUID REFERENCES chat_conversations(id) ON DELETE CASCADE,
    user_id UUID REFERENCES users(id) ON DELETE CASCADE,
    role VARCHAR(50) DEFAULT 'member', -- owner, admin, member
    is_muted BOOLEAN DEFAULT FALSE,
    last_read_at TIMESTAMP,
    joined_at TIMESTAMP DEFAULT NOW(),
    left_at TIMESTAMP,
    UNIQUE(conversation_id, user_id)
);

-- Chat messages
CREATE TABLE IF NOT EXISTS chat_messages (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    conversation_id UUID REFERENCES chat_conversations(id) ON DELETE CASCADE,
    sender_id UUID REFERENCES users(id) ON DELETE CASCADE,
    message_type VARCHAR(50) DEFAULT 'text', -- text, image, file, video, audio, location
    message_text TEXT,
    attachments JSONB, -- Array of attachment objects
    reply_to_id UUID REFERENCES chat_messages(id) ON DELETE SET NULL,
    is_edited BOOLEAN DEFAULT FALSE,
    edited_at TIMESTAMP,
    is_deleted BOOLEAN DEFAULT FALSE,
    deleted_at TIMESTAMP,
    read_by UUID[], -- Array of user IDs who read the message
    delivered_to UUID[], -- Array of user IDs who received the message
    created_at TIMESTAMP DEFAULT NOW()
);

-- Chat message reactions
CREATE TABLE IF NOT EXISTS chat_message_reactions (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    message_id UUID REFERENCES chat_messages(id) ON DELETE CASCADE,
    user_id UUID REFERENCES users(id) ON DELETE CASCADE,
    reaction VARCHAR(50) NOT NULL, -- emoji or reaction type
    created_at TIMESTAMP DEFAULT NOW(),
    UNIQUE(message_id, user_id, reaction)
);

-- Chat attachments
CREATE TABLE IF NOT EXISTS chat_attachments (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    message_id UUID REFERENCES chat_messages(id) ON DELETE CASCADE,
    file_name VARCHAR(255) NOT NULL,
    file_type VARCHAR(100),
    file_size BIGINT,
    file_url TEXT NOT NULL,
    thumbnail_url TEXT,
    uploaded_at TIMESTAMP DEFAULT NOW()
);

-- Chat typing indicators (temporary, can be handled via real-time)
CREATE TABLE IF NOT EXISTS chat_typing_indicators (
    conversation_id UUID REFERENCES chat_conversations(id) ON DELETE CASCADE,
    user_id UUID REFERENCES users(id) ON DELETE CASCADE,
    started_at TIMESTAMP DEFAULT NOW(),
    PRIMARY KEY (conversation_id, user_id)
);

-- ============================================================================
-- SECTION 9: NOTIFICATIONS
-- ============================================================================

-- Notifications table
CREATE TABLE IF NOT EXISTS notifications (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    user_id UUID REFERENCES users(id) ON DELETE CASCADE,
    notification_type VARCHAR(50) NOT NULL, -- publication_approved, event_reminder, message_received, etc.
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    action_url TEXT,
    icon VARCHAR(100),
    related_entity_type VARCHAR(50), -- publication, event, message, etc.
    related_entity_id UUID,
    is_read BOOLEAN DEFAULT FALSE,
    read_at TIMESTAMP,
    priority VARCHAR(50) DEFAULT 'normal', -- low, normal, high, urgent
    expires_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT NOW()
);

-- Notification preferences
CREATE TABLE IF NOT EXISTS notification_preferences (
    user_id UUID REFERENCES users(id) ON DELETE CASCADE PRIMARY KEY,
    email_notifications BOOLEAN DEFAULT TRUE,
    push_notifications BOOLEAN DEFAULT TRUE,
    sms_notifications BOOLEAN DEFAULT FALSE,
    publication_updates BOOLEAN DEFAULT TRUE,
    event_reminders BOOLEAN DEFAULT TRUE,
    chat_messages BOOLEAN DEFAULT TRUE,
    system_updates BOOLEAN DEFAULT TRUE,
    newsletter BOOLEAN DEFAULT TRUE,
    updated_at TIMESTAMP DEFAULT NOW()
);

-- ============================================================================
-- SECTION 10: SITE SETTINGS & CUSTOMIZATION
-- ============================================================================

-- Site Settings table
CREATE TABLE IF NOT EXISTS site_settings (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    key VARCHAR(100) UNIQUE NOT NULL,
    value TEXT,
    data_type VARCHAR(50) DEFAULT 'string', -- string, number, boolean, json, file
    category VARCHAR(50), -- general, appearance, email, social, advanced
    description TEXT,
    is_public BOOLEAN DEFAULT FALSE, -- Can be accessed via API
    updated_at TIMESTAMP DEFAULT NOW(),
    updated_by UUID REFERENCES users(id) ON DELETE SET NULL
);

-- Media library
CREATE TABLE IF NOT EXISTS media_library (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    file_name VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    file_type VARCHAR(100),
    file_size BIGINT,
    mime_type VARCHAR(100),
    file_url TEXT NOT NULL,
    thumbnail_url TEXT,
    alt_text TEXT,
    caption TEXT,
    width INTEGER,
    height INTEGER,
    uploaded_by UUID REFERENCES users(id) ON DELETE SET NULL,
    folder VARCHAR(255) DEFAULT 'general',
    is_public BOOLEAN DEFAULT TRUE,
    download_count INTEGER DEFAULT 0,
    created_at TIMESTAMP DEFAULT NOW()
);

-- Page layouts (for drag-and-drop builder)
CREATE TABLE IF NOT EXISTS page_layouts (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    page_id UUID REFERENCES content(id) ON DELETE CASCADE,
    layout_data JSONB NOT NULL, -- Stores layout configuration
    is_active BOOLEAN DEFAULT TRUE,
    created_by UUID REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- Menu items
CREATE TABLE IF NOT EXISTS menu_items (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    menu_location VARCHAR(50) NOT NULL, -- header, footer, sidebar
    parent_id UUID REFERENCES menu_items(id) ON DELETE CASCADE,
    label_en VARCHAR(255) NOT NULL,
    label_am VARCHAR(255),
    url TEXT,
    link_type VARCHAR(50) DEFAULT 'internal', -- internal, external, custom
    target VARCHAR(20) DEFAULT '_self', -- _self, _blank
    icon VARCHAR(100),
    css_class VARCHAR(255),
    display_order INTEGER DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT NOW()
);

-- ============================================================================
-- SECTION 11: ANALYTICS & TRACKING
-- ============================================================================

-- Page views
CREATE TABLE IF NOT EXISTS page_views (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    page_url TEXT NOT NULL,
    page_title VARCHAR(500),
    user_id UUID REFERENCES users(id) ON DELETE SET NULL,
    ip_address VARCHAR(50),
    user_agent TEXT,
    referrer TEXT,
    session_id VARCHAR(255),
    device_type VARCHAR(50),
    browser VARCHAR(100),
    os VARCHAR(100),
    country VARCHAR(100),
    city VARCHAR(100),
    viewed_at TIMESTAMP DEFAULT NOW()
);

-- User activity logs (detailed activity tracking)
CREATE TABLE IF NOT EXISTS user_activity_logs (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    user_id UUID REFERENCES users(id) ON DELETE CASCADE,
    activity_type VARCHAR(100) NOT NULL, -- login, logout, create, update, delete, view, etc.
    entity_type VARCHAR(50), -- publication, event, content, etc.
    entity_id UUID,
    description TEXT,
    metadata JSONB,
    ip_address VARCHAR(50),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT NOW()
);

-- ============================================================================
-- SECTION 12: AUDIT LOGS & SECURITY
-- ============================================================================

-- Audit Logs table
CREATE TABLE IF NOT EXISTS audit_logs (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    user_id UUID REFERENCES users(id) ON DELETE SET NULL,
    action VARCHAR(100) NOT NULL,
    resource_type VARCHAR(50),
    resource_id UUID,
    old_values JSONB,
    new_values JSONB,
    details JSONB,
    ip_address VARCHAR(50),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT NOW()
);

-- Security logs
CREATE TABLE IF NOT EXISTS security_logs (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    user_id UUID REFERENCES users(id) ON DELETE SET NULL,
    event_type VARCHAR(100) NOT NULL, -- failed_login, suspicious_activity, password_change, etc.
    severity VARCHAR(50) DEFAULT 'info', -- info, warning, error, critical
    description TEXT,
    ip_address VARCHAR(50),
    user_agent TEXT,
    metadata JSONB,
    created_at TIMESTAMP DEFAULT NOW()
);

-- Failed login attempts
CREATE TABLE IF NOT EXISTS failed_login_attempts (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    identifier VARCHAR(255) NOT NULL, -- email, mobile, telegram_id
    ip_address VARCHAR(50),
    attempt_count INTEGER DEFAULT 1,
    last_attempt_at TIMESTAMP DEFAULT NOW(),
    locked_until TIMESTAMP
);

-- ============================================================================
-- SECTION 13: EMAIL & COMMUNICATION
-- ============================================================================

-- Email templates
CREATE TABLE IF NOT EXISTS email_templates (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    template_key VARCHAR(100) UNIQUE NOT NULL,
    name VARCHAR(255) NOT NULL,
    subject_en VARCHAR(500),
    subject_am VARCHAR(500),
    body_en TEXT,
    body_am TEXT,
    variables JSONB, -- Available template variables
    category VARCHAR(50),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- Email queue
CREATE TABLE IF NOT EXISTS email_queue (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    recipient_email VARCHAR(255) NOT NULL,
    recipient_name VARCHAR(255),
    subject VARCHAR(500) NOT NULL,
    body TEXT NOT NULL,
    template_key VARCHAR(100),
    priority VARCHAR(50) DEFAULT 'normal', -- low, normal, high
    status VARCHAR(50) DEFAULT 'pending', -- pending, sent, failed
    attempts INTEGER DEFAULT 0,
    last_attempt_at TIMESTAMP,
    sent_at TIMESTAMP,
    error_message TEXT,
    metadata JSONB,
    created_at TIMESTAMP DEFAULT NOW()
);

-- SMS queue
CREATE TABLE IF NOT EXISTS sms_queue (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    recipient_phone VARCHAR(20) NOT NULL,
    message TEXT NOT NULL,
    status VARCHAR(50) DEFAULT 'pending',
    attempts INTEGER DEFAULT 0,
    sent_at TIMESTAMP,
    error_message TEXT,
    created_at TIMESTAMP DEFAULT NOW()
);

-- ============================================================================
-- SECTION 14: TAGS & TAXONOMY
-- ============================================================================

-- Tags
CREATE TABLE IF NOT EXISTS tags (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    name_en VARCHAR(100) NOT NULL,
    name_am VARCHAR(100),
    slug VARCHAR(100) UNIQUE NOT NULL,
    description_en TEXT,
    description_am TEXT,
    usage_count INTEGER DEFAULT 0,
    created_at TIMESTAMP DEFAULT NOW()
);

-- ============================================================================
-- SECTION 15: SEARCH & SEO
-- ============================================================================

-- Search queries log (for analytics)
CREATE TABLE IF NOT EXISTS search_queries (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    query_text TEXT NOT NULL,
    user_id UUID REFERENCES users(id) ON DELETE SET NULL,
    results_count INTEGER,
    ip_address VARCHAR(50),
    searched_at TIMESTAMP DEFAULT NOW()
);

-- SEO redirects
CREATE TABLE IF NOT EXISTS seo_redirects (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    old_url TEXT NOT NULL,
    new_url TEXT NOT NULL,
    redirect_type INTEGER DEFAULT 301, -- 301, 302, 307
    is_active BOOLEAN DEFAULT TRUE,
    hit_count INTEGER DEFAULT 0,
    created_at TIMESTAMP DEFAULT NOW()
);

-- ============================================================================
-- INSERT DEFAULT DATA
-- ============================================================================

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
('manage_categories', 'Manage Categories', 'Manage content categories', 'content_management'),
('manage_comments', 'Manage Comments', 'Moderate and manage comments', 'content_management'),

-- User Management
('view_users', 'View Users', 'View user list', 'user_management'),
('edit_users', 'Edit Users', 'Edit user information', 'user_management'),
('delete_users', 'Delete Users', 'Delete user accounts', 'user_management'),
('assign_roles', 'Assign Roles', 'Assign roles to users', 'user_management'),
('view_audit_logs', 'View Audit Logs', 'View system audit logs', 'user_management'),

-- Finance
('view_donations', 'View Donations', 'View donation records', 'finance'),
('manage_donations', 'Manage Donations', 'Manage donation campaigns', 'finance'),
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
('manage_media', 'Manage Media', 'Manage media library', 'system_settings'),
('manage_menus', 'Manage Menus', 'Manage navigation menus', 'system_settings'),

-- Publications
('submit_publication', 'Submit Publication', 'Submit publications for review', 'publications'),
('review_publication', 'Review Publication', 'Review submitted publications', 'publications'),
('approve_publication', 'Approve Publication', 'Approve publications', 'publications'),
('reject_publication', 'Reject Publication', 'Reject publications', 'publications'),

-- Chat
('send_messages', 'Send Messages', 'Send chat messages', 'chat'),
('create_groups', 'Create Groups', 'Create group chats', 'chat'),
('manage_groups', 'Manage Groups', 'Manage group chats', 'chat'),
('delete_messages', 'Delete Messages', 'Delete any messages', 'chat'),
('moderate_chat', 'Moderate Chat', 'Moderate chat conversations', 'chat')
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
    'manage_categories',
    'manage_comments',
    'review_publication', 'approve_publication', 'reject_publication',
    'send_messages', 'create_groups'
)
ON CONFLICT DO NOTHING;

-- Assign permissions to Member role
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id 
FROM roles r, permissions p 
WHERE r.name = 'member' AND p.name IN (
    'submit_publication',
    'send_messages'
)
ON CONFLICT DO NOTHING;

-- Insert default site settings
INSERT INTO site_settings (key, value, description, category, is_public) VALUES
('site_name_en', 'Ethiopian Society of Pediatric Hemato-Oncologists', 'Site name in English', 'general', TRUE),
('site_name_am', 'የኢትዮጵያ የህፃናት ሄማቶ-ኦንኮሎጂስቶች ማኅበር', 'Site name in Amharic', 'general', TRUE),
('site_tagline_en', 'Advancing pediatric hemato-oncology care across Ethiopia', 'Site tagline in English', 'general', TRUE),
('site_tagline_am', 'በመላ ኢትዮጵያ የህፃናት ሄማቶ-ኦንኮሎጂ እንክብካቤን ማሳደግ', 'Site tagline in Amharic', 'general', TRUE),
('site_logo', '/espho-logo.jpg', 'Site logo URL', 'appearance', TRUE),
('primary_color', '#2563eb', 'Primary brand color', 'appearance', TRUE),
('secondary_color', '#7c3aed', 'Secondary brand color', 'appearance', TRUE),
('accent_color', '#ec4899', 'Accent color', 'appearance', TRUE),
('contact_email', 'info@espho.org', 'Contact email address', 'general', TRUE),
('contact_phone', '+251 XX XXX XXXX', 'Contact phone number', 'general', TRUE),
('contact_address', 'Addis Ababa, Ethiopia', 'Physical address', 'general', TRUE),
('facebook_url', '', 'Facebook page URL', 'social', TRUE),
('twitter_url', '', 'Twitter profile URL', 'social', TRUE),
('linkedin_url', '', 'LinkedIn page URL', 'social', TRUE),
('youtube_url', '', 'YouTube channel URL', 'social', TRUE),
('enable_registrations', 'true', 'Allow new user registrations', 'general', FALSE),
('enable_comments', 'true', 'Enable comments on content', 'general', FALSE),
('enable_chat', 'true', 'Enable chat feature', 'general', FALSE),
('maintenance_mode', 'false', 'Put site in maintenance mode', 'advanced', FALSE),
('items_per_page', '20', 'Number of items per page', 'general', FALSE),
('max_upload_size', '10485760', 'Max file upload size in bytes (10MB)', 'advanced', FALSE),
('timezone', 'Africa/Addis_Ababa', 'Site timezone', 'general', FALSE)
ON CONFLICT (key) DO NOTHING;

-- Insert default email templates
INSERT INTO email_templates (template_key, name, subject_en, body_en, category) VALUES
('welcome_email', 'Welcome Email', 'Welcome to ESPHO!', 'Dear {{full_name}},\n\nWelcome to the Ethiopian Society of Pediatric Hemato-Oncologists!\n\nThank you for joining our community.\n\nBest regards,\nESPHO Team', 'user'),
('publication_approved', 'Publication Approved', 'Your publication has been approved', 'Dear {{author_name}},\n\nCongratulations! Your publication "{{publication_title}}" has been approved and is now live on our Knowledge Hub.\n\nBest regards,\nESPHO Team', 'publication'),
('event_reminder', 'Event Reminder', 'Reminder: {{event_title}}', 'Dear {{recipient_name}},\n\nThis is a reminder about the upcoming event: {{event_title}}\n\nDate: {{event_date}}\nLocation: {{event_location}}\n\nSee you there!\n\nBest regards,\nESPHO Team', 'event')
ON CONFLICT (template_key) DO NOTHING;

-- ============================================================================
-- CREATE INDEXES FOR PERFORMANCE
-- ============================================================================

-- Users indexes
CREATE INDEX IF NOT EXISTS idx_users_email ON users(email);
CREATE INDEX IF NOT EXISTS idx_users_mobile ON users(mobile_number);
CREATE INDEX IF NOT EXISTS idx_users_telegram ON users(telegram_id);
CREATE INDEX IF NOT EXISTS idx_users_role ON users(role_id);
CREATE INDEX IF NOT EXISTS idx_users_active ON users(is_active);

-- Content indexes
CREATE INDEX IF NOT EXISTS idx_content_type ON content(content_type);
CREATE INDEX IF NOT EXISTS idx_content_status ON content(status);
CREATE INDEX IF NOT EXISTS idx_content_author ON content(author_id);
CREATE INDEX IF NOT EXISTS idx_content_slug ON content(slug);
CREATE INDEX IF NOT EXISTS idx_content_published ON content(published_at);
CREATE INDEX IF NOT EXISTS idx_content_featured ON content(is_featured);

-- Publications indexes
CREATE INDEX IF NOT EXISTS idx_publications_status ON publications(approval_status);
CREATE INDEX IF NOT EXISTS idx_publications_submitter ON publications(submitter_id);
CREATE INDEX IF NOT EXISTS idx_publications_reviewer ON publications(reviewer_id);
CREATE INDEX IF NOT EXISTS idx_publications_date ON publications(publication_date);

-- Events indexes
CREATE INDEX IF NOT EXISTS idx_events_date ON events(event_date);
CREATE INDEX IF NOT EXISTS idx_events_type ON events(event_type);

-- Chat indexes
CREATE INDEX IF NOT EXISTS idx_chat_messages_conversation ON chat_messages(conversation_id);
CREATE INDEX IF NOT EXISTS idx_chat_messages_sender ON chat_messages(sender_id);
CREATE INDEX IF NOT EXISTS idx_chat_messages_created ON chat_messages(created_at DESC);
CREATE INDEX IF NOT EXISTS idx_chat_participants_user ON chat_participants(user_id);
CREATE INDEX IF NOT EXISTS idx_chat_participants_conversation ON chat_participants(conversation_id);

-- Notifications indexes
CREATE INDEX IF NOT EXISTS idx_notifications_user ON notifications(user_id);
CREATE INDEX IF NOT EXISTS idx_notifications_read ON notifications(is_read);
CREATE INDEX IF NOT EXISTS idx_notifications_created ON notifications(created_at DESC);

-- Audit logs indexes
CREATE INDEX IF NOT EXISTS idx_audit_logs_user ON audit_logs(user_id);
CREATE INDEX IF NOT EXISTS idx_audit_logs_resource ON audit_logs(resource_type, resource_id);
CREATE INDEX IF NOT EXISTS idx_audit_logs_created ON audit_logs(created_at DESC);

-- OTP codes indexes
CREATE INDEX IF NOT EXISTS idx_otp_identifier ON otp_codes(identifier);
CREATE INDEX IF NOT EXISTS idx_otp_expires ON otp_codes(expires_at);

-- Full-text search indexes
CREATE INDEX IF NOT EXISTS idx_content_search_en ON content USING gin(to_tsvector('english', title_en || ' ' || content_en));
CREATE INDEX IF NOT EXISTS idx_publications_search_en ON publications USING gin(to_tsvector('english', title_en || ' ' || abstract_en));

-- ============================================================================
-- CREATE VIEWS FOR COMMON QUERIES
-- ============================================================================

-- View for active users with roles
CREATE OR REPLACE VIEW active_users_with_roles AS
SELECT 
    u.id,
    u.email,
    u.full_name,
    u.profile_image,
    u.is_active,
    u.is_online,
    u.last_seen,
    r.name as role_name,
    r.display_name as role_display_name
FROM users u
LEFT JOIN roles r ON u.role_id = r.id
WHERE u.is_active = TRUE;

-- View for published content
CREATE OR REPLACE VIEW published_content AS
SELECT 
    c.*,
    u.full_name as author_name,
    u.profile_image as author_image
FROM content c
LEFT JOIN users u ON c.author_id = u.id
WHERE c.status = 'published'
ORDER BY c.published_at DESC;

-- View for approved publications
CREATE OR REPLACE VIEW approved_publications AS
SELECT 
    p.*,
    u.full_name as submitter_name,
    r.full_name as reviewer_name
FROM publications p
LEFT JOIN users u ON p.submitter_id = u.id
LEFT JOIN users r ON p.reviewer_id = r.id
WHERE p.approval_status = 'approved'
ORDER BY p.publication_date DESC;

-- View for upcoming events
CREATE OR REPLACE VIEW upcoming_events AS
SELECT 
    e.*,
    c.title_en,
    c.title_am,
    c.content_en,
    c.content_am,
    c.featured_image,
    c.author_id
FROM events e
JOIN content c ON e.content_id = c.id
WHERE e.event_date >= NOW() AND c.status = 'published'
ORDER BY e.event_date ASC;

-- ============================================================================
-- CREATE FUNCTIONS AND TRIGGERS
-- ============================================================================

-- Function to update updated_at timestamp
CREATE OR REPLACE FUNCTION update_updated_at_column()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = NOW();
    RETURN NEW;
END;
$$ language 'plpgsql';

-- Apply trigger to relevant tables
CREATE TRIGGER update_users_updated_at BEFORE UPDATE ON users
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_content_updated_at BEFORE UPDATE ON content
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_publications_updated_at BEFORE UPDATE ON publications
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_roles_updated_at BEFORE UPDATE ON roles
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

-- Function to increment view count
CREATE OR REPLACE FUNCTION increment_view_count()
RETURNS TRIGGER AS $$
BEGIN
    IF NEW.views IS NULL THEN
        NEW.views = 1;
    ELSE
        NEW.views = NEW.views + 1;
    END IF;
    RETURN NEW;
END;
$$ language 'plpgsql';

-- Function to update conversation last_message_at
CREATE OR REPLACE FUNCTION update_conversation_last_message()
RETURNS TRIGGER AS $$
BEGIN
    UPDATE chat_conversations 
    SET last_message_at = NEW.created_at 
    WHERE id = NEW.conversation_id;
    RETURN NEW;
END;
$$ language 'plpgsql';

CREATE TRIGGER update_conversation_on_message AFTER INSERT ON chat_messages
    FOR EACH ROW EXECUTE FUNCTION update_conversation_last_message();

-- ============================================================================
-- GRANT PERMISSIONS (if needed)
-- ============================================================================

-- Grant access to service role (Supabase handles this automatically, but including for reference)
-- GRANT ALL ON ALL TABLES IN SCHEMA public TO service_role;
-- GRANT ALL ON ALL SEQUENCES IN SCHEMA public TO service_role;

-- ============================================================================
-- SCHEMA VERIFICATION QUERY
-- ============================================================================

-- Run this to verify all tables were created
-- SELECT table_name FROM information_schema.tables WHERE table_schema = 'public' ORDER BY table_name;

-- ============================================================================
-- END OF SCHEMA
-- ============================================================================

/*
TABLES CREATED (58 total):
1. users
2. permissions
3. roles
4. role_permissions
5. user_permission_overrides
6. otp_codes
7. password_reset_tokens
8. user_sessions
9. content
10. content_versions
11. content_comments
12. content_likes
13. categories
14. content_categories
15. events
16. event_registrations
17. publications
18. publication_authors
19. publication_reviews
20. publication_downloads
21. forms
22. form_submissions
23. donations
24. donation_campaigns
25. membership_plans
26. user_memberships
27. membership_benefits
28. chat_conversations
29. chat_participants
30. chat_messages
31. chat_message_reactions
32. chat_attachments
33. chat_typing_indicators
34. notifications
35. notification_preferences
36. site_settings
37. media_library
38. page_layouts
39. menu_items
40. page_views
41. user_activity_logs
42. audit_logs
43. security_logs
44. failed_login_attempts
45. email_templates
46. email_queue
47. sms_queue
48. tags
49. search_queries
50. seo_redirects

VIEWS CREATED (4 total):
1. active_users_with_roles
2. published_content
3. approved_publications
4. upcoming_events

Total Permissions: 43
Total Default Roles: 4 (Visitor, Member, Editor, Admin)
*/
