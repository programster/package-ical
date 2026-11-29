<?php

/*
 * Runs the smoke tests in testing/tests/, which make calendars and check their text. It reports any
 * test that fails, throws, or raises a warning or deprecation. Run it with: php testing/main.php
 * Exits with 0 if everything passed, or 1 if anything failed.
 */

declare(strict_types = 1);

require_once(__DIR__ . '/../vendor/autoload.php');

use Programster\iCal\Testing\SmokeTest;


# The tests check things with assert(), which does nothing when zend.assertions is 0 or -1, so every test would pass
# without checking anything.
if (ini_get('zend.assertions') !== '1' && @ini_set('zend.assertions', '1') === false)
{
    echo "zend.assertions must be 1 for the tests to check anything. Run: php -d zend.assertions=1 " . __FILE__ . "\n";
    exit(1);
}

ini_set('assert.exception', '1');

$smoke = new SmokeTest();
$testFiles = glob(__DIR__ . '/tests/*Test.php') ?: [];
sort($testFiles);

foreach ($testFiles as $testFile)
{
    require $testFile;
}

$failures = $smoke->getFailures();
printf("PHP %s: %d passed, %d failed\n", PHP_VERSION, $smoke->getNumPassed(), count($failures));

foreach ($failures as $failure)
{
    echo "  FAIL {$failure}\n";
}

exit(count($failures) === 0 ? 0 : 1);
