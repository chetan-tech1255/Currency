## FILES CLEANUP - REMOVE UNUSED/EXPERIMENTAL FILES

### RECOMMENDED FILES TO DELETE (Unused/Experimental Features)

These files are NOT integrated into the main application and were experimental features. Safe to delete:

#### PHP Files (5 files)
- `PHP/ai_assistant_api.php` - AI assistant (unused)
- `PHP/coin_export_pdf.php` - PDF export (unused)
- `PHP/coin_community_api.php` - Community features (unused)
- `PHP/download_coin_images.php` - Image downloader (unused)
- `PHP/import_world_coins.php` - Data importer (unused)

#### Root Files (1 file)
- `file_launcher.php` - Development launcher (you can use index.php instead)

---

### KEEP ALL OTHER FILES ✓

These are actively used in the application:

#### Essential Files
- ✓ `db.php` - Database connection (CRITICAL)
- ✓ `auth.php` - Authentication
- ✓ `auth_helpers.php` - Auth helpers
- ✓ `mailer_helper.php` - Email functions
- ✓ `coin_support.php` - Coin utilities
- ✓ `coins_repository.php` - Data access layer
- ✓ `coins_api.php` - Main API

#### Main Pages
- ✓ `home.php` - Homepage
- ✓ `login.php` - Login
- ✓ `register.php` - Registration
- ✓ `contact.php` - Contact page
- ✓ `gallery.php` - Gallery
- ✓ `coins_all.php` - All coins explorer
- ✓ `research.php` - Research
- ✓ `dashboard.php` - User dashboard
- ✓ `admin_coins.php` - Admin panel
- ✓ `admin_contact_messages.php` - Admin messages
- ✓ `about.php` - About page
- ✓ `favorites.php` - Favorites
- ✓ `ancient_coins.php` - Ancient coins
- ✓ `indian_coins.php` - Indian coins
- ✓ `rare_coins.php` - Rare coins
- ✓ `forgot_password.php` - Forgot password
- ✓ `reset_password.php` - Password reset
- ✓ `logout.php` - Logout
- ✓ `setup_coins_data.php` - Setup script (use once after login)
- ✓ `sidebar.php` - Sidebar component

---

### TO REMOVE THESE FILES:

#### Method 1: File Explorer (Easy)
1. Open `d:\xampp\htdocs\myProject\`
2. Right-click each file and select "Delete":
   - `PHP\ai_assistant_api.php`
   - `PHP\coin_export_pdf.php`
   - `PHP\coin_community_api.php`
   - `PHP\download_coin_images.php`
   - `PHP\import_world_coins.php`
   - `file_launcher.php` (optional)

#### Method 2: Command Line (Fast)
```powershell
# Open PowerShell in project directory
cd d:\xampp\htdocs\myProject

# Delete the unused files
Remove-Item PHP\ai_assistant_api.php
Remove-Item PHP\coin_export_pdf.php
Remove-Item PHP\coin_community_api.php
Remove-Item PHP\download_coin_images.php
Remove-Item PHP\import_world_coins.php
Remove-Item file_launcher.php
```

---

✓ After this, your project will be clean with only essential files!
