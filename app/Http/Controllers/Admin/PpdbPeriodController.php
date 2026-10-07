<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Ppdb\SavePpdbPeriodAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePpdbPeriodRequest;
use App\Http\Requests\Admin\UpdatePpdbPeriodRequest;
use App\Models\PpdbPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PpdbPeriodController extends Controller
{
    public function index(): View
    {
        $periods = PpdbPeriod::query()->withCount('applicants')->latest('starts_at')->paginate(15);

        return view('admin.ppdb.periods.index', compact('periods'));
    }

    public function create(): View
    {
        return view('admin.ppdb.periods.create');
    }

    public function store(StorePpdbPeriodRequest $request, SavePpdbPeriodAction $action): RedirectResponse
    {
        $action->execute($request->validated());

        return redirect()->route('admin.ppdb.periods.index')->with('success', 'Periode PPDB berhasil dibuat.');
    }

    public function edit(PpdbPeriod $period): View
    {
        return view('admin.ppdb.periods.edit', compact('period'));
    }

    public function update(UpdatePpdbPeriodRequest $request, PpdbPeriod $period, SavePpdbPeriodAction $action): RedirectResponse
    {
        $action->execute($request->validated(), $period);

        return redirect()->route('admin.ppdb.periods.index')->with('success', 'Periode PPDB berhasil diperbarui.');
    }

    public function destroy(PpdbPeriod $period): RedirectResponse
    {
        if ($period->applicants()->exists()) {
            return back()->with('error', 'Periode yang sudah memiliki pendaftar tidak dapat dihapus.');
        }

        $period->delete();

        return redirect()->route('admin.ppdb.periods.index')->with('success', 'Periode PPDB berhasil dihapus.');
    }
}
