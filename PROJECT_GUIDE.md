# Gym Management System - College Project Guide & Viva Handbook

> **Project Name:** Iron District Gym Management System  
> **Course:** Bachelor of Computer Applications (BCA) / B.Sc. IT / MCA  
> **Core Technologies:** PHP 8.x, MySQL / MariaDB, Apache (XAMPP), Bootstrap 5, FontAwesome 6, Chart.js  
> **Architecture:** Modular MVC-inspired Procedural & Object-Oriented PHP Architecture  

---

## Table of Contents
1. [Project Overview & System Architecture](#1-project-overview--system-architecture)
2. [Workspace Directory & File Mapping](#2-workspace-directory--file-mapping)
3. [Lifecycle of a Web Request (Client to Database)](#3-lifecycle-of-a-web-request-client-to-database)
4. [Database Schema & Entity Relationships (ERD)](#4-database-schema--entity-relationships-erd)
5. [The 4 Core Functional Modules](#5-the-4-core-functional-modules)
   - [Module 1: Membership Management](#module-1-membership-management)
   - [Module 2: Attendance Tracking](#module-2-attendance-tracking)
   - [Module 3: Fee Collection & Invoicing](#module-3-fee-collection--invoicing)
   - [Module 4: Dashboard & Analytical Reports](#module-4-dashboard--analytical-reports)
6. [Security & Web Development Best Practices](#6-security--web-development-best-practices)
7. [Top 20 College Viva Questions & Model Answers](#7-top-20-college-viva-questions--model-answers)
8. [Viva Presentation Tips for External Examinations](#8-viva-presentation-tips-for-external-examinations)

---

## 1. Project Overview & System Architecture

The **Iron District Gym Management System** is a complete, web-based management portal designed to streamline gym operations. It replaces error-prone paper registers and fragmented spreadsheets with a secure, centralized relational database.

### System User Roles (Multi-Role RBAC):
1. **Gym Administrator (`admin`):** Full control over membership subscriptions, member profiles, trainer assignments, attendance logging, financial invoices, and analytical revenue reports.
2. **Gym Member (`member`):** Dedicated self-service portal to check subscription expiry, view daily attendance history, review payment receipts, see assigned trainer details, and renew memberships online.
3. **Fitness Trainer (`trainer`):** Dedicated portal to monitor assigned trainees, review member fitness goals, and inspect attendance consistency.
4. **Public Visitors:** High-converting landing pages presenting the gym philosophy, facilities, coaching staff, and subscription pricing.

---

## 2. Workspace Directory & File Mapping

The project follows a clean, modular structure where configuration, business logic, templates, and presentation layers are separated.

```
g:/gym_management/
├── admin/                      # Administrator Back-Office Modules
│   ├── dashboard.php           # Admin control center with KPI metric cards & alerts
│   ├── attendance/
│   │   └── attendance.php      # Daily check-in logger, status filter & history table
│   ├── payments/
│   │   ├── payments_list.php   # Payment ledger with search & month filtering
│   │   ├── add_payment.php     # Manual fee collection & subscription renewal
│   │   ├── edit_payment.php    # Update transaction details & method
│   │   ├── delete_payment.php  # Secure removal with ACID transaction rollback
│   │   └── view_payment.php    # Printable invoice receipt with @media print CSS
│   ├── plans/
│   │   ├── plans_list.php      # Directory of membership packages
│   │   ├── add_plan.php        # Create subscription tiers (Monthly, Annual, etc.)
│   │   ├── edit_plan.php       # Update pricing and durations
│   │   └── delete_plan.php     # Safe plan deletion with foreign key guards
│   └── reports/
│       └── reports.php         # Analytics dashboard with Chart.js visualization
│
├── auth/                       # Authentication & Session Handlers
│   ├── login.php               # Multi-role single login portal (Admin, Member, Trainer)
│   └── logout.php              # Session destruction and cookie cleanup
│
├── config/                     # Core Configuration
│   └── database.php            # Centralized MySQLi connection & auto-table migration
│
├── includes/                   # Reusable Modular Layout Components
│   ├── header.php              # Shared HTML5 <head>, Bootstrap 5, FontAwesome, navigation
│   ├── sidebar.php             # Shared responsive admin sidebar with active link highlights
│   ├── footer.php              # Shared footer scripts and closing </body></html> tags
│   └── functions.php           # Global helper library (e(), showAlert(), renderAlert(), auth)
│
├── members/                    # Member CRUD & Member Self-Service Portal
│   ├── members_list.php        # Searchable member table with status badges
│   ├── add_member.php          # Admin registration form with auto-formatted MEM0001 codes
│   ├── edit_member.php         # Admin update form with duplicate check exclusion
│   ├── view_member.php         # Comprehensive member dossier (Profile, Plan, Attendance, Payments)
│   ├── delete_member.php       # Cascading delete handler with integrity checks
│   ├── member_dashboard.php    # Member portal home with subscription timer & stats
│   ├── purchase_membership.php # Member plan selection screen
│   ├── add_payment.php         # Member demo payment checkout & atomic activation
│   ├── edit_profile.php        # Member self-service profile editor
│   └── change_password.php     # Secure password change with bcrypt verification
│
├── trainers/                   # Trainer CRUD & Trainer Portal
│   ├── trainer_list.php        # Trainer directory with assignment metrics
│   ├── add_trainer.php         # Register coach with auto-formatted TRN0001 code
│   ├── edit_trainer.php        # Update coach specialization and bio
│   ├── allot_trainer.php       # Assign a personal coach to a gym member
│   ├── delete_trainer.php      # Secure coach removal
│   └── trainer_dashboard.php   # Coach view of assigned trainees & progress
│
├── public/                     # Public-Facing Marketing Website
│   ├── index.php               # Hero landing page
│   ├── about.php               # Gym philosophy and story
│   ├── coaches.php             # Trainer roster pulled dynamically from database
│   ├── pricing.php             # Membership packages pulled dynamically from database
│   ├── training.php            # Workout facilities and programs
│   └── contact.php            # Gym location and contact desk
│
├── assets/                     # Static Assets
│   ├── css/style.css           # Custom Iron District dark-red theme stylesheet
│   └── images/                 # Hero banners and background assets
│
├── index.php                   # Root entry point (auto-routes to public/index.php)
└── PROJECT_GUIDE.md            # Comprehensive College Viva Guide (This Document)
```

---

## 3. Lifecycle of a Web Request (Client to Database)

During your viva, examiners frequently ask: *"What happens when a user clicks a button or submits a form in your project?"*

Here is the exact step-by-step lifecycle:

```mermaid
sequenceDiagram
    autonumber
    actor User as Client (Browser)
    participant Apache as Apache Web Server (XAMPP)
    participant PHP as PHP Engine (PHP 8.x)
    participant Session as Server Session Storage
    participant DB as MySQL Database (InnoDB)

    User->>Apache: 1. HTTP POST Request (Form Data + PHPSESSID Cookie)
    Apache->>PHP: 2. Forwards request to target PHP file (e.g. add_payment.php)
    PHP->>Session: 3. session_start() reads and decrypts user session
    Session-->>PHP: 4. Returns $_SESSION['loggedin'], role, user_id
    Note over PHP: 5. Auth Guard Check: isAdmin() or isMember()
    Note over PHP: 6. Input Sanitization & Validation (trim, filter_var)
    PHP->>DB: 7. Prepared Statement: $link->prepare() + $stmt->bind_param()
    DB-->>PHP: 8. Query Result Set / Insert ID returned
    Note over PHP: 9. Flash Message set: showAlert('success', ...)
    PHP-->>User: 10. HTTP 302 Redirect (Location: dashboard.php)
    User->>Apache: 11. HTTP GET Request for dashboard.php
    Apache->>PHP: 12. Executes dashboard.php
    PHP->>PHP: 13. renderAlert() injects HTML alert banner
    PHP-->>User: 14. HTTP 200 OK with complete rendered HTML/Bootstrap UI
```

### Detailed Breakdown of the Steps:
1. **Client Action:** The user fills out an HTML form (e.g., Adding a Member) and clicks submit. The browser packages inputs into an `HTTP POST` payload and transmits it to Apache along with the browser's cookie header (`Cookie: PHPSESSID=...`).
2. **Web Server Handoff:** Apache receives the request on port 80/443, identifies the `.php` extension, and delegates processing to the `mod_php` execution engine.
3. **Session Rehydration:** `session_start()` executes. PHP locates the corresponding session file on the server (`sess_<PHPSESSID>`), unpacks the serialized data, and populates the superglobal `$_SESSION` array.
4. **Access Control:** The script invokes authorization helpers (e.g., `isAdmin()`). If the session lacks valid credentials, PHP immediately issues a 302 redirect header to `auth/login.php` and exits.
5. **Sanitization & Validation:** The script trims whitespace, converts emails to lowercase, and validates formats using `filter_var(..., FILTER_VALIDATE_EMAIL)` and regular expressions.
6. **Prepared Statement Execution:** SQL queries are sent using MySQLi prepared statements. The query structure is compiled first, and user parameters are bound separately as typed variables (`s` for string, `i` for integer, `d` for double).
7. **Flash Alert & Redirection:** Upon success, a user-friendly alert is stored in `$_SESSION['flash_alert']`, and `header("Location: ...")` instructs the browser to redirect.
8. **Page Render:** The target page includes `header.php`, `sidebar.php`, calls `renderAlert()` to display the alert, outputs data escaped with `e()` (XSS protection), and appends `footer.php`.

---

## 4. Database Schema & Entity Relationships (ERD)

The database `gym_management` is designed in Third Normal Form (3NF) to eliminate data redundancy and preserve referential integrity.

```mermaid
erDiagram
    MEMBERSHIP_PLANS ||--o{ MEMBERS : "subscribes to"
    MEMBERSHIP_PLANS ||--o{ PAYMENTS : "billed for"
    TRAINERS ||--o{ MEMBERS : "trains / coaches"
    MEMBERS ||--o{ PAYMENTS : "makes"
    MEMBERS ||--o{ ATTENDANCE : "logs"
    ADMINS {
        int admin_id PK
        varchar username UK
        varchar password
        varchar name
        varchar email
    }
    MEMBERSHIP_PLANS {
        int plan_id PK
        varchar plan_name
        varchar duration_type
        int duration_days
        decimal price
        enum status
    }
    TRAINERS {
        int trainer_id PK
        varchar trainer_code UK
        varchar full_name
        varchar specialization
        varchar phone
        varchar email
        varchar password
        enum status
    }
    MEMBERS {
        int member_id PK
        varchar member_code UK
        varchar full_name
        varchar gender
        date dob
        varchar phone
        varchar email
        text address
        varchar emergency_contact
        date join_date
        int plan_id FK
        date membership_start
        date membership_end
        enum status
        int trainer_id FK
        varchar password
    }
    PAYMENTS {
        int payment_id PK
        varchar receipt_no UK
        int member_id FK
        int plan_id FK
        decimal amount
        decimal discount
        decimal tax
        decimal final_amount
        varchar payment_method
        varchar transaction_id
        date payment_date
    }
    ATTENDANCE {
        int attendance_id PK
        int member_id FK
        date attendance_date
        time attendance_time
        enum status
    }
```

### Table Dictionary:
1. **`admins`**: Stores administrative credentials with bcrypt-hashed passwords.
2. **`membership_plans`**: Master catalog of subscription tiers (Monthly, Quarterly, Annual) including day counts and pricing.
3. **`trainers`**: Fitness coaches with professional specializations, contact information, and allotted member tracking.
4. **`members`**: Core entity storing personal demographics, unique `member_code` (e.g. `MEM0001`), current subscription dates, assigned trainer, and portal credentials.
5. **`payments`**: Financial ledger capturing every invoice, discount, tax, receipt number (`REC000001`), and payment method.
6. **`attendance`**: Daily check-in log recording timestamps and 'Present'/'Absent' attendance status per member.

---

## 5. The 4 Core Functional Modules

### Module 1: Membership Management
- **Key Files:** `members/members_list.php`, `members/add_member.php`, `members/edit_member.php`, `members/view_member.php`, `members/delete_member.php`
- **What it accomplishes:**
  - Facilitates member onboarding by generating sequential, human-friendly account IDs (`MEM0001`, `MEM0002`).
  - Pre-validates duplicate phone numbers and emails to guarantee account uniqueness.
  - Links members to active subscription plans and computes expiration dates (`membership_end = membership_start + duration_days`).
  - Automatically updates member account status (`Active`, `Expired`, `Inactive`) based on the current calendar date.

### Module 2: Attendance Tracking
- **Key Files:** `admin/attendance/attendance.php`, `members/member_dashboard.php`
- **What it accomplishes:**
  - Enables front-desk staff to mark daily member check-ins with exact time stamps (`CURRENT_TIME`).
  - Prevents duplicate attendance logging for the same member on the same date via unique composite indexing.
  - Provides date filtering so administrators can inspect historical attendance patterns.
  - Feeds the member portal so members can review their total workouts completed.

### Module 3: Fee Collection & Invoicing
- **Key Files:** `admin/payments/payments_list.php`, `admin/payments/add_payment.php`, `admin/payments/view_payment.php`, `members/add_payment.php`
- **What it accomplishes:**
  - Manages fee collection with calculations for base amount, discounts, and applicable taxes.
  - Uses **ACID Transactions** (`begin_transaction`, `commit`, `rollback`) ensuring financial ledger insertions and subscription activation occur as an indivisible atomic unit.
  - Generates official computer-formatted invoices (`REC000001`) with printable styling (`@media print`).

### Module 4: Dashboard & Analytical Reports
- **Key Files:** `admin/dashboard.php`, `admin/reports/reports.php`
- **What it accomplishes:**
  - Displays high-level Key Performance Indicators (KPIs): Total Members, Active Members, Expired Subscriptions, and Monthly Revenue.
  - Generates visual analytics via Chart.js, rendering:
    - Monthly revenue bar charts (`SUM(final_amount)` grouped by `DATE_FORMAT(payment_date, '%Y-%m')`).
    - Attendance volume line charts (`COUNT(*)` grouped by check-in date).
    - Membership plan distribution doughnut charts.

---

## 6. Security & Web Development Best Practices

Examiners will look closely at how secure your project is against common web vulnerabilities. This project incorporates standard defense-in-depth protections:

| Security Threat | Attack Scenario | Project Defense Implementation |
|---|---|---|
| **SQL Injection (SQLi)** | Attacker enters `' OR '1'='1` in login fields to bypass authentication. | **Prepared Statements**: All inputs are bound via `$stmt->bind_param()`, separating SQL logic from data literals. |
| **Cross-Site Scripting (XSS)** | Attacker enters `<script>alert('hack')</script>` in a name or address field to steal cookies. | **HTML Entity Encoding**: All dynamic outputs are wrapped in `e()` / `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`. |
| **Password Compromise** | Database is leaked; attacker sees user passwords. | **Bcrypt Hashing**: Uses `password_hash(..., PASSWORD_BCRYPT)` with automatic cryptographic salts. No plaintext passwords exist. |
| **Session Fixation** | Attacker traps victim into using a known session ID. | **Session ID Regeneration**: `session_regenerate_id(true)` is executed immediately upon successful login. |
| **Cross-Site Request Forgery (CSRF)** | Third-party website triggers an unauthorized checkout or delete action. | **Anti-CSRF Tokens**: Form submissions require random cryptographic session tokens verified with `hash_equals()`. |

---

## 7. Top 20 College Viva Questions & Model Answers

These 20 questions represent the most common questions asked by university external examiners during BCA, B.Sc. IT, and MCA practical viva exams.

---

### Q1: Why did you use Prepared Statements instead of direct SQL concatenation?
> **Model Answer:**  
> Direct SQL concatenation merges user input directly into the query string, allowing attackers to inject malicious SQL syntax (SQL Injection). Prepared statements solve this by compiling the SQL structure first on the database server. User input is transmitted separately as bound parameters (`bind_param`), which the database treats strictly as data values, completely neutralizing injection attempts.

---

### Q2: What is the difference between `$_GET` and `$_POST`? When do you use each?
> **Model Answer:**  
> - `$_GET` appends form parameters directly to the URL query string (e.g. `page.php?id=5`). It has character length limitations, is cached by browsers, and exposes parameters in browser history. It is used for idempotent operations like searching, filtering, or viewing records.  
> - `$_POST` transmits parameters inside the HTTP request body. It does not display data in the URL, has virtually no size limit, and supports file uploads (`multipart/form-data`). It is mandatory for state-altering actions such as login, password changes, registrations, and payments.

---

### Q3: What is the difference between a Session and a Cookie?
> **Model Answer:**  
> - A **Cookie** is stored on the client's browser as a small text file (up to 4KB). It is sent to the server with every HTTP request. Because it resides on the client machine, it can be inspected and manipulated by the user.  
> - A **Session** stores data on the server side (in temporary files or memory). The client is only given a unique session identifier cookie (`PHPSESSID`). Sessions are more secure for sensitive data like login status and user IDs because the client cannot modify server session contents.

---

### Q4: How does `session_start()` work behind the scenes?
> **Model Answer:**  
> When `session_start()` is called:
> 1. PHP checks if a cookie named `PHPSESSID` was sent in the HTTP request headers.
> 2. If present, PHP finds the corresponding session file on the server (`/tmp/sess_<id>` or `C:\xampp\tmp\sess_<id>`) and unpacks the variables into `$_SESSION`.
> 3. If absent or invalid, PHP generates a new cryptographically random 32-character session ID and sends a `Set-Cookie: PHPSESSID=...` header back to the browser.

---

### Q5: Why did you call `session_regenerate_id(true)` during authentication in `login.php`?
> **Model Answer:**  
> To protect against **Session Fixation attacks**. In a session fixation attack, an attacker forces a victim to use a known session ID before authenticating. By calling `session_regenerate_id(true)` right after verifying credentials, PHP creates a brand new session identifier and deletes the old unauthenticated session file, preventing the attacker from hijacking the post-login session.

---

### Q6: What is the difference between Password Hashing and Encryption?
> **Model Answer:**  
> - **Encryption** is a two-way function (reversible). Encrypted ciphertext can be decrypted back into plaintext using a secret key.  
> - **Hashing** is a one-way mathematical function (irreversible). Plaintext cannot be computed from the hash. In our project, we hash passwords using Bcrypt (`password_hash`). When a user logs in, we hash their input and compare it to the stored hash using `password_verify()`. Even if the database is leaked, the plaintext passwords cannot be reversed.

---

### Q7: What is a Salt in password hashing, and why is it important?
> **Model Answer:**  
> A salt is a random sequence of bits added to a password before hashing. It prevents attackers from using precomputed **Rainbow Tables** to crack passwords. Furthermore, if two users have identical passwords (e.g. `Password123`), unique random salts ensure that their resulting database hashes are completely different. In PHP, `password_hash()` generates a cryptographically secure salt automatically and embeds it within the resulting 60-character bcrypt string.

---

### Q8: What is Cross-Site Scripting (XSS), and how did you prevent it?
> **Model Answer:**  
> XSS occurs when malicious JavaScript entered into a form field (such as a member's address or name) is rendered by the browser without sanitization, allowing attackers to execute scripts and steal session cookies. We prevent XSS using our centralized helper `e()` which calls `htmlspecialchars($data, ENT_QUOTES, 'UTF-8')`. This converts dangerous characters like `<` and `>` into harmless HTML entities (`&lt;` and `&gt;`), rendering them as text instead of executable code.

---

### Q9: What is CSRF, and how does your project defend against it?
> **Model Answer:**  
> **Cross-Site Request Forgery (CSRF)** tricks an authenticated user's browser into executing an unauthorized action on a trusted website (such as submitting an invisible form to process a payment). We prevent CSRF by generating a random token stored in `$_SESSION['csrf_token']` and embedding it inside forms as a hidden field. When the form is submitted, the server compares the submitted token with the session token using `hash_equals()`. Third-party websites cannot read this token due to the browser's Same-Origin Policy.

---

### Q10: Explain Database Normalization and how it is applied to your project.
> **Model Answer:**  
> Database Normalization is the process of organizing database tables to minimize data redundancy and avoid insertion, update, and deletion anomalies.
> - **1NF (First Normal Form):** Every column contains atomic (indivisible) values and each row is unique with a Primary Key. (e.g., `members` table separates `first_name`/`full_name`, `email`, `phone`).
> - **2NF (Second Normal Form):** Table is in 1NF and all non-key columns depend on the entire Primary Key. (e.g., Plan details like `price` and `duration_days` are moved to a dedicated `membership_plans` table rather than repeated on every member row).
> - **3NF (Third Normal Form):** Table is in 2NF and has no transitive dependencies (non-key columns do not depend on other non-key columns). In `payments`, we store `plan_id` and `final_amount`, but do not duplicate plan descriptions or member addresses.

---

### Q11: What is an ACID Transaction in MySQL? How did you use it?
> **Model Answer:**  
> ACID represents the four properties that guarantee reliable database processing:
> - **Atomicity:** All operations in a transaction succeed together or fail together.
> - **Consistency:** The database transitions from one valid state to another, maintaining constraints.
> - **Isolation:** Concurrent transactions execute without interfering with one another.
> - **Durability:** Committed transactions persist permanently, even through server power outages.  
> 
> In `admin/payments/add_payment.php` and `members/add_payment.php`, we use:
> ```php
> $link->begin_transaction();
> // 1. INSERT into payments table
> // 2. UPDATE members table (status = 'Active')
> $link->commit();
> ```
> If inserting the payment succeeds but updating the member fails, `rollback()` is triggered in the `catch` block, ensuring no orphan payment records exist without active memberships.

---

### Q12: What is the difference between `INNER JOIN` and `LEFT JOIN`? Give an example from your project.
> **Model Answer:**  
> - `INNER JOIN` returns only the rows that have matching values in both tables. Example: in `view_payment.php`, we `INNER JOIN payments` with `members` because an invoice must always belong to an existing member.
> - `LEFT JOIN` returns all rows from the left table, along with matching rows from the right table. If no match exists, NULL values are returned for the right table columns. Example: in `members/members_list.php`, we use `LEFT JOIN membership_plans` and `LEFT JOIN trainers` because a newly registered member might not yet be assigned a plan or a trainer.

---

### Q13: What is the difference between `require`, `require_once`, `include`, and `include_once` in PHP?
> **Model Answer:**  
> - `include`: Includes and evaluates the specified file. If the file is missing, PHP issues a non-fatal warning (`E_WARNING`) and execution continues.
> - `require`: Same as `include`, but if the file is missing, PHP issues a fatal error (`E_COMPILE_ERROR`) and halts execution immediately.
> - `include_once` / `require_once`: Ensures the file is loaded only once across the entire request, preventing fatal duplicate function declaration or class definition errors. We use `require_once` for `config/database.php` and `includes/functions.php`.

---

### Q14: What is the significance of `header("Location: ...")` and why is `exit` written right after it?
> **Model Answer:**  
> `header("Location: URL")` sends an `HTTP 302 Found` redirect header to the client browser, instructing it to navigate to a new page. It is crucial to call `exit` or `die()` immediately after `header(...)` because PHP scripts continue executing subsequent lines of code on the server even after sending the header. Without `exit`, code execution would continue, potentially executing unauthorized operations or leaking private data.

---

### Q15: Why is the database connection centralized in `config/database.php` instead of being written on every page?
> **Model Answer:**  
> Centralizing the database connection adheres to the **DRY (Don't Repeat Yourself)** principle and improves maintainability. If database credentials change (e.g. moving from `localhost` to a live production database or changing MySQL passwords), we only update one single file (`database.php`) instead of modifying dozens of individual PHP scripts. It also guarantees consistent configuration, such as setting character encoding to `utf8mb4`.

---

### Q16: How does CSS `@media print` work in `view_payment.php`?
> **Model Answer:**  
> A `@media print` query in CSS applies rules only when the document is being printed or exported to PDF. In `view_payment.php`, we use:
> ```css
> @media print {
>     body { background: #ffffff; color: #000000; }
>     .no-print { display: none !important; }
> }
> ```
> This hides non-printable elements like navigation bars and the "Print" button while formatting the invoice cleanly on standard A4 paper.

---

### Q17: What is the difference between MySQLi and PDO? Why did you choose MySQLi?
> **Model Answer:**  
> - **PDO (PHP Data Objects):** Database-agnostic abstraction layer that works with 12 different database drivers (MySQL, PostgreSQL, Oracle, SQLite, etc.) using strictly object-oriented syntax.
> - **MySQLi (MySQL Improved):** Optimized specifically for MySQL and MariaDB databases. It supports both procedural and object-oriented syntax and provides native access to MySQL-specific features (such as asynchronous queries).  
> In our project, we utilized MySQLi as it provides high performance on Apache/XAMPP environments and makes prepared statements easy to learn and explain during academic examinations.

---

### Q18: How does the application prevent duplicate member entries?
> **Model Answer:**  
> In `members/add_member.php` and `members/edit_member.php`, duplicate checks are conducted at two levels:
> 1. **Application Layer:** Before running an `INSERT` or `UPDATE`, a prepared statement executes `SELECT member_id FROM members WHERE (phone = ? OR email = ?) AND member_id != ?`. If any record is found, an error is appended to `$errors[]`.
> 2. **Database Layer:** The database schema enforces unique constraints (`UNIQUE KEY`) on sensitive identifier columns like `phone` and `email`.

---

### Q19: What is the purpose of `LIMIT` and `OFFSET` in SQL queries?
> **Model Answer:**  
> The `LIMIT` clause restricts the maximum number of rows returned by a query (e.g., `LIMIT 5` in dashboards to fetch only the 5 most recent payments). `OFFSET` specifies the number of rows to skip before returning records. Together, `LIMIT` and `OFFSET` are used to implement **Pagination**, ensuring web pages load quickly by only retrieving a small subset of records at a time instead of fetching tens of thousands of rows into server memory.

---

### Q20: If you were to deploy this system to a live production server, what improvements would you make?
> **Model Answer:**  
> 1. **HTTPS / SSL Certificate:** Enforce TLS 1.3 encryption for all traffic to secure data over public networks.
> 2. **Environment Variables:** Store database credentials in an external `.env` file outside the web root (`public_html`) using `vlucas/phpdotenv`.
> 3. **Production Error Logging:** Disable `display_errors` in `php.ini` and configure `log_errors` to write error details to secure server log files instead of exposing them on user screens.
> 4. **Live Payment Gateway:** Replace the demo checkout buttons with official Razorpay or Stripe Webhook APIs.
> 5. **Automated Database Backups:** Schedule automated MySQL dumps via Linux cron jobs to cloud object storage.

---

## 8. Viva Presentation Tips for External Examinations

1. **Be Confident with Terminology:** Use technical terms accurately: *"prepared statements"*, *"relational integrity"*, *"foreign key constraints"*, *"session fixation"*, *"ACID transaction"*.
2. **Demonstrate the Request Flow:** When asked to demonstrate a feature, explain the request flow from front to back: *"Here in `add_member.php`, the form collects user data via POST, verifies input validation, hashes the password using Bcrypt, and initiates an atomic database transaction using `$link->begin_transaction()`."*
3. **Showcase Clean Code Architecture:** Show the examiner `config/database.php` and `includes/header.php` to prove that the codebase is modular, clean, and DRY.
4. **Emphasize Security:** Mention that passwords are never stored in plaintext, output is always escaped with `e()` to prevent XSS, and SQL injection is neutralized through parameterized queries.
