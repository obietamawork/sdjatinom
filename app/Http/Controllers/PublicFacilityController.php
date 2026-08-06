<?php

namespace App\Http\Controllers;

use App\Enums\FacilityCondition;
use App\Enums\FacilityType;
use App\Models\Facility;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PublicFacilityController extends Controller
{
    /**
     * Display a listing of publicly visible facilities.
     */
    public function index(Request $request)
    {
        $query = Facility::publiclyVisible()->ordered();

        // Filter by type
        $type = $request->input('type');
        if ($type && in_array($type, array_map(fn ($case) => $case->value, FacilityType::cases()))) {
            $query->where('type', $type);
        }

        // Filter by condition
        $condition = $request->input('condition');
        if ($condition && in_array($condition, array_map(fn ($case) => $case->value, FacilityCondition::cases()))) {
            $query->where('condition', $condition);
        }

        $facilities = $query->paginate(12)->withQueryString();

        return view('facilities.index', compact('facilities'));
    }

    /**
     * Display the specified facility.
     */
    public function show(Facility $facility)
    {
        if (! $facility->isPubliclyVisible()) {
            throw new NotFoundHttpException;
        }

        return view('facilities.show', compact('facility'));
    }
}
