<?php

namespace App\Constants;

class WebhookEvents
{
    public const string ALERT_TRIGGERED = 'alert.triggered';
    public const string ALERT_RESOLVED = 'alert.resolved';
    public const string SENSOR_OFFLINE = 'sensor.offline';

    public const array ALL = [
        self::ALERT_TRIGGERED,
        self::ALERT_RESOLVED,
        self::SENSOR_OFFLINE,
    ];

    public static function getEvents(): array
    {
        return self::ALL;
    }
}
