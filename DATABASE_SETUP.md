# ESPHO CMS Database Setup Instructions

## 📋 **Step-by-Step Database Initialization**

### **1. Access Supabase Dashboard**
1. Go to https://supabase.com/dashboard
2. Sign in to your account
3. Select your ESPHO project

### **2. Open SQL Editor**
1. In the left sidebar, click on **"SQL Editor"**
2. Click **"New Query"** button

### **3. Execute Schema**
1. Open the file `/app/supabase/schema.sql` in this project
2. Copy the entire contents
3. Paste into the Supabase SQL Editor
4. Click **"Run"** or press `Ctrl+Enter`

### **4. Verify Tables Created**
1. Go to **"Table Editor"** in the left sidebar
2. You should see these tables:
   - users
   - roles
   - permissions
   - role_permissions
   - user_permission_overrides
   - content
   - publications
   - events
   - forms
   - form_submissions
   - donations
   - membership_plans
   - user_memberships
   - site_settings
   - audit_logs
   - otp_codes

### **5. Check Default Data**
The schema automatically creates:
- ✅ Default roles (Visitor, Member, Editor, Admin)
- ✅ All permissions organized by groups
- ✅ Default site settings

### **6. First User Setup**
- The first user who registers will automatically become an **Admin**
- After that, only Admins can assign roles to other users

## 🎯 **What's Included**

### **Permission Groups:**
1. **Content Management** - Blog, Events, Pages, Publications
2. **User Management** - View, Edit, Delete users, Assign roles
3. **Finance** - Donations, Memberships, Payments
4. **System Settings** - Roles, Permissions, Logo, Layout, Translations
5. **Publications** - Submit, Review, Approve, Reject

### **Default Roles:**
- **Visitor** - Public access, view-only
- **Member** - Submit publications, edit profile
- **Editor** - Manage all content, approve publications
- **Admin** - Full system access, manage roles & permissions

## ✅ **After Database Setup**

Once you've run the SQL schema:
1. Start the application (it's already running via supervisor)
2. Visit the frontend at http://localhost:3000
3. Register the first user (becomes Admin automatically)
4. Login and access the Dashboard
5. Go to "Roles & Permissions" to create custom roles

## 🔧 **Troubleshooting**

If you see errors:
- Check that all tables were created in Table Editor
- Verify UUID extension is enabled
- Ensure foreign key constraints are set up correctly

For help, check the logs:
```bash
tail -f /var/log/supervisor/backend.err.log
```

## 🚀 **Ready to Go!**

Your ESPHO CMS database is now fully configured with:
- Role-Based Access Control (RBAC)
- Dynamic permission management
- Multilingual support
- All content types ready
- Audit logging enabled
