# Test cases - Subsystem 3, Sprint 1: Passenger Check-in & Pass Verification

Demo passes: UTC-1001 active | UTC-1002 expired | UTC-1003 suspended | UTC-1004 single-trip | UTC-1005 not yet valid | UTC-1006 cancelled.
Automated: `php tests/subsystem3/pass_verification_test.php` (36 checks) and `tests/subsystem3/postman_collection.json` (run request 0 first).

| ID | Test | Input | Expected | How |
|----|------|-------|----------|-----|
| TC-01 | Valid pass verifies | UTC-1001 | success + passenger name | php, Postman |
| TC-02 | Input normalised | " utc-1001 " | treated as UTC-1001 | php |
| TC-03 | Invalid characters | `UTC';--` | HTTP 400, nothing logged | php, Postman |
| TC-04 | Unknown / expired / suspended / cancelled / not yet valid | UTC-9999 / 1002 / 1003 / 1006 / 1005 | not_found / expired / suspended / cancelled / not_yet_valid | php, Postman |
| TC-05 | Check-in success | UTC-1001, shuttle 1 | success, one row in checkins | php, Postman |
| TC-06 | Duplicate within 5 minutes, same shuttle | repeat TC-05 | reason_code duplicate | php, Postman |
| TC-07 | Same pass, other shuttle | UTC-1001, shuttle 2 | success | php |
| TC-08 | Single-trip pass used twice | UTC-1004 twice | second = single_used | php |
| TC-09 | Rejected attempts are logged | TC-04 inputs | rows with result=rejected | php |
| TC-10 | Missing or wrong CSRF token | no token | HTTP 403, nothing logged | Postman |
| TC-11 | Wrong method / unknown shuttle / missing shuttle | GET; 99; none | 405 / 404 / 400 | Postman |
| TC-12 | History filters and summary counts | result, shuttle, date, limit | correct rows; summary keeps both counts | php, Postman |
| TC-13 | Database down | wrong DB settings | friendly error on pages, generic JSON 500 on API | manual |
| TC-14 | UI: success and rejection cards | reservations/checkin.php | success (teal) and rejected (amber) cards | manual |
| TC-15 | UI: history page filters | reservations/history.php | table + badges update | manual |
