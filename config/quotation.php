<?php

return [
    'min_margin_percent' => (float) env('QUOTATION_MIN_MARGIN_PERCENT', 10),
    'valid_days' => (int) env('QUOTATION_VALID_DAYS', 30),
    'reminder_days' => [3, 1, 0],
];
