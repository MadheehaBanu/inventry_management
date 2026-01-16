# Invoice Management System

A fully functional Admin-Only Invoice Management web application built with PHP, MySQL, HTML, CSS, and JavaScript.

## Features

- **Admin Authentication**: Secure login system (no registration, admin-only access)
- **Invoice Management**: Create, Edit, View, and Delete invoices
- **Invoice Design**: Matches the sample invoice design exactly
- **Auto-calculation**: Subtotal, tax, and total calculated automatically
- **Print & PDF**: Print invoices and download as PDF
- **Auto Invoice Numbers**: Automatic invoice numbering (INV-001, INV-002, etc.)

## Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Composer (for PDF generation)
- Web server (Apache/Nginx) or PHP built-in server

## Installation

1. **Clone or download the project** to your web server directory

2. **Create the database**:
   ```bash
   mysql -u root -p < database/schema.sql
   ```
   Or import `database/schema.sql` using phpMyAdmin or your MySQL client.

3. **Configure database connection**:
   Edit `config/database.php` and update the database credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'your_username');
   define('DB_PASS', 'your_password');
   define('DB_NAME', 'invoice_management');
   ```

4. **Install dependencies** (for PDF generation):
   ```bash
   composer install
   ```

5. **Set up the web server**:
   - If using Apache/Nginx, point the document root to the project directory
   - Or use PHP built-in server:
     ```bash
     php -S localhost:8000
     ```

6. **Access the application**:
   - Open your browser and navigate to `http://localhost/invoice_management/login.php`
   - Default credentials:
     - Username: `admin`
     - Password: `admin123`

## Default Admin Credentials

- **Username**: admin
- **Password**: admin123

**Important**: Change the default password after first login for security.

## Project Structure

```
invoice_management/
├── assets/
│   ├── css/
│   │   ├── invoice_form.css
│   │   └── invoice_view.css
│   └── js/
│       └── invoice_form.js
├── config/
│   ├── config.php
│   └── database.php
├── database/
│   └── schema.sql
├── composer.json
├── create_invoice.php
├── edit_invoice.php
├── generate_pdf.php
├── index.php
├── login.php
├── logout.php
├── view_invoice.php
└── README.md
```

## Invoice Fields

- **Company Information**: Name, Address, City/State/ZIP
- **Billing & Shipping**: Bill To and Ship To addresses
- **Invoice Details**: Invoice # (auto-generated), Date, P.O.#, Due Date
- **Line Items**: Description and Amount only (no Quantity or Unit Price)
- **Tax**: Editable tax percentage (default 6.25%)
- **Totals**: Auto-calculated Subtotal, Tax Amount, and Total
- **Signature**: Optional signature field
- **Terms & Conditions**: Optional terms text

## Usage

1. **Login**: Use admin credentials to access the system
2. **Create Invoice**: Click "Create New Invoice" and fill in all required fields
3. **Add Items**: Add multiple line items with Description and Amount
4. **View Invoice**: Click "View" to see the formatted invoice
5. **Edit Invoice**: Click "Edit" to modify invoice details
6. **Print/PDF**: Use "Print" or "Download PDF" buttons from the view page
7. **Delete**: Click "Delete" to remove an invoice (with confirmation)

## Technologies Used

- **Backend**: PHP 7.4+
- **Database**: MySQL
- **Frontend**: HTML5, CSS3, JavaScript (Vanilla)
- **PDF Generation**: DomPDF 2.0
- **Authentication**: PHP Sessions

## Security Notes

- Passwords are hashed using PHP's `password_hash()` function
- SQL injection protection using prepared statements
- XSS protection using `htmlspecialchars()`
- Session-based authentication
- Admin-only access (no public registration)

## License

This project is provided as-is for educational and commercial use.

## Support

For issues or questions, please check the code comments or refer to the documentation.

