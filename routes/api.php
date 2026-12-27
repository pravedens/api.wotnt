<?php

use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\ConferenceController;
use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\DailyVerseController;
use App\Http\Controllers\Api\EnrollmentController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\GroupController;
use App\Http\Controllers\Api\LessonProgressController;
use App\Http\Controllers\Api\NotificationSettingsController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\ExtendedProfileController;
use App\Http\Controllers\HomepageController;
use App\Http\Resources\CertificateResource;
use App\Http\Resources\UserResource;
use App\Models\Certificate;
use App\Services\DailyVerseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/homepage', [HomepageController::class, 'index']);

// --- Группа 1: Все авторизованные (включая неподтверждённых) ---
Route::middleware(['auth:sanctum'])->group(function () {
    // ✅ Dashboard доступен всем, т.к. там висит плашка "Подтвердите почту"
    Route::get('/dashboard', fn () => response()->json(['message' => 'Authenticated user']));

    // ✅ /user без verified, чтобы фронтенд знал статус верификации
    Route::get('/user', function (Request $request) {
        return new UserResource($request->user());
    });
});

// --- Группа 2: Только подтверждённые пользователи ---
Route::middleware(['auth:sanctum', 'verified', 'throttle:10,1'])->group(function () {
    // ✅ Маршруты профиля защищены, т.к. туда пускаем только после подтверждения
    Route::put('/user/extended-profile', [ExtendedProfileController::class, 'update']);
    Route::post('/user/avatar', [ExtendedProfileController::class, 'uploadAvatar']);
    Route::delete('/user/avatar', [ExtendedProfileController::class, 'destroyAvatar']);
    Route::post('/user/revoke-consent', [ExtendedProfileController::class, 'revokeConsent']);
});

Route::get('/categories', CategoryController::class);
Route::get('/groups', GroupController::class);
Route::get('/conferences', ConferenceController::class);

Route::get('/posts', [PostController::class, 'index']);
Route::get('/posts/latest', [PostController::class, 'latest']);
Route::get('/posts/{post:slug}', [PostController::class, 'show']);
Route::post('/posts/{post}/view', [PostController::class, 'registerView']);

Route::middleware(['auth:sanctum', 'verified', 'consent'])->group(function () {
    Route::post('/posts/{post}/like', [PostController::class, 'toggleLike']);
    Route::post('/posts/{post}/favorite', [PostController::class, 'toggleFavorite']);
    Route::post('/posts/{post}/comments', [CommentController::class, 'store']);
    Route::put('/comments/{comment}', [CommentController::class, 'update']);
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy']);
    Route::post('/comments/{comment}/like', [CommentController::class, 'toggleLike']);
    Route::get('/user/favorites', [PostController::class, 'favorites']);
});

Route::get('/daily-verse', function (DailyVerseService $service) {
    $verse = $service->getRandom();

    if (! $verse) {
        return response()->json(['error' => 'Стихи дня не найдены'], 404);
    }

    return response()->json($verse);
});

Route::get('/daily-verse', DailyVerseController::class);

Route::get('/events', [EventController::class, 'index']);
Route::get('/events/upcoming', [EventController::class, 'upcoming']);
Route::get('/events/{event:slug}', [EventController::class, 'show']);
Route::post('/events/{event}/attend', [EventController::class, 'attend'])
    ->middleware('auth:sanctum');

// --- Уведомления ---
Route::middleware(['auth:sanctum', 'verified', 'consent'])->group(function () {
    // Сохранение настроек (email/push) и подписки
    Route::put('/user/notification-settings', [NotificationSettingsController::class, 'update']);

    // Получение списка уведомлений (для колокольчика)
    Route::get('/user/notifications', function (Request $request) {
        return $request->user()->notifications()->paginate(20);
    });

    // Отметить уведомление как прочитанное
    Route::post('/user/notifications/{id}/read', function (Request $request, $id) {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return response()->json(['success' => true]);
    });

    // Отметить все как прочитанные
    Route::post('/user/notifications/read-all', function (Request $request) {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json(['success' => true]);
    });

    Route::delete('/user/notifications/clear-read', function (Request $request) {
        $request->user()->notifications()->whereNotNull('read_at')->delete();

        return response()->json(['success' => true]);
    });
});

Route::get('/certificates/verify/{uuid}', function (string $uuid) {
    $cert = Certificate::where('certificate_uuid', $uuid)
        ->with(['course', 'user'])
        ->first();

    if (! $cert) {
        abort(404);
    }

    return response()->json([
        'valid' => true,
        'user' => $cert->user->name,
        'course' => $cert->course->title,
        'issued_at' => $cert->issued_at->toDateString(),
    ]);
})->name('certificates.verify');

// Публичные
Route::get('/courses', [CourseController::class, 'index']);
Route::get('/courses/{course:slug}', [CourseController::class, 'show']);

// Только авторизованные
Route::middleware(['auth:sanctum', 'verified', 'consent'])->group(function () {
    Route::post('/courses/{course:slug}/enroll', [CourseController::class, 'enroll']);
    Route::get('/my/courses', [CourseController::class, 'my']);

    Route::get('/lessons/{lesson}', [LessonProgressController::class, 'show'])->name('lessons.show');
    Route::post('/lessons/{lesson}/essay', [LessonProgressController::class, 'submitEssay']);
    Route::post('/lessons/{lesson}/test', [LessonProgressController::class, 'submitTest']);
    Route::post('/lessons/{lesson}/complete', [LessonProgressController::class, 'complete']);

    // Преподаватель / админ
    Route::post('/enrollments/{enrollment}/approve', [EnrollmentController::class, 'approve']);
    Route::post('/enrollments/{enrollment}/reject', [EnrollmentController::class, 'reject']);

    Route::post('/lesson-progress/{progress}/review', [LessonProgressController::class, 'reviewEssay']);
});

Route::middleware(['auth:sanctum', 'verified'])->group(function () {
    Route::get('/my/certificates', function (Request $request) {
        return CertificateResource::collection(
            Certificate::where('user_id', $request->user()->id)
                ->with('course')
                ->orderByDesc('issued_at')
                ->get()
        );
    });
});
