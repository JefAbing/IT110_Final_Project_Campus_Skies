# Campus Skies
### A Weather-Based Campus Planning Application

Campus Skies is a web-based application designed to help students in Butuan City plan their school day using weather information. It displays hourly temperature and precipitation probability through three main sections: Morning Commute, Lunch on Campus, and Trip Home.

Students can select a forecast hour and save personal notes connected to the selected weather information. The application also provides user authentication to protect personal notes and prevent unauthorized access.

## Features

- **Weather Forecast:** Displays hourly temperature and precipitation probability for Butuan City.
- **Daily Weather Story:** Organizes weather information into three sections:
  - Morning Commute (6:00 AM, 7:00 AM, and 8:00 AM)
  - Lunch on Campus (11:00 AM, 12:00 PM, and 1:00 PM)
  - Trip Home (4:00 PM, 5:00 PM, and 6:00 PM)
- **Forecast Navigation:** Allows users to navigate through available forecast days.
- **User Authentication:** Supports account registration, login, and logout.
- **Personal Notes:** Allows authenticated users to create, view, edit, and delete their own notes.
- **Note Privacy:** Restricts access to personal notes based on the authenticated user.
- **Weather Caching:** Uses cached forecast data to reduce repeated external API requests.
- **Fallback Forecast:** Supports backup or labeled demo forecast data when live weather data is unavailable.

## Technologies Used

### Backend
- PHP 8.4.29
- Laravel 13.48.0
- Composer 2.11.4
- PostgreSQL 17.6

### Frontend
- React 19.3.1
- Inertia.js React 2.3.29
- Tailwind CSS 4.3.5
- Node.js 24.24.0
- npm 11.21.3
- Vite

### External API
- Open-Meteo Forecast API

## Project Structure

The application follows a Laravel and React architecture connected through Inertia.js.

```text
Campus Skies/
│
├── app/
│   ├── Http/
│   │   └── Controllers/
│   │       ├── AuthController.php
│   │       ├── NoteController.php
│   │       └── StoryController.php
│   ├── Models/
│   │   ├── Note.php
│   │   └── User.php
│   └── Services/
│       └── CampusForecast.php
│
├── config/
│   └── campus.php
│
├── database/
│   └── migrations/
│       └── create_notes_table.php
│
├── resources/
│   ├── css/
│   │   └── app.css
│   ├── js/
│   │   ├── pages/
│   │   │   ├── welcome.jsx
│   │   │   ├── dashboard.jsx
│   │   │   └── account.jsx
│   │   └── app.jsx
│   └── views/
│       └── app.blade.php
│
├── routes/
│   └── web.php
│
├── tests/
│   └── Feature/
│       ├── CampusAuthTest.php
│       ├── CampusForecastTest.php
│       └── CampusNotesTest.php
│
├── .env.example
├── artisan
├── composer.json
├── package.json
└── README.md
```

*Note: This structure shows the important project files. Other Laravel framework files and folders are omitted for readability.*

## System Requirements

Before installing and running the project, make sure the following are installed:

- PHP 8.4 or compatible version
- Composer
- Node.js and npm
- PostgreSQL
- Git
- Visual Studio Code or another code editor

## Installation and Setup

### 1. Clone the Repository

Open your terminal and run:

```bash
git clone https://github.com/JefAbing/IT110_Final_Project_Campus_Skies.git
cd Campus-Skies
```

Make sure the folder name matches the folder created after cloning the repository.

### 2. Install Backend Dependencies

Run the following command inside the project folder:

```bash
composer install
```

### 3. Configure the Environment

Create your environment file:

For Windows Command Prompt:

```cmd
copy .env.example .env
```

Generate the application key:

```bash
php artisan key:generate
```

### 4. Configure the PostgreSQL Database

Create a PostgreSQL database for the project.

Open the `.env` file and configure the database connection using your own PostgreSQL credentials.

Example:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=campus_skies
DB_USERNAME=your_database_username
DB_PASSWORD=your_database_password
```

Replace the username and password with your actual PostgreSQL credentials.

### 5. Run Database Migrations

After configuring the database, execute:

```bash
php artisan migrate
```

This creates the required database tables.

### 6. Install Frontend Dependencies

Run:

```bash
npm ci
```

This installs the frontend dependencies using the project's package-lock file.

### 7. Build the Frontend

Run:

```bash
npm run build
```

### 8. Start the Application

Open a terminal and run the Laravel development server:

```bash
php artisan serve
```

For frontend development, open another terminal in the same project folder and run:

```bash
npm run dev
```

Open the local address displayed by Laravel, usually:

```text
http://127.0.0.1:8000
```

## Weather API Integration

Campus Skies uses the Open-Meteo Forecast API to retrieve hourly weather information for Butuan City.

The application uses the following weather information:

- Hourly temperature (`temperature_2m`)
- Hourly precipitation probability (`precipitation_probability`)
- Forecast date and time information

The backend processes the returned forecast data and organizes it into the three sections displayed by the frontend.

### Caching and Fallback

The application implements a 15-minute forecast cache to reduce repeated requests to the external weather API.

When a live API request is unsuccessful, the backend attempts to use previously saved forecast data. If no valid backup is available, the application can display labeled demo data.

## Authentication and Personal Notes

Users must be authenticated to access their personal dashboard and manage their notes.

The application supports the following note operations:

- **Create:** Save a personal note connected to a selected forecast hour.
- **Read:** View saved personal notes.
- **Update:** Edit an existing note.
- **Delete:** Remove a saved note.

Each note is associated with its owner. The backend checks user ownership to prevent other users from accessing or modifying private notes.

## Testing

The backend includes automated feature tests for authentication, weather forecasting, and personal note operations.

To execute the automated test suite, run:

```bash
php artisan test
```

The actual test results should be recorded after running the test suite in the configured environment.

## Team Members and Contributions

| Member | Name | Responsibility |
|---|---|---|
| Member 1 | Barcelona | Backend Development |
| Member 2 | Empang | Frontend Development |
| Member 3 | Abing | Project Management, Quality Assurance, Documentation, and Styling Review |

## External Resources and Acknowledgment

The project uses the following external resources and technologies:

- **Open-Meteo:** Provides weather forecast information.
- **Laravel:** Backend application framework.
- **React:** Frontend JavaScript library.
- **Inertia.js:** Connects the Laravel backend and React frontend.
- **Tailwind CSS:** Provides utility-based interface styling.
- **PostgreSQL:** Relational database management system.

### Weather Data Attribution

Weather data by Open-Meteo, licensed under Creative Commons Attribution 4.0 International (CC BY 4.0).

- Website: https://open-meteo.com/
- License: https://creativecommons.org/licenses/by/4.0/

## AI Assistance Disclosure

ChatGPT was used as a supporting tool during the development of Campus Skies. It helped the group understand Laravel commands, clarify programming concepts, troubleshoot development-related questions, and improve parts of the project. All suggestions were reviewed by the group, and the implementation and testing were carried out by the members.

---

**Project Title:** Campus Skies  
**Course:** IT 110 – Web Systems and Technologies  
**Institution:** Caraga State University
