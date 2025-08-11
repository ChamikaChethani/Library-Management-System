# Library Management System

A comprehensive web-based Library Management System built with PHP, MySQL, HTML, and CSS. This system provides complete functionality for managing books, members, and transactions in a library setting.

## Features

### Admin Features
- **Dashboard**: Overview of library statistics and recent activity
- **Book Management**: Add, edit, delete, and manage book inventory
- **Member Management**: View, manage members and their roles
- **Transaction Management**: Issue books, process returns, track borrowings
- **Reports**: Generate detailed reports on overdue books, popular books, and member activity

### Member Features
- **Dashboard**: Personal overview of borrowed books and activity
- **Browse Books**: Search and filter through the library collection
- **My Books**: View currently borrowed books with due dates
- **Borrowing History**: Complete history of all borrowed books
- **Profile Management**: Update personal information and change password

### Key Functionalities
- User authentication with role-based access (Admin/Member)
- Advanced search and filtering capabilities
- Real-time book availability tracking
- Overdue book monitoring and alerts
- Responsive design for all devices
- Clean, professional UI with navy blue theme

## Technology Stack

- **Frontend**: HTML5, CSS3 (Responsive Design)
- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Server**: Apache/Nginx (XAMPP/WAMP/LAMP compatible)

## Color Scheme

- **Primary**: Navy Blue (#000080)
- **Secondary**: Light Blue (#ADD8E6)  
- **Background**: White (#FFFFFF)
- **Accent**: Gold (#FFD700)

## Installation Guide

### Prerequisites
- XAMPP/WAMP/LAMP server stack
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web browser

### Setup Instructions

1. **Download and Extract**
   - Download the project files
   - Extract to your web server directory (htdocs for XAMPP)

2. **Database Setup**
   - Start your MySQL server
   - Open phpMyAdmin or MySQL command line
   - Import the database schema from `database/library_management.sql`
   - This will create the database with sample data

3. **Configuration**
   - Open `includes/db_connection.php`
   - Update database credentials if needed:
     ```php
     $servername = "localhost";
     $username = "root";
     $password = "";
     $dbname = "library_management";
     ```

4. **Access the System**
   - Open your web browser
   - Navigate to `http://localhost/your-project-folder/`
   - Use the demo accounts to login

## Demo Accounts

### Admin Account
- **Email**: admin@library.com
- **Password**: admin123

### Member Account  
- **Email**: member@library.com
- **Password**: member123

## Database Structure

### Tables

1. **books**
   - book_id, title, author, isbn, category, quantity, available, created_at

2. **users** 
   - user_id, name, email, password, role, join_date, phone, address

3. **transactions**
   - trans_id, transaction_id, book_id, user_id, borrow_date, return_date, actual_return_date, status

## File Structure

```
library-management-system/
├── admin/
│   ├── dashboard.php
│   ├── books.php
│   ├── members.php
│   ├── member_history.php
│   ├── transactions.php
│   └── reports.php
├── member/
│   ├── dashboard.php
│   ├── browse_books.php
│   ├── my_books.php
│   ├── history.php
│   └── profile.php
├── includes/
│   ├── db_connection.php
│   └── functions.php
├── css/
│   └── style.css
├── database/
│   └── library_management.sql
├── index.php
├── login.php
├── register.php
├── logout.php
└── README.md
```

## Security Features

- SQL injection prevention using prepared statements
- Session management for user authentication
- Role-based access control
- Input sanitization and validation
- Password verification (plain text for educational purposes)

## Usage Guide

### For Administrators
1. Login with admin credentials
2. Manage books: Add new books, edit details, track inventory
3. Manage members: View member list, change roles, view history
4. Process transactions: Issue books, process returns
5. Generate reports: View overdue books, popular titles, member activity

### For Members
1. Register or login with member credentials
2. Browse books: Search by title, author, category
3. View borrowed books: Check due dates, avoid late fees
4. View history: Complete borrowing record
5. Update profile: Change personal information

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check MySQL server is running
   - Verify database credentials in db_connection.php
   - Ensure database exists and is properly imported

2. **Login Issues**
   - Use provided demo accounts
   - Check if database has sample user data
   - Verify password matches exactly (case-sensitive)

3. **Permission Errors**
   - Ensure web server has read/write permissions
   - Check file permissions in project directory

## Contributing

This project is designed for educational purposes. Feel free to:
- Add new features
- Improve the UI/UX
- Enhance security measures
- Add more reporting capabilities

## License

This project is created for educational/practice purposes. Feel free to use and modify as needed.

## Support

For issues or questions:
1. Check the troubleshooting section
2. Review the code comments for guidance
3. Ensure all prerequisites are met
4. Verify database setup is correct

---

**Note**: This system uses plain text passwords for educational purposes. In production environments, always use proper password hashing techniques.