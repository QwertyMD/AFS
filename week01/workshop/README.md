# 6CS056 Workshop 1 - Students and Courses CRUD

The first working version of the training institute web application, following the Week 1 workshop guide. It manages two independent resources, Students and Courses, with full CRUD, form validation and database storage in MySQL.

At this stage everything is deliberately kept simple: all request handling lives in route closures in `routes/web.php`. Later workshops reorganise and extend this same application.

## What is included

- Laravel project configured for a MySQL database (`WorkshopDB`)
- Migrations and Eloquent models for `students` and `courses`
- Create, list, view, edit and delete for both resources
- Server-side validation in the routes, with error messages and old input shown in the forms
- Blade views in `resources/views/student/` and `resources/views/course/` (list, create, detail, edit)

## Data

Student: `name`, `email` (unique), `phone`, `address` (nullable), `date_of_birth` (nullable)

Course: `name`, `description` (nullable), `duration` (weeks), `fee`, `difficulty` (`Easy` / `Medium` / `Hard`), `is_active`

## Routes

All routes are closures in `routes/web.php`:

| Method | URI | Description |
| --- | --- | --- |
| GET | /students | List students |
| GET | /students/create | Show create form |
| POST | /students | Create a student |
| GET | /students/{id} | Show one student |
| GET | /students/{id}/edit | Show edit form |
| PUT | /students/{id} | Update a student |
| DELETE | /students/{id} | Delete a student |
| GET | /courses | List courses |
| GET | /courses/create | Show create form |
| POST | /courses | Create a course |
| GET | /courses/{id} | Show one course |
| GET | /courses/{id}/edit | Show edit form |
| PUT | /courses/{id} | Update a course |
| DELETE | /courses/{id} | Delete a course |

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Create the MySQL database, then configure `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=WorkshopDB
DB_USERNAME=root
DB_PASSWORD=
```

```bash
php artisan migrate --seed
php artisan serve
```

Web UI: http://127.0.0.1:8000/students and http://127.0.0.1:8000/courses
