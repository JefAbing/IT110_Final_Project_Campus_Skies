# IT110_Final_Project_Campus_Skies
# Campus Skies

### A Weather-Based Campus Planning Application

Campus Skies is a web-based application designed to help students in Butuan City plan their school day using weather information. It displays hourly temperature and precipitation probability through three main sections: Morning Commute, Lunch on Campus, and Trip Home.

Students can select a forecast hour and save personal notes connected to the selected weather information. The application also provides user authentication to protect personal notes and prevent unauthorized access.

## Features

- **Weather Forecast:** Displays hourly temperature and precipitation probability for Butuan City.
- **Daily Weather Story:** Organizes forecast information into three sections:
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
- Laravel 13
- PHP
- PostgreSQL
- Laravel HTTP Client

### Frontend
- React 19
- Inertia.js 2
- Tailwind CSS 4
- TypeScript
- Vite

### External API
- Open-Meteo Forecast API

## Project Structure

The application follows a Laravel and React architecture connected through Inertia.js.

Important backend directories and files include:

- `app/Http/Controllers/` – handles application requests and note operations.
- `app/Models/` – contains application models.
- `app/Services/CampusForecast.php` – handles weather forecast retrieval and processing.
- `config/campus.php` – contains campus forecast configuration.
- `database/migrations/` – contains database structure definitions.
- `routes/web.php` – defines application routes.

Important frontend files and directories include:

- `resources/js/pages/` – contains the React application pages.
- `resources/js/components/` – contains reusable interface components, if present in the integrated version.
- `resources/js/app.jsx` – frontend entry point, subject to the final integration setup.
- `resources/css/` – contains styling files.

## Requirements

Before running the project, make sure the following are installed:

- PHP 8.4
- Composer
- Node.js and npm
- PostgreSQL
- Git

The required PHP extensions and database configuration should also be available.

## Installation and Setup

### 1. Clone the Repository

```bash
git clone YOUR_GITHUB_REPOSITORY_URL
cd YOUR_PROJECT_FOLDER
```

Replace the repository URL and folder name with the actual project information.

### 2. Install Backend Dependencies

```bash
composer install
```

### 3. Configure the Environment

Copy the example environment file:

```bash
cp .env.example .env
```

For Windows Command Prompt, you may use:

```cmd
copy .env.example .env
```

Generate the application key:

```bash
php artisan key:generate
```

### 4. Configure the Database

Create a PostgreSQL database for the project and update the database settings in `.env`.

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

```bash
php artisan migrate
```

### 6. Install Frontend Dependencies

```bash
npm install
```

### 7. Build the Frontend

```bash
npm run build
```

### 8. Start the Application

Run the Laravel development server:

```bash
php artisan serve
```

Open the local address displayed in the terminal, usually:

```text
http://127.0.0.1:8000
```

For frontend development with Vite, open another terminal and run:

```bash
npm run dev
```

## Weather API Integration

Campus Skies uses the Open-Meteo Forecast API to retrieve hourly weather information.

The application uses the following weather information:

- Hourly temperature.
- Hourly precipitation probability.
- Forecast date and time information.

The backend processes the returned forecast data and organizes it into the three sections used by the frontend.

Weather data attribution:

Weather data by Open-Meteo. Licensed under Creative Commons Attribution 4.0 International (CC BY 4.0).

- API: https://open-meteo.com/
- License: https://creativecommons.org/licenses/by/4.0/

## Authentication and Personal Notes

Users must be authenticated to access their personal dashboard and manage their notes.

The application supports the following note operations:

- Create a note.
- View saved notes.
- Edit a note.
- Delete a note.

Each note is associated with its owner. The backend checks user ownership to prevent other users from accessing or modifying private notes.

## Testing

The backend includes automated feature tests for authentication, weather forecasting, and personal note operations.

To execute the automated test suite:

```bash
php artisan test
```

Record the actual test results after executing the command.

## Team Members and Contributions

| Member | Responsibility |
|---|---|
| Member 1 | Backend Development |
| Member 2 | Frontend Development |
| Member 3 | Project Management, Quality Assurance, Documentation, and Styling Review |

Replace these labels with the actual names and confirmed contributions of the group members.

## External Resources and Acknowledgment

- Open-Meteo – Weather forecast data.
- Laravel – Backend framework.
- React – Frontend library.
- Inertia.js – Frontend and backend integration.
- Tailwind CSS – Interface styling.

## AI Assistance Disclosure

AI assistance was used during project development and documentation preparation. The group should identify the actual tools used, the tasks they assisted with, and the changes and verification performed by the members.

**Project:** Campus Skies  
**Course:** IT 110 – Web Systems and Technologies  
**Institution:** Caraga State University
