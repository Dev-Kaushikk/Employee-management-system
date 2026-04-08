# Employee Management System (EMS)

> **A comprehensive, role-based employee management platform built with PHP and MySQL. Streamline HR operations, attendance tracking, payroll processing, and performance management all in one unified system.**

---

## 🚀 Project Overview

The **Employee Management System (EMS)** is a full-stack web application designed to simplify and automate HR operations for organizations of any size. It provides a centralized platform for managing employee records, attendance, leave requests, payroll, performance reviews, and activity tracking.

### Why It's Useful

- **Operational Efficiency**: Automate routine HR tasks and reduce manual data entry
- **Data Centralization**: Single source of truth for all employee information
- **Role-Based Access**: Separate admin and employee portals with tailored functionalities
- **Compliance & Accountability**: Comprehensive activity logging and audit trails
- **Scalability**: Modular architecture that grows with your organization

---

## ✨ Key Features

### 👨‍💼 Admin Features

- **Employee Management**: Add, edit, view, and delete employee records with complete profile information
- **Department Management**: Organize employees by departments with hierarchical structure
- **Attendance Management**: Mark, approve, and generate attendance reports with historical data
- **Leave Request Processing**: Review, approve, or reject employee leave requests with automated tracking
- **Payroll Administration**: Generate salary slips, manage compensation, and export payroll data
- **Performance Reviews**: Create, assign, and track employee performance evaluations
- **Notice Management**: Post company announcements and notices visible to all employees
- **Activity Logging**: Monitor all system activities with detailed audit trails for compliance
- **Bulk Operations**: Import employee records and manage bulk attendance marking
- **Settings & Configuration**: Customize system preferences including theme and notifications

### 👤 Employee Features

- **Personal Dashboard**: View key metrics including salary, attendance, and pending leaves
- **Profile Management**: Update personal information and profile picture
- **Attendance Tracking**: View attendance history with monthly summaries
- **Leave Management**: Submit leave requests and track their status
- **Salary Information**: Access salary history and download salary slips
- **Performance Insights**: View performance reviews and feedback from managers
- **Notice Board**: Read company announcements and important notices
- **Activity History**: Track account activity and login history
- **Account Settings**: Manage password, notification preferences, and theme selection

### 🔐 Security Features

- **Password Hashing**: Industry-standard bcrypt password encryption
- **CSRF Protection**: Token-based cross-site request forgery prevention
- **Role-Based Access Control (RBAC)**: Granular permission management for admin and employee roles
- **Session Management**: Secure session handling with automatic timeout
- **Input Validation**: Server-side and client-side data validation
- **SQL Injection Prevention**: Prepared statements and parameterized queries
- **Activity Logging**: Complete audit trail of all user actions and data modifications
- **Per-Account Preferences**: Isolated user settings stored securely in the database

---

## 🧠 System Architecture

### Role-Based Access Control

```
┌─────────────────────────────────────────────────────────┐
│              Employee Management System                 │
├─────────────────────────────────────────────────────────┤
│                                                         │
│  ┌──────────────────┐          ┌──────────────────┐   │
│  │   ADMIN PORTAL   │          │ EMPLOYEE PORTAL  │   │
│  │                  │          │                  │   │
│  │ • Full Access    │          │ • Limited Access │   │
│  │ • Data Control   │          │ • Self-Service   │   │
│  │ • Reporting      │          │ • View Only      │   │
│  └──────────────────┘          └──────────────────┘   │
│           │                              │             │
│           └──────────────┬───────────────┘             │
│                          │                             │
│           ┌──────────────▼───────────────┐             │
│           │   Secure Database (MySQL)    │             │
│           │  • User Management           │             │
│           │  • Attendance Records        │             │
│           │  • Leave Requests            │             │
│           │  • Payroll Data              │             │
│           │  • Performance Reviews       │             │
│           │  • Activity Logs             │             │
│           └─────────────────────────────┘             │
│                                                         │
└─────────────────────────────────────────────────────────┘
```

### Module Interaction Flow

1. **Authentication Layer**: Validates login credentials and establishes secure session
2. **Dashboard Layer**: Displays role-specific analytics and key metrics
3. **Employee Module**: Manages employee records with CRUD operations
4. **Attendance Module**: Tracks daily attendance with status (Present/Absent/Leave)
5. **Leave Module**: Handles leave requests with approval workflow
6. **Payroll Module**: Processes salary calculations and generates reports
7. **Performance Module**: Manages performance reviews and feedback
8. **Activity Logger**: Records all system events for compliance and auditing
9. **Settings Module**: Maintains user preferences and system configuration

---

## 📸 Screenshots

### Admin Dashboard
![Admin Dashboard Placeholder](https://via.placeholder.com/800x400?text=Admin+Dashboard+-+Analytics+%26+Statistics)
*Comprehensive dashboard with employee statistics, attendance overview, and key metrics*

### Employee Dashboard
![Employee Dashboard Placeholder](https://via.placeholder.com/800x400?text=Employee+Dashboard+-+Personal+Overview)
*Employee personal dashboard with salary info, attendance summary, and pending tasks*

### Attendance Management
![Attendance Management Placeholder](https://via.placeholder.com/800x400?text=Attendance+Management+-+Record+Tracking)
*Attendance marking interface with date-based filtering and status overview*

### Payroll & Salary
![Payroll Page Placeholder](https://via.placeholder.com/800x400?text=Payroll+System+-+Salary+Management)
*Salary slip generation and payroll processing interface*

---

## 🛠 Tech Stack

| Layer | Technology | Purpose |
|-------|-----------|---------|
| **Frontend** | HTML5 | Semantic markup and page structure |
| | CSS3 | Modern responsive styling |
| | JavaScript (Vanilla) | Client-side interactivity and form validation |
| | Chart.js | Data visualization and analytics charts |
| **Backend** | PHP 7.4+ | Server-side application logic |
| | cURL | External API integration |
| **Database** | MySQL/MariaDB | Persistent data storage |
| **Server** | Apache/XAMPP | Local development and deployment |

---

## 📂 Folder Structure

```
ems/
├── frontend/                    # User-facing interface
│   ├── dashboard.php            # Admin dashboard
│   ├── employee-dashboard.php   # Employee dashboard
│   ├── attendance.php           # Attendance tracking
│   ├── leave-management.php     # Leave request interface
│   ├── salary.php               # Salary information
│   ├── performance-reviews.php  # Performance feedback
│   ├── settings.php             # User settings
│   ├── login.php                # Authentication form
│   ├── layout.php               # Master template
│   ├── footer.php               # Footer component
│   ├── CSS/                     # Stylesheets
│   │   └── style.css            # Main stylesheet
│   └── assets/                  # Images and media
│       └── profile/             # User profile pictures
│
├── backend/                     # Server-side logic
│   ├── db.php                   # Database connection & helpers
│   ├── login.php                # Authentication handler
│   ├── logout.php               # Session termination
│   ├── add_employee.php         # Employee creation
│   ├── update-employee.php      # Employee editing
│   ├── delete-employee.php      # Employee removal
│   ├── mark_attendance.php      # Attendance marking
│   ├── admin_mark_attendance.php # Bulk attendance management
│   ├── generate_salary.php      # Payroll processing
│   ├── add_review.php           # Performance review creation
│   ├── update_settings.php      # Settings persistence
│   ├── update_pass.php          # Password management
│   ├── upload_profile_image.php # Image handling
│   ├── leave_process.php        # Leave request processing
│   ├── post_notice.php          # Notice management
│   └── export_employees.php     # Data export
│
├── index.php                    # Application entry point
├── Employee-management.sql      # Database schema
└── README.md                    # This file
```

---

## ⚙️ Installation & Setup

### Prerequisites

- **XAMPP/WAMP** (Apache, PHP 7.4+, MySQL)
- **Web Browser** (Chrome, Firefox, Safari, Edge)
- **Text Editor** (VS Code, Sublime Text, or similar)

### Step 1: Clone or Download the Project

```bash
# Navigate to XAMPP htdocs directory
cd /Applications/XAMPP/xamppfiles/htdocs/

# Clone the repository (or extract the downloaded folder)
git clone https://github.com/yourusername/employee-management-system.git ems
cd ems
```

### Step 2: Start XAMPP Services

1. Open XAMPP Control Panel
2. Start **Apache** and **MySQL** services
3. Verify services are running (green indicators)

### Step 3: Create and Configure Database

1. Open **phpMyAdmin**: http://localhost/phpmyadmin
2. Create a new database named `ems`
3. Import the database schema:
   - Go to the **Import** tab
   - Select `Employee-management.sql` from the project root
   - Click **Import**

### Step 4: Configure Database Connection

Edit `backend/db.php` and ensure database credentials match your setup:

```php
$conn = new mysqli("localhost", "root", "", "ems");
```

### Step 5: Access the Application

Open your browser and navigate to:

```
http://localhost/ems/
```

### Step 6: Login with Default Credentials

**Admin Account:**
- Username: `admin`
- Password: `password`

**Employee Account:**
- Username: `emp001`
- Password: `password`

⚠️ **Important**: Change default passwords immediately in production

---

## 🔐 Security Features

### Password Protection
- **Bcrypt Hashing**: Passwords are hashed using industry-standard bcrypt algorithm
- **Salt Generation**: Each password includes a unique salt for additional security
- **Password Change**: Secure password update mechanism with old password verification

### CSRF Protection
- **Token Generation**: Unique tokens generated per session
- **Token Verification**: All form submissions require valid CSRF token
- **Token Rotation**: Tokens are refreshed to prevent replay attacks

### Role-Based Access Control
- **Admin Exclusive**: Sensitive operations (user management, payroll) restricted to admins
- **Employee Isolation**: Employees can only access their own data
- **Permission Checking**: Server-side validation of all access requests

### Input Validation
- **Server-Side Validation**: All user inputs validated on the backend
- **Prepared Statements**: SQL queries use parameterized statements to prevent injection
- **Data Sanitization**: XSS prevention through proper escaping and encoding

### Session Security
- **Secure Session Storage**: Session data stored on server, not client
- **Session Timeout**: Automatic logout after period of inactivity
- **Regeneration**: Session ID regenerated on login for additional protection

### Activity Logging
- **Comprehensive Audit Trail**: All user actions logged with timestamp and details
- **Authentication Events**: Login/logout attempts recorded for security monitoring
- **Data Modifications**: Employee, attendance, and payroll changes tracked
- **Admin Actions**: All admin operations logged for accountability

---

## 📊 Key Highlights

### Activity Logging System
- Real-time tracking of all user actions and administrative operations
- Searchable audit trail with filtering by user, action type, and date range
- Compliance-ready logs for regulatory requirements

### Attendance & Leave Integration
- Synchronized attendance and leave status
- Automatic leave marking when approved leave requests are processed
- Monthly attendance summaries with statistics
- Exception handling for overlapping or invalid leave periods

### Payroll Calculation System
- Automated salary slip generation
- Support for overtime calculation and deductions
- Monthly payroll processing with batch operations
- Export-ready reports for accounting systems

### Modular Architecture
- Separated frontend presentation from backend logic
- Reusable database helper functions
- Clean MVC-style organization
- Easy to extend with new modules

### Per-Account User Settings
- Independent theme preferences (light/dark mode) per user account
- Notification settings stored securely in database
- Settings isolated between admin and employee accounts
- Automatic defaults for new users

---

## 🚀 Future Enhancements

### Phase 2 - API & Integration
- RESTful API for third-party integrations
- Mobile application connectivity
- Webhook support for external systems

### Phase 3 - Advanced Features
- Real-time notifications via WebSockets
- Advanced analytics and predictive reporting
- Biometric attendance integration
- Multi-language support

### Phase 4 - Optimization
- Performance optimization for large datasets
- Database indexing and query optimization
- Caching layer implementation
- Progressive Web App (PWA) functionality

### Phase 5 - Enterprise Features
- Multi-branch/department hierarchy
- Advanced access control (ABAC)
- API rate limiting and security
- Data encryption at rest

---

## 📌 Usage

### For Administrators

1. **Login** with admin credentials
2. **Navigate** to the Admin Dashboard for analytics and system overview
3. **Manage Employees**: Add new employees, update information, remove inactive users
4. **Track Attendance**: Review daily attendance, mark absences, approve leave requests
5. **Process Payroll**: Generate salary slips and manage compensation
6. **Review Performance**: Assign and review employee performance evaluations
7. **Post Notices**: Create and publish company announcements
8. **Monitor Activity**: Review activity logs for compliance and security

### For Employees

1. **Login** with employee credentials
2. **View Dashboard**: See your key metrics and pending tasks
3. **Check Attendance**: Review your attendance history and current status
4. **Request Leave**: Submit leave requests with date ranges
5. **View Salary**: Access salary slips and compensation history
6. **Review Performance**: Check feedback from managers
7. **Update Profile**: Maintain your personal information
8. **Change Settings**: Customize theme and notification preferences

---

## 🤝 Contributing

We welcome contributions to improve the Employee Management System!

### How to Contribute

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

### Guidelines

- Follow PSR-12 coding standards for PHP
- Test your changes thoroughly
- Update documentation for new features
- Keep commit messages clear and descriptive

---

## 📄 License

This project is licensed under the **MIT License** - see the LICENSE file for details.

```
MIT License

Copyright (c) 2024 Employee Management System

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT.
```

---

## 📧 Support & Contact

For questions, bug reports, or feature requests, please create an issue on GitHub or contact the development team.

---

**Made with ❤️ by the Development Team**

*Last Updated: April 8, 2024*</content>
<parameter name="filePath">/Applications/XAMPP/xamppfiles/htdocs/ems/README.md