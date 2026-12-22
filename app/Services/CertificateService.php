<?php

namespace App\Services;

use App\Models\Course;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class CertificateService
{
    /**
     * Generate a certificate for a user and a course.
     *
     * @param int $userId
     * @param int $courseId
     * @return string URL of the generated certificate
     */
    public static function generate($userId, $courseId)
    {
        // Fetch necessary data for the certificate
        $user = User::findOrFail($userId);
        $course = Course::findOrFail($courseId);

        // Prepare data for the certificate template
        $certificateData = [
            'user_name' => $user->name,
            'course_name' => $course->title,
            'completion_date' => now()->format('d M, Y'),
        ];

        // Generate PDF certificate
        $pdf = Pdf::loadView('certificates.template', $certificateData);

        // Define certificate file name and path
        $fileName = "certificates/{$user->id}_{$course->id}_certificate.pdf";
        Storage::disk('public')->put($fileName, $pdf->output());

        // Return the public URL of the certificate
        return Storage::disk('public')->url($fileName);
    }
}
