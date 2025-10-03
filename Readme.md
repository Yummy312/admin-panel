# 📄 User Management System (Docker + PHP)


## 1. Project Overview

This is a **web application for user management**, implemented in **PHP** using **PDO** for interaction with MySQL. Access to the administrative panel is secured by an **authentication** and **authorization** system based on roles (`admin`/`user`).

The project utilizes an **MVC** modular architecture and is containerized using Docker.


---

## 2. Project Structure

![Project Structure](project-structure.png)
---

## 3. Installation and Setup (Quick Start) 🐳

This guide assumes you have **Docker** and **Docker Compose** installed.

#### Requirements:
* **Docker**
* **Docker Compose**

### Step 1: Configure Environment


1.  **Clone or download the project** and then navigate to the root directory.
2.  Create a **`.env`** file inside the `src/` directory.
3.  Specify the database connection parameters:

    ```ini
    DB_HOST=db
    DB_NAME=user_admin_db
    DB_USER=sibers_user
    DB_PASSWORD=secret_password

    ```

### Step 2: Start Containers and Initialize Database


This step will **automatically build** the images (including Composer dependencies) and start all services.

1.  Start the containers:

    ```bash
    docker-compose up -d --build
    ```
2.  **DB Initialization:** The `db/create_db.sql` script is executed automatically when the MySQL container starts.

### Step 3: Access the Application

The application is accessible at the following addresses:

* **Main Website (Nginx):**
    $\rightarrow$ **http://localhost:8080**
* **Database Management Interface (phpMyAdmin):**
    $\rightarrow$ **http://localhost:8081**

---

## 4. Operational Details and Architecture

### Data Model (`users` Table):

| Field | Type | Purpose |
| :--- | :--- | :--- |
| `id` | INT | Primary key. |
| **`role`** | VARCHAR | User role (`admin` or `user`). Used for authorization. |
| `login` | VARCHAR | Login (unique). |
| `password` | VARCHAR | Hashed password (created by `password_hash()`). |
| `personal_data`| TEXT | User personal data (CRUD). |
| `created_at` | DATETIME | Record creation timestamp. |


### Key Modules (MVC):

* **`src/index.php` (Router):** The main dispatcher. Checks the URL, enforces redirection to `/login` for unauthorized users, and calls the appropriate handler.
* **`src/handlers.php` (Controller):** Contains all business logic: authentication, CRUD operations, and logic for creating new administrators.
* **`src/database.php` (Model):** Module responsible for creating and returning the **PDO** object for secure database interaction.
* **`src/views/` (View):** Templates used for displaying data to the user.

---

## 5. Testing Credentials

* **Administrator:**
    * **Login URL:** `http://localhost:8080/login`
    * **Username:** `qwerty`
    * **Password:** `123`
    * **Purpose:** Full access to the `/admin/users` panel (CRUD).

## 6. Note on Appearance

In the current version, priority was given to functional completeness, security (authentication, PDO), and a clean architecture (MVC/Docker).** For this reason, the design and user interface use minimal styles.
