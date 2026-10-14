<?php

namespace App\Mcp\Tools\Registrations;

use App\Models\OnlineRegistration;

/**
 * Shapes OnlineRegistration records for MCP responses.
 */
class RegistrationPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function summary(OnlineRegistration $registration): array
    {
        $latest = $registration->latestStatus();

        return [
            'id' => $registration->id,
            'submitted_at' => $registration->created_at?->toDateTimeString(),
            'name' => $registration->name,
            'father_name' => $registration->father_name,
            'mobile' => $registration->pakistan_mobile,
            'whatsapp' => $registration->whatsapp_mobile,
            'email' => $registration->email,
            'courses' => $registration->courses->pluck('title')->all(),
            'campus' => $registration->campus?->name,
            'mode_of_learning' => $registration->mode_of_learning,
            'reference' => $registration->ace_reference,
            'status' => $latest['status'] ?? 'Pending',
            'status_date' => $latest['date'] ?? null,
            'status_message' => $latest['message'] ?? null,
        ];
    }
}
