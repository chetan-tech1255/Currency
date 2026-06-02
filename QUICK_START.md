## QUICK START GUIDE - Numismatic Encyclopedia

### Step 1: Database Setup
```sql
-- Create database
CREATE DATABASE user_system;
USE user_system;

-- Create users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(50) DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### Step 2: XAMPP Setup
1. Start Apache and MySQL in XAMPP Control Panel
2. Place project in: `C:\xampp\htdocs\myProject\` (Windows) 
   or `/Applications/XAMPP/htdocs/myProject/` (Mac)

### Step 3: Access the Application
Open your browser and go to:
- `http://localhost/myProject/` (auto-redirects)
- or `http://localhost/myProject/PHP/home.php` (if logged in)
- or `http://localhost/myProject/PHP/login.php` (to login)

### Step 4: First Time Setup
1. Go to Register page
2. Create a new account with:
   - Full Name
   - Email
   - Password
3. Click Register
4. You'll be redirected to Login
5. Login with your credentials
6. You're now on the Home page!

### Step 5: Explore the Application

### Step 5.1: Enable Dynamic Coin Admin
1. Login with an account that has `admin` role.
2. Run `http://localhost/myProject/PHP/setup_coins_data.php` once.
3. Open `http://localhost/myProject/PHP/admin_coins.php`.
4. Manage categories and coins from the admin panel.
5. Public pages (`home1.php`, `coins_all1.php`) will automatically show updated DB data.

**Home Page:**
- Shows coin categories as cards
- Click any category to see coins from that region
- "Explore Archive" button takes you to the gallery

**All Coins Page:**
- Click "All Coins" in the sidebar
- Select category buttons to filter coins
- View detailed information for each coin
- See period, origin, material, and significance

**Gallery:**
- Displays coin collections
- Hover over images to see titles
- Click to navigate to detailed pages

**Research:**
- Latest research highlights
- Updates automatically every 30 seconds
- Click to read full details

**Contact:**
- Send messages to administrators
- Form validation and success confirmation

**Navigation:**
- Use sidebar menu to navigate between pages
- On mobile, click the ☰ button to toggle sidebar
- Click "Logout" to end your session

### Step 6: Key Features to Try

1. **Dynamic Content:**
   - Home page loads coin categories from JSON
   - Click categories to see detailed coins
   - Research highlights update automatically

2. **Responsive Design:**
   - Resize browser to see mobile layout
   - On mobile: sidebar becomes toggle menu
   - All content adapts to screen size

3. **Hover Effects:**
   - Hover over cards to see transform effects
   - Buttons change color on hover
   - Gallery images have overlay effects

4. **Interactive Elements:**
   - Click category icons for details
   - Form submission shows modal confirmation
   - Modals can be closed by clicking X or outside

### Troubleshooting

**Problem: Can't login**
- Solution: Check database connection in `PHP/db.php`
- Make sure user_system database exists
- Ensure username and password are correct

**Problem: Pages not loading**
- Solution: Check if Apache is running
- Verify files are in correct location
- Check browser console for errors (F12)

**Problem: Images not showing**
- Solution: Verify images exist in `images/` folder
- Check image paths in PHP files
- Make sure file names match exactly

**Problem: JavaScript errors**
- Solution: Open browser console (F12)
- Check if Bootstrap CDN is loading
- Verify JSON file paths are correct

### File Locations Reference

**Important Files:**
- Login: `/PHP/login.php`
- Home: `/PHP/home.php`
- Coins Database: `/data/*.json` (6 files)
- Main CSS: `/CSS/home.css`
- Main JS: `/JS/home-dynamic.js`

**Data Files Location:**
- Ancient coins: `data/ancient_coins_detail.json`
- Asian coins: `data/asian_coins_detail.json`
- European coins: `data/european_coins_detail.json`
- Islamic coins: `data/islamic_coins_detail.json`
- American coins: `data/american_coins_detail.json`
- African coins: `data/african_coins_detail.json`

### Color Scheme
- Gold Accent: #d4af37
- Dark Brown: #735835
- Background: #e8e1c8
- Text: #333 / #666

### Browser Support
- Chrome (Latest)
- Firefox (Latest)
- Safari (Latest)
- Edge (Latest)
- Mobile browsers

### Performance Tips
1. Clear browser cache if styles don't update
2. Use Ctrl+F5 (Cmd+Shift+R on Mac) for hard refresh
3. Check browser console for any errors
4. Ensure JavaScript is enabled

### Testing Checklist
- [ ] Can register new account
- [ ] Can login with credentials
- [ ] Home page displays coin categories
- [ ] Clicking categories shows coins
- [ ] Gallery page works
- [ ] Mobile responsive works
- [ ] Contact form submits
- [ ] Logout works
- [ ] All links functional

### Support
All pages have inline comments explaining code.
Refer to README.md for detailed documentation.

---

**Happy Exploring! 🏛️ 🪙**