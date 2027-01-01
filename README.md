# 🍱 FoodBridge
### Food Donation & Redistribution Management System

<p align="center">
  <strong>Share Food, Spread Hope, Reduce Waste.</strong>
</p>

<p align="center">
  A web-based platform connecting food donors with NGOs to make food donation and redistribution more organized and accessible.
</p>

---

## 📌 About the Project

**FoodBridge** is a web-based Food Donation and Redistribution Management System developed using PHP and MySQL.

The main purpose of this project is to reduce food wastage by connecting food donors with Non-Governmental Organizations (NGOs). It provides a common platform where donors can share surplus food information and NGOs can explore available donations and manage their requests.

FoodBridge aims to use technology to encourage food donation and support better food redistribution.

## 🎯 Objectives

- Reduce food wastage through food donation.
- Connect food donors with NGOs.
- Simplify food donation and request management.
- Provide a centralized platform for managing donations.
- Support efficient administration of users and activities.

## ✨ Key Features

- **User Authentication:** User registration and login.
- **Donor Dashboard:** Add, edit and manage food donations.
- **NGO Dashboard:** Browse available food donations and manage requests.
- **Donation Management:** Organize and maintain donation information.
- **Request Management:** Manage food donation requests.
- **Admin Dashboard:** Manage users, donations and requests.
- **Notifications:** Notification functionality for users.
- **Responsive Design:** User-friendly interface.

## 👥 System Modules

| Module | Description |
|---|---|
| Admin | Manages users, donations and requests. |
| Donor | Adds and manages food donations. |
| NGO | Browses donations and manages requests. |
| Authentication | Handles user registration and login. |

## 🛠️ Technologies Used

| Category | Technologies |
|---|---|
| Frontend | HTML5, CSS3, JavaScript, Bootstrap 5 |
| Backend | PHP 8+ |
| Database | MySQL / MariaDB |
| Database Access | PDO |
| Development Environment | XAMPP |
| Web Server | Apache |

## 📂 Project Structure

```text
FoodBridge/
│
├── admin/
│   ├── dashboard.php
│   ├── manage-donations.php
│   ├── manage-requests.php
│   └── manage-users.php
│
├── assets/
│   └── css/
│       └── style.css
│
├── donor/
│   ├── add-donation.php
│   ├── dashboard.php
│   ├── edit-donation.php
│   ├── my-donations.php
│   └── requests.php
│
├── ngo/
│   ├── dashboard.php
│   ├── donations.php
│   └── my-requests.php
│
├── uploads/
│   └── donations/
│
├── config/
│   └── database.example.php
│
├── index.php
├── about.php
├── contact.php
├── donations.php
├── login.php
├── logout.php
├── notifications.php
├── register.php
│
└── README.md
```

## ⚙️ Installation & Setup

Follow these steps to run the project locally:

1. Install [XAMPP](https://www.apachefriends.org/).
2. Clone or download this repository.
3. Place the `FoodBridge` folder inside the XAMPP `htdocs` directory.
4. Start Apache and MySQL from the XAMPP Control Panel.
5. Create the required MySQL database using phpMyAdmin.
6. Configure the database connection in `config/database.php` using the sample configuration in `config/database.example.php`.
7. Add your local database credentials to the configuration file.
8. Open the following URL in your browser:

```text
http://localhost/FoodBridge/
```

## 🔐 Security

- Database credentials are not stored in the public repository.
- The actual database configuration file is excluded from Git tracking.
- Users should configure their own local database credentials.

## 🌍 Project Impact

FoodBridge demonstrates how technology can contribute to solving real-world social problems.

By bringing food donors and NGOs together on one platform, the project promotes food donation, encourages responsible food management and supports the goal of reducing food wastage.

## 👩‍💻 Developer

**Dnyaneshwari M. Gohate**

Diploma in Computer Engineering  
Government Polytechnic, Nagpur, Maharashtra, India

**GitHub:** [gohatednyaneshwari-svg](https://github.com/gohatednyaneshwari-svg)

---

<p align="center">
  <strong>FoodBridge – Turning Surplus Food into Smiles. ❤️</strong>
</p>
