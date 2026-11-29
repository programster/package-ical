<?php

/*
 * Reads a calendar's text, with its folded lines joined, for the tests to check.
 */

declare(strict_types = 1);

namespace Programster\iCal\Testing;


final readonly class IcsReader
{
    private string $m_text;
    private int $m_longestLineBytes;


    public function __construct(string $ics)
    {
        assert(str_ends_with($ics, "\r\n") && !str_contains(str_replace("\r\n", "", $ics), "\n"), "Lines end CRLF.");
        $this->m_longestLineBytes = max(array_map('strlen', explode("\r\n", $ics)));
        $this->m_text = str_replace("\r\n ", "", $ics);
    }


    public function has(string $line) : bool
    {
        return in_array($line, explode("\r\n", $this->m_text), true);
    }


    public function hasLineStarting(string $start) : bool
    {
        return str_contains("\r\n{$this->m_text}", "\r\n{$start}");
    }


    # Accessors
    public function getText() : string { return $this->m_text; }
    public function getLongestLineBytes() : int { return $this->m_longestLineBytes; }
}
