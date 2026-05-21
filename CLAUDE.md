# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

**NEU Library Visitor Log System** — A PHP-based CRUD application for tracking student/employee library visits at New Era University. Features QR code scanning, Google OAuth, admin dashboards, visitor logging, and comprehensive reporting with PDF/Excel export.

## Development Environment

- **Platform**: Windows with Laragon (Apache + MySQL)
- **Server**: Apache (typically `http://localhost:3000` or `http://neulibraryvisitlogs.page.gd`)
- **Database**: MySQL (local: `librarylogs`, user: `root`, password: empty)
- **Language**: PHP 7.4+
- **Frontend**: Bootstrap 5.3, HTML5 (vanilla JS, no framework)
- **Access Database**: 
  - **Local**: `localhost` (192.168.x.x or 127.0.0.1)
  - **Production**: InfinityFree (if deployed)

## Key Directories

```
├── index.php                    # Main entry page (QR scanning + manual login)
├── admin_dashboard/            # Admin-only functionality
│   ├── index.php              # Main dashboard
│   ├── login.php              # Admin login
│   ├── user_management.php    # Add/edit/delete users
│   ├── visitor_history.php    # View visitor logs with filtering
│   ├── stats.php              # Statistics & reports
│   ├── blocklist.php          # Manage blocklist
│   └── reports.php            # Generate PDF/Excel exports
├── entrynavpages/             # Public visitor entry flows
│   ├── VisitorEntryForm.php   # Collect visit reason after ID verification
│   ├── process_entry.php      # Save visitor log to database
│   ├── google_callback.php    # OAuth callback handler
│   ├── qrmaker.php            # Generate personal QR codes
│   ├── help.php               # Help & support page
│   └── send_report.php        # Submit problem reports
├── includes/                   # Shared utilities
│   ├── db_connect.php         # Database connection (auto-selects local/prod)
│   ├── csrf.php               # CSRF token generation & validation
│   ├── profile_image.php      # Avatar fallback logic
│   └── google_oauth.php       # Google OAuth configuration
├── SQL FILES/
│   ├── sqltable.sql           # Database schema
│   └── librarylogs.sql        # Initial data/setup
├── profilepictures/           # User avatars (admin/, student/)
├── assets/                     # Images, sounds, styling
└── USER DETAILS/              # CSV/PDF user lists (educational reference)
```

## Database Schema

**Core Tables:**
- `departments` — Department IDs (e.g., "CS", "ENG")
- `students` — Student profiles (ID starts at 2600001)
- `employees` — Faculty/Admin accounts (ID starts at 2610001)
- `history_logs` — Visitor check-in records (date, time, reason)
- `problem_reports` — User-submitted issue reports

**Key Fields:**
- `status` ENUM('Active', 'Blocked') — Controls library access
- `block_reason` TEXT — Reason for blocking (displays in modals)
- `date_blocked` DATETIME — When block was applied
- Timestamps: Philippines timezone (`+08:00`)

## Common Commands

### Start Development
```bash
# Laragon: Start Apache + MySQL via Laragon UI
# Then access: http://localhost/crud or http://neulibraryvisitlogs.page.gd
```

### Database Setup
```bash
# Import schema (first time setup)
mysql -u root librarylogs < "SQL FILES/sqltable.sql"

# Reset to initial state
mysql -u root librarylogs < "SQL FILES/librarylogs.sql"

# Access database directly
mysql -u root -e "USE librarylogs; SELECT COUNT(*) FROM history_logs;"
```

### View & Test Entry System
- **QR Entry**: Navigate to `index.php`, use QR scanner
- **Manual Entry**: ID (7 digits) or email (user@neu.edu.ph)
- **OAuth**: Google login flow with callback
- **Success**: Displays visitor confirmation modal, auto-closes after 30s

### Admin Dashboard Access
- **URL**: `admin_dashboard/login.php`
- **Credentials**: Email/ID + password (stored in `employees` table)
- **Features**: User mgmt, visitor logs, stats, blocklist, reports

### Generate Test Reports
- Stats Dashboard: `/admin_dashboard/stats.php` (charts, summaries)
- Visitor History: `/admin_dashboard/visitor_history.php` (filterable by dept/date)
- Export: PDF/Excel buttons on reports page

## Architecture & Key Flows

### Entry Flow (Visitor Check-in)
1. **index.php** — User scans QR or enters ID/email
   - Validates: not blocked, haven't logged in today
   - Session: stores `$_SESSION['user_id']`
2. **VisitorEntryForm.php** — Collect visit reason (dropdown/textarea)
3. **process_entry.php** — Insert record to `history_logs`, redirect to success
4. **Success modal** — Shows confirmation with photo + details, auto-closes

### Admin Flow
1. **login.php** — Authenticates against `employees.password` (plain-text)
   - Sets `$_SESSION['admin_logged_in']`, `$_SESSION['emplID']`
2. **index.php** — Dashboard with nav tabs (Users, History, Stats, Blocklist, Reports)
3. **Each tab** — AJAX fetches data via `fetch_*.php` endpoints
   - `fetch_user_details.php` — Paginated user list
   - `fetch_logs.php` — Visitor history with filters
   - `fetch_stats.php` — Chart data (daily/weekly/dept breakdowns)

### Google OAuth Flow
- **google_oauth.php** — Credentials & library setup
- **google_login.php** — Redirects to Google consent screen
- **google_callback.php** — Exchanges code for token, checks domain, creates/updates user record, logs entry

### QR Code Generation
- **qrmaker.php** — Generates personal QR (student/employee ID) using embedded library
- Downloadable PNG for physical pass

## Security Features

1. **CSRF Protection** — `includes/csrf.php` validates all POST requests
   - Token: `bin2hex(random_bytes(32))` per session
   - Usage: add `<?php echo csrf_token(); ?>` to form, validate with `csrf_require()`

2. **Session Security**
   - `session_regenerate_id(true)` on admin login
   - No HTTPS enforcement (local env) but handles private IPs correctly

3. **Access Control**
   - Blocklist check before every entry attempt
   - Admin approval flag for new admin accounts
   - Role-based navigation (Student vs Faculty/Admin)

4. **Input Validation**
   - Email domain: must end in `@neu.edu.ph`
   - ID format: exactly 7 digits
   - QR format: must be 7-digit ID
   - htmlspecialchars() for output escaping

## Common Development Tasks

### Add a New Admin Feature
1. Create `.php` file in `admin_dashboard/`
2. Check session: `if (!isset($_SESSION['admin_logged_in'])) { header("Location: login.php"); exit(); }`
3. Add CSRF protection: include `requires_once '../includes/csrf.php';` and call `csrf_require()` for POST
4. Add nav link to `index.php` (`<a href="...">` in the sidebar)

### Modify Visitor Entry Fields
- Edit `VisitorEntryForm.php` (HTML form)
- Update `process_entry.php` (INSERT logic)
- Update `history_logs` table schema if adding new columns

### Add Blocking/Unblocking Logic
- Blocklist management: `admin_dashboard/blocklist.php`
- Toggle function: `admin_dashboard/toggle_status.php` (AJAX POST)
- Always set `block_reason` when blocking for transparency

### Export Data to PDF/Excel
- Used library: `fpdf` (comments reference it, check `admin_dashboard/reports.php`)
- Setup: Export buttons call `fetch_*_export.php` endpoints (check if exists)

## Database Connection Notes

The `db_connect.php` **auto-selects** database based on network:
- **Private IP** (192.168.x.x, 10.x.x.x, 127.0.0.1) → Local MySQL (`localhost`, `root`, empty password, `librarylogs`)
- **Public IP** → InfinityFree cloud (`sql210.infinityfree.com`, `if0_...`, `neulibrary`)

This means **no code changes needed** when moving between local and production; detection is automatic.

## Session & Authentication

- **Visitor**: `$_SESSION['user_id']` (student/employee ID, one entry per day)
- **Admin**: `$_SESSION['admin_logged_in']` (flag), `$_SESSION['emplID']`, `$_SESSION['admin_name']`
- **OAuth Temp**: Stores Google token in session during callback
- **Welcome Flag**: `$_SESSION['show_welcome']` for first-time admin welcome modal

Always call `session_start()` at top of every PHP file (before any output).

## Performance & Optimization

- **QR Scanner**: Uses `html5-qrcode` library; auto-detects camera on mobile (rear > front)
- **Charts**: Stats page uses Chart.js (CDN link in `stats.php`)
- **Slideshow**: Auto-advances every 5s, manual dots navigation
- **Modal Auto-close**: Success confirmation auto-closes after 30s
- **Real-time Clock**: Updates every 1s on entry page

## Testing Credentials

**Pre-loaded Users** (from CSV imports):
- **Student**: ID `2600001`, Email `student@neu.edu.ph`
- **Admin**: ID `2610001`, Email `jcesperanza@neu.edu.ph`, Password `admin123`
- **Blocked User**: Demo user for testing access denial flow

**QR Code Test**: Use "SIR JERRY QR CODE PASS.png" or generate new via `qrmaker.php`

## Debugging Tips

1. **Session Issues**: Clear browser cookies and restart Apache
2. **Database Connection**: Check `$conn->connect_error` in `db_connect.php`
3. **QR Scanner**: Check browser console for permissions errors; ensure HTTPS or localhost
4. **OAuth Errors**: Verify Google credentials in `includes/google_oauth.php` match dev environment
5. **Modal Not Showing**: Check `show_error_modal` flag set in PHP; browser console for JS errors
6. **Timezone Mismatch**: Ensure MySQL query uses `SET time_zone = '+08:00'` (auto-done in db_connect.php)

## File Organization Notes

- PHP includes **must be relative paths** (e.g., `require_once '../includes/db_connect.php'` from admin_dashboard/)
- Images use fallback: profile pic → UI avatars placeholder if missing
- QR codes store as `.png` or `.webp` in `profilepictures/`
- Styling is **inline** in PHP files (no separate CSS files); uses Bootstrap CDN
- JavaScript is **inline** in PHP files (no separate JS files); vanilla JS with no dependencies

## Known Limitations & Quirks

- Passwords stored in **plain text** (not hashed); design choice for educational project
- Only **one check-in per day** per visitor (hard constraint)
- **Admin approval required** before new admin accounts can log in
- **No rate limiting** on QR scans (security consideration for production)
- **No email notifications** (all statuses via browser modals)
- **Google OAuth domain** restricted to `@neu.edu.ph` emails
