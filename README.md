# 📚 Simple Library Web App v2.0

> **Sistem Manajemen Perpustakaan Modern dengan Instant Approval & Auto Penalty System**  
> Dibangun dengan PHP 8, MySQL, Tailwind CSS, dan Stress

[![PHP Version](https://img.shields.io/badge/PHP-8.0%2B-777BB4?style=flat&logo=php)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-8.0%2B-4479A1?style=flat&logo=mysql)](https://www.mysql.com/)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind-3.x-06B6D4?style=flat&logo=tailwindcss)](https://tailwindcss.com/)
[![License](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

---

## 📖 Tentang Project

Aplikasi perpustakaan modern dengan fitur **instant approval**, **user-selectable loan duration**, dan **automated penalty system**. User bisa langsung meminjam buku tanpa perlu menunggu approval staff, dengan durasi pinjam 1-7 hari yang bisa dipilih sendiri.

**Perfect for:**
- 🏫 Perpustakaan Sekolah/Kampus
- 🏢 Perpustakaan Kantor  
- 🏘️ Perpustakaan Komunitas
- 📖 Personal Book Collection

**Author:** Al-Ghani Desta Setyawan  
**Version:** 2.0 (13 November 2025)  
**Tech Stack:** PHP 8.x · MySQL 8.x · Tailwind CSS 3.x · Lucide Icons

---

## ✨ What's New in v2.0

### 🚀 Instant Loan Approval
- ✅ User borrow langsung **status `approved`** (tidak perlu manual approval)
- ✅ **User-selectable loan period** (1-7 hari, default 7)
- ✅ Auto-calculate `due_date` berdasarkan loan_days
- ✅ Centralized loan creation via `create_approved_loan()`
- ✅ Transactional flow dengan auto-rollback on error

### 💰 Automated Penalty System
- ✅ **Penalties table** untuk tracking denda overdue
- ✅ **Payments table** untuk audit trail pembayaran
- ✅ Auto-sync overdue loans via `sync_overdue_and_fines()`
- ✅ Staff dapat **mark penalty as paid** dari detail modal
- ✅ **AJAX submit** dengan toast notification
- ✅ **Inline table update** dengan badge "Lunas"
- ✅ Dashboard user menampilkan total unpaid penalties

### 🎨 UI/UX Improvements
- ✅ **Toast notifications** menggantikan alert()
- ✅ Modal loan-days selector di catalog
- ✅ Staff detail modal dengan penalty info lengkap
- ✅ Button "Selesaikan Denda" untuk payment processing
- ✅ Inline status update tanpa page reload

---

## 🌟 Fitur Utama

### 👥 Dual Role System

#### 🔑 **Role Petugas (Staff)**
- ✅ Dashboard dengan 6 real-time statistics cards
- ✅ **CRUD Buku & Eksemplar** dengan upload cover
- ✅ **Kelola Peminjaman** dengan filter (All, Active, Overdue, Returned)
- ✅ **Penalty Management** - mark as paid, view payment history
- ✅ **User Management** - edit role, suspend, delete
- ✅ **Inventory Tracking** - copy status & condition
- ✅ Master Data (Categories & Racks)
- ✅ Settings Management

#### 🎓 **Role Pengunjung (Member)**
- ✅ Dashboard personal dengan loan status
- ✅ **Katalog Buku** dengan instant borrow
- ✅ **Pilih Loan Duration** (1-7 hari) di modal
- ✅ **Auto-approved** loans tanpa waiting
- ✅ **View Penalties** dengan detail denda
- ✅ History peminjaman lengkap
- ✅ Profile settings

### 📖 Manajemen Buku
- ✅ Upload cover (JPG, JPEG, PNG)
- ✅ Multiple copies dengan individual tracking
- ✅ Status: `available`, `borrowed`, `maintenance`, `lost`
- ✅ Condition: `good`, `worn`, `damaged`, `lost`
- ✅ Auto-update stock saat status berubah
- ✅ Book logs untuk audit trail

### 🔄 Sistem Peminjaman
- ✅ **Centralized loan creation** via `create_approved_loan()`
- ✅ **User selects loan_days** (1-7) di modal
- ✅ Auto-find available copy
- ✅ Auto-calculate due_date
- ✅ Transactional with rollback
- ✅ Status flow: `approved` → `overdue` → `returned`
- ✅ Staff return processing dengan fine calculation

### 💰 Sistem Denda
- ✅ **Auto-detect overdue** via `sync_overdue_and_fines()`
- ✅ Calculate: `days_overdue × fine_per_day`
- ✅ **Penalties table** dengan unique borrow_request_id
- ✅ **Payments table** untuk audit trail
- ✅ Staff mark as paid → record payment + update penalty status
- ✅ **Toast UI** + inline table badge update
- ✅ User dashboard total unpaid penalties

### 🔒 Security
- ✅ PDO Prepared Statements
- ✅ CSRF Token validation
- ✅ XSS Prevention
- ✅ Password hashing (bcrypt)
- ✅ Session fixation protection
- ✅ Role-based access control

---

## 🛠️ Tech Stack

### Backend
- **PHP 8.x** dengan `declare(strict_types=1)`
- **MySQL 8.x** dengan InnoDB
- **PDO** prepared statements
- **Service Layer Pattern**
- **Transactional Processing**

### Frontend
- **Tailwind CSS 3.x** via CDN
- **Lucide Icons** untuk iconography
- **Vanilla JavaScript**
- **Fetch API** untuk AJAX
- **Toast Notifications** custom
- **Responsive Design**

### Database
- **12 Tables** dengan foreign keys
- **Indexes** untuk optimization
- **UTF8MB4** untuk international support
- **Audit Trail** via book_logs & payments

---

## 📁 Struktur Project

```
📦 Simple Library Web App v2.0
├── 📂 config/
│   ├── database.php           # PDO connection
│   └── schema.sql            # ⭐ UPDATED with penalties & payments
│
├── 📂 includes/
│   ├── init.php
│   ├── auth.php
│   ├── helpers.php
│   ├── 📂 backend/
│   │   └── loan_service.php  # ⭐ NEW centralized loan functions
│   └── loan_service.php      # Wrapper
│
├── 📂 public/
│   ├── catalog.php           # ⭐ UPDATED instant borrow
│   ├── dashboard_pengunjung.php # ⭐ UPDATED penalty display
│   ├── kelola_peminjaman.php # ⭐ UPDATED payment system
│   ├── book_crud.php
│   ├── inventory.php
│   ├── users.php
│   └── history_pengunjung.php
│
├── 📂 scripts/
│   ├── migrate.php           # ⭐ UPDATED migration
│   ├── seed_demo.php         # Demo data
│   └── simulate_borrow.php   # Test script
│
├── 📂 uploads/               # Auto-created
└── README.md                 # ⭐ This file
```

---

## 🚀 Instalasi Lengkap

### Prerequisites

- ✅ **PHP >= 8.0** (recommended 8.1+)
- ✅ **MySQL >= 8.0** atau MariaDB >= 10.5
- ✅ **Web Server** (Apache/Nginx/Laragon)
- ✅ **PHP Extensions**: PDO, PDO_MySQL, GD

### Step 1: Clone/Download

```bash
git clone https://github.com/yourusername/simple-library-app.git
cd simple-library-app
```

### Step 2: Setup Database

#### Opsi A: Otomatis (Recommended)

```bash
php scripts/migrate.php
```

Script ini akan:
- ✅ Create database `perpus_usk`
- ✅ Create 12 tables (termasuk `penalties` & `payments`)
- ✅ Create indexes untuk optimization
- ✅ Create default staff account
- ✅ Seed basic data (categories, racks, settings)
- ✅ Seed sample books (optional)

#### Opsi B: Manual

```bash
# 1. Create database
mysql -u root -p
CREATE DATABASE perpus_usk CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# 2. Import schema
USE perpus_usk;
SOURCE config/schema.sql;

EXIT;
```

### Step 3: Konfigurasi

#### Environment Variables (Recommended)

```bash
# Windows PowerShell
$env:LIB_DB_HOST="127.0.0.1"
$env:LIB_DB_PORT="3306"
$env:LIB_DB_NAME="perpus_usk"
$env:LIB_DB_USER="root"
$env:LIB_DB_PASS=""

# Linux/Mac
export LIB_DB_HOST="127.0.0.1"
export LIB_DB_NAME="perpus_usk"
export LIB_DB_USER="root"
export LIB_DB_PASS=""
```

#### Edit config/database.php (Alternative)

```php
$host = '127.0.0.1';
$database = 'perpus_usk';
$username = 'root';
$password = '';
```

### Step 4: Seed Demo Data (Optional)

```bash
php scripts/seed_demo.php
```

**Demo Data:**
- 2 users (1 petugas, 1 pengunjung)
- 10 books dengan cover
- 20+ book copies
- Sample loan records

**Login Credentials:**

| Role | Email | Password |
|------|-------|----------|
| **Petugas** | petugas@perpustakaan.local | password123 |
| **Pengunjung** | pengunjung@perpustakaan.local | password123 |

### Step 5: Setup Permissions

```bash
# Linux/Mac
chmod 755 uploads

# Windows: Right-click → Properties → Security
# Give write permissions
```

### Step 6: Start Server

#### PHP Built-in

```bash
php -S localhost:8000 -t public
```

Akses: `http://localhost:8000`

#### Laragon/XAMPP

1. Copy project ke `www` atau `htdocs`
2. Akses: `http://localhost/simple-library-app/public`

#### Virtual Host (Apache)

```apache
<VirtualHost *:80>
    ServerName perpus.local
    DocumentRoot "C:/path/to/simple-library-app/public"
    <Directory "C:/path/to/simple-library-app/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Edit hosts: `127.0.0.1 perpus.local`

---

## 📊 Database Schema v2.0

### Core Tables (12 Total)

| Table | Description | New in v2.0 |
|-------|-------------|-------------|
| **users** | User accounts (petugas/pengunjung) | |
| **books** | Book master data | |
| **book_copies** | Physical copies dengan status | |
| **borrow_requests** | Loan records | ✅ Added `loan_date`, `overdue` status |
| **penalties** | Overdue fine tracking | ✅ **NEW** |
| **payments** | Payment audit trail | ✅ **NEW** |
| **categories** | Book categories | |
| **racks** | Shelf locations | |
| **settings** | App config (key-value) | |
| **book_logs** | Audit trail | |
| **reservations** | Future feature | |
| **announcements** | System notices | |

### New Tables Detail

#### **penalties**
```sql
CREATE TABLE penalties (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    borrow_request_id INT UNSIGNED NOT NULL UNIQUE,
    user_id INT UNSIGNED NOT NULL,
    days_overdue INT NOT NULL DEFAULT 0,
    amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    status ENUM('unpaid', 'paid') NOT NULL DEFAULT 'unpaid',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL,
    FOREIGN KEY (borrow_request_id) REFERENCES borrow_requests(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);
```

#### **payments**
```sql
CREATE TABLE payments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    borrow_request_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    processed_by INT UNSIGNED NULL,
    method VARCHAR(32) DEFAULT 'cash',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (borrow_request_id) REFERENCES borrow_requests(id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (processed_by) REFERENCES users(id)
);
```

### Status Workflows

#### Borrow Request Flow

```
User clicks "Pinjam" → selects loan_days (1-7)
        ↓
create_approved_loan() called
        ↓
status = 'approved', loan_date = NOW(), due_date calculated
        ↓
[If overdue]: sync_overdue_and_fines() → status = 'overdue'
        ↓
Staff marks returned → status = 'returned'
```

#### Penalty Flow

```
Loan becomes overdue (due_date < NOW())
        ↓
sync_overdue_and_fines() detects overdue
        ↓
penalties row created/updated (status='unpaid')
        ↓
Staff clicks "Selesaikan Denda" → mark as paid
        ↓
record_penalty_payment() → payments row + penalties.status='paid'
```

---

## 🔧 Key Functions v2.0

### Backend Service Layer

#### `create_approved_loan()`

Lokasi: `includes/backend/loan_service.php`

```php
/**
 * Create approved loan immediately (transactional)
 * 
 * @param PDO $pdo
 * @param int $userId - borrower user ID
 * @param int $bookId - book to borrow
 * @param int $loanDays - loan duration (1-7 days)
 * @param int|null $handledBy - staff ID (optional)
 * @return array ['success' => bool, 'borrow_id' => int, 'due_date' => string, 'error' => string]
 */
```

**Features:**
- Auto-find available copy
- Update copy status to `borrowed`
- Create borrow_request with `approved` status
- Calculate due_date from loan_days
- Transactional (rollback on error)
- Refresh book stock
- Record book log

#### `sync_overdue_and_fines()`

Lokasi: `includes/backend/loan_service.php`

```php
/**
 * Sync overdue loans and create/update penalties
 * Call on dashboard load or via cron
 */
```

**Process:**
1. Find all `approved` loans where `due_date < NOW()`
2. Calculate `days_overdue` dan `amount`
3. UPSERT into `penalties` table
4. Update `borrow_requests.status = 'overdue'`

**Calculation:**
```
days_overdue = DATEDIFF(NOW(), due_date)
amount = days_overdue × fine_per_day (from settings)
```

#### `record_penalty_payment()`

Lokasi: `includes/backend/loan_service.php`

```php
/**
 * Record penalty payment (creates payments row)
 * 
 * @param PDO $pdo
 * @param int $borrowRequestId
 * @param float $amount
 * @param int|null $processedBy - staff ID
 * @param string $method - payment method (default 'cash')
 * @return bool success
 */
```

**Features:**
- Create `payments` table if not exists
- Insert payment record
- Auto-fetch user_id from borrow_request
- Audit trail untuk pembayaran

---

## 🎯 Cara Penggunaan

### Untuk Pengunjung (Member)

#### 1. Register & Login
```
/public/register.php → create account (role: pengunjung)
/public/login.php → login
```

#### 2. Borrow Book (Instant Approval!)

```
Dashboard → Katalog → Browse books
Click "Pinjam Sekarang" → Modal opens
Select loan_days (1-7, default 7)
Click "Pinjam" → Instant approved!
```

**Behind the scenes:**
- AJAX POST ke `/public/catalog.php`
- Server calls `create_approved_loan($pdo, $userId, $bookId, $loanDays)`
- Transactional:
  - Find available copy
  - Update copy.status = 'borrowed'
  - Insert borrow_request (status='approved', loan_date=NOW(), due_date=calculated)
  - Refresh book.stock
  - Record book_log
- Response: success + due_date → modal shows success

#### 3. View Loans & Penalties

```
Dashboard → See:
- Active Loans (count)
- Overdue Loans (count + red badge)
- Total Unpaid Penalties (Rp amount)
- Penalties table (if any)
```

#### 4. View History

```
History → See all loans
Filter by status
Cancel pending (if any old requests exist)
```

### Untuk Petugas (Staff)

#### 1. Dashboard Stats

6 real-time cards:
- Pending Requests (if any old workflow)
- Active Loans
- Overdue Loans
- Total Fines
- Total Books
- Total Stock

#### 2. Manage Loans

```
Kelola Peminjaman → Filter:
- All
- Active (approved, not returned)
- Overdue (approved + past due_date)
- Returned

Click "Detail" → Modal shows:
- User info
- Book info
- Timeline (request, loan, due, returned)
- Overdue days
- Fine amount
- Penalty info (amount, status)
- "Selesaikan Denda" button (if unpaid)
```

#### 3. Mark Penalty Paid

```
Detail Modal → "Selesaikan Denda" button visible (if penalty unpaid)
Click → Confirm dialog
AJAX POST → /public/kelola_peminjaman.php?action=mark_penalty_paid_ajax
Backend:
- Lock penalty row
- Call record_penalty_payment() → insert payments row
- Update penalties.status = 'paid'
- Clear borrow_requests.fine_amount
- Record book_log
Response: JSON {success: true, message: "..."}
Frontend:
- Toast appears (success/error)
- Modal updates: penalty status = "paid", button hidden
- Table row gets "Lunas" badge (inline update)
```

#### 4. Process Return

```
Kelola Peminjaman → Active loan → "Kembalikan" button
Modal opens:
- Shows user, book
- Select book condition (good/worn/damaged)
- Auto-calculate fine (if overdue)
Submit → Backend:
- Update borrow_requests.status = 'returned', returned_at = NOW()
- Update copy.status based on condition
- Record fine_amount (if any)
```

---

## ⚙️ Konfigurasi Settings

### Via Database (settings table)

| Key | Default | Description |
|-----|---------|-------------|
| `site_name` | Perpustakaan Digital | Nama aplikasi |
| `loan_period_days` | 7 | Default loan duration (hari) |
| `fine_per_day` | 2000 | Denda per hari (Rupiah) |
| `max_active_loans` | 3 | Max loans per user |
| `max_reservations_per_user` | 3 | Max reservations |

### Update Settings

```sql
-- Ubah denda jadi Rp 5.000/hari
UPDATE settings SET setting_value = '5000' WHERE setting_key = 'fine_per_day';

-- Ubah max loans jadi 5
UPDATE settings SET setting_value = '5' WHERE setting_key = 'max_active_loans';
```

---

## 🧪 Testing

### Manual Test Borrow Flow

```bash
php scripts/simulate_borrow.php
```

Output:
```
Testing create_approved_loan...
✅ Loan created successfully
   Borrow ID: 123
   Due Date: 2025-11-20 14:30:00
   Copy Status: borrowed
```

### Test Penalty Sync

```sql
-- Manually set a loan to overdue (for testing)
UPDATE borrow_requests 
SET due_date = DATE_SUB(NOW(), INTERVAL 3 DAY) 
WHERE id = 123;

-- Then load dashboard → sync_overdue_and_fines() akan detect
```

Check `penalties` table:
```sql
SELECT * FROM penalties WHERE borrow_request_id = 123;
-- Should show: days_overdue=3, amount=6000 (if fine_per_day=2000)
```

---

## 🐛 Troubleshooting

### Penalties Not Auto-Creating

**Problem:** Overdue loans tapi penalties table kosong

**Solutions:**
1. Check `sync_overdue_and_fines()` dipanggil di `dashboard_pengunjung.php`
2. Check settings `fine_per_day` > 0
3. Check borrow_requests punya `due_date < NOW()`
4. Check MySQL error logs

### Payment Not Recording

**Problem:** Mark as paid tidak insert ke payments table

**Solutions:**
1. Check `record_penalty_payment()` exists di `includes/backend/loan_service.php`
2. Check handler calls `record_penalty_payment()` sebelum update penalties
3. Check MySQL foreign key constraints
4. Check PHP error logs

### Toast Not Showing

**Problem:** AJAX success tapi toast tidak muncul

**Solutions:**
1. Check `showToast()` function loaded
2. Check `#toastContainer` exists di HTML
3. Check browser console untuk JS errors
4. Pastikan AJAX response JSON valid

### Upload Cover Gagal

**Problem:** Cannot move uploaded file

**Solutions:**
```bash
# Linux/Mac
chmod 755 uploads
chown www-data:www-data uploads

# Windows: Check folder writable
```

---

## 📈 Performance Optimization

### Database Indexes

Schema v2.0 sudah include indexes:

```sql
-- borrow_requests
INDEX idx_status (status)
INDEX idx_due_date (due_date)
INDEX idx_status_due (status, due_date)

-- penalties
INDEX idx_user_status (user_id, status)
INDEX idx_borrow (borrow_request_id)

-- payments
INDEX idx_borrow (borrow_request_id)
INDEX idx_created_at (created_at)
```

### Query Optimization

```sql
-- Good: Use indexed columns
SELECT * FROM borrow_requests 
WHERE status = 'approved' AND due_date < NOW();

-- Better: Use composite index
SELECT * FROM borrow_requests USE INDEX (idx_status_due)
WHERE status = 'approved' AND due_date < NOW();
```

### Caching (Future)

- Redis untuk session storage
- APCu untuk settings cache
- CDN untuk static assets

---

## 🚧 Roadmap

### v2.1 (Next)
- [ ] Staff UI untuk view payments history
- [ ] Cron job untuk auto-sync penalties
- [ ] Email notifications untuk due date reminders
- [ ] Export reports (PDF/Excel)

### v2.2
- [ ] Advanced search & filters
- [ ] Book recommendations
- [ ] Reading statistics
- [ ] QR code untuk book tracking

### v3.0
- [ ] REST API
- [ ] Mobile app (React Native/Flutter)
- [ ] Real-time notifications (WebSockets)
- [ ] Multi-language support
- [ ] Dark mode

---

## 🤝 Contributing

Contributions welcome!

1. Fork repo
2. Create feature branch: `git checkout -b feature/AmazingFeature`
3. Commit: `git commit -m 'Add AmazingFeature'`
4. Push: `git push origin feature/AmazingFeature`
5. Open Pull Request

**Coding Standards:**
- PSR-12
- Strict types
- PHPDoc comments
- CSRF protection
- Prepared statements only

---

## 📄 License

MIT License - free to use, modify, distribute

Copyright (c) 2025 Al-Ghani Desta Setyawan

---

## 👨‍💻 Author

**Al-Ghani Desta Setyawan**

- GitHub: [@your-github](https://github.com/your-github)
- Email: your-email@example.com

---

## 🙏 Acknowledgments

- [Tailwind CSS](https://tailwindcss.com) - Amazing CSS framework
- [Lucide Icons](https://lucide.dev) - Beautiful icons
- [PHP Community](https://www.php.net) - Excellent documentation
- [Stack Overflow](https://stackoverflow.com) - For debugging help 😄

---

## 📞 Support

Need help?

- 🐛 **Bug Reports:** [Open an issue](https://github.com/yourusername/simple-library-app/issues)
- 💡 **Feature Requests:** [Discussions](https://github.com/yourusername/simple-library-app/discussions)
- 📧 **Email:** your-email@example.com

---

## ⭐ Star This Repo!

If this project helps you, give it a ⭐!

<div align="center">

**Made with ❤️ and ☕ by Al-Ghani Desta Setyawan**

*Happy Coding! 🚀📚*

</div>
