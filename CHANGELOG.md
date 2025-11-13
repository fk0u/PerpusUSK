# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

---

## [1.0.0] - 2025-11-12

### 🎉 Initial Release

#### ✨ Added - Core Features
- **Dual Role System** (Petugas & Pengunjung)
- **Authentication System** (Login, Register, Logout)
- **Book Management** (CRUD operations)
- **Book Copy Management** (Inventory tracking)
- **Loan Management** (Request, Approve, Reject, Return)
- **User Management** (Edit roles, Delete users)
- **Dashboard** for both roles with real-time statistics
- **Book Catalog** with search & filter
- **Loan History** with status tracking

#### 🎨 Added - Modern UI/UX
- **Gradient Cards** throughout the application
- **Modal System** with backdrop blur
- **Responsive Design** (mobile-first approach)
- **DataTables** integration for sortable tables
- **FontAwesome 6.5.1** icon library
- **Tailwind CSS 3.x** styling framework
- **Smooth Animations** & transitions

#### 🔐 Added - Security Features
- **CSRF Protection** on all forms
- **Password Hashing** with bcrypt
- **SQL Injection Prevention** via prepared statements
- **XSS Prevention** with sanitize() wrapper
- **Session Security** with regeneration
- **Role-Based Access Control**

#### 📄 Added - Pages (Petugas)
- `dashboard_petugas.php` - Modern dashboard with 6 gradient cards
- `book_crud.php` - Book CRUD with dual forms & DataTable
- `kelola_peminjaman.php` - Loan management with modals
- `inventory.php` - Inventory management with status tracking
- `users.php` - User management with edit/delete modals

#### 📄 Added - Pages (Pengunjung)
- `dashboard_pengunjung.php` - Personal dashboard
- `catalog.php` - Book catalog with filters
- `history_pengunjung.php` - Loan history with cancel feature

#### 🛠️ Added - Technical
- **Service Layer Pattern** for business logic
- **Repository Pattern** for data access
- **Frontend Components** system
- **Database Migration** script
- **Demo Data Seeder** script

### 🚀 Highlights

#### Dashboard Petugas
- 6 Gradient statistics cards (Pending, Active, Overdue, Fines, Books, Stock)
- Recent requests section (5 latest)
- Recent books section (5 latest)
- Quick actions grid (8 navigation cards)

#### Kelola Peminjaman
- 6 Filter buttons (All, Pending, Approved, Overdue, Returned, Rejected)
- Approve modal with auto due date calculation
- Reject modal with notes field
- Return modal with auto-calculate fine (Rp 1.000/hari)
- **Detail modal** with complete loan timeline 👈 NEW!

#### History Pengunjung
- Modern card layout with gradients
- Status badges (Pending, Approved, Overdue, Returned, Rejected)
- Countdown timer for active loans
- Cancel request feature for pending status
- Detail modal with loan information

#### User Management
- 4 Statistics cards (Total, Petugas, Pengunjung, Active)
- Avatar circles with initials
- Role badges (Blue for Petugas, Green for Pengunjung)
- Edit role modal
- Delete confirmation modal

---

## [Unreleased] - Coming Soon

### 🚧 In Progress
- [ ] **Master Data Management** (merge categories.php + racks.php)
- [ ] **Settings Page** for staff configuration
- [ ] **Reports & Analytics** with Chart.js

### 💡 Planned
- [ ] Dark Mode support
- [ ] Email Notifications for due date reminders
- [ ] Book Reservations system
- [ ] QR Code for book copies
- [ ] Barcode Scanner integration
- [ ] Export Reports (PDF/Excel)
- [ ] Multi-language support
- [ ] PWA (Progressive Web App)
- [ ] REST API for mobile apps
- [ ] Advanced Search with filters
- [ ] Book Reviews & ratings
- [ ] Reading Progress tracker

---

## Version History

### Version Numbering
- **MAJOR** version (X.0.0) - Incompatible API changes
- **MINOR** version (0.X.0) - New features, backwards compatible
- **PATCH** version (0.0.X) - Bug fixes, backwards compatible

### Status Badges
- ✅ **Completed** - Feature fully implemented & tested
- 🚧 **In Progress** - Currently being developed
- 💡 **Planned** - Scheduled for future release
- 🐛 **Bug Fix** - Fixes an existing issue
- 🔒 **Security** - Security improvement

---

## Upgrade Guide

### From 0.x to 1.0
This is the initial release, no upgrade needed.

---

## Contributors

- **Al-Ghani Desta Setyawan** - Initial work & main developer

---

## Links

- [Repository](https://github.com/yourusername/simple-library-app)
- [Issues](https://github.com/yourusername/simple-library-app/issues)
- [Pull Requests](https://github.com/yourusername/simple-library-app/pulls)
- [Documentation](docs/)

---

**Note:** For detailed commit history, see [GitHub Commits](https://github.com/yourusername/simple-library-app/commits/main)
