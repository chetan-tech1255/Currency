## DATABASE SETUP INSTRUCTIONS - DATABASE IS GONE, THIS WILL FIX IT!

### Step 1: Start XAMPP
1. Open XAMPP Control Panel
2. Click "Start" for **Apache** 
3. Click "Start" for **MySQL**

---

### Step 2: Import Database Schema

#### Option A: Using phpMyAdmin (EASIEST)
1. Open your browser → `http://localhost/phpmyadmin`
2. Click on **"Import"** tab at the top
3. Click **"Choose File"** and select: `SETUP_DATABASE.sql`
   - **Location**: `d:\xampp\htdocs\myProject\SETUP_DATABASE.sql`
4. Scroll down and click **"Import"**
5. Wait for success message ✓

#### Option B: Using MySQL Command (Advanced)
```bash
cd d:\xampp\mysql\bin
mysql -u root -p < "d:\xampp\htdocs\myProject\SETUP_DATABASE.sql"
```
(When asked for password, just press Enter - default is empty)

---

### Step 3: Verify Database Created
1. Go to phpMyAdmin → `http://localhost/phpmyadmin`
2. Look at the left sidebar
3. You should see database: **`user_system`**
4. Inside it, you should see these 8 tables:
   - ✓ users
   - ✓ remember_logins
   - ✓ password_reset_tokens
   - ✓ coin_categories
   - ✓ coins
   - ✓ coin_source_imports
   - ✓ contact_messages

---

### Step 4: Test Login
1. Go to: `http://localhost/myProject/`
2. Click on **"Register"**
3. Create a new account:
   - Full Name: Your Name
   - Email: test@example.com
   - Password: any password
4. Click **Register** ✓
5. Login page will appear
6. Use email and password you just created
7. Click **Login** ✓
8. You should be on Home page now!

---

### Step 5: Load Coin Data (OPTIONAL)
If you want coins to appear in database:
1. Login first (step above)
2. Go to: `http://localhost/myProject/PHP/setup_coins_data.php`
3. Wait for it to complete (shows success message)

---

**IF SOMETHING GOES WRONG:**
- Check MySQL is running in XAMPP
- Check port 3306 is not blocked
- Re-import SETUP_DATABASE.sql file
- Clear browser cookies/cache

✓ DATABASE FULLY RESTORED!
