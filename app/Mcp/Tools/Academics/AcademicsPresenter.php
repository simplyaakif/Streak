<?php

namespace App\Mcp\Tools\Academics;

use App\Models\Batch;
use App\Models\BatchStudent;
use App\Models\Course;
use App\Models\Lesson;

/**
 * Shapes course, batch, lesson and enrollment records for MCP responses.
 */
class AcademicsPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function course(Course $course): array
    {
        return [
            'id' => $course->id,
            'title' => $course->title,
            'price' => (float) $course->price,
            'duration' => $course->duration,
            'description' => $course->description,
            'allow_installments' => $course->allowsInstallments(),
            'allow_discount' => $course->allowsDiscount(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function batch(Batch $batch): array
    {
        return [
            'id' => $batch->id,
            'title' => $batch->title,
            'course_id' => $batch->course_id,
            'course' => $batch->course?->title,
            'class_time' => $batch->time,
            'seat_limit' => $batch->limit,
            'session_duration' => $batch->session_duration,
            'is_individual' => (bool) $batch->is_sale_skip,
            'description' => $batch->description,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function lesson(Lesson $lesson): array
    {
        return [
            'id' => $lesson->id,
            'date' => $lesson->date ? (string) $lesson->date : null,
            'batch' => $lesson->batch?->title,
            'instructor' => $lesson->user?->name,
            'title' => $lesson->title,
            'short_description' => $lesson->short_description,
            'long_description' => $lesson->long_description,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function enrollment(BatchStudent $enrollment): array
    {
        return [
            'admission_id' => $enrollment->id,
            'student_id' => $enrollment->student_id,
            'student' => $enrollment->student?->name,
            'mobile' => $enrollment->student?->mobile,
            'batch_id' => $enrollment->batch_id,
            'batch' => $enrollment->batch?->title,
            'status' => $enrollment->status,
            'status_comments' => $enrollment->status_comments,
            'session_start_date' => $enrollment->session_start_date,
            'session_end_date' => $enrollment->session_end_date,
            'enrolled_at' => $enrollment->created_at?->toDateString(),
        ];
    }
}
