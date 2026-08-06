<?php

namespace App\Http\Controllers;

use App\Enums\AchievementCategory;
use App\Enums\AchievementLevel;
use App\Enums\AchievementRecipientType;
use App\Models\Achievement;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PublicAchievementController extends Controller
{
    /**
     * Display a listing of publicly visible achievements.
     */
    public function index(Request $request)
    {
        $query = Achievement::publiclyVisible()->ordered();

        // Filter by category
        $category = $request->input('category');
        if ($category && in_array($category, array_map(fn ($case) => $case->value, AchievementCategory::cases()))) {
            $query->where('category', $category);
        }

        // Filter by level
        $level = $request->input('level');
        if ($level && in_array($level, array_map(fn ($case) => $case->value, AchievementLevel::cases()))) {
            $query->where('level', $level);
        }

        // Filter by recipient type
        $recipientType = $request->input('recipient_type');
        if ($recipientType && in_array($recipientType, array_map(fn ($case) => $case->value, AchievementRecipientType::cases()))) {
            $query->where('recipient_type', $recipientType);
        }

        $achievements = $query->paginate(12)->withQueryString();

        return view('achievements.index', compact('achievements'));
    }

    /**
     * Display the specified achievement.
     */
    public function show(Achievement $achievement)
    {
        if (! $achievement->isPubliclyVisible()) {
            throw new NotFoundHttpException;
        }

        return view('achievements.show', compact('achievement'));
    }
}
