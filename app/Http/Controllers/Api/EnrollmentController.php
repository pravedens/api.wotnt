<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CourseEnrollment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EnrollmentController extends Controller
{
    /**
     * Учитель/админ подтверждает или отклоняет заявку.
     */
    public function approve(Request $request, CourseEnrollment $enrollment): JsonResponse
    {
        $this->authorizeTeacher($request, $enrollment);

        $enrollment->update([
            'status' => 'approved',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        // Уведомляем ученика
        $enrollment->user->notify(new \App\Notifications\CourseEnrollmentApproved($enrollment));

        // Назначаем роль «ученик», если её ещё нет
        if (! $enrollment->user->hasRole('student')) {
            $enrollment->user->assignRole('student');
        }

        return response()->json(['status' => 'approved']);
    }

    public function reject(Request $request, CourseEnrollment $enrollment): JsonResponse
    {
        $this->authorizeTeacher($request, $enrollment);

        $enrollment->update([
            'status' => 'rejected',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $enrollment->user->notify(new \App\Notifications\CourseEnrollmentRejected($enrollment));

        return response()->json(['status' => 'rejected']);
    }

    protected function authorizeTeacher(Request $request, CourseEnrollment $enrollment): void
    {
        $user = $request->user();

        if ($user->hasRole('super_admin')) {
            return;
        }

        $isTeacher = $enrollment->course->topics()
            ->with('lessons.teachers')
            ->get()
            ->pluck('lessons')
            ->flatten()
            ->pluck('teachers')
            ->flatten()
            ->contains('id', $user->id);

        if (! $isTeacher) {
            abort(403, 'Только преподаватель курса может обработать заявку.');
        }
    }
}
