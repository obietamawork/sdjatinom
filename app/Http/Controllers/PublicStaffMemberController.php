<?php

namespace App\Http\Controllers;

use App\Models\StaffMember;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PublicStaffMemberController extends Controller
{
    /**
     * Display a listing of publicly visible staff members.
     *
     * Teachers and staff are shown in separate sections.
     * When no type filter is applied, two separate queries
     * are used because the expected number of staff members
     * in a primary school is small.
     */
    public function index(Request $request)
    {
        $type = $request->input('type');

        if ($type === 'teacher') {
            $staffMembers = StaffMember::publiclyVisible()
                ->teachers()
                ->ordered()
                ->paginate(20)
                ->withQueryString();

            return view('staff-members.index', compact('staffMembers', 'type'));
        }

        if ($type === 'staff') {
            $staffMembers = StaffMember::publiclyVisible()
                ->staff()
                ->ordered()
                ->paginate(20)
                ->withQueryString();

            return view('staff-members.index', compact('staffMembers', 'type'));
        }

        $teachers = StaffMember::publiclyVisible()
            ->teachers()
            ->ordered()
            ->get();

        $staff = StaffMember::publiclyVisible()
            ->staff()
            ->ordered()
            ->get();

        return view('staff-members.index', compact('teachers', 'staff'));
    }

    /**
     * Display the specified staff member.
     */
    public function show(StaffMember $staffMember)
    {
        if (! $staffMember->isPubliclyVisible()) {
            throw new NotFoundHttpException;
        }

        return view('staff-members.show', compact('staffMember'));
    }
}
