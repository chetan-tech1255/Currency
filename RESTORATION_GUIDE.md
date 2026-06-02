## 🔧 COMPLETE RESTORATION GUIDE - STEP BY STEP

After deleting and reinstalling XAMPP, here's exactly what to do to get everything working again.

---

## ✅ STEP 1: START XAMPP & IMPORT DATABASE (5 minutes)

### 1.1 Start Services
- Open **XAMPP Control Panel**
- Click **"Start"** next to Apache ✓
- Click **"Start"** next to MySQL ✓

### 1.2 Import Database
1. Open: `http://localhost/phpmyadmin`
2. Click **"Import"** tab
3. Click **"Choose File"**
4. Navigate to: `d:\xampp\htdocs\myProject\SETUP_DATABASE.sql`
5. Click **"Import"** button
6. **Wait for success message** ✓

### 1.3 Verify (Check these exist)
- Go to left sidebar in phpMyAdmin
- See database **`user_system`** ✓
- Click it, you should see **8 tables**:
  1. users
  2. remember_logins
  3. password_reset_tokens
  4. coin_categories
  5. coins
  6. coin_source_imports
  7. contact_messages
  
**If all 8 tables exist → Database is ready! ✓**

---

## ✅ STEP 2: TEST LOGIN (2 minutes)

1. Go to: `http://localhost/myProject/`
2. Click **"Register"** button
3. Fill in:
   - Name: `Your Name`
   - Email: `test@example.com`
   - Password: `password123`
4. Click **"Register"** ✓
5. You'll see: "Account created successfully. Please log in."
6. Use that email and password to **Login** ✓
7. **You should now be on the Home page!**

**If login works → Everything is connected! ✓**

---

## ✅ STEP 3: LOAD COIN DATA (Optional but recommended)

To see coins in the application:
1. Make sure you're **logged in**
2. Go to: `http://localhost/myProject/PHP/setup_coins_data.php`
3. Wait for it to complete (shows success)
4. **Now coins will appear on all pages!** ✓

---

## ✅ STEP 4: CLEAN UP UNUSED FILES (2 minutes)

Remove experimental/unused files that aren't part of the main application:

Open **PowerShell** in the project folder:
```powershell
cd d:\xampp\htdocs\myProject

# Delete unused experimental files
Remove-Item PHP\ai_assistant_api.php -Force -ErrorAction SilentlyContinue
Remove-Item PHP\coin_export_pdf.php -Force -ErrorAction SilentlyContinue
Remove-Item PHP\coin_community_api.php -Force -ErrorAction SilentlyContinue
Remove-Item PHP\download_coin_images.php -Force -ErrorAction SilentlyContinue
Remove-Item PHP\import_world_coins.php -Force -ErrorAction SilentlyContinue
Remove-Item file_launcher.php -Force -ErrorAction SilentlyContinue

echo "Cleanup complete!"
```

---

## ✅ STEP 5: ALL PAGES NOW AVAILABLE

Your project now has these working pages:

**Main Pages:**
- Home: `http://localhost/myProject/PHP/home.php` ✓
- All Coins: `http://localhost/myProject/PHP/coins_all.php` ✓
- Gallery: `http://localhost/myProject/PHP/gallery.php` ✓
- Research: `http://localhost/myProject/PHP/research.php` ✓
- About: `http://localhost/myProject/PHP/about.php` ✓

**User Pages:**
- Contact: `http://localhost/myProject/PHP/contact.php` ✓
- Favorites: `http://localhost/myProject/PHP/favorites.php` ✓
- Dashboard: `http://localhost/myProject/PHP/dashboard.php` ✓

**Admin Pages:**
- Manage Coins: `http://localhost/myProject/PHP/admin_coins.php` ✓ (login as admin required)
- Manage Messages: `http://localhost/myProject/PHP/admin_contact_messages.php` ✓

**Auth Pages:**
- Login: `http://localhost/myProject/PHP/login.php` ✓
- Register: `http://localhost/myProject/PHP/register.php` ✓
- Logout: `http://localhost/myProject/PHP/logout.php` ✓

---

## ⚠️ TROUBLESHOOTING

**Problem: "Database connection failed"**
- Solution: Check MySQL is running in XAMPP
- Check port 3306 is not blocked
- Re-import SETUP_DATABASE.sql

**Problem: "Login page keeps reloading"**
- Solution: Clear browser cookies
- Try incognito/private window
- Check if user table has records

**Problem: "No coins showing"**
- Solution: Run setup_coins_data.php first
- Make sure you're logged in

---

## 📋 SUMMARY

| Task | Status | Time |
|------|--------|------|
| 1. Start XAMPP | ✓ | 1 min |
| 2. Import Database | ✓ | 2 min |
| 3. Test Login | ✓ | 2 min |
| 4. Load Coin Data | ✓ | 1 min |
| 5. Clean Up Files | ✓ | 1 min |
| **TOTAL** | **✓✓✓** | **7 min** |

---

## ✅ YOU'RE DONE!

Your project is now:
- ✓ Database restored
- ✓ Login working
- ✓ All pages functional
- ✓ Clean (unused files removed)
- ✓ Ready to use!

**Enjoy your Numismatic Encyclopedia!** 🪙

---

For more details, check:
- `DATABASE_SETUP_INSTRUCTIONS.md` - Database setup details
- `CLEANUP_INSTRUCTIONS.md` - What files are safe to delete
- `QUICK_START.md` - Feature guide
