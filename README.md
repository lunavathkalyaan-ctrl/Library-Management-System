# Library Management System

A small PHP and MySQL application for managing books, authors, students, loans, returns, and fines.

## Requirements

- Apache with PHP and the mysqli extension
- MySQL or MariaDB

## Run locally with XAMPP

1. Place this folder under XAMPP's htdocs directory.
2. Create a database named library_db.
3. Start Apache and MySQL in XAMPP.
4. Open http://localhost/library_management/ in a browser.

The database connection reads DB_HOST, DB_USER, DB_PASSWORD, and DB_NAME from the PHP process environment. When these variables are unset, it uses the standard local XAMPP defaults: localhost, root, an empty password, and library_db. Set the variables in the web server environment when using non-default credentials. Do not commit real credentials.

The database schema and sample data are not included in this repository yet. The required tables must be created before the application can be used.

## Deployment

Use a dedicated database account with only the permissions the app needs. Do not use the default XAMPP root account for a public deployment.
