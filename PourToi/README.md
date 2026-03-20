# PourToi — AR Virtual Fashion Try-On

**Version:** 1.0  
**Stack:** PHP 8+ · MySQL 5.7+ · Three.js · MindAR.js · Vanilla JS  
**Author:** PourToi Team

---

## 📁 Project Structure

```
PourToi/
├── index.html                  ← Landing page & auth (login/register)
├── README.md
│
├── assets/
│   ├── css/
│   │   ├── style.css           ← Global design system & tokens
│   │   ├── auth.css            ← Login/register pages
│   │   └── dashboard.css       ← All dashboard pages + sidebar
│   │
│   ├── js/
│   │   ├── main.js             ← Shared utilities (toast, modal, etc.)
│   │   ├── auth.js             ← Auth form validation
│   │   ├── dashboard.js        ← Catalog, filters, product modal
│   │   └── ar.js               ← AR try-on engine (Three.js + MindAR)
│   │
│   ├── images/
│   │   ├── placeholder.svg
│   │   ├── products/           ← Uploaded product images
│   │   └── tryons/             ← Saved AR screenshots
│   │
│   └── models/                 ← .glb 3D clothing models
│
├── ar/
│   └── tryon.html              ← AR Try-On page (full viewport)
│
├── auth/
│   ├── login.php
│   ├── register.php
│   ├── logout.php
│   └── auth_check.php          ← Auth guard (include in protected pages)
│
├── dashboard/
│   ├── index.php               ← Product catalog
│   ├── profile.php             ← User profile & settings
│   ├── collection.php          ← Saved outfits
│   ├── history.php             ← Try-on & activity history
│   ├── feedback.php            ← Feedback & support / FAQ
│   └── partials/
│       └── sidebar.php         ← Shared sidebar navigation
│
├── admin/
│   ├── index.php               ← Admin dashboard (stats, logs, feedback)
│   ├── products.php            ← Add / edit / delete products
│   └── users.php               ← Manage users & roles
│
├── api/
│   ├── products.php            ← REST: list, get, create, update, delete
│   ├── save_tryon.php          ← Save AR screenshot + session
│   ├── feedback.php            ← Submit feedback
│   └── logs.php                ← Activity log API
│
├── config/
│   └── database.php            ← PDO connection, session helpers, log helper
│
└── database/
    └── pourtoi.sql             ← Full schema + seed data
```

---

## 🚀 Getting Started with XAMPP

### 1. Install XAMPP
Download from https://www.apachefriends.org and install.  
Start both **Apache** and **MySQL** from the XAMPP Control Panel.

### 2. Copy the project
```
C:\xampp\htdocs\PourToi\
```
(or `/opt/lampp/htdocs/PourToi/` on Linux/Mac)

### 3. Create the database

**Option A — phpMyAdmin (GUI):**
1. Open http://localhost/phpmyadmin
2. Click **Import** → choose `database/pourtoi.sql` → click **Go**

**Option B — MySQL CLI:**
```bash
mysql -u root -p < database/pourtoi.sql
```

### 4. Configure database connection

Edit `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');          // XAMPP default: empty
define('DB_NAME', 'pourtoi_db');
define('BASE_URL', 'http://localhost/PourToi/');
```

### 5. Set folder permissions (Linux/Mac only)
```bash
chmod -R 755 PourToi/
chmod -R 777 PourToi/assets/images/products/
chmod -R 777 PourToi/assets/images/tryons/
```
On Windows / XAMPP, permissions are handled automatically.

### 6. Open in browser
```
http://localhost/PourToi/
```

---

## 🔐 Default Credentials

| Role  | Email                  | Password    |
|-------|------------------------|-------------|
| Admin | admin@pourtoi.com      | Admin@1234  |
| User  | jane@example.com       | User@1234   |

> ⚠️ Change these immediately in production.

---

## 📱 AR Try-On — How It Works

The AR module (`ar/tryon.html` + `assets/js/ar.js`) uses:

- **MindAR.js** — Face-tracking via webcam (face anchor point for positioning)
- **Three.js** — 3D scene rendering overlaid on the camera feed
- **GLTFLoader** — Loads `.glb` 3D clothing models

### Adding 3D clothing models
1. Obtain or create a `.glb` file for each clothing item
2. Place it in `assets/models/`
3. In the Admin panel → Edit the product → set **3D Model Path** to `assets/models/your-file.glb`

**Without a .glb file:** The system renders a colored placeholder box on the face anchor. This works for demo purposes.

### AR Controls
| Control     | What it does                              |
|-------------|-------------------------------------------|
| Scale       | Resize the clothing overlay               |
| Rotate      | Rotate around Y axis                      |
| Pos X       | Move left / right                         |
| Pos Y       | Move up / down (use to align to torso)    |
| Capture     | Take a screenshot (camera + AR composite) |
| Save        | Save screenshot to My Collection          |

### Browser requirements
- **Mobile:** Chrome (Android) or Safari (iOS 14.3+)
- **Desktop:** Chrome or Firefox (AR works best on mobile with front camera)
- Camera permission must be granted

---

## 🛠️ API Reference

All API endpoints return JSON `{ "success": true/false, ... }`.

| Endpoint                     | Method | Auth     | Description                  |
|------------------------------|--------|----------|------------------------------|
| `api/products.php?action=list` | GET  | Public   | List products (filter/search) |
| `api/products.php?action=get&id=N` | GET | Public | Single product              |
| `api/products.php` (action=create) | POST | Admin | Add product               |
| `api/products.php` (action=update) | POST | Admin | Update product            |
| `api/products.php` (action=delete) | POST | Admin | Delete product            |
| `api/save_tryon.php`          | POST   | Required | Save AR screenshot           |
| `api/feedback.php`            | POST   | Public   | Submit feedback              |
| `api/logs.php?action=my`      | GET    | Required | User's own activity          |
| `api/logs.php?action=all`     | GET    | Admin    | All system logs              |

---

## 🗄️ Database Schema

| Table            | Key fields                                                     |
|------------------|----------------------------------------------------------------|
| `users`          | id, username, email, password (bcrypt), role, created_at       |
| `products`       | id, name, category, size, description, price, image_path, model_path, is_featured |
| `tryon_sessions` | id, user_id→users, product_id→products, screenshot, created_at |
| `collections`    | id, user_id→users, product_id→products, screenshot, notes      |
| `logs`           | id, user_id→users, action, detail, ip_address, created_at      |
| `feedback`       | id, user_id→users, rating(1-5), usability, performance, realism, message |

---

## 🔒 Security Notes

- Passwords hashed with **bcrypt** (cost 12)
- PDO prepared statements (no SQL injection)
- Session regenerated on login (fixes session fixation)
- HTTPOnly cookies; SameSite=Strict
- Admin pages protected with `requireAdmin()`
- File upload restricted to `image/jpeg`, `image/png`, `image/webp`

---

## 🚀 Future Improvements

- [ ] Full-body pose tracking (MediaPipe)
- [ ] Real cloth physics simulation
- [ ] AI size recommendation from measurements
- [ ] Payment/checkout integration
- [ ] Social sharing of outfits
- [ ] Brand partnerships & live inventory sync
- [ ] PWA (offline support, install prompt)

---

## 📝 License

For academic/educational use. All product images used for demo purposes only.
