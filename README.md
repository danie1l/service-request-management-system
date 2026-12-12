# ServiceDesk — Service Request Management System

A responsive PHP/MySQL application for submitting, tracking and processing customer service requests. Built as a portfolio project to demonstrate practical backend development, authentication, relational database design and role-based workflows.

## Features

- Customer registration and secure sign-in using PHP password hashing.
- Submit service requests with category, description and priority.
- Unique reference code for every request.
- Customer dashboard to track submitted requests.
- Staff workspace to review requests, add updates and change statuses.
- Admin assignment of requests to staff members.
- Activity history for status changes, comments and assignments.
- Prepared SQL statements, output escaping and CSRF tokens.
- Responsive interface with request search and status indicators.

## Technology

PHP 8+, MySQL, PDO, HTML5, CSS3 and vanilla JavaScript.

## Local setup

1. Create a MySQL database named `service_requests`.
2. Import `database.sql` into that database.
3. Edit the database constants in `config.php` to match your local environment.
4. Place the project folder in your PHP server document root (for example, `htdocs` in XAMPP).
5. Open the project in your browser.
6. Register an account through the website.
7. To promote your account to administrator, run this query in phpMyAdmin, replacing the email:

   ```sql
   UPDATE users SET role = 'admin' WHERE email = 'your-email@example.com';
   ```

8. Sign out and sign back in. The admin role will now be active.

To create staff accounts, register them normally and then run:

```sql
UPDATE users SET role = 'staff' WHERE email = 'staff-email@example.com';
```

## Deployment

Create the MySQL database in your hosting control panel, import `database.sql`, and update `config.php` with the host, database name, username and password supplied by your host. Upload the project files to the web root. Keep database credentials private and use HTTPS.

## Demo safety

This is a portfolio demonstration. Do not use it to store sensitive customer information without additional production hardening, backups, rate limiting, email verification, password reset, audit logging and operational monitoring.

## Author

Daniel Duru — [GitHub](https://github.com/danie1l) · [Portfolio](https://danie1l.github.io/developer-portfolio/)
