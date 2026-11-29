Repeating events
================

```text
RecurrenceRule::createDaily($interval)
RecurrenceRule::createWeekly($interval, Weekday::MONDAY, ...)
RecurrenceRule::createMonthly($interval)                            # on the event's day of the month
RecurrenceRule::createMonthlyOnWeekday(Weekday::FRIDAY, -1)          # e.g. the last Friday
RecurrenceRule::createYearly($interval)                             # on the event's date
```

Each repeats forever, unless given `withCount($times)` or `withUntil($time)`. Repeats keep the event's time of day in
its time zone, so 12:00 stays 12:00 when the clocks change.

* **Add a time:** `$event->withExtraStarts($anotherTime)`.
* **Cancel one time:** `$event->withExcludedStarts($thatTime)`, and send the series again, with a higher sequence.
* **Change one time:** `$series->createOverride($originalStart, $newStart, $newEnd)` makes another event with the same
  UID, for that time alone. Put it in the calendar beside the series, or send it on its own.
* **Invite someone to one time only:** send them just that override.
