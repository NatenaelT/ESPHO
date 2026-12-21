> **New portal:** the production application built to the *Society Web Application Technical Specification v1.0* lives in [`portal/`](portal/README.md) (Laravel 13, MySQL, Chapa, YegaraHost). The FastAPI/React code below is the earlier prototype and is kept for reference.

# ESPHO CMS - Ethiopian Society of Pediatric Hemato-Oncologists

A comprehensive, multilingual Content Management System with advanced Role-Based Access Control (RBAC) for the Ethiopian Society of Pediatric Hemato-Oncologists.

## 🌟 **Features**

### **Core Features**
- ✅ **Multilingual Support** - English & Amharic (አማርኛ)
- ✅ **Multiple Authentication Methods**
  - Email + Password
  - Mobile Number + OTP
  - Telegram ID
  - Google OAuth (UI ready)
  - LinkedIn OAuth (UI ready)
- ✅ **Dynamic Role & Permission Management**
  - Create custom roles
  - Assign granular permissions
  - Permission groups (Content, Users, Finance, System, Publications)
  - User-specific permission overrides
  - Audit logging
- ✅ **Responsive Design** - Mobile & Desktop optimized
- ✅ **First User Auto-Admin** - No activation needed

### **Permission Groups**
1. **Content Management** - Blogs, Events, Pages, Announcements
2. **User Management** - View, Edit, Delete, Assign Roles
3. **Finance** - Donations, Memberships, Payments
4. **System Settings** - Roles, Permissions, Logo, Layout, Translations
5. **Publications** - Submit, Review, Approve, Reject

### **Content Types**
- Pages
- Blogs & News
- Events
- Publications (with approval workflow)
- Announcements
- Forms & Form Submissions
- Member Profiles
- Donations
- Membership Plans
- Knowledge Hub

## 🛠️ **Tech Stack**

### **Backend**
- FastAPI (Python)
- Supabase (PostgreSQL)
- JWT Authentication
- Role-Based Access Control
- OTP Generation

### **Frontend**
- React 18
- Vite
- Tailwind CSS
- i18next (Internationalization)
- Zustand (State Management)
- React Router
- Axios
- React Hot Toast

## 📋 **Setup Instructions**

### **1. Database Setup**
Follow the instructions in `/app/DATABASE_SETUP.md`:
1. Go to https://supabase.com/dashboard
2. Open SQL Editor
3. Copy and execute `/app/supabase/schema.sql`
4. Verify all tables are created

### **2. Services Status**
Check if services are running:
```bash
sudo supervisorctl status
```

You should see:
- **backend: RUNNING**
- **frontend: RUNNING**

### **3. Access the Application**
- **Frontend**: http://localhost:3000
- **Backend API**: http://localhost:8001
- **API Docs**: http://localhost:8001/docs

### **4. First User Registration**
1. Visit http://localhost:3000
2. Click "Register"
3. Fill in your details
4. **You will automatically become Admin** (first user only)
5. Login and access the Dashboard

## 📱 **Authentication Options**

### **Email Registration**
- Email + Password
- No activation required
- Instant login

### **Mobile Registration**
- Mobile Number
- OTP sent (currently prints to console - integrate SMS service)
- Verify OTP to complete registration

### **Telegram Registration**
- Telegram Username/ID
- Direct login (integrate Telegram Bot)

### **Social Login (Ready for Integration)**
- Google OAuth
- LinkedIn OAuth
- UI components ready
- Need OAuth credentials to activate

## 👥 **Default Roles**

### **Visitor**
- View public content
- Switch languages

### **Member**
- Submit publications
- Edit own profile
- View dashboard

### **Editor**
- Create/Edit/Publish content
- Manage events
- Review publications
- Approve/Reject publications

### **Admin**
- Full system access
- Manage roles & permissions
- Create custom roles
- Assign roles to users
- View audit logs
- Manage site settings

## 🔐 **Role Management**

### **Creating Custom Roles**
1. Login as Admin
2. Go to Dashboard → Roles & Permissions
3. Click "Create Role"
4. Enter role details:
   - Role Name (internal, e.g., `regional_editor`)
   - Display Name (e.g., "Regional Editor")
   - Description
5. Select permissions from groups
6. Click Save

### **Assigning Roles**
1. Go to Dashboard → Users
2. Select a user
3. Choose role from dropdown
4. Save changes

### **Permission Groups**
All permissions are organized into 5 groups:
- **Content Management** (12 permissions)
- **User Management** (5 permissions)
- **Finance** (4 permissions)
- **System Settings** (6 permissions)
- **Publications** (4 permissions)

## 🌍 **Multilingual Features**

### **Language Switching**
- Globe icon in header
- Switches between EN ↔ አማ
- Saves preference to localStorage
- All UI elements translate

### **Content Translation**
- All content types support both languages
- English required
- Amharic optional
- Automatic fallback to English

## 🔧 **Development**

### **Backend Development**
```bash
cd /app/backend
# Edit files
# Hot reload enabled - changes apply automatically
```

### **Frontend Development**
```bash
cd /app/frontend
# Edit files in src/
# Hot reload enabled via Vite
```

### **Restart Services**
```bash
sudo supervisorctl restart backend
sudo supervisorctl restart frontend
sudo supervisorctl restart all
```

### **View Logs**
```bash
# Backend logs
tail -f /var/log/supervisor/backend.err.log
tail -f /var/log/supervisor/backend.out.log

# Frontend logs
tail -f /var/log/supervisor/frontend.err.log
tail -f /var/log/supervisor/frontend.out.log
```

## 📊 **Database Schema**

The complete schema includes:
- **users** - User accounts with multiple auth methods
- **roles** - System and custom roles
- **permissions** - Granular permission definitions
- **role_permissions** - Role-permission mappings
- **user_permission_overrides** - User-specific overrides
- **content** - All content types
- **publications** - Research publications with approval
- **events** - Events with dates and locations
- **forms** - Dynamic form builder
- **donations** - Donation tracking
- **membership_plans** - Membership tiers
- **site_settings** - System configuration
- **audit_logs** - Action tracking
- **otp_codes** - OTP verification

## 🚀 **Next Steps**

### **Immediate**
1. ✅ Run database schema in Supabase
2. ✅ Register first admin user
3. ✅ Test role management
4. ✅ Create custom roles

### **Integration Ready**
- Google OAuth (need Client ID/Secret)
- LinkedIn OAuth (need App credentials)
- Telegram Bot (need Bot Token)
- SMS Service for OTP (Twilio, etc.)
- Payment Gateways (Chapa, Telebirr)

### **Future Features**
- Content editor (Rich text)
- Drag-and-drop layout builder
- Knowledge Hub with auto-population
- Donation tracking
- Membership management
- Email notifications
- Push notifications

## 📞 **Support**

For issues or questions:
- Check logs: `/var/log/supervisor/`
- Review database setup: `/app/DATABASE_SETUP.md`
- Test API endpoints: http://localhost:8001/docs

## 🎉 **Success Checklist**

- [ ] Database schema executed in Supabase
- [ ] Backend running on port 8001
- [ ] Frontend running on port 3000
- [ ] First user registered as Admin
- [ ] Can create custom roles
- [ ] Can assign permissions
- [ ] Language switcher works
- [ ] Authentication works (Email, Mobile, Telegram)

## 📄 **License**

Ethiopian Society of Pediatric Hemato-Oncologists (ESPHO)

---

**Built with ❤️ for Ethiopian children's healthcare**
