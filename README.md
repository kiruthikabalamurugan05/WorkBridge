
# WorkBridge – Freelance Marketplace

WorkBridge is a web-based freelance marketplace that connects clients with freelancers. Clients can post projects, receive proposals, select freelancers, communicate through private messaging, and manage project completion.

Freelancers can explore available projects, submit bids, communicate with clients, and manage their work.

## 🚀 Features

### 👤 User Authentication
- Client and Freelancer registration
- Secure login and logout
- Password hashing
- Role-based access control
- Change password

### 🧑‍💼 Client Features
- Client dashboard
- Post new projects
- View received freelancer bids
- Accept or reject bids
- View freelancer profiles
- Approve project completion
- Give ratings and reviews

### 💻 Freelancer Features
- Freelancer dashboard
- Explore available projects
- Search and filter projects
- View project details
- Submit project proposals
- Manage submitted bids
- Request project completion
- View profile ratings and reviews

### 💬 Messaging System
- Private client-freelancer conversations
- Automatic conversation creation after bid acceptance
- Send and receive messages
- View chat history
- Message timestamps
- Read message status

### ⚙️ Shared Features
- Profile management
- Account settings
- Role-based dashboards
- Project tracking

## 🛠️ Technologies Used

| Technology | Purpose |
|---|---|
| HTML5 | Page structure |
| CSS3 | Styling and layout |
| JavaScript | Frontend interactions |
| PHP | Backend development |
| MySQL | Database management |
| XAMPP | Local development server |
| Git & GitHub | Version control |

## 📂 Project Structure

```text
WorkBridge/
│
├── index.php
├── config/
│   ├── db.php
│   └── test-db.php
│
├── assets/
│   ├── css/
│   │   └── style.css
│   └── js/
│       └── script.js
│
├── auth/
│   ├── register.php
│   ├── login.php
│   ├── logout.php
│   ├── change-password.php
│   ├── client-auth.php
│   └── freelancer-auth.php
│
├── client/
│   ├── dashboard.php
│   ├── post-project.php
│   ├── bids-received.php
│   ├── approve-completion.php
│   ├── give-review.php
│   └── sidebar.php
│
├── freelancer/
│   ├── dashboard.php
│   ├── explore-projects.php
│   ├── submit-bid.php
│   ├── my-bids.php
│   ├── complete-project.php
│   ├── public-profile.php
│   └── sidebar.php
│
├── shared/
│   ├── my-projects.php
│   ├── profile.php
│   └── settings.php
│
├── messages/
│   ├── inbox.php
│   └── chat.php
│
└── project-details.php
```

## ⚙️ Installation and Setup

### 1. Install XAMPP

Download and install XAMPP.

Start:
- Apache
- MySQL

### 2. Clone the Repository

Open your terminal:

```bash
git clone https://github.com/kiruthikabalamurugan05/WorkBridge.git
```

### 3. Move the Project

Place the project folder inside:

```text
C:\xampp\htdocs\
```

### 4. Create the Database

Open phpMyAdmin:

```text
http://localhost/phpmyadmin
```

Create a database named:

```text
workbridge_db
```

Create the required tables:

- users
- projects
- bids
- user_settings
- reviews
- conversations
- messages

Use the database schema from the project setup.

### 5. Configure Database Connection

Create or configure `config/db.php` with your local MySQL credentials.

Example:

```php
<?php

$host = "127.0.0.1";
$username = "root";
$password = "";
$database = "workbridge_db";
$port = 3307;

$conn = new mysqli(
    $host,
    $username,
    $password,
    $database,
    $port
);

if ($conn->connect_error) {
    die("Database Connection Failed.");
}

$conn->set_charset("utf8mb4");

?>
```

Change the port and credentials according to your XAMPP configuration.

### 6. Run the Project

Open your browser:

```text
http://localhost/WorkBridge/
```

## 🔄 Main Workflow

1. Client registers and logs in.
2. Client posts a project.
3. Freelancer explores available projects.
4. Freelancer submits a bid.
5. Client reviews and accepts a bid.
6. WorkBridge automatically creates a private conversation.
7. Client and freelancer communicate through messages.
8. Freelancer requests project completion.
9. Client approves the completion.
10. Client submits a rating and review.

## 🔐 Security

- Password hashing using PHP password_hash()
- Password verification using password_verify()
- Prepared SQL statements
- Session-based authentication
- Role-based authorization
- Private conversation access checks

## 🎯 Project Objective

The objective of WorkBridge is to provide a simple and user-friendly platform where clients and freelancers can connect, collaborate, communicate, and manage freelance projects efficiently.

