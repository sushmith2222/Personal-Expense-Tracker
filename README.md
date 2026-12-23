# Personal Expense Tracker

A web-based Personal Expense Tracker developed using PHP and MySQL. This application helps users manage their income, expenses, budgets and financial activities in one place.

## Features

- User Registration and Login
- Secure Password Hashing
- Dashboard with Income, Expenses and Available Balance
- Add, Edit and Delete Transactions
- Transaction History
- Search and Date Filters
- Category Management
- Monthly Financial Reports
- Income and Expense Charts
- Monthly Budget Management
- Export Transactions to CSV
- CSRF Protection
- User-specific Transaction Management

## Technologies Used

- **Frontend:** HTML, CSS, Bootstrap 5, JavaScript
- **Backend:** PHP
- **Database:** MySQL
- **Charts:** Chart.js
- **Development Environment:** XAMPP
- **Code Editor:** Visual Studio Code

## Project Structure

```text
expense_tracker/
expense_tracker/
│
├── assets/
│   ├── css/
│   │   └── style.css
│   │
│   └── js/
│       └── script.js
│
├── auth/
│   ├── login.php
│   ├── logout.php
│   └── register.php
│
├── config/
│   └── db.php
│
├── includes/
│
├── reports/
│   └── monthly.php
│
├── transactions/
│   ├── add.php
│   ├── delete.php
│   ├── delete_category.php
│   ├── edit.php
│   ├── edit_category.php
│   ├── list.php
│   └── manage.php
│
├── budget.php
├── dashboard.php
├── README.md
└── .gitignore
|__export.php
```

## Installation and Setup

1. Install XAMPP on your computer.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Copy the `expense_tracker` folder into the `htdocs` directory.
4. Open phpMyAdmin and create a database named `expense_tracker`.
5. Create the required database tables for the application.
6. Configure the database connection in `config/db.php`.
7. Open your browser and visit:

```text
http://localhost/expense_tracker/
```

## Project Objective

The main objective of this project is to develop a simple and user-friendly financial management application while learning PHP, MySQL, database operations, authentication, CRUD operations and data visualisation.

## Author

Sushmitha
