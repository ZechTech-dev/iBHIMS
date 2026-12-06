# iBHIMS — Information-Based Hospital Information Management System

A web-based information management system designed to streamline hospital operations, organize patient and employee records, and improve the management of administrative processes through a centralized platform.

**Live Website:** https://ibhims.42web.io/iBHIMS/pages/landingPage.php?i=1

---

## Overview

iBHIMS is a web-based hospital information management system developed to make everyday administrative tasks more organized and accessible. It provides a centralized platform for managing hospital information, monitoring records, and handling different operational processes.

The system focuses on improving the efficiency of hospital administration through organized data management, user access control, and an intuitive interface.

## Features

### Dashboard
- Centralized dashboard for viewing important system information.
- Quick access to different system modules.
- Overview of hospital operations and records.

### Employee Management
- Manage employee information and records.
- View and update employee profiles.
- Organize employee-related information.

### Patient Management
- Manage and maintain patient records.
- View and organize patient information.
- Access patient-related records through the system.

### Inventory Management
- Manage hospital inventory records.
- Monitor available supplies and inventory information.

### Reports
- Access and manage system reports.
- Organize relevant hospital information for administrative monitoring.

### Document Requests
- Handle document requests through a centralized module.
- Manage submitted requests and their related information.
- Organize request records and associated files.

### User and Security Management
- Role-based access control.
- Session and authentication management.
- Protected access to system modules.
- Profile management and account-related features.

## Technology Stack

<p align="center">
  <img src="https://skillicons.dev/icons?i=php,mysql,html,css,js,bootstrap,git,github" alt="PHP, MySQL, HTML5, CSS3, JavaScript, Bootstrap, Git, and GitHub" />
</p>

| Technology | Purpose |
|---|---|
| PHP | Backend development and server-side processing |
| MySQL | Database management |
| HTML5 | Web page structure |
| CSS3 | Styling and responsive layouts |
| JavaScript | Frontend interactions and functionality |
| Bootstrap / CSS Libraries | Interface components and styling |
| Git & GitHub | Version control and collaboration |

## Project Structure

```text
iBHIMS/
│
├── Api/                 # API endpoints
├── Assets/
│   ├── css/             # Stylesheets
│   └── js/              # JavaScript files
│
├── auth/                # Authentication-related files
├── classes/             # Reusable PHP classes
├── components/          # Shared interface components
├── config/              # Database and system configuration
├── pages/               # Main system pages
├── process/             # Backend processing
├── tests/               # Testing files
├── uploads/             # Uploaded files
│
└── README.md
```

## Installation and Setup

Follow these steps to run the project locally.

### Prerequisites

Make sure you have the following installed:

- [XAMPP](https://www.apachefriends.org/)
- PHP
- MySQL
- A modern web browser
- Git (optional, for cloning the repository)

### 1. Clone the Repository

```bash
git clone https://github.com/ZechTech-dev/iBHIMS.git
```

### 2. Move the Project

Place the project folder inside your XAMPP `htdocs` directory.

```text
C:\xampp\htdocs\iBHIMS
```

### 3. Start XAMPP

Open the XAMPP Control Panel and start:

- Apache
- MySQL

### 4. Configure the Database

1. Open phpMyAdmin at `http://localhost/phpmyadmin`.
2. Create a database for the project.
3. Import the provided `config/database.sql` file.
4. Open `config/db.php`.
5. Update the database connection settings to match your local MySQL configuration.

### 5. Run the Application

Open your browser and navigate to:

```text
http://localhost/iBHIMS/pages/landingPage.php
```

The application should now be accessible locally.

## Development

This project was developed using a combination of frontend and backend technologies, with an emphasis on integrating user interfaces, database operations, and system functionality.

Git was used for version control and managing project updates throughout development.

## Contributors

Developed collaboratively by the iBHIMS development team.

## Repository

GitHub: https://github.com/ZechTech-dev/iBHIMS

---

**iBHIMS** — Making hospital information management more organized, accessible, and efficient.
