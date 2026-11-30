# 6CS056 Workshop 3 - REST API

The training institute application from Workshop 2 (MVC web application for Students and Courses) extended with a REST API, following the Workshop 3 guide, so a mobile application can use the same backend.

The web application is unchanged: web controllers, resource routes, Form Requests, Blade layout and views all work as they did in Workshop 2. The API is added on top of it:

- `php artisan install:api` - API routing installed (Sanctum, `routes/api.php`, personal access tokens table)
- Separate API controllers: `app/Http/Controllers/Api/StudentController.php`, `app/Http/Controllers/Api/CourseController.php` (`--api`, 5 methods each) - API logic is not mixed into the web controllers
- Routes registered with `Route::apiResource` in `routes/api.php`, named `api.students` / `api.courses` because the web routes already use the `students` / `courses` names
- Validation in namespaced Form Request classes:
  - `app/Http/Requests/Student/StoreStudentRequest.php`, `UpdateStudentRequest.php` (unique email, current student ignored on update)
  - `app/Http/Requests/Course/StoreCourseRequest.php`, `UpdateCourseRequest.php`
- API Resources shape every JSON response:
  - `app/Http/Resources/StudentResource.php` - includes `date_of_birth` (Y-m-d) and the computed `age`
  - `app/Http/Resources/CourseResource.php`
- Proper status codes: `201` on create, `200` on read/update, `204` on delete, `404` for missing records, `422` for validation errors

## API endpoints

| Method | URI | Description |
| --- | --- | --- |
| GET | /api/students | List students |
| POST | /api/students | Create a student |
| GET | /api/students/{student} | Show one student |
| PUT/PATCH | /api/students/{student} | Update a student |
| DELETE | /api/students/{student} | Delete a student |
| GET | /api/courses | List courses |
| POST | /api/courses | Create a course |
| GET | /api/courses/{course} | Show one course |
| PUT/PATCH | /api/courses/{course} | Update a course |
| DELETE | /api/courses/{course} | Delete a course |

Verify with `php artisan route:list --path=api`.

### Example

```bash
curl -X POST http://127.0.0.1:8000/api/students \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"name":"Ram Kumar","email":"ram@example.com","phone":"9800000000","date_of_birth":"2004-05-10"}'
```

Response `201 Created`:

```json
{
  "data": {
    "id": 1,
    "name": "Ram Kumar",
    "email": "ram@example.com",
    "phone": "9800000000",
    "address": null,
    "date_of_birth": "2004-05-10",
    "age": 22
  }
}
```

## Data

Student: `name`, `email` (unique), `phone`, `address` (nullable), `date_of_birth` (nullable)

Course: `name`, `description` (nullable), `duration` (weeks), `fee`, `difficulty` (`Easy` / `Medium` / `Hard`), `is_active`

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

## Testing

Automated feature tests cover every API endpoint for both resources (status codes, validation, duplicate email, 404s) and confirm the web pages still work:

```bash
php artisan test
```

The same endpoints can be tested manually with Postman or the Thunder Client VS Code extension against `http://127.0.0.1:8000/api/students` and `http://127.0.0.1:8000/api/courses`.
