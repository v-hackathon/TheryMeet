# TheryMeet

A modern, real-time video conferencing application built with **Laravel**, **WebRTC**, and **WebSockets**. TheryMeet empowers users to create secure meeting rooms, seamlessly join them, and communicate via high-quality video and audio in real-time.

## Key Features

- Real-time peer-to-peer video & audio communication (WebRTC)
- Instant meeting room creation
- Shareable meeting links
- Powered by Laravel WebSockets (Reverb/Pusher) for fast signaling

## Prerequisites

Before setting up the project, ensure you have the following installed on your system:
- PHP >= 8.2
- Composer
- Node.js & NPM
- A database server (MySQL, PostgreSQL, or SQLite)

## Installation & Setup Guide

Follow these steps to get the project up and running locally:

### 1. Clone the repository
```bash
git clone <repository-url>
cd zoom-clone
```

### 2. Install PHP Dependencies
Install the required Laravel packages using Composer:
```bash
composer install
```

### 3. Install NPM Dependencies
Install the required frontend packages:
```bash
npm install
```

### 4. Environment Configuration
Create your local environment file by copying the example provided:
```bash
cp .env.example .env
```
Once copied, generate an application key:
```bash
php artisan key:generate
```

### 5. Database Setup
Update your `.env` file with your database credentials. (By default it's configured for SQLite).
If using MySQL, configure as follows:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database_name
DB_USERNAME=your_database_user
DB_PASSWORD=your_database_password
```
Run the database migrations:
```bash
php artisan migrate
```

### 6. WebSocket / Broadcasting Setup
This project uses WebRTC signaling, which relies on Laravel Echo and WebSockets.
Make sure your `.env` file is properly configured. By default, TheryMeet is set up to use Laravel Reverb.
```env
BROADCAST_CONNECTION=reverb
```

### 7. Run the Application

You need to run three processes simultaneously in separate terminal windows.

**Terminal 1:** Start the Laravel Development Server
```bash
php artisan serve
```

**Terminal 2:** Start the Vite Development Server (for frontend assets)
```bash
npm run dev
```

**Terminal 3:** Start the WebSocket server (Laravel Reverb)
```bash
php artisan reverb:start
```

## Usage
Visit `http://localhost:8000` in your browser. You can create a meeting room and share the generated link with others to join the call instantly via WebRTC.

## Credits
Made by **Therynox** and founder **Vaibhav Langariya**.
