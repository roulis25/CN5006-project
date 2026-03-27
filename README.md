# CN5006 University Portal Prototype

A simple PHP/MySQL university portal prototype built for the `CN5006` coursework. The system supports two roles—**students** and **professors**—with role-based navigation, course management, assignment submission, and grading.

## Project Structure

- `prototype/` – main PHP web application
- `cn5006_university.sql` – MySQL/MariaDB database schema with sample data
- `notes/users.txt` – demo login accounts

## Features

### Public pages
- Landing page with campus information, image, and Leaflet map
- Login and registration pages

### Student features
- View available courses
- Enroll and unenroll from courses
- View assignments for enrolled courses
- Submit assignment files/comments
- View grades and professor feedback

### Professor features
- Create and manage courses
- Create assignments for owned courses
- View student submissions
- Add grades and feedback

### Security / implementation notes
- Session-based authentication
- Role-based access control (`student` / `professor`)
- Password hashing with `password_hash()` / `password_verify()`
- Prepared SQL statements in the main auth and course flows

## Requirements

- PHP 8.x
- MySQL or MariaDB
- A local PHP stack such as **XAMPP** or **MAMP**
- Web server document root access (for example `htdocs` in XAMPP)

## Setup

1. Copy the `prototype` folder into your web root, for example:
   - `xampp/htdocs/prototype`
2. Create a database named `cn5006_university`.
3. Import `cn5006_university.sql` into MySQL/MariaDB.
4. Open `prototype/config/db.php` and confirm the database settings:
   - host: `localhost`
   - user: `root`
   - password: ``
   - database: `cn5006_university`
5. Open `prototype/config/app.php` and confirm:
   - `BASE_URL` is set to `/prototype`
6. Start Apache and MySQL.
7. Visit:
   - `http://localhost/prototype`

## Demo Accounts

From `notes/users.txt`:

- Professor
  - Email: `prof@t.gr`
  - Password: `profad`
- Student
  - Email: `stud@t.gr`
  - Password: `studad`

## Registration Codes

New accounts require a role-specific registration code:

- Student: `STUD2025`
- Professor: `PROF2025`

These values are defined in `prototype/config/app.php`.

## Database Overview

The imported SQL file creates these main tables:

- `roles`
- `users`
- `courses`
- `enrollments`
- `assignments`
- `submissions`

It also includes sample data for testing the prototype.

## Notes

- The interface includes both English labels and Greek messages/content.
- The public landing page loads Leaflet from a CDN for the campus map.
- The default configuration assumes a local development environment.

## Authoring Tip

If you submit this project for coursework, add your name, student ID, module details, and screenshots if your lecturer requires them.
