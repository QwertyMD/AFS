# 6CS056 Workshop 4 - Authentication and Authorization

The training institute application supports registration, login and logout. Authenticated users can manage shared students and their own courses; administrators can manage every course.

The web and API routes require authentication. The API uses Sanctum bearer tokens; course ownership is enforced by the same `manage-course` gate for both interfaces.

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
  -H "Authorization: Bearer YOUR_TOKEN" \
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

Seeding creates `admin@example.com` only if that email is absent. In local development the example password is `Admin@123`; set `ADMIN_SEED_PASSWORD` in `.env` to choose another password before seeding. Production seeding requires a different, unique `ADMIN_SEED_PASSWORD`. Re-seeding never resets an existing password; if the email belongs to a non-admin, seeding stops without promoting that account. No demo records are seeded.

There is no password-change screen yet. To change the seeded password, use `php artisan tinker` and assign a new password to the administrator's `password` property, then save; the User model hashes it automatically.

Stop course writes during migration. The ownership migration requires an empty `courses` table and stops before altering either table if courses exist. For existing data, back up the database and replace/adapt the pending migration with an explicit, verified course-to-user mapping: add a nullable owner column, populate every course from the agreed mapping, verify every owner exists, then enforce the non-null foreign key and add the user role default. Do not delete courses or guess owners. The migration's rollback removes ownership information; on MySQL, failed schema changes may require manual recovery.

Every new course is assigned to the authenticated user. Neither web nor API clients can choose or change its owner.

For local API testing, create a token for an existing user using `php artisan tinker`:

```php
App\Models\User::where('email', 'admin@example.com')->firstOrFail()->createToken('local-testing')->plainTextToken;
```

Send the token as `Authorization: Bearer YOUR_TOKEN`. Keep tokens private and revoke them when no longer needed. The API does not provide a public token-creation endpoint.

Web UI: http://127.0.0.1:8000/students and http://127.0.0.1:8000/courses

## Testing

Automated feature tests cover authentication, ownership and administrator access, shared students, and the web and API resource endpoints:

```bash
php artisan test
```

The default test configuration forces an in-memory SQLite database and requires PHP's SQLite extension. To test with MySQL, use a separate PHPUnit configuration pointing to a disposable database and explicitly clear `DB_URL`; the tests recreate its tables. Clear any cached application configuration before testing.

The same endpoints can be tested manually with Postman or the Thunder Client VS Code extension against `http://127.0.0.1:8000/api/students` and `http://127.0.0.1:8000/api/courses`.
