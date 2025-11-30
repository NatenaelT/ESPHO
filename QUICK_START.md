# 🚀 ESPHO CMS - Quick Start Guide

## ✅ Services Running

Your application is now live and accessible at:
- **Application**: https://espho-care.preview.emergentagent.com
- **Backend API**: https://espho-care.preview.emergentagent.com/api
- **API Docs**: https://espho-care.preview.emergentagent.com/api/docs

## 📋 CRITICAL: Database Setup (5 minutes)

Before you can use the application, you MUST set up the database:

### **Step 1: Access Supabase**
1. Go to https://supabase.com/dashboard
2. Sign in with your account
3. Select your ESPHO project (the one with URL: phladxrndnpihowaiwdi.supabase.co)

### **Step 2: Run SQL Schema**
1. Click **"SQL Editor"** in the left sidebar
2. Click **"New Query"**
3. Open the file at `/app/supabase/schema.sql` (in this project)
4. Copy ALL the contents (entire file)
5. Paste into the SQL Editor
6. Click **"Run"** (or press Ctrl+Enter)

### **Step 3: Verify Tables**
1. Go to **"Table Editor"** in the left sidebar
2. You should see 15 tables including:
   - users
   - roles
   - permissions
   - role_permissions
   - content
   - publications
   - events
   - donations
   - and more...

## 🎯 First Steps After Database Setup

### **1. Register Your Admin Account**
1. Visit https://espho-care.preview.emergentagent.com
2. Click **"Register"**
3. Choose authentication method:
   - **Email**: Enter email + password
   - **Mobile**: Enter phone number (OTP will be printed to backend logs)
   - **Telegram**: Enter Telegram ID
4. Fill in your full name
5. Click **"Sign Up"**
6. **You automatically become Admin!** (first user only)

### **2. Access the Dashboard**
1. After registration, you're logged in automatically
2. Click **"Dashboard"** in the header
3. You'll see:
   - User statistics
   - Quick action cards
   - Role management
   - Content management (coming soon)

### **3. Manage Roles & Permissions**
1. From Dashboard, click **"Roles & Permissions"**
2. You'll see 4 default roles:
   - **Visitor** - Public access
   - **Member** - Submit publications
   - **Editor** - Manage content
   - **Admin** - Full access (you!)

### **4. Create Custom Roles**
1. Click **"Create Role"** button
2. Enter role details:
   - **Role Name**: e.g., `regional_editor` (internal, lowercase)
   - **Display Name**: e.g., "Regional Editor" (public facing)
   - **Description**: Brief description
3. Select permissions from 5 groups:
   - **Content Management**: Blogs, Events, Pages
   - **User Management**: View/Edit users, Assign roles
   - **Finance**: Donations, Memberships
   - **System Settings**: Manage roles, Upload logo
   - **Publications**: Submit, Review, Approve
4. Click **"Save"**

### **5. Assign Roles to Users**
1. Go to Dashboard → **Users** (once implemented)
2. Or use the Role Assignment API
3. Select user and assign role

## 🌍 Using Multilingual Features

### **Switch Language**
- Click the **Globe icon** 🌐 in the header
- Toggles between **English** ↔ **Amharic** (አማርኛ)
- Your preference is saved

### **Content in Multiple Languages**
- All content types support both languages
- English is required
- Amharic is optional
- Automatic fallback to English if Amharic not provided

## 🔐 Authentication Methods

### **Email + Password**
- Standard registration
- No activation needed
- Immediate login

### **Mobile Number + OTP**
- Enter phone number
- OTP is sent (currently printed to backend logs)
- Verify 6-digit code
- **To see OTP**: Check backend logs
  ```bash
  tail -f /var/log/supervisor/backend.out.log
  ```
  Look for: "OTP for +251XXXXXXXX: 123456"

### **Telegram ID**
- Enter Telegram username (e.g., @username)
- Direct authentication
- **Note**: Needs Telegram Bot integration for full functionality

### **Google/LinkedIn (Ready for Integration)**
- UI buttons are ready
- Need OAuth credentials to activate
- Contact admin to set up

## 📊 Understanding Permissions

### **Permission Groups:**

**1. Content Management** (12 permissions)
- create_blog, edit_blog, delete_blog, publish_blog
- create_event, edit_event, delete_event
- create_page, edit_page, delete_page
- manage_publications, create_announcement

**2. User Management** (5 permissions)
- view_users, edit_users, delete_users
- assign_roles, view_audit_logs

**3. Finance** (4 permissions)
- view_donations, manage_memberships
- view_payments, export_financial_reports

**4. System Settings** (6 permissions)
- manage_roles, manage_permissions
- upload_logo, edit_layout
- manage_translations, manage_site_settings

**5. Publications** (4 permissions)
- submit_publication, review_publication
- approve_publication, reject_publication

## 🔧 Checking Backend Logs

If you need to see OTP codes or debug issues:

```bash
# Backend logs
tail -f /var/log/supervisor/backend.out.log
tail -f /var/log/supervisor/backend.err.log

# Frontend logs
tail -f /var/log/supervisor/frontend.out.log
tail -f /var/log/supervisor/frontend.err.log
```

## ✅ Success Checklist

- [ ] Database schema executed in Supabase (15 tables created)
- [ ] First user registered and became Admin
- [ ] Can access Dashboard
- [ ] Can view Roles & Permissions page
- [ ] Language switcher works (EN ↔ አማ)
- [ ] Can create custom roles
- [ ] Can select permissions

## 🆘 Troubleshooting

### **Problem: "Cannot register"**
- **Check**: Did you run the SQL schema in Supabase?
- **Solution**: Complete database setup steps above

### **Problem: "OTP not received"**
- **Check**: OTP is printed to backend logs (not sent via SMS yet)
- **Solution**: Run `tail -f /var/log/supervisor/backend.out.log`

### **Problem: "Permission denied"**
- **Check**: Are you logged in as Admin?
- **Solution**: First user is automatically Admin

### **Problem: "Cannot see Role Management"**
- **Check**: Do you have `manage_roles` permission?
- **Solution**: Only Admin has this by default

## 🎉 What's Next?

After database setup and first login:

1. ✅ Create custom roles for your organization
2. ✅ Invite team members to register
3. ✅ Assign appropriate roles to team members
4. ✅ Start using the CMS features
5. ⏳ Content management features (coming soon)
6. ⏳ Publication workflow (coming soon)
7. ⏳ Events & News (coming soon)

## 📞 Need Help?

- **Documentation**: `/app/README.md`
- **Database Setup**: `/app/DATABASE_SETUP.md`
- **SQL Schema**: `/app/supabase/schema.sql`
- **API Documentation**: https://espho-care.preview.emergentagent.com/api/docs

---

**🚀 Start by running the SQL schema in Supabase, then register your admin account!**
