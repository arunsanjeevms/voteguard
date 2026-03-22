<?php

declare(strict_types=1);

const APP_NAME = 'VoteGuard Smart Verification';
const APP_TIMEZONE = 'Asia/Kolkata';
const RISK_LOW_MAX = 0;
const RISK_MEDIUM_MAX = 2;

if (date_default_timezone_get() !== APP_TIMEZONE) {
    date_default_timezone_set(APP_TIMEZONE);
}
