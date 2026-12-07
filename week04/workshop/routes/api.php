<?php

use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\StudentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Prefixed because the web routes already use the students/courses names.
    Route::apiResource('students', StudentController::class)->names('api.students');
    Route::apiResource('courses', CourseController::class)
        ->names('api.courses')
        ->middlewareFor('update', 'can:manage-course,course');
});
