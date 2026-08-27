# AutoAccessory Ecommerce Website

## Setup Instructions

1.  **Database Setup:**
    *   Open your web browser and go to `http://localhost/phpmyadmin`.
    *   Create a new database named `sabils_car_db`.
    *   Click on the database name on the left sidebar.
    *   Click on the "Import" tab.
    *   Choose the file `c:/xampp/htdocs/SabilsCar/setup.sql` and click "Go".
    *   This will create the necessary tables and insert sample data (products, categories, and an admin user).

2.  **Configuration:**
    *   The database connection settings are in `config.php`. Default is `root` with no password. If your MySQL setup is different, please update this file.

3.  **Accessing the Website:**
    *   Public Store: `http://localhost/SabilsCar/index.php`
    *   Admin Dashboard: `http://localhost/SabilsCar/dashboard/`

4.  **Admin Credentials:**
    *   Username: `admin`
    *   Password: `admin123`

## Features

*   **Public Store:**
    *   Home Page with Hero section and Featured Products.
    *   Shop Page with Category Filter, Search, and Sorting.
    *   Product Details (Modal/Page).
    *   Shopping Cart with dynamic calculations.
    *   Checkout with "Cash on Delivery".
    *   Order Confirmation with **WhatsApp** and **Email** buttons.
    *   Contact Page with form and map.

*   **Admin Dashboard:**
    *   Login System.
    *   Overview Stats.
    *   Manage Products (Add, Edit, Delete).
    *   View Orders and Update Status.
