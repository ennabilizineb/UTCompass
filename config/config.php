<?php
// Copy to config/config.php and edit. Do NOT commit config.php.
return [
    'db_host' => '127.0.0.1',
    'db_name' => 'utcompass',
    'db_user' => 'root',
    'db_pass' => '',

    // Telemetry rules (Module 2.1)
    'campus_bounds'      => ['lat_min' => 1.5400, 'lat_max' => 1.5800,
                             'lng_min' => 103.6100, 'lng_max' => 103.6700], // approx UTM JB, adjust after checking on a map
    'max_speed_mps'      => 22.0,   // ~80 km/h; faster implied speed = GPS jump -> reject
    'max_accuracy_m'     => 50.0,   // reject readings less accurate than this
    'max_age_s'          => 300,    // reject readings older than this
    'max_future_skew_s'  => 60,     // device clock may be at most this far ahead
    'ema_alpha'          => 0.4,    // smoothing: higher = follows raw faster, lower = smoother
    'stationary_hold_m'  => 3.0,    // movement smaller than this is treated as jitter
    'reset_gap_s'        => 120,    // after this silence, restart smoothing from the raw point
    'stale_after_s'      => 30,     // live position older than this is flagged stale
];