<?php

declare(strict_types = 1);

use Programster\iCal\Testing\SmokeTest;

/** @var SmokeTest $smoke - from main.php, which includes each file of tests. */


# Run the README's examples, one after another, as they share their variables.
$smoke->run("the README's examples work", function () : void {
    $readme = (string) file_get_contents(__DIR__ . '/../../README.md');
    preg_match_all('/^```php\n(.*?)^```$/ms', $readme, $matches);
    $blocks = $matches[1];
    assert(count($blocks) === 4, "The README's examples have changed, so this test needs to.");

    # Each "use" has to be at the top of the code it's evaluated in, so they're all gathered first.
    preg_match_all('/^use [^;]+;$/m', implode("\n", $blocks), $uses);
    $header = implode("\n", array_unique($uses[0]));

    $run = function (string $code, array $variables) : array {
        extract($variables);
        eval($code);
        unset($code, $variables);
        return get_defined_vars();
    };

    $variables = [];

    foreach ($blocks as $block)
    {
        $code = $header . "\n" . preg_replace('/^use [^;]+;$/m', "", $block);
        $variables = array_merge($variables, $run($code, $variables));
    }

    foreach (['update', 'cancellation', 'ics'] as $name)
    {
        assert(is_string($variables[$name] ?? null) && str_starts_with($variables[$name], "BEGIN:VCALENDAR"), $name);
    }
});
