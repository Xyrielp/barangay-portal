# 🏘️ Barangay Portal Information Data Management System (BPIDMS)

A complete web-based system for barangay governance and resident services.

## 🚀 Features

- **Resident Management** - Complete resident registry with household tracking
- **Clearance Processing** - Digital clearance requests with tracking
- **Project Management** - Track barangay projects and budgets
- **Incident Reporting** - Manage incidents and blotter records
- **Announcements** - Public communication system
- **Reports & Analytics** - Data visualization and export capabilities
- **Role-Based Access** - Secure authentication with user roles

## 📋 Requirements

- XAMPP (Apache + MySQL + PHP 7.4+)
- Modern web browser
- 50MB disk space

## 🛠️ Installation

1. **Download & Extract**
   - Place files in `c:\xampp\htdocs\barangay\`

2. **Start XAMPP**
   - Start Apache and MySQL services

3. **Setup Database**
   - Visit: `http://localhost/barangay/setup.php`
   - This creates the `barangay_db` database with sample data

4. **Login**
   - Go to: `http://localhost/barangay/login.php`
   - Username: `admin`
   - Password: `password`

## 📁 System Structure

```
barangay/
├── config/          # Database configuration
├── includes/        # Authentication classes
├── modules/         # Core business logic
├── api/            # REST API endpoints
├── database/       # SQL schema
├── assets/         # Static files
├── *.php          # Web pages
└── README.md
```

## 🔐 Default Users

| Username | Password | Role  |
|----------|----------|-------|
| admin    | password | Admin |

## 🌐 Main Pages

- **Dashboard** - `index.php` - System overview
- **Residents** - `residents.php` - Resident management
- **Clearances** - `clearances.php` - Certificate processing
- **Projects** - `projects.php` - Project tracking
- **Incidents** - `incidents.php` - Incident reports
- **Announcements** - `announcements.php` - Public notices
- **Reports** - `reports.php` - Analytics & exports

## 🔧 API Endpoints

- `POST /api/router.php/auth/login` - User authentication
- `GET/POST /api/router.php/residents` - Resident operations
- `GET/POST /api/router.php/clearances` - Clearance operations
- `GET/POST /api/router.php/projects` - Project operations
- `GET/POST /api/router.php/incidents` - Incident operations
- `GET/POST /api/router.php/announcements` - Announcement operations

## 📊 Database Schema

Key tables:
- `residents` - Resident information
- `households` - Household data
- `clearance_requests` - Certificate requests
- `projects` - Barangay projects
- `incidents` - Incident reports
- `announcements` - Public announcements
- `users` - System users
- `audit_logs` - Activity tracking

## 🔒 Security Features

- Password hashing (bcrypt)
- Session management
- SQL injection prevention
- XSS protection
- Role-based permissions
- Audit logging

## 📈 Reports & Analytics

- Resident demographics
- Clearance processing metrics
- Project status tracking
- Incident statistics
- CSV export functionality
- Interactive charts

## 🎯 Usage Guide

### Adding Residents
1. Go to Residents page
2. Click "Add Resident"
3. Fill required information
4. System generates QR code automatically

### Processing Clearances
1. Go to Clearances page
2. Click "New Request"
3. Search and select resident
4. Choose certificate type
5. Track using generated tracking number

### Managing Projects
1. Go to Projects page
2. Click "New Project"
3. Set timeline and category
4. Track progress and status

## 🔧 Customization

- Modify certificate types in database
- Add new user roles and permissions
- Customize barangay information
- Add additional fields as needed

## 📞 Support

For technical support or customization requests, contact your system administrator.

## 📄 License

This system is developed for barangay use and follows Philippine data privacy regulations.
