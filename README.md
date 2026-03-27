# ⚡ Prompt Repository

> **The Knowledge Base of Performant Prompts** — Built by DevGenius Solutions

![PHP](https://img.shields.io/badge/PHP-8.1+-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0+-4479A1?style=flat-square&logo=mysql&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-00d4aa?style=flat-square)
![Status](https://img.shields.io/badge/Status-Production%20Ready-00d4aa?style=flat-square)

A sleek, internal knowledge management platform for storing, categorizing, and sharing high-performance AI prompts within your development team.

---

## 📸 Screenshots

> _Run the app locally and navigate to `http://localhost/` to see the full UI._

**Library View** — Dark editorial design with category filters, search, and copy-to-clipboard  
**Prompt Detail** — Full content view with stats and author info  
**Admin Dashboard** — Contributor rankings, category stats, recent activity  

---

## 🛠 Tech Stack

| Layer      | Technology                              |
|------------|-----------------------------------------|
| Backend    | PHP 8.1+ (PDO, Sessions, password_hash) |
| Database   | MySQL 8.0+ (InnoDB, Foreign Keys, FULLTEXT index) |
| Frontend   | Vanilla HTML/CSS/JS (no framework)      |
| Fonts      | Syne (display) + JetBrains Mono + Inter |
| Security   | CSRF tokens, Prepared Statements, password_hash BCRYPT |

---

## 📁 Project Structure

```
prompt-repository/
├── config/
│   ├── app.php          # App constants (APP_NAME, SESSION_LIFETIME, etc.)
│   └── db.php           # Singleton PDO connection
├── includes/
│   ├── auth.php         # Login, logout, CSRF, session helpers
│   ├── helpers.php      # e(), redirect(), flash, truncate, paginate…
│   ├── header.php       # Shared HTML header + navbar
│   └── footer.php       # Shared HTML footer
├── pages/
│   ├── auth/
│   │   ├── login.php    # Login form + validation
│   │   ├── register.php # Registration form + password_hash
│   │   └── logout.php   # Session destroy + redirect
│   └── prompts/
│       ├── create.php   # Create prompt (CRUD: C)
│       ├── view.php     # View single prompt (CRUD: R)
│       ├── edit.php     # Edit prompt (CRUD: U)
│       ├── delete.php   # Delete prompt (CRUD: D)
│       ├── my-prompts.php # User's own prompts dashboard
│       └── copy-count.php # AJAX: increment copy counter
├── admin/
│   ├── dashboard.php    # Stats, top contributors, recent prompts
│   ├── categories.php   # CRUD categories
│   ├── users.php        # Manage users, toggle roles
│   └── prompts.php      # Admin: all prompts with advanced filter
├── assets/
│   ├── css/main.css     # Full design system (CSS variables, components)
│   └── js/main.js       # Copy-to-clipboard, animations, UX
├── sql/
│   └── database.sql     # Schema + seed data
└── README.md
```

---

## 🚀 Installation

### Prerequisites
- PHP 8.1+
- MySQL 8.0+
- Apache or Nginx with `mod_rewrite`
- A local server like XAMPP, WAMP, Laragon, or MAMP

### Step 1 — Clone the project
```bash
git clone https://github.com/devgenius/prompt-repository.git
cd prompt-repository
```

### Step 2 — Create the database
```bash
mysql -u root -p < sql/database.sql
```
Or via phpMyAdmin: import `sql/database.sql`.

### Step 3 — Configure the connection
Open `config/db.php` and update if needed:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'prompt_repository');
define('DB_USER', 'root');
define('DB_PASS', '');
```

Or set environment variables:
```bash
export DB_HOST=localhost
export DB_NAME=prompt_repository
export DB_USER=root
export DB_PASS=yourpassword
```

### Step 4 — Configure your virtual host (Apache)
```apache
<VirtualHost *:80>
    ServerName promptrepo.local
    DocumentRoot /path/to/prompt-repository
    <Directory /path/to/prompt-repository>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Add to `/etc/hosts`:
```
127.0.0.1  promptrepo.local
```

### Step 5 — Open in browser
Navigate to `http://promptrepo.local` or `http://localhost/prompt-repository`.

---

## 🔑 Demo Credentials

| Email                    | Password    | Role      |
|--------------------------|-------------|-----------|
| admin@devgenius.io       | password    | Admin     |
| alice@devgenius.io       | password    | Developer |
| bob@devgenius.io         | password    | Developer |
| charlie@devgenius.io     | password    | Developer |

> ⚠️ Change all passwords before any production deployment.

---

## 🗄 Database Schema

```sql
users
  id, username, email, password (bcrypt), role, avatar_color, created_at

categories
  id, name, slug, icon (emoji), color (hex), description, created_at

prompts
  id, title, content, description, model_target, is_public,
  copy_count, user_id (FK→users), category_id (FK→categories),
  created_at, updated_at
```

**Key JOIN example** (list with category name):
```sql
SELECT p.title, c.name AS category, u.username AS author
FROM prompts p
INNER JOIN categories c ON p.category_id = c.id
INNER JOIN users u ON p.user_id = u.id
ORDER BY p.created_at DESC;
```

---

## 🔒 Security Features

| Feature               | Implementation                                |
|-----------------------|-----------------------------------------------|
| Password hashing      | `password_hash()` with BCRYPT cost 12         |
| SQL Injection prevention | PDO Prepared Statements everywhere         |
| CSRF Protection       | Token in session, verified on every POST      |
| XSS Prevention        | `htmlspecialchars()` via `e()` helper on all output |
| Session Hardening     | `httponly`, `samesite=Lax`, `session_regenerate_id()` |
| Access Control        | `requireLogin()` and `requireAdmin()` guards  |
| Open Redirect prevention | Redirect URLs validated to start with `/` |

---

## ✅ Evaluation Checklist

- [x] **Zero SQL Injection** — Every query uses PDO prepared statements
- [x] **Clean Code** — PHP logic separated from HTML, `e()` helper for all output
- [x] **INNER JOIN** — All prompt listings join `categories` and `users`
- [x] **3 Tables** — `users`, `categories`, `prompts` with proper foreign keys
- [x] **Authentication** — Register, login, logout with session management
- [x] **Full CRUD** — Create, Read, Update, Delete for prompts
- [x] **Category Filter** — Filter by category slug via URL param
- [x] **Admin Panel** — Dashboard, category management, user management
- [x] **Bonus: Advanced Search** — Filter by title AND category simultaneously
- [x] **Bonus: Sort** — Newest, oldest, most copied
- [x] **Bonus: Pagination** — 9 prompts per page on public library

---

## 🎯 Bonus Features

- **Advanced multi-criteria search**: title + description + content + category filter simultaneously
- **Sort options**: newest first, oldest first, most copied
- **Copy-to-clipboard** with AJAX copy counter tracking
- **Relative timestamps**: "3h ago", "2d ago"
- **Role management**: Admin can promote/demote users
- **Staggered animations**: Cards fade up on page load
- **Responsive design**: Works on mobile, tablet, desktop

---

## 📝 License

MIT — DevGenius Solutions 2026
