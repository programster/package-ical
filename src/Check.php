<?php

/*
 * The checks on what goes into a calendar, made as each object is created, so that nothing a calendar would misread,
 * or that could add lines of its own to one, ever gets that far.
 */

declare(strict_types = 1);

namespace Programster\iCal;


/**
 * @internal
 */
final class Check
{
    /**
     * Check some text is valid UTF-8, without control characters (new lines and tabs only where allowed).
     */
    public static function assertText(string $text, string $what, bool $allowsNewLines = false) : void
    {
        $pattern = $allowsNewLines ? '/(?![\r\n\t])\p{Cc}/u' : '/\p{Cc}/u';

        if (!mb_check_encoding($text, 'UTF-8') || preg_match($pattern, $text) !== 0)
        {
            $message = "The {$what} must be UTF-8 text, without control characters.";
            throw new \InvalidArgumentException($message);
        }
    }


    public static function assertNotEmpty(string $text, string $what) : void
    {
        self::assertText($text, $what);

        if (trim($text) === "")
        {
            throw new \InvalidArgumentException("The {$what} can't be empty.");
        }
    }


    public static function assertEmail(string $email) : void
    {
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || preg_match('/^[\x21-\x7e]+$/D', $email) !== 1)
        {
            $shown = json_encode($email, JSON_INVALID_UTF8_SUBSTITUTE);
            throw new \InvalidArgumentException("{$shown} isn't an email address a calendar can hold.");
        }
    }


    public static function assertUrl(string $url) : void
    {
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        if (
               filter_var($url, FILTER_VALIDATE_URL) === false
            || ($scheme !== "https" && $scheme !== "http")
            || preg_match('/^[\x21-\x7e]+$/D', $url) !== 1
        )
        {
            $shown = json_encode($url, JSON_INVALID_UTF8_SUBSTITUTE);
            throw new \InvalidArgumentException("{$shown} isn't an http or https URL.");
        }
    }


    /**
     * Check a time is in a named time zone, e.g. "Europe/London", or UTC. Calendars can't use a bare offset, such as
     * "+01:00", which wouldn't say when the clocks change.
     */
    public static function assertNamedTimeZone(\DateTimeInterface $time) : void
    {
        $name = $time->getTimezone()->getName();

        if ($name !== "UTC" && !in_array($name, \DateTimeZone::listIdentifiers(\DateTimeZone::ALL_WITH_BC), true))
        {
            $message = "Give times in a named time zone, such as \"Europe/London\" or \"UTC\", not \"{$name}\".";
            throw new \InvalidArgumentException($message);
        }
    }
}
