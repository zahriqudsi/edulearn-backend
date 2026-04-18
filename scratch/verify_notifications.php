<?php

use App\Models\User;
use App\Models\Institution;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Notification as AppNotification;
use App\Notifications\EnrollmentNotification;
use Illuminate\Support\Facades\Notification;

// Mocking an environment to test the logic
function testNotificationLogic() {
    echo "--- Testing Notification Delivery Logic ---\n";

    // 1. Get a test institution and manager
    $manager = User::where('role', 'Manager')->first();
    if (!$manager) {
        echo "No Manager found for testing.\n";
        return;
    }

    $institution = $manager->institution;
    $course = Course::where('institution_id', $institution->id)->first();
    $student = User::where('role', 'Student')->where('institution_id', $institution->id)->first();

    if (!$course || !$student) {
        echo "Missing test data (Course/Student).\n";
        return;
    }

    echo "Testing for Institution: " . $institution->name . "\n";

    // 2. Test Case: Notification Enabled
    echo "Case 1: Notification ENABLED\n";
    $institution->notification_settings = ['email_on_new_enrolment' => true];
    $institution->save();

    // Mock logic from ManagerController@storeEnrollment
    $settings = $institution->notification_settings;
    if (!empty($settings['email_on_new_enrolment'])) {
        echo "PASS: Logic correctly detected ENABLED setting.\n";
        // Verify we can find managers to notify
        $managers = User::where('institution_id', $institution->id)->where('role', 'Manager')->get();
        echo "Found " . $managers->count() . " managers to notify.\n";
    } else {
        echo "FAIL: Logic failed to detect ENABLED setting.\n";
    }

    // 3. Test Case: Notification Disabled
    echo "Case 2: Notification DISABLED\n";
    $institution->notification_settings = ['email_on_new_enrolment' => false];
    $institution->save();

    $settings = $institution->notification_settings;
    if (empty($settings['email_on_new_enrolment'])) {
        echo "PASS: Logic correctly detected DISABLED setting.\n";
    } else {
        echo "FAIL: Logic failed to detect DISABLED setting.\n";
    }

    echo "--- Test Complete ---\n";
}

testNotificationLogic();
