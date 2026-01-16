# Paid Seal Setup Instructions

## Upload Your Paid Seal Image

1. **Prepare your seal image**:
   - Recommended format: PNG (for transparency)
   - Recommended size: 120px width (height will auto-adjust)
   - Name the file: `paid_seal.png`

2. **Upload location**:
   - Place your seal image in: `uploads/seal/paid_seal.png`
   - The system will automatically display this image on paid invoices

3. **Alternative formats supported**:
   - If you have a different format, you can update the image path in `view_invoice.php`
   - Look for: `uploads/seal/paid_seal.png`
   - Change to your filename: `uploads/seal/your_seal_name.jpg`

## How it works

- When you mark an invoice as "Paid" in the dashboard, the seal will appear on the invoice view
- The seal appears in the top-right corner of the invoice
- It's semi-transparent (80% opacity) so it doesn't interfere with the invoice content
- The seal will also appear in printed versions and PDFs

## Testing

1. Run the migration: `php migrate_payment_status.php`
2. Upload your seal image to `uploads/seal/paid_seal.png`
3. Create or view an existing invoice
4. Mark it as "Paid" from the dashboard
5. View the invoice to see the seal