# Student Marks Management System

A PHP-based web application for managing student details, developed to provide a comprehensive dashboard for creating, reading, updating, and deleting student details.

## Prerequisites

- **Web Server**: Apache (via XAMPP, WAMP, or similar)
- **PHP**: Version 7.4 or higher recommended
- **Database**: MySQL

## Installation & Setup

1. **Clone the Repository** (or extract the project files):
   Place the project folder inside your web server's root directory:
   - For XAMPP: `C:\xampp\htdocs\student-marks-system`
   - For WAMP: `C:\wamp\www\student-marks-system`

2. **Database Configuration**:
   - Open your MySQL management tool (e.g., phpMyAdmin).
   - Create a new database named `student_marks_system`.
   - Import the required tables (if you have an SQL file, import it here).
   - Update the database credentials in the configuration file:
     Navigate to `src/config/Database.php` and verify/update the following:
     ```php
     private $host = 'localhost';
     private $db_name = 'student_marks_system'; // Must match your DB name
     private $username = 'root'; // Your MySQL username
     private $password = ''; // Your MySQL password (default is empty for XAMPP, but update as needed)
     ```

3. **Running the Application**:
   - Start Apache and MySQL services from your XAMPP/WAMP control panel.
   - Open a web browser and go to: `http://localhost/student-marks-system/`
   
## Folder Structure

- `/src`: Contains configurations, models, views, and controllers.
- `/api`: Contains endpoints for AJAX/API requests.
- `/public`: Contains public-facing scripts.
- `/assets`: Contains css, js, images, and other static assets.
- `/uploads`: Directory for uploaded files.

## Features

- Secure user authentication and session management.
- Dashboard for viewing student details.
- Perform CRUD operations on student details.
- Profile management and change password functionality.


# DEVELOPER_DETAILS

- Name: SAQUIB NAZEER
- Email: bhatsaakib505@gmail.com
- Phone: +91 8899779073
- GitHub: github.com/saquibnazeer01
- Portfolio: https://saquibnazeer.vercel.app