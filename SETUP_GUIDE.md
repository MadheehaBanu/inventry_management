# Setup Guide - Invoice Management System

## Quick Start Guide

Follow these steps to get your Invoice Management System up and running.

---

## Prerequisites Check

Before starting, make sure you have:

1. **PHP 7.4 or higher** - Check with: `php -v`
2. **MySQL 5.7 or higher** - Check with: `mysql --version`
3. **Composer** (for PDF generation) - Check with: `composer --version`
4. **Web Server** (Apache/Nginx) OR use PHP built-in server

---

## Step-by-Step Setup

### Step 1: Configure Database Connection

Edit `config/database.php` and update these values:

```php
define('DB_HOST', 'localhost');      // Your MySQL host
define('DB_USER', 'root');           // Your MySQL username
define('DB_PASS', '');               // Your MySQL password
define('DB_NAME', 'invoice_management'); // Database name
```

**For Windows with XAMPP/WAMP:**
- Usually: `DB_USER = 'root'`, `DB_PASS = ''` (empty)
- If you set a password, enter it in `DB_PASS`

**For Linux/Mac:**
- Check your MySQL credentials

---

### Step 2: Create the Database

**Option A: Using Command Line (Recommended)**

Open terminal/command prompt and run:

```bash
mysql -u root -p < database/schema.sql
```

Enter your MySQL password when prompted.

**Option B: Using phpMyAdmin**

1. Open phpMyAdmin (usually at `http://localhost/phpmyadmin`)
2. Click "Import" tab
3. Choose file: `database/schema.sql`
4. Click "Go"

**Option C: Manual SQL Execution**

1. Open phpMyAdmin or MySQL client
2. Create database: `CREATE DATABASE invoice_management;`
3. Select the database
4. Copy and paste contents of `database/schema.sql` and execute

---

### Step 3: Install PHP Dependencies (for PDF generation)

Open terminal/command prompt in the project directory and run:

```bash
composer install
```

This will install DomPDF library for PDF generation.

**If you don't have Composer:**
- Download from: https://getcomposer.org/download/
- Or skip this step if you don't need PDF generation (you can still print)

---

### Step 4: Set Up Admin Account (Optional)

The database schema includes a default admin account:
- **Username**: `admin`
- **Password**: `admin123`

**To change the password:**
1. Start the server (Step 5)
2. Visit: `http://localhost:8000/setup_admin.php`
3. Enter new password
4. **Delete `setup_admin.php` file after setup for security**

---

### Step 5: Start the Web Server

**Option A: PHP Built-in Server (Easiest for Development)**

Open terminal/command prompt in the project directory:

```bash
php -S localhost:8000
```

**Option B: Using XAMPP/WAMP**

1. Copy project folder to `htdocs` (XAMPP) or `www` (WAMP)
2. Start Apache from XAMPP/WAMP control panel
3. Access via: `http://localhost/invoice_management/`

**Option C: Using Apache/Nginx**

1. Point document root to project directory
2. Start web server
3. Access via configured domain/port

---

### Step 6: Access the Application

Open your web browser and navigate to:

**If using PHP built-in server:**
```
http://localhost:8000/login.php
```

**If using XAMPP/WAMP:**
```
http://localhost/invoice_management/login.php
```

**Login with default credentials:**
- Username: `admin`
- Password: `admin123`

---

## Troubleshooting

### Database Connection Error

**Error**: "Connection failed"

**Solutions:**
1. Check MySQL is running
2. Verify credentials in `config/database.php`
3. Make sure database `invoice_management` exists
4. Check MySQL port (default: 3306)

### Composer Not Found

**Error**: "composer: command not found"

**Solutions:**
1. Install Composer: https://getcomposer.org/download/
2. Or add Composer to your system PATH
3. Or use full path: `C:\path\to\composer.phar install`

### PDF Generation Error

**Error**: "DomPDF library not found"

**Solutions:**
1. Run: `composer install`
2. Make sure `vendor/` folder exists
3. Check `composer.json` is in project root

### Page Not Found / 404 Error

**Solutions:**
1. Make sure you're in the correct directory when starting server
2. Check the URL path matches your setup
3. Verify `.htaccess` file exists (for Apache)

### Session Errors

**Error**: "Headers already sent"

**Solutions:**
1. Make sure no output before `session_start()`
2. Check for BOM characters in PHP files
3. Remove any whitespace before `<?php` tags

---

## Verification Checklist

After setup, verify:

- [ ] Database created successfully
- [ ] Database connection works (no errors on login page)
- [ ] Can log in with admin/admin123
- [ ] Can create a new invoice
- [ ] Invoice calculations work (subtotal, tax, total)
- [ ] Can view invoice
- [ ] Print button works
- [ ] PDF download works (if Composer installed)

---

## Next Steps

1. **Change default password** - Use `setup_admin.php` or update directly in database
2. **Create your first invoice** - Test all features
3. **Customize company info** - Update default values
4. **Delete setup_admin.php** - For security after setup

---

## Production Deployment

Before deploying to production:

1. Change default admin password
2. Delete `setup_admin.php`
3. Update database credentials
4. Enable HTTPS
5. Set proper file permissions
6. Disable error display in PHP
7. Use environment variables for sensitive data

---

## Need Help?

- Check `README.md` for detailed documentation
- Review code comments in PHP files
- Verify all prerequisites are installed
- Check error logs in web server

