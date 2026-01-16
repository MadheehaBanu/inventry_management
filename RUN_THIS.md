# 🚀 HOW TO RUN THIS PROJECT

## For Windows Users (Easiest Method)

### Step 1: Install XAMPP
- Download from: https://www.apachefriends.org/
- Install and start **Apache** and **MySQL** from XAMPP Control Panel

### Step 2: Copy Project
- Copy `invoice_management` folder to: `C:\xampp\htdocs\`

### Step 3: Create Database
1. Open: http://localhost/phpmyadmin
2. Click **"Import"** tab
3. Click **"Choose File"**
4. Select: `C:\xampp\htdocs\invoice_management\database\schema.sql`
5. Click **"Go"**

### Step 4: Configure Database (if needed)
- Open: `config/database.php`
- Default XAMPP settings should work (no changes needed):
  ```php
  DB_HOST = 'localhost'
  DB_USER = 'root'
  DB_PASS = ''  (empty)
  DB_NAME = 'invoice_management'
  ```

### Step 5: Install PDF Library (Optional)
- Open Command Prompt
- Run:
  ```cmd
  cd C:\xampp\htdocs\invoice_management
  composer install
  ```
- **Skip this if you don't have Composer** (print will still work)

### Step 6: Access Application
- Open browser: **http://localhost/invoice_management/login.php**
- Login:
  - Username: `admin`
  - Password: `admin123`

---

## Alternative: If You Have PHP Installed

### Open Command Prompt in project folder:
```cmd
cd E:\invoice_management
php -S localhost:8000
```

### Then open browser:
**http://localhost:8000/login.php**

---

## ✅ Quick Test

1. Login with admin/admin123
2. Click "Create New Invoice"
3. Fill in the form
4. Add items (Description + Amount)
5. Click "Create Invoice"
6. View, Print, or Download PDF

---

## ❌ Troubleshooting

**Can't connect to database?**
- Make sure MySQL is running in XAMPP
- Check `config/database.php` credentials

**Page not found?**
- Make sure Apache is running
- Check URL: http://localhost/invoice_management/login.php

**PDF not working?**
- Run: `composer install`
- Or just use Print feature (works without Composer)

---

## 📝 Default Login
- **Username**: admin
- **Password**: admin123

**Change it after first login!**

