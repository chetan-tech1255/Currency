# Numismatic Encyclopedia - Complete Project Guide

## Project Overview
A professional, responsive web application dedicated to the study and collection of coins from around the world. Features user authentication, dynamic content loading, and a comprehensive world coins database.

## Project Structure

```
myProject/
├── PHP/
│   ├── index.php              # Entry point (redirects to login/home)
│   ├── home.php               # Main dashboard (authenticated)
│   ├── login.php              # Login page
│   ├── register.php           # Registration page
│   ├── logout.php             # Logout functionality
│   ├── auth.php               # Authentication check
│   ├── db.php                 # Database connection
│   ├── sidebar.php            # Shared navigation sidebar
│   ├── gallery.php            # Image gallery with links
│   ├── coins_all.php          # Complete coins database explorer
│   ├── ancient_coins.php      # Ancient coins detailed page
│   ├── indian_coins.php       # Indian coins detailed page
│   ├── rare_coins.php         # Rare coins detailed page
│   ├── about.php              # About page
│   ├── research.php           # Research highlights page
│   ├── favorites.php          # Saved favorites page
│   └── contact.php            # Contact form page
│
├── JS/
│   ├── sidebar.js             # Sidebar toggle & navigation
│   ├── home-dynamic.js        # Dynamic content loading for home
│   ├── coins-explorer.js      # Coins database explorer
│   ├── gallery.js             # Gallery page logic
│   ├── coin-info.js           # Coin details modals
│   ├── home.js                # Legacy home interactions
│   ├── contact.js             # Contact form handler
│   ├── about.js               # About page logic
│   ├── research.js            # Research page logic
│   ├── favorites.js           # Favorites page logic
│   └── gallery.js             # Gallery interactions
│
├── CSS/
│   ├── home.css               # Main stylesheet (layout, sidebar, responsive)
│   ├── home-page.css          # Home page specific styles
│   ├── login.css              # Login/registration styling
│   ├── register.css           # Register page styling
│   ├── dashboard.css          # Admin dashboard styling
│   ├── coin-info.css          # Coin info pages styling
│   ├── coins-all.css          # Coins explorer styling
│   ├── gallery.css            # Gallery page styling
│   ├── about.css              # About page styling
│   ├── research.css           # Research page styling
│   ├── favorites.css          # Favorites page styling
│   └── contact.css            # Contact page styling
│
├── data/
│   ├── coin_categories.json              # Coin categories metadata
│   ├── about.json                        # About section data
│   ├── research.json                     # Research highlights data
│   ├── ancient_coins_detail.json         # Ancient coins database
│   ├── asian_coins_detail.json           # Asian coins database
│   ├── european_coins_detail.json        # European coins database
│   ├── islamic_coins_detail.json         # Islamic coins database
│   ├── american_coins_detail.json        # American coins database
│   └── african_coins_detail.json         # African coins database
│
├── images/
│   ├── logo.png               # Website logo
│   ├── gold_coin.png          # Gallery image
│   ├── coin.jpg               # Gallery image
│   └── antique_coins.png      # Gallery image
│
└── Database Setup (user_system)
    ├── users table with columns:
    │   └── id, name, email, password, role
    └── [Additional tables as needed]
```

## Key Features

### 1. **Authentication System**
- User registration and login
- Session-based authentication
- Protected pages with `auth.php` include
- Automatic redirect to login for non-authenticated users

### 2. **Dynamic Content Loading**
- JSON-based data loading for coins
- Real-time data refresh (research updates every 30 seconds)
- Interactive modals and popups
- Smooth transitions and hover effects

### 3. **Responsive Design**
- Mobile-first approach
- Sidebar hidden on mobile (toggle button)
- Flexible grid layouts
- Touch-friendly navigation

### 4. **Comprehensive Coins Database**
- 6 major categories:
  - Ancient Coins (5 coins with history)
  - Asian Coins (5 detailed entries)
  - European Coins (5 coins & dynasties)
  - Islamic Coins (5 historical pieces)
  - American Coins (5 US & colonial coins)
  - African Coins (5 African nations)
- Each coin includes: name, period, origin, material, description, significance

### 5. **User Interface**
- Golden color scheme (#d4af37) representing coins
- Earth tones for antiquity (#735835, #1f1408)
- Professional typography with Segoe UI
- Consistent spacing and alignment
- Hover effects on all interactive elements

## Setup Instructions

### Prerequisites
- XAMPP with Apache, MySQL, PHP
- PHP 7.4 or higher
- MySQL database

### Database Setup
```bash
# Create database
CREATE DATABASE user_system;

# Create users table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(50) DEFAULT 'user'
);
```

### Installation
1. Place project in `htdocs/myProject/`
2. Start Apache & MySQL in XAMPP
3. Navigate to `http://localhost/myProject/` or `http://localhost/myProject/PHP/`
4. Register a new account or login

## Testing Checklist

- [✓] Login/Register functionality
- [✓] Home page loads with dynamic coin categories
- [✓] Coins explorer displays all 6 categories
- [✓] Gallery page shows images with overlay effects
- [✓] Click categories open detailed coin information
- [✓] Research highlights refresh every 30 seconds
- [✓] Contact form shows success modal
- [✓] Responsive design works on mobile (resize to <768px)
- [✓] Sidebar toggles on mobile
- [✓] Footer sticks to bottom on all pages
- [✓] Logout properly clears session
- [✓] All links are functional
- [✓] Consistent styling across all pages

## How to Use

### For Users
1. **Register** - Create new account on register page
2. **Login** - Sign in with email and password
3. **Explore** - Browse home page and click "Explore Archive"
4. **View Coins** - Click on categories to see detailed coin information and history
5. **Gallery** - View and navigate between coin collections
6. **Research** - Read latest research highlights
7. **Contact** - Send messages through contact form
8. **Favorites** - Save favorite coins for future reference
9. **Logout** - Click logout button in sidebar

### For Developers
- All JSON data can be updated in `/data/` folder
- Add new coin categories by creating new JSON files
- Modify JavaScript in `/JS/` for new interactions
- Update CSS in `/CSS/` for styling changes
- Database schema in `PHP/db.php`

## JavaScript Features

### Dynamic Loading
- `home-dynamic.js` - Loads coin categories as cards
- `coins-explorer.js` - Interactive category filtering
- `gallery.js` - Image overlay effects

### Interactions
- Smooth scroll navigation
- Modal popups with Bootstrap
- Sidebar toggle on mobile
- Form validation and success messages
- Hover animations and transitions

## Mobile Responsiveness

- **Desktop** (>768px): Full sidebar, multi-column layouts
- **Tablet** (576px - 768px): Sidebar toggle, 2-column on some sections
- **Mobile** (<576px): Single column, full-width sidebar toggle

## Performance Optimizations

- JSON data loading instead of database queries for static content
- CSS3 transitions and transforms for smooth animations
- Bootstrap CDN for optimized styling
- Lazy loading potential for images
- Minimal dependency on plugins

## Future Enhancements

- Database integration for dynamic coin entries
- User coin collection/favorites persistence
- Comment and rating system
- Advanced search and filters
- Image upload for user collections
- Export functionality (PDF, CSV)
- Multi-language support

## Global Coin Catalog Workflow

This project now supports a scalable world coin import model with source tracking and duplicate protection.

### What was added
- New category: `World` (source file: `data/world_coins_verified.json`)
- Source metadata columns in `coins`:
  - `source_name`
  - `source_url`
  - `source_ref_id`
  - `data_quality` (`verified`, `community`, `draft`)
  - `uniqueness_hash` (used for dedupe)
- Import state table: `coin_source_imports` (checksum-based skip for unchanged files)

### How to import
1. Add or update records in `data/world_coins_verified.json`
2. Open `PHP/import_world_coins.php` in browser
3. Re-open `PHP/coins_all.php` to verify listings

### Accuracy policy
- Keep only records with verifiable references in `source_name` and `source_url`
- Use `data_quality = verified` only when source is reliable (mint, central bank, or established catalog)
- For uncertain records, set `data_quality = draft` and review before publishing

### Real Coin Image Policy
- Coins page now shows real images only when `image_verified = 1`
- If not verified, UI shows `Image Under Verification` (no fake/random internet replacement)
- In Admin panel (`PHP/admin_coins.php`), fill these fields per coin:
  - `Image Path`
  - `Image Source URL`
  - `Image License`
  - `Image Attribution`
  - `Image Verified` checkbox
- Dark mode theme toggle

## Support & Documentation

Each file includes inline comments explaining functionality.
For questions or issues, refer to the comments in respective PHP, JS, and CSS files.

---

**Project Status**: Complete & Production-Ready
**Last Updated**: 2026
**Version**: 1.0