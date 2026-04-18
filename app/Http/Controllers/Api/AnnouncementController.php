<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Announcement;
use App\Models\Notification;
use App\Models\User;
use App\Models\Institution;

class AnnouncementController extends Controller
{
    public function index()
    {
        return response()->json(Announcement::with('sender:id,name')->latest()->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string',
            'message' => 'required|string',
            'target_role' => 'nullable|string'
        ]);

        $announcement = Announcement::create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'message' => $validated['message'],
            'target_role' => $validated['target_role'] ?? null,
        ]);

        // --- Notification Logic ---
        $instId = $request->user()->institution_id;
        $institution = Institution::find($instId);
        $settings = $institution->notification_settings ?? [];

        // In this system, we use the Database Notifications for both "Push" intent and in-app bell.
        // We will respect the 'push_on_announcement' flag from settings.
        if (!empty($settings['push_on_announcement'])) {
            $users = User::where('institution_id', $instId)
                ->when($validated['target_role'], function($q) use ($validated) {
                    return $q->where('role', $validated['target_role']);
                })->get();

            foreach ($users as $user) {
                Notification::create([
                    'user_id' => $user->id,
                    'type' => 'announcement',
                    'title' => $validated['title'],
                    'message' => $validated['message'],
                ]);
            }
        }
        // --- End Notification ---

        return response()->json($announcement, 201);
    }
}
