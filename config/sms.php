<?php

return [
    // "log" is for local development only. Null disables SMS. See docs/sms.md.
    'driver' => env('SMS_DRIVER'),

    'daily_limit' => (int) env('SMS_DAILY_LIMIT', 5),
];
