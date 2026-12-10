# Capstone-Project
# BlueBook
<img width="1912" height="908" alt="image" src="https://github.com/user-attachments/assets/5bca20ab-0d0b-47a2-851f-47659f0fff75" />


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

## Run on Wasmer

1. Attach the managed MySQL database to the Wasmer app.
2. Wasmer supplies `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USERNAME`, and `DB_PASSWORD` to the app automatically.
3. For an existing database, run `migrations/20261210_add_app_columns.sql` in the database explorer before deploying. It adds only the two columns the app expects if they are missing.
4. Deploy the updated project to the `capstone-project` Wasmer app.
5. Open the hosted site: <https://capstone-project-xuannn0708.wasmer.app/>.

The app requires all five database environment variables and has no local database fallback. For local development, provide those variables to PHP for a MySQL database you control.

Do not import the full `bluebook_db.sql` dump over a database that already contains data. The dump is for creating a fresh database; it includes the `sessions.location` and `messages.is_read` columns.
