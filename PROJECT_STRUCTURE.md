# TechSolver Platform — Complete Project Documentation
## End-to-End Setup Guide

---

## 📁 COMPLETE FILE STRUCTURE

```
techsolver/                          ← Root (place in /var/www/html/techsolver or htdocs)
│
├── 📄 index.php                     ← Homepage (hero, posts feed, sidebar)
├── 📄 login.php                     ← User login page
├── 📄 register.php                  ← User registration page
├── 📄 logout.php                    ← Logout handler
├── 📄 post.php                      ← Single post view (problem + solution + comments)
├── 📄 post-problem.php              ← Create/submit new solution form
├── 📄 category.php                  ← Category page (filtered posts)
├── 📄 search.php                    ← Full search results page
├── 📄 profile.php                   ← User public profile
├── 📄 my-posts.php                  ← Logged-in user's own posts
├── 📄 bookmarks.php                 ← User's bookmarked posts
├── 📄 settings.php                  ← User account settings
├── 📄 notifications.php             ← User notifications page
├── 📄 leaderboard.php               ← Top contributors ranking
├── 📄 about.php                     ← Static about page
├── 📄 terms.php                     ← Terms of service
├── 📄 privacy.php                   ← Privacy policy
├── 📄 forgot-password.php           ← Password reset request
├── 📄 reset-password.php            ← Password reset form
├── 📄 .htaccess                     ← Apache URL rewriting rules
│
├── 📁 config/
│   ├── 📄 database.php              ← AWS RDS MySQL connection + DB class
│   ├── 📄 schema.sql                ← Full database schema (run once on RDS)
│   └── 📄 rds-ca-2019-root.pem     ← AWS RDS SSL certificate (download from AWS)
│
├── 📁 includes/
│   ├── 📄 functions.php             ← All helper functions, auth, utilities
│   ├── 📄 header.php                ← Navbar, category nav, page head
│   └── 📄 footer.php                ← Footer, scripts, toast container
│
├── 📁 admin/
│   ├── 📄 index.php                 ← Admin dashboard (stats, recent activity)
│   ├── 📄 posts.php                 ← Manage all posts (filter, edit, delete, flag)
│   ├── 📄 users.php                 ← Manage users (roles, ban, delete)
│   ├── 📄 categories.php            ← Add/edit/delete categories
│   ├── 📄 comments.php              ← Moderate comments
│   ├── 📄 tags.php                  ← Manage tags
│   ├── 📄 settings.php              ← Site-wide settings
│   ├── 📄 activity-log.php          ← View all user activities
│   ├── 📄 analytics.php             ← Charts, traffic, user growth
│   ├── 📄 edit-post.php             ← Edit any post as admin
│   ├── 📄 roles.php                 ← Assign moderator/admin roles
│   └── 📄 database.php              ← DB health check, backup tools
│
├── 📁 api/
│   ├── 📄 search.php                ← Live search endpoint (GET ?q=query)
│   ├── 📄 vote.php                  ← Upvote/downvote posts & comments (POST)
│   ├── 📄 bookmark.php              ← Bookmark toggle (POST)
│   ├── 📄 comment.php               ← Add/delete comments (POST)
│   ├── 📄 set-theme.php             ← Save user theme preference (POST)
│   ├── 📄 notifications.php         ← Mark notifications read (POST)
│   └── 📄 admin-action.php          ← Admin CRUD operations (POST, admin only)
│
├── 📁 assets/
│   ├── 📁 css/
│   │   ├── 📄 style.css             ← Main stylesheet (themes, components, responsive)
│   │   └── 📄 admin.css             ← Admin-specific styles
│   ├── 📁 js/
│   │   ├── 📄 main.js               ← Core JS (theme, search, voting, toast, dropdowns)
│   │   └── 📄 admin.js              ← Admin panel JS (charts, bulk actions)
│   └── 📁 images/
│       └── 📄 logo.svg              ← Site logo
│
└── 📁 uploads/
    ├── 📁 thumbnails/               ← Post thumbnail images
    ├── 📁 avatars/                  ← User avatar images
    └── 📁 general/                  ← Other uploaded files
```

---

## ☁️ AWS RDS MySQL Setup

### Step 1: Create RDS Instance
```
AWS Console → RDS → Create Database
Engine: MySQL 8.0
Template: Free tier (dev) or Production
DB instance identifier: techsolver-db
Master username: techsolver_admin
Master password: YourSecurePassword@2024
DB instance class: db.t3.micro (dev) / db.t3.small (prod)
Storage: 20 GB GP2
VPC: Your VPC (same as EC2/app server)
Public access: No (use private subnet + security group)
Backup retention: 7 days
```

### Step 2: Configure Security Group
```
Inbound Rules:
  Type: MySQL/Aurora
  Port: 3306
  Source: Your App Server Security Group ID (NOT 0.0.0.0/0)
```

### Step 3: Get RDS Endpoint
```
AWS Console → RDS → Databases → techsolver-db → Connectivity
Copy: techsolver-db.xxxxxxxxxxxx.us-east-1.rds.amazonaws.com
```

### Step 4: Update config/database.php
```php
define('DB_HOST', 'techsolver-db.xxxxxxxxxxxx.us-east-1.rds.amazonaws.com');
define('DB_USER', 'techsolver_admin');
define('DB_PASS', 'YourSecurePassword@2024');
define('DB_NAME', 'techsolver_db');
```

### Step 5: Run Schema
```bash
# From your EC2 or local machine:
mysql -h techsolver-db.xxxxxxxxxxxx.us-east-1.rds.amazonaws.com \
      -u techsolver_admin -p techsolver_db < config/schema.sql
```

### Step 6: Download AWS SSL Certificate
```bash
wget https://truststore.pki.rds.amazonaws.com/global/global-bundle.pem \
     -O config/rds-ca-2019-root.pem
```

---

## 🚀 Local Development Setup (XAMPP/WAMP)

### Step 1: Place Project
```
Windows: C:\xampp\htdocs\techsolver\
Linux:   /var/www/html/techsolver/
Mac:     /Applications/XAMPP/htdocs/techsolver/
```

### Step 2: Local Database (dev only)
```sql
-- Use phpMyAdmin or MySQL CLI:
CREATE DATABASE techsolver_db;
```
Then update `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');  // or your local password
```
Disable SSL for local:
```php
// Comment out SSL option in Database::__construct():
// PDO::MYSQL_ATTR_SSL_CA => __DIR__ . '/rds-ca-2019-root.pem',
```

### Step 3: Run Schema
```
phpMyAdmin → techsolver_db → Import → config/schema.sql
```

### Step 4: Set App URL
```php
// In config/database.php:
define('APP_URL', 'http://localhost/techsolver');
```

### Step 5: Create Uploads Folder
```bash
mkdir -p uploads/thumbnails uploads/avatars uploads/general
chmod 755 uploads/ -R
```

### Step 6: .htaccess (Apache)
```apache
RewriteEngine On
RewriteBase /techsolver/

# Clean URLs (optional)
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^post/([^/]+)/?$ post.php?slug=$1 [L,QSA]
RewriteRule ^category/([^/]+)/?$ category.php?slug=$1 [L,QSA]
RewriteRule ^u/([^/]+)/?$ profile.php?u=$1 [L,QSA]

# Security
Options -Indexes
```

---

## 🔐 Authentication Flow

```
REGISTRATION:
User fills register.php form
→ CSRF token validated
→ Username/email uniqueness checked
→ Password bcrypt hashed (cost 12)
→ User inserted into DB
→ Auto-login (session created)
→ Redirect to homepage

LOGIN:
User fills login.php form
→ CSRF token validated
→ User fetched by email OR username
→ password_verify() against hash
→ email_verified check
→ Session variables set: user_id, user_name, user_role, user_email
→ last_login updated
→ Activity logged
→ Redirect to original destination or homepage

SESSION VARIABLES:
$_SESSION['user_id']       → int
$_SESSION['user_name']     → string
$_SESSION['user_role']     → 'user' | 'moderator' | 'admin'
$_SESSION['user_email']    → string
$_SESSION['user_avatar']   → string|null
$_SESSION['user_fullname'] → string

MIDDLEWARE:
requireLogin()    → redirects to /login.php if not logged in
requireAdmin()    → requires 'admin' role or redirects
isModerator()     → returns true for admin + moderator
isAdmin()         → returns true only for admin
```

---

## 🎨 Theme System

```
Themes: light | dark | system (auto-detect)
Storage: localStorage + cookie + DB (users table)
CSS Variables: --bg, --bg-card, --text, --accent, etc.
Toggle: ThemeManager.toggle() in main.js
API: POST /api/set-theme.php { theme: 'dark' }
```

---

## 🔍 Search System

```
LIVE SEARCH (dropdown):
- Triggers after 2+ characters, 300ms debounce
- API: GET /api/search.php?q=query&limit=6
- Uses MySQL FULLTEXT search on title, problem_description, solution, tags
- Falls back to LIKE search if no FULLTEXT results

FULL SEARCH PAGE (search.php):
- URL: /search.php?q=query&cat=devops&diff=advanced&sort=relevance
- Pagination with highlighted matches
- Filters: category, difficulty, date range, sort order
```

---

## 🗄️ Database Tables Summary

| Table | Purpose |
|-------|---------|
| users | Accounts (login, profile, role, theme) |
| categories | Menu categories (DevOps, Security, etc.) |
| posts | Problem + solution posts |
| comments | Threaded comments on posts |
| votes | Upvotes/downvotes (posts + comments) |
| tags | Tag taxonomy |
| post_tags | Many-to-many posts ↔ tags |
| notifications | User notifications |
| bookmarks | User saved posts |
| activity_log | Admin audit trail |
| settings | Site configuration |

---

## 🛡️ Admin Panel

```
URL: /admin/index.php
Access: role = 'admin' only
Default Admin: admin@techsolver.com / Admin@2024

FEATURES:
✅ Dashboard with live stats (posts, users, views, flagged)
✅ Manage all posts (filter, edit, delete, feature, flag)
✅ Manage users (role assignment, ban, delete)
✅ Category management (add/edit/delete/reorder)
✅ Comment moderation
✅ Tag management
✅ Site settings (name, maintenance mode, registration)
✅ Full activity/audit log with IP addresses
✅ Analytics charts (registrations, post growth)
```

---

## 📡 API Endpoints

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | /api/search.php?q= | No | Live search |
| POST | /api/vote.php | Yes | Vote on post/comment |
| POST | /api/bookmark.php | Yes | Toggle bookmark |
| POST | /api/comment.php | Yes | Add/delete comment |
| POST | /api/set-theme.php | No | Save theme |
| POST | /api/notifications.php | Yes | Mark notifications read |
| POST | /api/admin-action.php | Admin | CRUD operations |

---

## 🔧 Production Checklist

```
☐ Change DB credentials in config/database.php
☐ Change default admin password (admin@techsolver.com)
☐ Set APP_URL to your actual domain
☐ Enable HTTPS (SSL certificate via Let's Encrypt or AWS ACM)
☐ Set session.cookie_secure = 1 in PHP
☐ Configure uploads/ folder permissions (755)
☐ Set PHP error_reporting to log only (not display)
☐ Enable RDS automated backups
☐ Configure CloudWatch alarms on RDS
☐ Set up S3 for uploads (optional, recommended for scaling)
☐ Configure SES for email verification/password reset
☐ Add rate limiting to API endpoints
☐ Enable CloudFront CDN for assets
```

---

## 👤 Default Admin Credentials

```
Email:    admin@techsolver.com
Password: Admin@2024
Role:     admin
```
**⚠️ Change immediately after first login!**
