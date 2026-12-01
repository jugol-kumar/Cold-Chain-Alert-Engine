<?php

namespace App\Service;

use App\Models\Sensor;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Support\Facades\DB;

class SensorService
{
    public function getSensors(int $perPage): CursorPaginator
    {
        return Sensor::query()
            ->orderByDesc('id')
            ->cursorPaginate($perPage)
            ->withQueryString();
    }

    public function updateOrCreate(array $data, Sensor $sensor = null): Sensor
    {
        if(empty($sensor)){
            $sensor = new Sensor();
        }
        $sensor->fill($data);
        $sensor->save();
        return $sensor->fresh();
    }

    public function delete(Sensor $sensor): void
    {
        DB::transaction(function () use ($sensor) {
            abort_if($sensor->alertRules()->withTrashed()->exists() || $sensor->alerts()->exists(), 409);
            $sensor->delete();
        });
    }
}
