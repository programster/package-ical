<?php

/*
 * How an event repeats: every so many days, weeks, months or years, forever, or for a number of times, or until a time. The
 * times it repeats at keep the event's own time of day in its time zone, so a weekly 12:00 stays 12:00 when the clocks
 * change.
 */

declare(strict_types = 1);

namespace Programster\iCal;


final readonly class RecurrenceRule
{
    private string $m_frequency;
    private int $m_interval;
    private string $m_byDay;
    private int $m_count;
    private ?\DateTimeImmutable $m_until;


    private function __construct(
        string $frequency,
        int $interval,
        string $byDay,
        int $count,
        ?\DateTimeImmutable $until
    )
    {
        if ($interval < 1)
        {
            throw new \InvalidArgumentException("An event repeats every 1 or more days, weeks, months or years.");
        }

        $this->m_frequency = $frequency;
        $this->m_interval = $interval;
        $this->m_byDay = $byDay;
        $this->m_count = $count;
        $this->m_until = $until;
    }


    /**
     * Repeat every so many days, forever.
     */
    public static function createDaily(int $interval = 1) : RecurrenceRule
    {
        return new RecurrenceRule("DAILY", $interval, "", 0, null);
    }


    /**
     * Repeat every so many weeks, forever.
     *
     * @param int $interval - every how many weeks.
     *
     * @param Weekday ...$days - optionally, the days of the week, if not just the event's own.
     */
    public static function createWeekly(int $interval = 1, Weekday ...$days) : RecurrenceRule
    {
        $values = [];

        foreach ($days as $day)
        {
            $values[$day->value] = $day->value;
        }

        return new RecurrenceRule("WEEKLY", $interval, implode(",", $values), 0, null);
    }


    /**
     * Repeat every so many months, forever, on the event's day of the month. Months without that day are skipped.
     */
    public static function createMonthly(int $interval = 1) : RecurrenceRule
    {
        return new RecurrenceRule("MONTHLY", $interval, "", 0, null);
    }


    /**
     * Repeat monthly on a weekday by its position, e.g. the second Tuesday, or the last Friday.
     *
     * @param Weekday $day - the day of the week.
     *
     * @param int $position - 1 to 4 for the first to the fourth, or -1 for the last.
     *
     * @param int $interval - every how many months.
     */
    public static function createMonthlyOnWeekday(Weekday $day, int $position, int $interval = 1) : RecurrenceRule
    {
        if ($position < -1 || $position > 4 || $position === 0)
        {
            $message = "A weekday's position in a month is 1 to 4, or -1 for the last, not {$position}.";
            throw new \InvalidArgumentException($message);
        }

        return new RecurrenceRule("MONTHLY", $interval, $position . $day->value, 0, null);
    }


    /**
     * Repeat every so many years, forever, on the event's date. One on 29 February only happens in leap years.
     */
    public static function createYearly(int $interval = 1) : RecurrenceRule
    {
        return new RecurrenceRule("YEARLY", $interval, "", 0, null);
    }


    /**
     * Get the same rule, ending after a number of times (counting the first) instead.
     */
    public function withCount(int $count) : RecurrenceRule
    {
        if ($count < 1)
        {
            throw new \InvalidArgumentException("An event happens at least once.");
        }

        return new RecurrenceRule($this->m_frequency, $this->m_interval, $this->m_byDay, $count, null);
    }


    /**
     * Get the same rule, ending at a time instead: nothing after it happens.
     */
    public function withUntil(\DateTimeImmutable $until) : RecurrenceRule
    {
        return new RecurrenceRule($this->m_frequency, $this->m_interval, $this->m_byDay, 0, $until);
    }


    /**
     * The RRULE's value.
     *
     * @internal
     *
     * @param bool $isAllDay - whether the event is all day, which changes how an end is written.
     */
    public function compose(bool $isAllDay) : string
    {
        $parts = ["FREQ={$this->m_frequency}"];

        if ($this->m_until !== null)
        {
            # With a time, an end has to be in UTC, however the event's own times are written.
            $utc = $this->m_until->setTimezone(new \DateTimeZone("UTC"));
            $parts[] = "UNTIL=" . ($isAllDay ? $this->m_until->format("Ymd") : $utc->format("Ymd\\THis\\Z"));
        }

        if ($this->m_count > 0)
        {
            $parts[] = "COUNT={$this->m_count}";
        }

        if ($this->m_interval > 1)
        {
            $parts[] = "INTERVAL={$this->m_interval}";
        }

        if ($this->m_byDay !== "")
        {
            $parts[] = "BYDAY={$this->m_byDay}";
        }

        return implode(";", $parts);
    }


    # Accessors
    public function getUntil() : ?\DateTimeImmutable { return $this->m_until; }
}
