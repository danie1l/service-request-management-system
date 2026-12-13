# ServiceDesk — Service Request Management System

A responsive PHP/MySQL application for submitting, tracking and processing customer service requests. Built to demonstrate backend development, authentication, relational database design and role-based workflows.

## Features

- Public customer registration; new registrations always receive the customer role.
- Secure sign-in using PHP password hashing and session regeneration.
- Separate customer, staff and administrator portal entry points (`/`, `/staff/` and `/admin/`).
- Server-side role checks prevent customers from entering staff/admin portals and prevent staff from entering the administrator portal.
- Administrator dashboard for creating staff and additional administrator accounts.
- Administrator user management with protected role changes and last-admin safeguards.
- Customer request submission, unique reference codes and request tracking.
- Staff workspace for reviewing requests, changing statuses and adding updates.
- Administrator assignment of requests to staff members.
- Activity history for status changes, comments and assignments.
- PDO prepared statements, output escaping and CSRF tokens.
- Responsive interface and request/user search.

## Technology

PHP 8+, MySQL, PDO, HTML5, CSS3 and vanilla JavaScript.

## Live demo

- Application: https://stockflow-demo.freedev.app/servicedesk/
- Administrator portal: https://stockflow-demo.freedev.app/servicedesk/admin/
- Staff portal: https://stockflow-demo.freedev.app/servicedesk/staff/

**Administrator demo login**

- Email: `admin@servicedesk.demo`
- Password: `AdminDemo@2026!`

**Staff demo login**

- Email: `staff@servicedesk.demo`
- Password: `AdminDemo@2026!`

**Customer demo logins**

- `customer@servicedesk.demo`
- `olivia@servicedesk.demo`
- `michael@servicedesk.demo`
- `ava@servicedesk.demo`

Password for all: `AdminDemo@2026!`

**Second staff demo login**

- Email: `jordan.staff@servicedesk.demo`
- Password: `AdminDemo@2026!`

The additional showcase accounts and realistic sample requests are provided in `demo_data.sql`. Import that file once in phpMyAdmin after the main database setup. It is designed to avoid creating duplicate demo accounts and sample requests when imported again.

These are public showcase credentials. Use these accounts only to explore the demo; do not enter real or sensitive information.

## Setup

1. Create a MySQL database named `service_requests` (or use the database name assigned by your host).
2. Import `database.sql` into that database. The script creates the required tables and does not delete existing records.
3. Update the database connection values in `config.php` for your environment.
4. Place the project folder in your PHP server document root.
5. Open the application in your browser.
6. Provision the first administrator privately through the hosting control panel before opening the administrator portal. Do not expose administrator setup through public customer registration.
7. Sign in at `/admin/`. Open **User management** to create staff accounts or additional administrators.
8. Staff sign in at `/staff/`. Customers use **Create account** on the public home page; public registration always creates customer accounts.

## Portal addresses

- Customer portal: `/`
- Staff portal: `/staff/`
- Administrator portal: `/admin/`

The staff and administrator entry points share the central application and database, but enforce role access on the server. A separate URL is not a substitute for authentication and authorization.

## Roles

- **Customer:** submits requests and tracks their own requests.
- **Staff:** sees incoming requests, updates their status and posts progress comments.
- **Administrator:** all staff permissions, request assignment, staff/admin account creation and user-role management.

## Deployment

Create the MySQL database in your hosting control panel, import `database.sql`, update `config.php` with the host, database name, username and password supplied by your host, and upload the project files. Keep database credentials private and use HTTPS. Do not commit hosting passwords to GitHub.

## Demo safety

This is a portfolio demonstration. Do not use it for sensitive customer information without further production hardening, including backups, rate limiting, email verification, password reset, audit logging and operational monitoring.

## Author

Daniel Duru — [GitHub](https://github.com/danie1l) · [Portfolio](https://danie1l.github.io/developer-portfolio/)
