# Client Project Tracker API

A RESTful API for managing client projects for a digital agency. The application allows authenticated users to create, view, update, delete, search, filter, sort, and paginate projects.

## Tech Stack

* **Laravel 13**
* **PHP 8.3+**
* **MySQL**
* **Laravel Sanctum** — API authentication
* **Eloquent ORM** — Database interaction
* **Pest** — Automated testing

## Features

### Authentication

* Login using email and password
* Laravel Sanctum token authentication
* Logout
* Retrieve authenticated user
* All project endpoints require authentication

### Project Management

* Create projects
* View all projects
* View a single project
* Update projects
* Soft delete projects

### Project Fields

Each project contains:

| Field        | Type    | Required |
| ------------ | ------- | -------- |
| ID           | Integer | Yes      |
| Client Name  | String  | Yes      |
| Project Name | String  | Yes      |
| Description  | Text    | No       |
| Status       | Enum    | Yes      |
| Priority     | Enum    | Yes      |
| Start Date   | Date    | No       |
| Due Date     | Date    | No       |

### Status Values

* `planning`
* `in_progress`
* `on_hold`
* `completed`

### Priority Values

* `low`
* `medium`
* `high`

### Additional Features

* Search by client name or project name
* Filter by status
* Filter by priority
* Sorting
* Pagination
* Request validation
* Meaningful validation errors
* Soft deletes
* Automated feature tests

---

## Architecture

The application follows a lightweight layered architecture:

```text
HTTP Request
     │
     ▼
Form Request
     │
     ▼
Controller
     │
     ▼
Service
     │
     ▼
Eloquent Model
     │
     ▼
MySQL
```

API responses are transformed through Laravel API Resources.

The project uses PHP backed enums for status and priority to provide type-safe domain values.

### Project Structure

```text
app/
├── Enums/
│   ├── ProjectPriority.php
│   └── ProjectStatus.php
│
├── Http/
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   └── ProjectController.php
│   │
│   ├── Requests/
│   │   ├── LoginRequest.php
│   │   ├── ProjectIndexRequest.php
│   │   ├── StoreProjectRequest.php
│   │   └── UpdateProjectRequest.php
│   │
│   └── Resources/
│       └── ProjectResource.php
│
├── Models/
│   ├── Project.php
│   └── User.php
│
└── Services/
    └── ProjectService.php

database/
├── factories/
│   └── ProjectFactory.php
├── migrations/
├── seeders/
│   ├── AdminUserSeeder.php
│   ├── ProjectSeeder.php
│   └── DatabaseSeeder.php

tests/
└── Feature/
    └── ProjectTest.php
```

---

# Requirements

* PHP 8.3+
* Composer
* MySQL 8+
* Laravel 13
* Node.js is not required for the backend

---

# Installation

Clone the repository:

```bash
git clone <repository-url>
cd client-project-tracker-api
```

Install PHP dependencies:

```bash
composer install
```

Create the environment file:

```bash
cp .env.example .env
```

Generate the application key:

```bash
php artisan key:generate
```

---

# Database Configuration

Create a MySQL database:

```sql
CREATE DATABASE client_project_tracker;
```

Update your `.env` file:

```env
APP_NAME="Client Project Tracker"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=client_project_tracker
DB_USERNAME=root
DB_PASSWORD=
```

Run migrations and seed the database:

```bash
php artisan migrate --seed
```

Or, to completely reset the development database:

```bash
php artisan migrate:fresh --seed
```

The seeders create a development user and sample projects.

---

# Running the Application

Start the Laravel development server:

```bash
php artisan serve
```

The API will be available at:

```text
http://127.0.0.1:8000
```

---

# Authentication

The API uses Laravel Sanctum for token-based authentication.

## Login

```http
POST /api/login
Content-Type: application/json
```

Request:

```json
{
    "email": "admin@example.com",
    "password": "password"
}
```

Response:

```json
{
    "data": {
        "token": "1|xxxxxxxxxxxxxxxx",
        "user": {
            "id": 1,
            "name": "Admin",
            "email": "admin@example.com"
        }
    }
}
```

Use the returned token when accessing protected endpoints:

```http
Authorization: Bearer {token}
```

## Logout

```http
POST /api/logout
Authorization: Bearer {token}
```

Response:

```json
{
    "message": "Logged out successfully."
}
```

## Current User

```http
GET /api/me
Authorization: Bearer {token}
```

---

# Project API

All project endpoints require authentication.

## Get All Projects

```http
GET /api/projects
Authorization: Bearer {token}
```

### Query Parameters

| Parameter   | Description                             |
| ----------- | --------------------------------------- |
| `search`    | Search client or project name           |
| `status`    | Filter by project status                |
| `priority`  | Filter by priority                      |
| `sort`      | Sort by an allowed field                |
| `direction` | `asc` or `desc`                         |
| `per_page`  | Number of records per page, maximum 100 |

Example:

```http
GET /api/projects?search=acme&status=in_progress&priority=high&sort=due_date&direction=asc&per_page=10
```

---

## Get Single Project

```http
GET /api/projects/{id}
Authorization: Bearer {token}
```

Example:

```http
GET /api/projects/1
```

---

## Create Project

```http
POST /api/projects
Authorization: Bearer {token}
Content-Type: application/json
```

Request:

```json
{
    "client_name": "Acme Corporation",
    "project_name": "Website Redesign",
    "description": "Redesign the corporate website.",
    "status": "planning",
    "priority": "high",
    "start_date": "2026-08-10",
    "due_date": "2026-09-30"
}
```

Successful response:

```text
201 Created
```

---

## Update Project

```http
PUT /api/projects/{id}
Authorization: Bearer {token}
Content-Type: application/json
```

Request:

```json
{
    "client_name": "Acme Corporation",
    "project_name": "Website Redesign v2",
    "description": "Updated project description.",
    "status": "in_progress",
    "priority": "high",
    "start_date": "2026-08-10",
    "due_date": "2026-10-15"
}
```

Successful response:

```text
200 OK
```

---

## Delete Project

```http
DELETE /api/projects/{id}
Authorization: Bearer {token}
```

Successful response:

```text
204 No Content
```

Projects are **soft deleted** rather than permanently removed from the database.

---

# Validation

The API validates:

* Client name is required
* Project name is required
* Status must be a valid project status
* Priority must be a valid project priority
* Start date must be a valid date
* Due date must be a valid date
* Due date cannot be earlier than start date
* Search and pagination parameters are validated
* Sort fields are restricted to an approved list

Example validation response:

```json
{
    "message": "The given data was invalid.",
    "errors": {
        "project_name": [
            "The project name field is required."
        ],
        "due_date": [
            "The due date field must be a date after or equal to start date."
        ]
    }
}
```

---

# HTTP Status Codes

| Status | Usage                                          |
| -----: | ---------------------------------------------- |
|  `200` | Successful request                             |
|  `201` | Resource successfully created                  |
|  `204` | Resource successfully deleted                  |
|  `401` | Authentication required or invalid credentials |
|  `404` | Resource not found                             |
|  `422` | Validation failed                              |
|  `500` | Unexpected server error                        |

---

# Testing

The project uses **Pest** for automated feature testing.

Run the complete test suite:

```bash
php artisan test
```

Run only project tests:

```bash
php artisan test tests/Feature/ProjectTest.php
```

The test suite covers:

* Authentication requirements
* Project listing
* Project creation
* Project retrieval
* Project updates
* Project deletion
* Soft deletion
* Missing project handling
* Required field validation
* Invalid status validation
* Invalid priority validation
* Date validation
* Search
* Status filtering
* Priority filtering
* Sorting

Tests use `RefreshDatabase` to ensure an isolated database state between test cases.

---

# Development Data

The project includes factories and seeders for local development.

Reset the database and create sample data:

```bash
php artisan migrate:fresh --seed
```

This creates:

* Development user
* Sample projects
* Additional randomly generated projects

Default development credentials:

```text
Email: admin@example.com
Password: password
```

> These credentials are intended for local development only and should be changed or removed in a production environment.

---

# Design Decisions

## Service Layer

Business operations are separated from HTTP concerns through a service layer. Controllers remain focused on handling requests and responses while application operations are handled by `ProjectService`.

## Form Requests

Dedicated Form Request classes handle input validation, keeping validation rules separate from controllers and making the API easier to maintain.

## PHP Enums

Project status and priority use backed PHP enums to provide type-safe domain values and prevent invalid states from being introduced through application code.

## API Resources

API Resources define the API response contract and allow the backend's database naming convention to remain independent from the frontend API representation.

For example:

```text
Database: client_name
API:      clientName
```

## Soft Deletes

Projects use soft deletes to preserve historical records and allow potential recovery functionality in the future without permanently removing project data.

## Pagination

Project listings are paginated to avoid returning an unbounded number of records as the application grows.

## Query Filtering

Search, filtering, and sorting are implemented using query parameters instead of separate endpoints. This keeps the API extensible while maintaining a simple REST structure.

## Authentication Without Authorization

The application uses Laravel Sanctum to protect the API endpoints. Per-user authorization, roles, and permissions were intentionally not implemented because the current requirements do not define multiple roles, project ownership, or permission levels.

## Database Optimization

The initial database schema intentionally avoids premature optimization. Additional indexes can be introduced based on actual query patterns and performance measurements as the dataset grows.

---

# API Design

The API follows standard REST conventions:

```text
GET     /api/projects
GET     /api/projects/{id}
POST    /api/projects
PUT     /api/projects/{id}
DELETE  /api/projects/{id}
```

The API uses appropriate HTTP status codes and returns JSON responses for API requests.

---

# Future Improvements

If the application requirements expand, possible future improvements include:

* Role-based authorization
* Project ownership
* Restore functionality for soft-deleted projects
* Audit logging
* Advanced reporting
* Full-text search
* Background jobs for notifications
* API rate limiting
* OpenAPI/Swagger documentation
* Docker-based development environment
* CI/CD pipeline
* Production monitoring and logging

These features were intentionally left out of the current implementation to keep the solution focused on the stated requirements.

---

# License

This project was created as a technical assessment and is intended for evaluation purposes.
