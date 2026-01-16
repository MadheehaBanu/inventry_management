# Database Migration Instructions

## Changes Made:

1. **Moved Terms & Conditions to Admin Settings**
   - Added `terms_conditions` field to `admins` table
   - Removed terms field from invoice creation form
   - Terms are now managed in Settings page and automatically applied to new invoices

2. **Added Payment Method Selection**
   - Added payment method dropdown (Cash/Bank) to invoice creation
   - When "Bank" is selected, shows bank account selection dropdown
   - Added `payment_method` and `selected_bank_id` fields to `invoices` table

## To Apply Changes:

1. **Run the migration script:**
   ```
   php run_migration.php
   ```

2. **Or manually run the SQL commands:**
   ```sql
   ALTER TABLE admins ADD COLUMN terms_conditions TEXT AFTER payment_method;
   ALTER TABLE invoices ADD COLUMN selected_bank_id INT AFTER bill_to_city_state_zip;
   ALTER TABLE invoices ADD COLUMN payment_method ENUM('cash', 'bank') DEFAULT 'cash' AFTER selected_bank_id;
   ALTER TABLE invoices ADD FOREIGN KEY (selected_bank_id) REFERENCES bank_accounts(id) ON DELETE SET NULL;
   ```

## How to Use:

1. **Set Default Terms & Conditions:**
   - Go to Settings page
   - Add your default terms & conditions text
   - This will be automatically applied to all new invoices

2. **Create Invoice with Payment Method:**
   - Select "Cash" for cash payments
   - Select "Bank Transfer" to show bank account selection
   - If bank is selected, choose from configured bank accounts

3. **Manage Bank Accounts:**
   - Add/remove bank accounts in Settings page
   - Bank accounts will appear in dropdown when "Bank Transfer" is selected