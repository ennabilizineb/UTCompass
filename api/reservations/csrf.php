<?php
/** GET api/reservations/csrf.php -> {"csrf": "..."}  (used by the page JavaScript and by Postman) */
require_once __DIR__ . '/../../includes/pass_verification.php';
pv_respond(['csrf' => pv_csrf_token()]);
