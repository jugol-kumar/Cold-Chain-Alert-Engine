<?php

namespace App\Service;

use App\Models\AlertRule;
use App\Models\Sensor;
use Illuminate\Contracts\Pagination\CursorPaginator;

class AlertRuleService
{
    public function getRules(int $perPage): CursorPaginator
    {
        return AlertRule::query()
            ->orderByDesc('id')
            ->cursorPaginate($perPage)
            ->withQueryString();
    }

    public function updateOrCreate(array $data, AlertRule $alertRule = null): AlertRule
    {
        if(is_null($alertRule)) {
            $alertRule = new AlertRule();
        }
        $alertRule->fill($data);
        $alertRule->save();
        return $alertRule->fresh();
    }

    public function delete(AlertRule $alertRule): void
    {
        $alertRule->delete();
    }
}
