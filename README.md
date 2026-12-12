# STAT — Student Task & Assignment Tracker

STAT is a PHP 8 + MySQL/MariaDB student task tracker with student and administrator roles.

## Requirements
- PHP 8.0+ with `pdo_mysql` and `fileinfo` extensions
- MySQL 5.7+ or MariaDB 10.4+
- Apache (XAMPP is suitable)

## Install on XAMPP
1. Extract this folder into `C:\xampp\htdocs\stat`.
2. Start Apache and MySQL.
3. Open phpMyAdmin and import `database/stat.sql`. **This script recreates the STAT tables; back up an existing database before importing.**
4. Check `config/database.php`. The defaults are database `stat_db`, user `root`, and a blank password.
5. Ensure `uploads/` and `logs/` are writable by PHP.
6. Visit `http://localhost/stat/`.
7. Log in with an existing account from the imported database, or register a new student.

## Prefixed IDs
The database uses string IDs: users `usr_1`, subjects `sub_1`, and tasks `tsk_1`. New IDs are generated sequentially through `id_sequences`. Foreign keys use the same string type and preserve the relationships.

## Admin approval
Public registrations may request a student or administrator account. Student accounts are approved automatically; new administrator requests are held until an existing administrator approves them in **Users**. An administrator can also create accounts from the admin account-management page.

## Main features
- Student registration, login, logout, sessions, password hashing, and role checks
- Administrator approval for public admin registration requests
- Student dashboard and admin student overview
- Subject and task CRUD, search, status/priority filters, and CSV export
- Subject deletion blocked while it has pending tasks
- Optional attachment uploads (PDF, PNG, JPG, DOC, DOCX; 2 MB limit)
- Admin user filtering by role and registration date
- CSRF protection, prepared statements, output escaping, and activity/error logs

## Troubleshooting
- If the database connection fails, verify MySQL is running and update `config/database.php`.
- If uploads fail, check PHP upload limits and write permissions on `uploads/`.
- Enable `pdo_mysql` and `fileinfo` in the PHP configuration.
