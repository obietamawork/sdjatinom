<?php

namespace App\Actions\Ppdb;

use App\Models\PpdbPeriod;
use Illuminate\Support\Facades\DB;

class SavePpdbPeriodAction
{
    public function execute(array $data, ?PpdbPeriod $period = null): PpdbPeriod
    {
        return DB::transaction(function () use ($data, $period) {
            $period ??= new PpdbPeriod;
            $period->fill($data);
            $period->is_active = (bool) ($data['is_active'] ?? false);
            $period->save();

            if ($period->is_active) {
                PpdbPeriod::query()
                    ->whereKeyNot($period->getKey())
                    ->where('is_active', true)
                    ->update(['is_active' => false]);
            }

            return $period->refresh();
        });
    }
}
