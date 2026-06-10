<<<<<<< HEAD
# NoteIntel API - 24/7 Live Analysis Notepad

## Project Overview
A complete API-first note-taking application with AI-powered business analysis, built for solo entrepreneurs.

## Features
- ✅ **User Authentication**: JWT-based secure login/registration
- ✅ **Notes Management**: Create, read, update, delete notes
- ✅ **AI Analysis**: Automatic sentiment analysis, insights, and recommendations
- ✅ **Request Logging**: Every API call is logged to the database
- ✅ **API Versioning**: /v1/ endpoints (forward-compatible)
- ✅ **Interactive Playground**: Built-in API tester on the landing page

## Setup Instructions

### 1. Database Setup
First, import the database schema into your MySQL server:

```bash
# Using command line:
mysql -u root -p < database/schema.sql

# Or use phpMyAdmin to import database/schema.sql
```

This creates:
- `noteintel` database
- `users` table
- `notes` table
- `analyses` table
- `requests` table
- `api_keys` table

### 2. Configure API
Edit `api/config/config.php` if you need to change database credentials or JWT secret:

```php
return [
    'db' => [
        'host' => 'localhost',
        'dbname' => 'noteintel',
        'username' => 'root', // your DB username
        'password' => '',     // your DB password
        'charset' => 'utf8mb4'
    ],
    // ...
];
```

### 3. Start the Server
Make sure your XAMPP (Apache + MySQL) is running!

### 4. Access the Application
- Landing Page & Playground: `http://localhost/live_notepad/`
- API Base URL: `http://localhost/live_notepad/api/v1/`

## API Endpoints

### Authentication
- `POST /api/v1/auth`: Get JWT token (auto-creates user if email doesn't exist)
  - Body: `{"email": "demo@noteintel.io", "password": "demo123"}`

### Notes
- `GET /api/v1/notes`: List all notes for authenticated user
- `POST /api/v1/notes`: Create a new note (triggers AI analysis)
- `GET /api/v1/notes/{id}`: Get a single note with analysis
- `PUT /api/v1/notes/{id}`: Update note content (re-triggers analysis)
- `DELETE /api/v1/notes/{id}`: Delete a note
- `POST /api/v1/notes/analyze`: Analyze text without saving
- `GET /api/v1/notes/insights/daily`: Get daily insights summary

## Technologies Used
- Backend: PHP (vanilla, no framework)
- Database: MySQL
- Frontend: HTML5, CSS3, Vanilla JS
- Auth: JWT
=======
# live_notepad
>>>>>>> a8cf029d62f1bf32d7ebd6d01190d8df867c1b60
