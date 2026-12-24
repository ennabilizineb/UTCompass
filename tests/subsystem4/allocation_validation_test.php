
<?php
require_once __DIR__ . '/../../api/parking/allocation.php';

$passed = 0;
$failed = 0;

function runTest(string $name, callable $test): void {
    global $passed, $failed;

    try {
        $test();
        echo "[PASS] $name\n";
        $passed++;
    } catch (Throwable $e) {
        echo "[FAIL] $name: " . $e->getMessage() . "\n";
        $failed++;
    }
}

function expectException(callable $test): void {
    try {
        $test();
    } catch (DomainException $e) {
        return;
    }

    throw new RuntimeException("Expected validation exception was not thrown.");
}

// TC01: Valid date and time
runTest("Valid date and time", function () {
    $result = parkingDate('2026-12-25T10:00');
    if ($result !== '2026-12-25 10:00:00') {
        throw new RuntimeException("Unexpected date format.");
    }
});

// TC02: Invalid date
runTest("Invalid date input", function () {
    expectException(fn() => parkingDate('invalid-date'));
});

// TC03: End time before start time
runTest("End time before start time", function () {
    expectException(fn() => parkingPeriod(
        '2026-12-25T10:00',
        '2026-12-25T09:00'
    ));
});

// TC04: Equal start and end time
runTest("Equal start and end time", function () {
    expectException(fn() => parkingPeriod(
        '2026-12-25T10:00',
        '2026-12-25T10:00'
    ));
});

// TC05: Invalid student name
runTest("Empty student name rejected", function () {
    expectException(fn() => reserveParking(
        new PDO('sqlite::memory:'),
        1, 1, '', 'UTM1234',
        '2026-12-25T10:00',
        '2026-12-25T11:00'
    ));
});

// TC06: Invalid vehicle number
runTest("Invalid vehicle number rejected", function () {
    expectException(fn() => reserveParking(
        new PDO('sqlite::memory:'),
        1, 1, 'Test Student', '@@@',
        '2026-12-25T10:00',
        '2026-12-25T11:00'
    ));
});

echo "\n-----------------------------\n";
echo "Passed: $passed\n";
echo "Failed: $failed\n";
echo "-----------------------------\n";
