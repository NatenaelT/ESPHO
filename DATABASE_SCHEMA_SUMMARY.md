# 📊 ESPHO CMS - Complete Database Schema Summary

## ✅ **Agreement Confirmed**
We agree to build the complete ESPHO CMS following the SRS document strictly, including the new **Chat Feature**.

---

## 🗄️ **Database Schema Overview**

### **Location**: `/app/supabase/COMPLETE_SCHEMA.sql`

### **Total Database Objects**:
- **50 Tables** (comprehensive coverage of all features)
- **4 Views** (for common queries)
- **43 Permissions** (across 6 groups)
- **4 Default Roles** (Visitor, Member, Editor, Admin)
- **25+ Indexes** (for performance optimization)
- **5+ Triggers** (for automation)

---

## 📋 **Tables Breakdown by Feature**

### **1. USER MANAGEMENT & AUTHENTICATION (8 tables)**
1. ✅ `users` - User accounts with multi-auth support
2. ✅ `permissions` - Granular permission definitions
3. ✅ `roles` - Role definitions
4. ✅ `role_permissions` - Role-permission mappings
5. ✅ `user_permission_overrides` - User-specific permissions
6. ✅ `otp_codes` - OTP verification
7. ✅ `password_reset_tokens` - Password reset flow
8. ✅ `user_sessions` - Active session tracking

**Key Features**:
- Email, Mobile, Telegram, Google, LinkedIn authentication
- First user auto-admin
- JWT token support
- OTP generation & verification
- Password reset flow
- Session management

---

### **2. CONTENT MANAGEMENT (6 tables)**
9. ✅ `content` - Pages, blogs, news, events, announcements
10. ✅ `content_versions` - Revision history
11. ✅ `content_comments` - User comments
12. ✅ `content_likes` - Like tracking
13. ✅ `categories` - Content categorization
14. ✅ `content_categories` - Content-category mapping

**Key Features**:
- Multilingual (English/Amharic)
- Draft/Published/Archived/Scheduled statuses
- Version control
- Comments & likes
- SEO fields (meta description, keywords)
- Reading time calculation
- View tracking

---

### **3. EVENTS MANAGEMENT (2 tables)**
15. ✅ `events` - Event details
16. ✅ `event_registrations` - Event registration tracking

**Key Features**:
- In-person, virtual, hybrid events
- Conference, workshop, webinar, meeting types
- Registration management
- Max participants limit
- Payment tracking
- Attendance status
- Speakers & sponsors (JSONB)
- Agenda (JSONB)

---

### **4. PUBLICATIONS MANAGEMENT (4 tables)**
17. ✅ `publications` - Research publications
18. ✅ `publication_authors` - Author details
19. ✅ `publication_reviews` - Peer review tracking
20. ✅ `publication_downloads` - Download tracking

**Key Features**:
- Approval workflow (pending → under review → approved/rejected)
- Multiple authors support
- DOI, PMID, ISBN tracking
- Journal information
- PDF uploads
- Citation tracking
- Download analytics
- Revision requests

---

### **5. FORMS & SUBMISSIONS (2 tables)**
21. ✅ `forms` - Dynamic form builder
22. ✅ `form_submissions` - Form submission data

**Key Features**:
- Dynamic form schema (JSONB)
- Multilingual form labels
- Submission tracking
- Status workflow (pending, reviewed, approved)
- Login requirement option
- Submission limits
- Open/close dates

---

### **6. DONATIONS & PAYMENTS (3 tables)**
23. ✅ `donations` - Donation tracking
24. ✅ `donation_campaigns` - Fundraising campaigns
25. ✅ `membership_plans` - Membership tiers

**Key Features**:
- One-time & recurring donations
- Chapa & Telebirr integration ready
- Anonymous donations
- Receipt generation
- Campaign goal tracking
- Tax deductible option
- Membership duration tracking

---

### **7. MEMBERSHIP MANAGEMENT (3 tables)**
26. ✅ `user_memberships` - User subscriptions
27. ✅ `membership_benefits` - Plan benefits

**Key Features**:
- Multiple plan tiers
- Duration tracking (months/years/lifetime)
- Auto-renewal option
- Payment tracking
- Expiration reminders
- Cancellation tracking

---

### **8. CHAT & MESSAGING SYSTEM (6 tables)** 🆕
28. ✅ `chat_conversations` - Chat rooms/channels
29. ✅ `chat_participants` - Conversation members
30. ✅ `chat_messages` - Messages
31. ✅ `chat_message_reactions` - Emoji reactions
32. ✅ `chat_attachments` - File attachments
33. ✅ `chat_typing_indicators` - Typing status

**Key Features**:
- Direct messaging (1-on-1)
- Group chats
- Public channels
- Message types: text, image, file, video, audio, location
- Reply to messages
- Edit & delete messages
- Read receipts
- Delivery status
- Reactions (emoji)
- File attachments
- Typing indicators
- Mute conversations
- Role-based permissions (owner, admin, member)

---

### **9. NOTIFICATIONS (2 tables)**
34. ✅ `notifications` - User notifications
35. ✅ `notification_preferences` - User preferences

**Key Features**:
- Email, push, SMS notification options
- Notification types: publication updates, event reminders, chat messages, system updates
- Priority levels (low, normal, high, urgent)
- Read/unread tracking
- Action URLs
- Expiration dates

---

### **10. SITE SETTINGS & CUSTOMIZATION (4 tables)**
36. ✅ `site_settings` - Configuration
37. ✅ `media_library` - File uploads
38. ✅ `page_layouts` - Drag-drop layouts
39. ✅ `menu_items` - Navigation menus

**Key Features**:
- Logo upload
- Brand colors
- Contact information
- Social media links
- Multilingual settings
- Menu builder (header, footer, sidebar)
- Media library with folders
- Layout builder (JSONB)

---

### **11. ANALYTICS & TRACKING (2 tables)**
40. ✅ `page_views` - Page view tracking
41. ✅ `user_activity_logs` - Detailed activity logs

**Key Features**:
- IP tracking
- Device/browser/OS detection
- Referrer tracking
- Country/city detection
- Session tracking
- Activity type logging
- Entity tracking

---

### **12. AUDIT LOGS & SECURITY (4 tables)**
42. ✅ `audit_logs` - System audit trail
43. ✅ `security_logs` - Security events
44. ✅ `failed_login_attempts` - Brute force protection

**Key Features**:
- Old/new value tracking
- Resource tracking
- IP & user agent logging
- Failed login tracking
- Account lockout
- Security event severity levels

---

### **13. EMAIL & COMMUNICATION (3 tables)**
45. ✅ `email_templates` - Email templates
46. ✅ `email_queue` - Outgoing emails
47. ✅ `sms_queue` - Outgoing SMS

**Key Features**:
- Template system with variables
- Multilingual templates
- Priority queue
- Retry mechanism
- Status tracking
- Error logging

---

### **14. TAGS & TAXONOMY (1 table)**
48. ✅ `tags` - Content tags

**Key Features**:
- Multilingual tags
- Usage count tracking
- Slug generation

---

### **15. SEARCH & SEO (2 tables)**
49. ✅ `search_queries` - Search analytics
50. ✅ `seo_redirects` - URL redirects

**Key Features**:
- Search query logging
- Results count tracking
- 301/302 redirects
- Hit count tracking

---

## 🔑 **Permission Groups (6 groups, 43 permissions)**

### **1. Content Management (14 permissions)**
- create_blog, edit_blog, delete_blog, publish_blog
- create_event, edit_event, delete_event
- create_page, edit_page, delete_page
- manage_publications, create_announcement
- manage_categories, manage_comments

### **2. User Management (5 permissions)**
- view_users, edit_users, delete_users
- assign_roles, view_audit_logs

### **3. Finance (5 permissions)**
- view_donations, manage_donations
- manage_memberships, view_payments
- export_financial_reports

### **4. System Settings (8 permissions)**
- manage_roles, manage_permissions
- upload_logo, edit_layout
- manage_translations, manage_site_settings
- manage_media, manage_menus

### **5. Publications (4 permissions)**
- submit_publication, review_publication
- approve_publication, reject_publication

### **6. Chat (5 permissions)** 🆕
- send_messages, create_groups
- manage_groups, delete_messages
- moderate_chat

---

## 👥 **Default Roles**

### **Visitor (0 permissions)**
- View public content only
- Not logged in

### **Member (2 permissions)**
- submit_publication
- send_messages

### **Editor (16 permissions)**
- All content management permissions
- Review/approve publications
- Send messages & create groups

### **Admin (ALL 43 permissions)**
- Complete system access

---

## 📈 **Performance Optimizations**

### **Indexes Created (25+)**
- User lookups (email, mobile, telegram, role)
- Content queries (type, status, author, slug, date)
- Publication searches (status, submitter, reviewer, date)
- Event filtering (date, type)
- Chat queries (conversation, sender, participant)
- Notification queries (user, read status, date)
- Audit log searches (user, resource, date)
- Full-text search (content, publications)

### **Views Created (4)**
1. `active_users_with_roles` - Active users with role info
2. `published_content` - Published content with author
3. `approved_publications` - Approved publications
4. `upcoming_events` - Future events

### **Triggers Created (5+)**
- Auto-update `updated_at` timestamps
- Auto-increment view counts
- Update conversation `last_message_at` on new message

---

## 🚀 **How to Execute in Supabase**

### **Step 1: Access Supabase Dashboard**
1. Go to https://supabase.com/dashboard
2. Select your project: `phladxrndnpihowaiwdi.supabase.co`
3. Click "SQL Editor" in sidebar

### **Step 2: Execute Schema**
1. Click "New Query"
2. Copy ALL contents from `/app/supabase/COMPLETE_SCHEMA.sql`
3. Paste into SQL Editor
4. Click "Run" (or Ctrl+Enter)
5. Wait 2-3 minutes for execution

### **Step 3: Verify Tables**
1. Go to "Table Editor" in sidebar
2. You should see 50 tables listed
3. Check a few tables to ensure data seeded correctly

### **Step 4: Verify Default Data**
Run these queries to verify:

```sql
-- Check roles
SELECT * FROM roles;

-- Check permissions
SELECT * FROM permissions;

-- Check role permissions (Admin should have all)
SELECT COUNT(*) FROM role_permissions WHERE role_id = (SELECT id FROM roles WHERE name = 'admin');

-- Check site settings
SELECT * FROM site_settings;
```

**Expected Results:**
- 4 roles (Visitor, Member, Editor, Admin)
- 43 permissions
- Admin has 43 permission assignments
- ~20 site settings records

---

## ✅ **What's Included**

### **✅ COMPLETED in Schema**
1. User authentication (5 methods)
2. Role-based access control (RBAC)
3. Content management (multilingual)
4. Events system
5. Publications with approval workflow
6. Forms & submissions
7. Donations & campaigns
8. Membership management
9. **Chat & messaging system** 🆕
10. Notifications
11. Site customization
12. Media library
13. Analytics tracking
14. Audit logs
15. Email & SMS queues
16. Tags & categories
17. SEO & redirects

### **🔄 Ready for Implementation**
- All backend APIs (to be built)
- All frontend UIs (to be built)
- Payment gateway integration (Chapa, Telebirr)
- Social auth (Google, LinkedIn)
- SMS service (Twilio, etc.)
- Email service (SendGrid, etc.)
- Real-time chat (WebSockets/Supabase Realtime)

---

## 📊 **Database Statistics**

- **Total Tables**: 50
- **Total Columns**: ~500+
- **Total Indexes**: 25+
- **Total Views**: 4
- **Total Triggers**: 5+
- **Default Roles**: 4
- **Default Permissions**: 43
- **Default Settings**: 20+

---

## 🎯 **Next Steps After Database Setup**

1. ✅ Execute schema in Supabase
2. ✅ Verify all tables created
3. ✅ Register first admin user
4. ✅ Start Phase 4: Content Management APIs
5. ✅ Build all remaining features systematically

---

## 📞 **Support**

If you encounter any issues:
- Check Supabase error logs
- Verify all SQL executed successfully
- Check table count: `SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = 'public';`
- Expected: 50+ tables

---

**🎉 This is the most comprehensive schema - covering ALL features including the new Chat system!**

**Take this file (`/app/supabase/COMPLETE_SCHEMA.sql`) to Supabase and execute it. Once done, we'll build all features systematically! 🚀**
