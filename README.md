# 🏋️ Gym Al-Salam — Gym Management System

A complete web application for running a gym. Members see a **weekly training schedule and meal plan** for their goal, track their **weight on a chart**, order from the **store** and reach the coach through **support tickets**. The coach manages everything from one **dashboard**.

The interface is available in **Arabic (right-to-left) and English (left-to-right)**, with a language button on every page. It is built with plain PHP and MySQL, with no framework, and runs directly on XAMPP.

![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white)
![MySQL / MariaDB](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-4479A1?logo=mysql&logoColor=white)
![Chart.js](https://img.shields.io/badge/Chart.js-FF6384?logo=chartdotjs&logoColor=white)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

---

## 📸 Screenshots

The screenshots show the Arabic interface. Every page looks the same in English, mirrored left to right.

| Landing page | Weekly training schedule |
|---|---|
| ![Landing page](docs/screenshots/01-landing.png) | ![Weekly training schedule](docs/screenshots/02-training.png) |

| Progress, weight chart and BMI calculator | Store |
|---|---|
| ![Progress page](docs/screenshots/03-progress.png) | ![Store](docs/screenshots/05-store.png) |

| Coach profile and reviews | Coach dashboard |
|---|---|
| ![Coach profile](docs/screenshots/06-coach.png) | ![Coach dashboard](docs/screenshots/07-admin-dashboard.png) |

| Order management | Weekly schedule management |
|---|---|
| ![Order management](docs/screenshots/08-admin-orders.png) | ![Schedule management](docs/screenshots/09-admin-workouts.png) |

---

## ✨ Features

### For members
- **Sign up** and choose a goal: fitness, bulking or shredding. The 30-day subscription starts on the sign-up day.
- **A real weekly schedule**: exercises for each day based on the subscription type, with today selected automatically and **YouTube videos embedded** in the page.
- **A meal plan** that matches the goal (daily meals plus meals for specific days).
- **Progress tracking**: weight, body fat and waist size, a **weight chart (Chart.js)** and the full measurement history.
- **BMI and calorie calculator** (Mifflin-St Jeor equation) that gives the calories for the goal and a suggested protein intake.
- **Store**: order products with cash on delivery and follow the order status.
- **Coach reviews** (1–5 stars and a comment).
- **Support**: send tickets and read the coach's replies.
- A warning when the subscription is about to end.

### For the coach (admin)
- **Dashboard** with live statistics and a **list of subscriptions ending within a week**, each with a quick renew button.
- **Member management**: add, edit, renew, delete, search and filter (by goal, expired, ending soon).
- **Weekly schedule management** for each subscription type, with YouTube video links.
- **Nutrition plan management**.
- **Product and stock management**.
- **Order management**: pending → confirmed → delivered (or cancelled). **Stock is reduced automatically** when an order is placed and returned when it is cancelled.
- **Replies to support tickets**.
- **Settings**: change the password, edit the coach profile, close sign-ups, put the store in maintenance mode, choose the currency.
- **Full database backup** as an SQL file.

---

## 🛠️ Technologies

| Part | Technology |
|---|---|
| Server | PHP 8.1+ (mysqli with prepared statements) |
| Database | MySQL / MariaDB with `utf8mb4` |
| Front end | HTML, CSS (logical properties for RTL and LTR) and JavaScript |
| Charts | [Chart.js](https://www.chartjs.org/) |
| Environment | XAMPP |

---

## 🌐 Languages

- Arabic is the default language. Click **🌐 English** (or **🌐 العربية**) at the top of any page to switch; the choice is saved in a cookie. You can also add `?lang=en` or `?lang=ar` to any address.
- Every interface text is written in Arabic in the code and wrapped in `__('…')`. The English text comes from [`lang/en.php`](lang/en.php), and any text without a translation is shown as written, so nothing breaks.
- The page direction (`dir="rtl"` or `dir="ltr"`) follows the language, and the stylesheets use logical CSS properties, so the layout mirrors itself automatically.
- The demo content from `seed.sql` (exercises, meals, products and the coach profile) is translated too. Content the coach types later is shown as typed.

To translate a new text: wrap it in `__('…')` (or `__f('…', $value)` when it contains a number or name), then add the Arabic text and its English translation to `lang/en.php`.

---

## 🚀 Getting started

1. Install [XAMPP](https://www.apachefriends.org/) (PHP 8.1 or newer) and start **Apache** and **MySQL** from its control panel.
2. Copy the project folder to:
   ```
   C:\xampp\htdocs\GYM_PROJECT
   ```
3. Open phpMyAdmin at `http://localhost/phpmyadmin`, then:
   - **Import** → choose `database/schema.sql` (creates the `gym_db` database and every table).
   - (Optional) **Import** → `database/seed.sql` to add demo exercises, meals and products.

   Or from the command line:
   ```bash
   C:\xampp\mysql\bin\mysql -u root < database/schema.sql
   C:\xampp\mysql\bin\mysql -u root < database/seed.sql
   ```
4. Open `http://localhost/GYM_PROJECT/` in your browser.

> ⚠️ Importing `schema.sql` drops the existing tables and creates them again. Take a backup first if you have data.

### Coach account

| Username | Initial password |
|---|---|
| `admin` | `admin123` |

The database stores only the hash of the initial password, and the system **makes you change it** at the first login before you can use the dashboard.

### Connection settings

The defaults in `database/config.php` match XAMPP (`root` with no password). You can override them with environment variables:
`GYM_DB_HOST`, `GYM_DB_PORT`, `GYM_DB_USER`, `GYM_DB_PASS`, `GYM_DB_NAME`.

---

## 📁 Project structure

```
GYM_PROJECT/
├── index.php                 Landing page
├── database/
│   ├── config.php            Connection, session, language and CSRF check (loaded by every page)
│   ├── schema.sql            Every table (the only place the database is defined)
│   └── seed.sql              Optional demo data
├── includes/
│   ├── functions.php         Shared helpers and constants (goals, days, statuses…)
│   ├── lang.php              Language selection and the __() translation helpers
│   ├── header.php            Page <head> and the language button
│   ├── sidebar.php           Side menu (member and coach)
│   └── footer.php            Page end
├── lang/
│   └── en.php                English texts
├── user/                     Member pages
│   ├── Login.php  Register.php  Logout.php
│   ├── Home.php  Training.php  Level.php  Store.php
│   ├── Coach.php  Support.php  Settings.php
│   └── style/main.css
├── admin/                    Coach dashboard
│   ├── Dashboard.php  SubscriberM.php  Workouts.php  NPM.php
│   ├── StoreManagement.php  Orders.php  Tickets.php
│   ├── ASettings.php  Backup.php  AdminLogout.php
│   └── style/admin.css
└── docs/screenshots/         README images
```

---

## 🗄️ Database

| Table | Description |
|---|---|
| `subscribers` | Members, their subscription type and start and end dates |
| `Admin` | The coach account (hashed password) and profile |
| `system_settings` | Sign-up, store and currency settings |
| `WorkoutPlans` | Exercises for each subscription type and day of the week |
| `nutrition_plans` | Meals for each subscription type (every day or a specific day) |
| `Progress` | Member measurements (weight, body fat, waist) |
| `Products` | Store products and stock |
| `Sales` | Orders and their status |
| `reviews` | Coach reviews (one per member) |
| `support_tickets` | Support tickets and the coach's replies |

Goals use the same three values in every table and page: `fitness`, `bulking` and `shredding`.

---

## 🔒 Security

- Every query uses **prepared statements** (protection against SQL injection).
- Passwords are hashed with `password_hash()`, and no password is written in the code.
- `session_regenerate_id(true)` runs after login (protection against session fixation).
- Every POST form is protected by a **CSRF token**, and deletes happen only through POST (never through a GET link).
- All output goes through `htmlspecialchars()` (protection against XSS).
- Store orders run inside a **transaction** with row locking (`FOR UPDATE`), so the same stock can never be sold twice.
- Internal folders (`includes/`, `database/`, `lang/`) and hidden files are blocked from the browser with `.htaccess` files.
- Errors are written to the server log and never shown to visitors, who see only a short general message.

---

## 💾 Backup and restore

**Settings → Download backup** downloads an `.sql` file with every table (structure and data).
To restore: phpMyAdmin → `gym_db` → **Import** → the file. The file turns off foreign key checks during the restore (`SET FOREIGN_KEY_CHECKS = 0`) and turns them back on at the end.

---

## 📄 License

The project is released under the [MIT](LICENSE) license.
