# Signature Management Feature

This update adds signature management functionality to the Invoice Management System.

## New Features

### 1. Admin Settings Page Enhancement
- **Bank Account Management**: Add, view, and delete bank accounts
- **Signature Management**: Add, view, and delete signature images
- Access via "Settings" button on the dashboard

### 2. Signature Management
- Upload signature images (JPG, PNG, GIF)
- Maximum file size: 2MB
- Assign names to signatures for easy identification
- Delete signatures (removes both database record and image file)

### 3. Invoice Creation/Editing Updates
- **Signature Field**: Changed from text input to dropdown selection
- **Bank Account Selection**: Dropdown list of saved bank accounts
- **Payment Method**: Choose between Cash or Bank Transfer

## Installation Steps

1. **Run the migration script**:
   ```bash
   php migrate_signatures.php
   ```
   This will:
   - Create the `signatures` table
   - Add `selected_signature_id` column to `invoices` table
   - Set up foreign key relationships

2. **Ensure uploads directory exists**:
   The system will create `uploads/signatures/` directory automatically when you upload your first signature.

3. **Set proper permissions** (if on Linux/Mac):
   ```bash
   chmod 755 uploads/
   chmod 755 uploads/signatures/
   ```

## Usage

### Adding Signatures
1. Go to Dashboard → Settings
2. Scroll to "Signatures" section
3. Enter signature name and select image file
4. Click "Add Signature"

### Adding Bank Accounts
1. Go to Dashboard → Settings
2. Scroll to "Bank Accounts" section
3. Fill in bank details
4. Click "Add Bank Account"

### Creating Invoices with Signatures
1. Create or edit an invoice
2. In "Payment Method" section, select Cash or Bank Transfer
3. If Bank Transfer, select from your saved bank accounts
4. In "Additional Information" section, select a signature from dropdown
5. Save the invoice

### Viewing Invoices
- Invoices now display signature images instead of text
- Bank account details are shown for bank transfer payments
- Signature images are displayed with proper sizing

## File Structure

```
invoice_management/
├── uploads/
│   └── signatures/          # Signature image files
├── database/
│   ├── add_signatures.sql   # Migration SQL
│   └── signature_schema.sql # Schema definition
├── migrate_signatures.php   # Migration runner
└── settings.php            # Enhanced settings page
```

## Database Changes

### New Table: `signatures`
- `id` (Primary Key)
- `name` (Signature name)
- `image_path` (File path)
- `created_at` (Timestamp)

### Updated Table: `invoices`
- Added `selected_signature_id` (Foreign Key to signatures.id)

## Security Notes

- File upload validation (type and size checking)
- Secure file naming to prevent conflicts
- XSS protection with `htmlspecialchars()`
- SQL injection protection with prepared statements

## Troubleshooting

### Upload Issues
- Check file permissions on `uploads/signatures/` directory
- Ensure PHP `upload_max_filesize` and `post_max_size` are adequate
- Verify file types are allowed (JPG, PNG, GIF only)

### Database Issues
- Run `migrate_signatures.php` if tables are missing
- Check MySQL user permissions for ALTER TABLE operations

## Browser Compatibility
- Modern browsers with HTML5 file upload support
- JavaScript enabled for dynamic form interactions