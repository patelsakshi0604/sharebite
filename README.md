# 🍲 ShareBite: Food Waste Management System

ShareBite connects **food donors** (hotels, restaurants, caterers, event venues) that have surplus food with **receivers** (community kitchens, shelters, NGOs and families) so good food gets eaten instead of thrown away.

![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-supported-4479A1?logo=mysql&logoColor=white)
![SQLite](https://img.shields.io/badge/SQLite-zero--setup-003B57?logo=sqlite&logoColor=white)
![HTML5](https://img.shields.io/badge/HTML5-E34F26?logo=html5&logoColor=white)
![CSS3](https://img.shields.io/badge/CSS3-1572B6?logo=css3&logoColor=white)

![ShareBite home page](docs/screenshots/home.png)

## Features

**For donors**
- Post surplus food: servings, food type, best-before time, pickup window, address and notes
- See every request from receivers, then **accept** or **decline** it
- Accepting one request reserves the food and automatically declines the others
- Mark food as **collected**, or cancel a donation
- Dashboard summary: open donations, waiting for pickup, pending requests, meals shared

**For receivers**
- Browse food that is available right now, filtered by type (vegetarian, vegan, eggetarian, non-vegetarian)
- Request food for a number of people, with an optional message
- See pickup address and donor contact **only after** the request is accepted
- Withdraw a pending request

**For everyone**
- Live impact numbers on the home page (meals shared, donors, partners) read from the database
- Responsive design that works on phones, tablets and desktops
- Works with **SQLite** (no setup) or **MySQL** (XAMPP / MAMP)

## Screenshots

| Donor dashboard | Receiver dashboard |
|---|---|
| ![Donor dashboard](docs/screenshots/donor-dashboard.png) | ![Receiver dashboard](docs/screenshots/receiver-dashboard.png) |

| Sign up | Mobile |
|---|---|
| ![Register](docs/screenshots/register.png) | <img src="docs/screenshots/mobile.png" width="300" alt="Mobile view"> |

## How a donation moves through the system

```
Donor posts food ──► available ──► receiver requests (pending)
                                      │
                         donor accepts │ (other requests declined)
                                      ▼
                                  reserved ──► donor marks collected ──► collected
```

## Security

- **SQL injection**: every query uses PDO prepared statements
- **Passwords**: hashed with `password_hash()` (bcrypt), never stored in plain text
- **XSS**: all user content is escaped with `htmlspecialchars()` before it is shown
- **CSRF**: every form, including log out, carries a secret token that is checked on the server
- **Sessions**: HTTP-only cookies, and the session ID is regenerated on login
- **Access control**: donor and receiver pages check the user's role, and every action checks that the user owns the record
- **Private files**: the database, config and SQL folders are blocked from the web (`.htaccess` on Apache, `router.php` on PHP's built-in server)

## Run it locally

### Option 1: Quick start (SQLite, no database setup)

You only need PHP 8.1 or newer. On a Mac: `brew install php`.

```bash
git clone https://github.com/<your-username>/sharebite.git
cd sharebite
php -S localhost:8000 router.php
```

Open **http://localhost:8000**. The database is created automatically on first run, with demo data.

**Demo accounts** (password `password123`):

| Role | Email |
|---|---|
| Donor | `donor@sharebite.test` |
| Receiver | `receiver@sharebite.test` |

### Option 2: XAMPP / MAMP with MySQL

1. Copy the project folder into `htdocs` (XAMPP) or `htdocs`/`www` (MAMP).
2. Start Apache and MySQL.
3. In phpMyAdmin, import `database/schema.mysql.sql`, then optionally `database/seed.mysql.sql` for the demo accounts.
4. In `includes/config.php`, change `'db_driver'` to `'mysql'` and check the MySQL username, password and port (MAMP uses port `8889` and password `root` by default).
5. Open `http://localhost/sharebite/`.

## Project structure

```
sharebite/
├── index.php               # Home page with live stats and available food
├── about.php               # Mission, vision and values
├── register.php            # Sign up as donor or receiver
├── login.php / logout.php
├── donor/dashboard.php     # Post food, manage requests
├── receiver/dashboard.php  # Browse and request food
├── includes/
│   ├── config.php          # Database settings (SQLite or MySQL)
│   ├── db.php              # PDO connection; sets up SQLite on first run
│   ├── bootstrap.php       # Sessions, CSRF, escaping, access-control helpers
│   ├── header.php / footer.php
├── database/
│   ├── schema.mysql.sql    # MySQL tables
│   ├── schema.sqlite.sql   # SQLite tables
│   ├── seed.mysql.sql      # Optional MySQL demo data
│   └── seed.php            # SQLite demo data
├── assets/css/style.css
├── router.php              # For `php -S`: blocks private folders
└── docs/screenshots/
```

## Database design

| Table | Purpose |
|---|---|
| `users` | Donors and receivers (name, email, hashed password, role, phone, city, organisation) |
| `donations` | Food posted by donors, with pickup window and status (`available`, `reserved`, `collected`, `cancelled`) |
| `requests` | A receiver's request for a donation (`pending`, `accepted`, `declined`, `collected`, `withdrawn`). One request per receiver per donation |

## Possible next steps

- Email or SMS notifications when a request is accepted
- Map view of nearby donations
- Photo upload for donations
- Admin panel to verify organisations

---

Built as a Software Engineering course project.
