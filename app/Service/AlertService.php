<?php

namespace App\Service;

use App\Models\Alert;
use App\Models\AlertRule;
use App\Models\Sensor;
use App\Models\SensorReading;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class AlertService
{
    public function __construct(private WebhookPublisher $webhookPublisher)
    {
    }

    public function executeAlert(Sensor $sensor, CarbonImmutable $readingAt): void
    {
        foreach ($sensor->alertRules()->orderBy('id')->get() as $rule) {
            $this->executeAlertRule($rule, $readingAt);
        }
    }

    private function executeAlertRule(AlertRule $rule, CarbonImmutable $readingAt): void
    {
        $lastReading = $this->readings($rule, breaking: false)
            ->where('recorded_at', '<', $readingAt)
            ->orderByDesc('recorded_at')
            ->first()?->recorded_at;

        while (true) {
            $openAlert = Alert::where('alert_rule_id', $rule->id)
                ->whereNull('ended_at')
                ->first();

            if ($openAlert !== null) {
                $good = $this->firstReading($rule, breaking: false, after: $openAlert->started_at);

                if ($good === null) {
                    return;
                }

                $this->resolve($rule, $openAlert, $good);

                continue;
            }

            $lastEndedAt = Alert::where('alert_rule_id', $rule->id)
                ->orderByDesc('ended_at')
                ->first()?->ended_at;

            $bad = $this->firstReading(
                $rule,
                breaking: true,
                after: $this->later($lastReading, $lastEndedAt),
                from: $rule->active_from,
            );

            if ($bad === null) {
                return;
            }

            $good = $this->firstReading($rule, breaking: false, after: $bad->recorded_at);

            $mustHoldUntil = CarbonImmutable::parse($bad->recorded_at)->addMinutes((int) $rule->duration_minutes);

            $trigger = $this->readings($rule, breaking: true)
                ->where('recorded_at', '>=', $mustHoldUntil)
                ->when($good, fn (Builder $q) => $q->where('recorded_at', '<', $good->recorded_at))
                ->orderBy('recorded_at')
                ->first();

            if ($trigger !== null) {
                $this->trigger($rule, $bad, $trigger);
                continue;
            }

            if ($good === null) {
                return;
            }

            $lastReading = $good->recorded_at;
        }
    }

    private function trigger(AlertRule $rule, SensorReading $first, SensorReading $trigger): void
    {
        $alert = new Alert();

        $alert->forceFill([
            'sensor_id' => $rule->sensor_id,
            'alert_rule_id' => $rule->id,
            'state' => 'alerting',
            'breach_started_at' => $first->recorded_at,
            'started_at' => $trigger->recorded_at,
            'trigger_value' => $trigger->value,
        ])->save();

        $rule->forceFill(['state' => 'alerting'])->save();

        $this->publish('alert.triggered', $rule, $trigger->value);
    }

    private function resolve(AlertRule $rule, Alert $alert, SensorReading $sensorReading): void
    {
        $alert->forceFill(['state' => 'resolved', 'ended_at' => $sensorReading->recorded_at])->save();

        $rule->forceFill(['state' => 'resolved'])->save();

        $this->publish('alert.resolved', $rule, $sensorReading->value);
    }

    private function publish(string $type, AlertRule $rule, float $value): void
    {
        $this->webhookPublisher->publish($type, [
            'sensor_id' => $rule->sensor->external_id,
            'rule_id' => $rule->id,
            'value' => $value,
            'threshold' => (float) $rule->threshold,
        ]);
    }

    private function readings(AlertRule $rule, bool $breaking): Builder
    {
        if ($rule->operator === '>') {
            $comparison = $breaking ? '>' : '<=';
        } else {
            $comparison = $breaking ? '<' : '>=';
        }

        return SensorReading::query()
            ->where('sensor_id', $rule->sensor_id)
            ->where('value', $comparison, $rule->threshold);
    }

    private function firstReading(
        AlertRule $rule,
        bool $breaking,
        mixed $after = null,
        mixed $from = null,
    ): ?SensorReading {
        return $this->readings($rule, $breaking)
            ->when($after, fn (Builder $q) => $q->where('recorded_at', '>', $after))
            ->when($from, fn (Builder $q) => $q->where('recorded_at', '>=', $from))
            ->orderBy('recorded_at')
            ->first();
    }

    private function later(mixed $a, mixed $b): mixed
    {
        if ($a === null || $b === null) {
            return $a ?? $b;
        }

        return CarbonImmutable::parse($a)->greaterThan(CarbonImmutable::parse($b)) ? $a : $b;
    }
}
