
REPAIR UPDATE (October 2026)
----------------------------
This build adds delete-to-recovery and Undo, stronger text contrast, product/stock and department date filters, full purchase editing, private subject-based messages with sender edit/delete, and user-account printing. See REPAIR_NOTES.txt for details and limitations. Ordinary installation preserves existing database contents; do not use RESET AND INSTALL unless you explicitly intend to erase data. QR codes to print previews are not yet included.

HARDWARE SHOP MANAGEMENT SYSTEM — SECURE XAMPP LOCAL SERVER
===========================================================

WHAT THIS PACKAGE DOES
- Runs the existing Hardware Shop interface through Apache/PHP.
- Stores shared application data in MariaDB on the main XAMPP computer.
- Uses PHP sessions for sign-in and PHP password_hash/password_verify for account passwords.
- Forces the default administrator to change the initial password before entering the application.
- Locks an account for 15 minutes after five failed sign-in attempts.
- Requires a current database revision when saving; stale writes are rejected rather than silently overwriting a newer save from another computer.
- Enforces server-side access checks for supported data collections and protects other users' permission requests.
- Offers an administrator-only full-system ZIP backup to OneDrive after OneDrive is configured.
- Does not need internet for normal shop operation on the local network. Internet is needed only for OneDrive sign-in/upload.

IMPORTANT DESIGN NOTE
This package retains the current application's data model as one JSON document stored in a MariaDB row. Authentication and several permission checks are server-side, but this is not a fully normalized, independently audited ERP/accounting database. Test business workflows and stock reconciliation with sample data before using it for live accounting. For high-volume simultaneous checkout, migrate the transaction model to separate MariaDB tables and atomic stock transactions.

INSTALL ON THE MAIN WINDOWS COMPUTER
1. Install XAMPP for a PHP version supported by this package. New XAMPP releases may not support Windows 7; use a compatible, security-maintained build if the server must run on Windows 7.
2. Extract this package. Copy the CONTENTS of HardwareShop_Final_XAMPP into:
       C:\xampp\htdocs\hardware-shop\
   The resulting paths should include:
       C:\xampp\htdocs\hardware-shop\index.html
       C:\xampp\htdocs\hardware-shop\api.php
       C:\xampp\htdocs\hardware-shop\install.php
       C:\xampp\htdocs\hardware-shop\cloud_backup.php
3. Open XAMPP Control Panel. Start Apache and MySQL (MariaDB).
4. On the server computer, open:
       http://localhost/hardware-shop/install.php
5. Type exactly:
       INSTALL HARDWARE SHOP
   and click Install system. This creates the database tables and a clean, empty app state on a fresh database. On a fresh database it creates the default admin account. It preserves an already-installed system and does not erase business records during a normal upgrade.

   To intentionally wipe an existing Hardware Shop database and reset every account to admin / 54321, use the phrase RESET AND INSTALL HARDWARE SHOP instead. This is destructive and resets all business records, requests, messages, audit history, and staff accounts. Back up first if anything must be retained.
6. Open:
       http://localhost/hardware-shop/
7. Sign in with:
       Username: admin
       Password: 54321
8. You must change the temporary password before entering the application. The initial password policy minimum is 1 character until the System Administrator configures it under User Accounts > Password policy. A longer minimum is strongly recommended for real deployments. Do not keep using 54321.

DEFAULT DATABASE CONFIGURATION
- config.php defaults to a standard local XAMPP MariaDB setup (127.0.0.1, database hardware_shop, user root, blank password).
- If your MariaDB root account has a password, update HS_DB_PASS in config.php before installation.
- For stronger security, create a dedicated MariaDB account restricted to the hardware_shop database, use a strong password, and update config.php. Do not expose MariaDB port 3306 to client laptops or the internet.
- Keep the folder C:\xampp\hardware-shop-private protected. It stores OneDrive OAuth tokens and generated backup archives outside htdocs.
- Required PHP extensions: PDO MySQL (pdo_mysql), cURL (curl), and ZipArchive (zip). XAMPP Control Panel > Apache > Config > PHP (php.ini); enable extensions if needed and restart Apache.

CONNECT OTHER LAPTOPS WITHOUT INTERNET
1. Connect every computer to the same Wi-Fi router or Ethernet LAN. The router does not need internet.
2. On the server computer, run ipconfig and find its IPv4 address, for example 192.168.1.10.
3. On each client computer, open:
       http://192.168.1.10/hardware-shop/
   Replace the example IP with the server's actual address.
4. If necessary, allow Apache/httpd through Windows Firewall on Private networks only.
5. Leave the server computer and XAMPP services running during shop hours. Only the server computer should connect to MariaDB directly; clients use Apache/PHP.
6. Do not port-forward the server to the public internet. Use a trusted private network.

CONFIGURE ONE-CLICK ONEDRIVE BACKUP
OneDrive requires an initial Microsoft sign-in and a Microsoft Entra application ID. The package cannot use OneDrive until you configure this ID; do not paste a client secret into the application.
1. Open the Microsoft Entra admin center and register a public-client application for the shop administrator.
2. Configure supported account types for the Microsoft account(s) you intend to use.
3. Under API permissions, add delegated Microsoft Graph permissions: Files.ReadWrite and User.Read; request offline_access for refresh tokens.
4. Under Authentication, enable “Allow public client flows” for device-code sign-in. A redirect URI is not required for this device-code flow.
5. Copy the application's Application (client) ID.
6. Open config.php and set HS_ONEDRIVE_CLIENT_ID to that ID. HS_ONEDRIVE_TENANT defaults to common.
7. Restart Apache. Sign in as the System Administrator and open Backup & Restore.
8. Click Connect OneDrive. Open the Microsoft sign-in page shown, enter the displayed code, and approve the account.
9. Click “Back up full system to OneDrive”. It creates a ZIP with application source files and a database export, then uploads it to the HardwareShopBackups folder in OneDrive.
10. Test the backup after setup. The ZIP includes account password HASHES for account recovery; it excludes plaintext passwords, database connection credentials, and OAuth tokens. Treat the ZIP as confidential and secure the Microsoft account with MFA.

OFFLINE BACKUPS
- The app also has local/export backup controls. Keep an additional copy on an external drive separate from the server.
- OneDrive cannot upload while the computer is offline. The application remains usable on the LAN; press the OneDrive backup button again when internet is available.
- The OneDrive ZIP includes code and a JSON data export. It does not include config.php secrets or OAuth tokens. Store those separately and securely.

RESET ALL BUSINESS DATA (DESTRUCTIVE)
- The package starts with an empty app database. To reset an installed system later, open reset.php from the server computer in a browser where the System Administrator is signed in:
       http://localhost/hardware-shop/reset.php
- Enter the current administrator password and type exactly ERASE ALL DATA. This deletes business records, messages, requests, and audit history, disables other accounts, resets the administrator password to admin / 54321, and forces a password change at the next login. Make and verify a backup first if anything must be kept.
- For security, reset.php works only from localhost and requires the System Administrator's current password.

SECURITY
- Passwords are stored as PHP password hashes, not plaintext. The System Administrator can set the minimum password length from 1 to 256 characters; the initial policy is 1 until configured. For real business use, set a stronger minimum and use unique passwords.
- Sign-in uses a server-side session cookie (HttpOnly and SameSite=Strict), session ID regeneration, failed-login throttling, and server-side API checks.
- User passwords are never included in the application data JSON. Account hashes are only included in the private full backup ZIP.
- Do not share the admin password. Use unique passwords and restrict physical access to the server computer.
- The local server should be reachable only from the shop's trusted LAN. Do not expose XAMPP, phpMyAdmin, or port 3306 to the public internet.
- Keep Windows, browser, XAMPP/PHP, and Microsoft account security updated.

TROUBLESHOOTING
- Database unavailable: start MySQL in XAMPP; check config.php; open install.php on localhost.
- Other laptops cannot connect: confirm same LAN, use the server IPv4 address, and allow Apache through Private-network Windows Firewall.
- Save conflict: another computer saved newer data. Refresh the page, verify the latest records, and retry your operation. The rejected save is not written over the newer server data.
- OneDrive controls disabled: set HS_ONEDRIVE_CLIENT_ID in config.php and restart Apache.
- OneDrive ZIP upload fails: check PHP cURL and ZipArchive extensions, server internet access, Microsoft permissions, and the XAMPP Apache error log.


REPAIR UPDATE NOTES
--------------------
See REPAIR_NOTES.txt for the changes in this repair build and the validation limitations. A normal upgrade preserves the current MariaDB app_state and auth_users data. Back up before replacing application files.

FOLLOW-UP UPDATE: This package adds print actions for selected reports and individual records across products, purchases, customers, suppliers, expenses, returns/stock loss, and stock adjustments. Sales and billing retain invoice printing and authorized delete-to-recovery. Permission requests are private to each user except administrators and managers explicitly granted request-review permission. See REPAIR_NOTES.txt. Back up the existing database before upgrading.

Latest update notes
-------------------
See UPDATE_NOTES_PRINT_LOGO_AUTO_PERMISSIONS.txt for the sales receipt layout restoration, logo/image upload and backup behavior, single product Profile button, and automatic application of approved department permissions.


OCTOBER 24 UPDATE — PRINT, EDIT FORMS, WATERMARK AND IMAGE UPLOADS
-------------------------------------------------------------------
See UPDATE_NOTES_OCT24_DASHBOARD_PRINT_EDIT.txt. For larger image data or JSON backups, set post_max_size=64M, upload_max_filesize=16M, and memory_limit=256M in the php.ini used by XAMPP Apache, then restart Apache. Passwords are intentionally stored as one-way hashes; the administrator can reset a password but cannot read the existing password. HEIC/HEIF/AVIF/TIFF images may need conversion to PNG/JPG for browser compatibility.


DECEMBER 2026 UPDATE — PRODUCT CODES, PRODUCT BRAND ON RECEIPTS, TITLE CASE
----------------------------------------------------------------------------
- New products with a blank code receive an automatic code made from up to five product-name initials plus a unique sequence, e.g. Portland Cement -> PC-0001. Existing codes are retained; manually entered codes remain supported.
- Sales invoice/receipt line items show the saved product brand beneath the product name when a brand is recorded.
- Ordinary text fields are formatted in Title Case when the user leaves the field. Usernames, passwords, emails, URLs, phone numbers, dates, numeric fields, barcodes and product codes are excluded.

PUBLIC INTERNET HOSTING — IMPORTANT
-----------------------------------
This package is still a PHP + MariaDB/XAMPP application. It has NOT been published to a public URL by this ZIP update. Do not expose a Windows XAMPP computer, phpMyAdmin, MariaDB port 3306, or this local installation directly to the internet. For remote client access, deploy to a reputable PHP/MySQL hosting provider or managed VPS with HTTPS, firewalling, regular server patching, off-site backups and a private database.

Before deployment: choose a domain name and hosting provider that supports the PHP version/extensions used by the application (PDO MySQL, cURL, ZipArchive) and MariaDB/MySQL; create a dedicated database and least-privilege database user; update config.php with production database credentials; configure HTTPS; disable public access to install.php/reset.php after installation (or restrict them to administrator IP/authenticated maintenance); move private backup/token storage outside the public web root; enforce strong administrator passwords and MFA where available; test login, permissions, simultaneous sales, restore, receipts, and backups on a staging copy. Never upload a live database backup containing real customer/staff data to an unsecured public folder.

Remote-access architecture recommendation: host the PHP application and database on the hosting provider; clients access it through the HTTPS domain. Keep OneDrive backups as an additional backup layer, not the only copy. A hosting account, domain/DNS access and deployment approval are required before the system can actually be published.
