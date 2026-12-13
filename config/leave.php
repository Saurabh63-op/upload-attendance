<?php

return [
    // Days of week that are never counted as leave days (0 = Sunday ... 6 = Saturday).
    'weekly_off' => [0],

    // Yearly quota per employee. quota = null means unlimited (e.g. unpaid leave).
    'types' => [
        'casual' => ['label' => 'Casual Leave', 'quota' => 12],
        'sick'   => ['label' => 'Sick Leave',   'quota' => 12],
        'earned' => ['label' => 'Earned Leave', 'quota' => 15],
        'unpaid' => ['label' => 'Unpaid Leave', 'quota' => null],
    ],
];
