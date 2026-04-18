<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\CourseReview;
use App\Models\Enrollment;

class CourseReviewController extends Controller
{
    public function index($courseId) {
        $reviews = CourseReview::with('user:id,name')->where('course_id', $courseId)->get();
        return response()->json($reviews);
    }

    public function store(Request $request, $courseId) {
        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string'
        ]);

        // Check if student is enrolled
        $isEnrolled = Enrollment::where('user_id', $request->user()->id)
            ->where('course_id', $courseId)
            ->exists();
        
        if (!$isEnrolled) {
            return response()->json(['message' => 'You must be enrolled in this course to leave a review.'], 403);
        }

        $review = CourseReview::updateOrCreate(
            ['user_id' => $request->user()->id, 'course_id' => $courseId],
            ['rating' => $request->rating, 'comment' => $request->comment]
        );

        return response()->json($review, 201);
    }
}
