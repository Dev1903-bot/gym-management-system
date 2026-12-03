# Iron District Gym Management

A PHP and MySQL gym-management college project.

## Local setup

1. Put the `gym_management` folder inside your local web server’s document root.
2. Create a MySQL database named `gym_management` and import `gym_management.sql` using phpMyAdmin or the database tool included with your local server.
3. Open `config/database.php` and set the connection constants for your local MySQL account. The default values are for a standard XAMPP setup; `GYM_DB_SERVER`, `GYM_DB_USERNAME`, `GYM_DB_PASSWORD`, and `GYM_DB_NAME` environment variables can override them.
4. Open the site’s `index.php` through the local web server.

The application runs a small compatibility check on startup. Existing databases are updated to allow a missing emergency contact, add the trainer password field, and convert legacy account IDs to the consistent `MEM0001` / `TRN0001` style. This is a one-time conversion based on each account’s database record number; administrators should share the updated IDs with existing users.

## Sign-in

- The sample administrator uses username `admin` and password `password`. Change this demo credential before using the site outside a local class project.
- Members sign in with their member ID and password.
- Administrators create trainers in **Trainers → Add Trainer**, set an initial password, and give the trainer the generated trainer ID. Trainers sign in through the same login page.
- Sample trainers in an older database may not have a password yet. An administrator can open the trainer’s edit page and set one.

## Membership and checkout

New member accounts start without an assigned plan. A signed-in member chooses a plan from the dashboard and continues to the payment page. A declined checkout leaves the plan, membership dates, and payment records untouched. The successful checkout button is explicitly a **demo simulation**: it creates a marked demo payment record and activates the selected plan in one database transaction. It does not contact a bank, UPI service, or card processor. Replace the demo actions with a verified payment provider before accepting real payments.

Administrators can also record a payment after confirming that payment was received. A recorded payment and the membership activation are saved together; if either database update fails, both are rolled back.

## Project folders

- `public/` contains the home page, marketing pages, shared landing-page renderer, and public-facing assets.
- `admin/` contains administrator dashboards, attendance, reports, plans, and payment management.
- `members/` contains member registration, dashboard, profile, and checkout pages.
- `trainers/` contains trainer administration and the trainer dashboard.
- `auth/`, `config/`, `includes/`, and `assets/` contain authentication, database setup, shared helpers, and application assets.

The original root homepage URL redirects into `public/`, and the Apache rewrite rules preserve the legacy marketing-page URLs.

The public Pricing and Coaches pages use the active membership plans and trainer profiles saved in the database. The Contact page explains which real-world address, phone number and opening hours the project owner must add before a public launch.
