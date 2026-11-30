# 6CS056 Workshop 2 - MVC Refactor

The training institute web application from Workshop 1, refactored to MVC following the Week 2 workshop guide. The application behaves exactly as it did in Week 1 - nothing was added or removed for the user - but the code is now organised so each part has one clear responsibility.

## What changed from Week 1

- Request logic moved out of `routes/web.php` closures into `StudentController` and `CourseController` (`app/Http/Controllers/`)
- Routes reduced to two lines with `Route::resource('students', ...)` and `Route::resource('courses', ...)`
- Named routes used everywhere in the views instead of hard-coded URLs
- Route model binding: controller methods receive `Student $student` / `Course $course` directly (missing records return 404 automatically)
- Validation moved into Form Request classes: `StoreStudentRequest`, `UpdateStudentRequest`, `StoreCourseRequest`, `UpdateCourseRequest` (`app/Http/Requests/`)
- Models gained data responsibility: `date_of_birth` cast and an `age` accessor on `Student`; `is_active` / `fee` casts on `Course`
- Views share one layout (`resources/views/layouts/app.blade.php`) and an errors partial (`resources/views/partials/errors.blade.php`) instead of repeating HTML in every page
- Model factories and seeders for Students and Courses, plus feature tests for the web pages

Request flow: Route -> Form Request (validation) -> Controller -> Model -> MySQL, with Blade views rendering the response.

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

Verify the routes with `php artisan route:list --except-vendor` (7 routes each for `students.*` and `courses.*`).

## Testing

```bash
php artisan test
```
