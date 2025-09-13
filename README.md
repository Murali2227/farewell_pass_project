# Farewell Pass Project v3

Features added in v3:
- Razorpay payment integration (server-side order create, client checkout, signature verify).
- Improved PDF pass design (FPDF) with logo and QR.
- WhatsApp sending function placeholder using Twilio (needs public media URL).
- Admin management (create/delete admins) and dashboard improvements.

Install:
1. Place files in web root.
2. Update includes/config.php with DB credentials, Razorpay and Twilio keys.
3. Run SQL from README_admin_update.md to create tables and a default admin.
4. Install composer dependencies:
   composer install
5. Make `passes/` and `qrcodes/` writable.
