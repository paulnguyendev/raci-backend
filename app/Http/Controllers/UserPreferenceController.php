<?php

namespace App\Http\Controllers;

use App\Models\UserNotificationPref;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserPreferenceController extends Controller
{
    /**
     * Get notification preferences for authenticated user.
     */
    public function getPreferences(Request $request): JsonResponse
    {
        $user = $request->user();

        // Get or create preferences
        $prefs = UserNotificationPref::firstOrCreate(
            ['user_id' => $user->id],
            [
                'in_app_enabled' => true,
                'email_enabled' => true,
                'digest' => 'immediate',
                'quiet_hours_start' => '22:00',
                'quiet_hours_end' => '07:00',
            ]
        );

        return response()->json([
            'data' => [
                'in_app_enabled' => $prefs->in_app_enabled,
                'email_enabled' => $prefs->email_enabled,
                'digest_frequency' => $prefs->digest,
                'quiet_hours_enabled' => !is_null($prefs->quiet_hours_start) && !is_null($prefs->quiet_hours_end),
                'quiet_hours_start' => $prefs->quiet_hours_start ? $prefs->quiet_hours_start->format('H:i') : '',
                'quiet_hours_end' => $prefs->quiet_hours_end ? $prefs->quiet_hours_end->format('H:i') : '',
            ],
        ]);
    }

    /**
     * Update notification preferences for authenticated user.
     */
    public function updatePreferences(Request $request): JsonResponse
    {
        $user = $request->user();

        // Validate input
        $validated = $request->validate([
            'in_app_enabled' => 'required|boolean',
            'email_enabled' => 'required|boolean',
            'digest_frequency' => 'required|in:immediate,hourly,daily,weekly',
            'quiet_hours_enabled' => 'required|boolean',
            'quiet_hours_start' => 'nullable|date_format:H:i',
            'quiet_hours_end' => 'nullable|date_format:H:i',
        ]);

        // Validate quiet hours logic
        if ($validated['quiet_hours_enabled']) {
            if (!$validated['quiet_hours_start'] || !$validated['quiet_hours_end']) {
                return response()->json([
                    'message' => 'Quiet hours start and end times are required when enabled',
                ], 422);
            }

            if ($validated['quiet_hours_start'] >= $validated['quiet_hours_end']) {
                return response()->json([
                    'message' => 'Quiet hours start time must be before end time',
                ], 422);
            }
        }

        // Get or create preferences
        $prefs = UserNotificationPref::firstOrCreate(
            ['user_id' => $user->id]
        );

        // Update preferences
        $prefs->update([
            'in_app_enabled' => $validated['in_app_enabled'],
            'email_enabled' => $validated['email_enabled'],
            'digest' => $validated['digest_frequency'],
            'quiet_hours_start' => $validated['quiet_hours_enabled'] ? $validated['quiet_hours_start'] : null,
            'quiet_hours_end' => $validated['quiet_hours_enabled'] ? $validated['quiet_hours_end'] : null,
        ]);

        return response()->json([
            'message' => 'Preferences updated successfully',
            'data' => [
                'in_app_enabled' => $prefs->in_app_enabled,
                'email_enabled' => $prefs->email_enabled,
                'digest_frequency' => $prefs->digest,
                'quiet_hours_enabled' => !is_null($prefs->quiet_hours_start) && !is_null($prefs->quiet_hours_end),
                'quiet_hours_start' => $prefs->quiet_hours_start ? $prefs->quiet_hours_start->format('H:i') : '',
                'quiet_hours_end' => $prefs->quiet_hours_end ? $prefs->quiet_hours_end->format('H:i') : '',
            ],
        ]);
    }
}

