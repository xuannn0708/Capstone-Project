# Capstone-Project
# BlueBook

BlueBook is a web application for creating and joining study sessions. Users can browse sessions, connect with other participants, message each other, and manage their profiles. Administrators can manage users and review feedback.

## Features

- User registration, login, and profile management
- Browse and create study sessions
- Join study sessions and view participants
- Messaging between users
- User feedback and administrator review tools
- Profile picture uploads
- Admin account management

## Built With

- PHP
- MySQL
- HTML and CSS
- JavaScript

## Requirements

- PHP with MySQL support
- MySQL or MariaDB
- A local server environment such as XAMPP, WAMP, or MAMP

## Run Locally

1. Install and start Apache and MySQL using XAMPP, WAMP, or MAMP.
2. Copy the project folder into the server’s web directory. For XAMPP, this is usually `htdocs`.
3. Open phpMyAdmin and create a database named `bluebook_db`.
4. Import the included `bluebook_db.sql` file into that database.
5. If your local MySQL settings differ from the defaults, update the database connection settings in the PHP files.
6. Open the app in your browser, for example:

   ```text
   http://localhost/Capstone-Project-main/
