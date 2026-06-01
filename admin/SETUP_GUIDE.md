# Admin Login System - Setup & Maintenance Guide

## CURRENT STATUS
✓ **FULLY OPERATIONAL** - Admin login system is working correctly

## Default Admin Credentials
- **Email**: admin@terrainvest.local
- **Password**: TerraAdmin@123
- **Login URL**: `/admin/login.php`

## Database Configuration
- **Host**: localhost
- **User**: root
- **Password**: (empty)
- **Database**: terra_invest

## Admin Account Structure
```sql
CREATE TABLE admins (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(180) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,        -- Stored as bcrypt hash
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admins_email (email)
)
```

## Creating Additional Admin Accounts

### Method 1: Using PHP Script
```php
<?php
require_once 'config/db.php';

$conn = getDBConnection();
$stmt = $conn->prepare('INSERT INTO admins (name, email, password) VALUES (?, ?, ?)');

$name = 'Admin Name';
$email = 'admin@example.com';
$password = password_hash('YourPassword123', PASSWORD_BCRYPT, ['cost' => 12]);

$stmt->bind_param('sss', $name, $email, $password);
$stmt->execute();
echo "Admin created successfully!";
$stmt->close();
$conn->close();
?>
```

### Method 2: Direct SQL (if MySQL is accessible)
```sql
INSERT INTO admins (name, email, password)
VALUES (
    'Admin Name',
    'admin@example.com',
    '$2y$12$YOUR_BCRYPT_HASH_HERE'
);
```

## Password Hashing
All admin passwords are stored as bcrypt hashes:
- Algorithm: bcrypt (PASSWORD_BCRYPT)
- Cost: 12
- Length: 60 characters

To verify a password matches the stored hash:
```php
password_verify('plaintext_password', '$2y$12$...');  // Returns true/false
```

## Authentication Flow
1. User submits email and password on `/admin/login.php`
2. CSRF token is validated
3. Email is normalized (lowercase, trimmed)
4. Database query fetches admin by email
5. password_verify() checks if password matches bcrypt hash
6. On successful login:
   - Session is regenerated for security
   - Admin ID, name, and email stored in $_SESSION
   - Redirect to `/admin/dashboard.php`
7. On failed login:
   - Generic error message displayed (prevents email enumeration)

## Session Management
- **Session Name**: USERSESSID
- **Session ID Regeneration**: On every login
- **Cookie Duration**: Browser session (closed after browser closes)
- **Cookie Secure Flag**: Automatic (enabled on HTTPS)
- **Cookie HttpOnly**: Enabled (prevents JavaScript access)
- **Cookie SameSite**: Lax (CSRF protection)

## Access Control
Protected Admin Pages:
- `/admin/dashboard.php` - CRM dashboard
- `/admin/properties.php` - Property management
- `/admin/conversations.php` - Inquiry management
- `/admin/inquiries.php` - Inquiry list
- `/admin/users.php` - User management
- `/admin/visits.php` - Site visit requests
- `/admin/analytics.php` - Reports & analytics

All protected pages call `requireAdminLogin()` at the start, which:
- Checks if `$_SESSION['admin_id']` is set
- Redirects to login.php if not authenticated

## Troubleshooting

### Login Not Working
1. Verify email matches exactly: `admin@terrainvest.local`
2. Verify password is correct: `TerraAdmin@123`
3. Clear browser cookies and try again
4. Check that database table contains the record:
   ```sql
   SELECT * FROM admins WHERE email = 'admin@terrainvest.local';
   ```

### Session Not Persisting
1. Check that `session_save_path()` is writable
2. Verify PHP session files are being created in temp directory
3. Check that cookies are enabled in browser
4. Ensure HTTPS on production (or set `secure=false` in session config)

### Password Not Verifying
1. Ensure password is hashed with bcrypt (starts with `$2y$`)
2. Never store plain text passwords
3. Don't modify the password hash manually

## Security Best Practices
1. ✓ Passwords are bcrypt-hashed (not reversible)
2. ✓ Session ID is regenerated on login
3. ✓ CSRF tokens prevent form hijacking
4. ✓ Generic error messages prevent email enumeration
5. ✓ HTTPS recommended in production
6. ✓ HttpOnly cookies prevent JavaScript access

## Files Modified
- `/admin/login.php` - ✓ Verified working correctly
- `/admin/logout.php` - ✓ Verified working correctly
- `/admin/_header.php` - ✓ Verified working correctly
- `/admin/dashboard.php` - ✓ Verified working correctly
- `/includes/bootstrap.php` - ✓ Contains all auth functions
- `/config/db.php` - ✓ Database configuration

## Database Records
Current admin account (ID: 2):
- Name: Terra Admin
- Email: admin@terrainvest.local
- Password: bcrypt hash of "TerraAdmin@123"
- Created: Auto-timestamp
