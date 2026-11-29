<?php

declare(strict_types = 1);

use Programster\iCal\Attendee;
use Programster\iCal\Calendar;
use Programster\iCal\CalendarMethod;
use Programster\iCal\Classification;
use Programster\iCal\Contact;
use Programster\iCal\Event;
use Programster\iCal\LatLon;
use Programster\iCal\ParticipationStatus;
use Programster\iCal\RecurrenceRule;
use Programster\iCal\Testing\IcsReader;
use Programster\iCal\Testing\SmokeTest;
use Programster\iCal\Weekday;

/** @var SmokeTest $smoke - from main.php, which includes each file of tests. */


$london = new \DateTimeZone("Europe/London");
$start = new \DateTimeImmutable("2027-03-01 12:00", $london);
$organiser = new Contact("ada@example.com", "Ada Lovelace");
$meeting = Event::createTimed("abc@example.com", "Catch up", $start, $start->modify("+1 hour"))
    ->withOrganiser($organiser);

$render = function (Event ...$events) : IcsReader {
    $first = array_shift($events);
    assert($first !== null);
    return new IcsReader((new Calendar("-//Test//EN", CalendarMethod::REQUEST, $first, ...$events))->toString());
};


$smoke->run("an invitation holds its event, with its time zone", function () use ($meeting, $render) : void {
    $invite = $meeting
        ->withDescription("Line one\nLine two; with, punctuation \\ here")
        ->withLocation("https://example.com/meeting/1")
        ->withUrl("https://example.com/meeting/1")
        ->withGeo(new LatLon(51.5, -0.12))
        ->withClassification(Classification::PRIVATE)
        ->withAttendees(new Attendee("bob@example.com", "Smith, Bob; Jr"))
        ->withSequence(2);

    $ics = $render($invite);
    assert($ics->has("BEGIN:VCALENDAR") && $ics->has("VERSION:2.0") && $ics->has("PRODID:-//Test//EN"));
    assert($ics->has("METHOD:REQUEST"));
    assert($ics->has("BEGIN:VTIMEZONE") && $ics->has("TZID:Europe/London"));
    assert($ics->has("UID:abc@example.com") && $ics->has("SUMMARY:Catch up"));
    assert($ics->has("DTSTART;TZID=Europe/London:20270301T120000"));
    assert($ics->has("DTEND;TZID=Europe/London:20270301T130000"));
    assert($ics->has('DESCRIPTION:Line one\nLine two\; with\, punctuation \\\\ here'), $ics->getText());
    assert($ics->has('LOCATION:https://example.com/meeting/1') && $ics->has('URL:https://example.com/meeting/1'));
    assert($ics->has('GEO:51.500000;-0.120000') && $ics->has('CLASS:PRIVATE'));
    assert($ics->has('ORGANIZER;CN="Ada Lovelace":mailto:ada@example.com'), $ics->getText());
    $attendee = 'ATTENDEE;CN="Smith, Bob; Jr";PARTSTAT=NEEDS-ACTION;RSVP=TRUE:mailto:bob@example.com';
    assert($ics->has($attendee), $ics->getText());
    assert($ics->has("SEQUENCE:2") && $ics->has("STATUS:CONFIRMED"));
    assert($ics->hasLineStarting("DTSTAMP:"));
    assert($ics->getLongestLineBytes() <= 76, "Lines aren't folded.");
});

$smoke->run("times can be UTC, and attendees can have replied", function () use ($organiser, $render) : void {
    $utc = new \DateTimeImmutable("2027-07-01 09:30", new \DateTimeZone("UTC"));
    $event = Event::createTimed("u@example.com", "UTC", $utc, $utc->modify("+15 minutes"))
        ->withOrganiser($organiser)
        ->withAttendees(new Attendee("c@example.com", "", ParticipationStatus::ACCEPTED, false));

    $ics = $render($event);
    assert($ics->has("DTSTART:20270701T093000Z") && $ics->has("DTEND:20270701T094500Z"), $ics->getText());
    assert($ics->has("ATTENDEE;PARTSTAT=ACCEPTED:mailto:c@example.com"), $ics->getText());
    assert(!$ics->has("BEGIN:VTIMEZONE"));
});

$smoke->run("all day events end the day after their last", function () use ($organiser, $render) : void {
    $day = new \DateTimeImmutable("2027-12-24 15:00", new \DateTimeZone("Europe/London"));
    $ics = $render(Event::createAllDay("h@example.com", "Holiday", $day, 3)->withOrganiser($organiser));
    assert($ics->has("DTSTART;VALUE=DATE:20271224"), $ics->getText());
    assert($ics->has("DTEND;VALUE=DATE:20271227"), $ics->getText());
});

$smoke->run("repeats are written as RRULEs, ending in UTC", function () use ($meeting, $render, $london) : void {
    $weekly = RecurrenceRule::createWeekly(2, Weekday::MONDAY, Weekday::FRIDAY, Weekday::MONDAY);
    $until = new \DateTimeImmutable("2027-06-07 12:00", $london);
    $expected = [
        "FREQ=DAILY" => RecurrenceRule::createDaily(),
        "FREQ=DAILY;COUNT=5;INTERVAL=3" => RecurrenceRule::createDaily(3)->withCount(5),
        "FREQ=WEEKLY;INTERVAL=2;BYDAY=MO,FR" => $weekly,
        "FREQ=MONTHLY" => RecurrenceRule::createMonthly()->withCount(2)->withUntil($until)->withCount(3)
            ->withUntil($until),
        "FREQ=MONTHLY;BYDAY=-1FR" => RecurrenceRule::createMonthlyOnWeekday(Weekday::FRIDAY, -1),
        "FREQ=YEARLY;INTERVAL=2" => RecurrenceRule::createYearly(2),
    ];

    $expected["FREQ=MONTHLY;UNTIL=20270607T110000Z"] = $expected["FREQ=MONTHLY"];
    unset($expected["FREQ=MONTHLY"]);

    foreach ($expected as $rule => $recurrence)
    {
        $ics = $render($meeting->withRecurrence($recurrence));
        assert($ics->has("RRULE:{$rule}"), "{$rule}: {$ics->getText()}");
    }
});

$smoke->run("one time can be left out, or changed", function () use ($meeting, $render, $start) : void {
    $series = $meeting->withRecurrence(RecurrenceRule::createWeekly());
    $series = $series->withExcludedStarts($start->modify("+1 week")->setTimezone(new \DateTimeZone("UTC")));
    $moved = $series->createOverride($start->modify("+2 weeks"), $start->modify("+2 weeks 1 hour"), $start->modify(
        "+2 weeks 2 hours"
    ));

    $ics = $render($series, $moved);
    assert($ics->has("EXDATE;TZID=Europe/London;VALUE=DATE-TIME:20270308T120000")
        || $ics->has("EXDATE;TZID=Europe/London:20270308T120000"), $ics->getText());
    assert($ics->has("RECURRENCE-ID;TZID=Europe/London:20270315T120000"), $ics->getText());
    assert($ics->has("DTSTART;TZID=Europe/London:20270315T130000"), $ics->getText());
    assert(substr_count($ics->getText(), "UID:abc@example.com") === 2);
    assert(substr_count($ics->getText(), "RRULE:") === 1);
});

$smoke->run("a cancellation says so", function () use ($meeting) : void {
    $calendar = new Calendar("-//Test//EN", CalendarMethod::CANCEL, $meeting->withCancelled()->withSequence(1));
    $ics = new IcsReader($calendar->toString());
    assert($ics->has("METHOD:CANCEL") && $ics->has("STATUS:CANCELLED"));
});

$smoke->run("events are readonly: with...() gives a new one", function () use ($meeting) : void {
    $changed = $meeting->withDescription("x");
    assert($meeting->getDescription() === "" && $changed->getDescription() === "x");
    assert($changed->getUid() === $meeting->getUid() && $changed !== $meeting);
});

$smoke->run("nothing can add lines of its own", function () use ($meeting, $start) : void {
    $injection = "x\r\nATTENDEE:mailto:evil@example.com";
    $end = $start->modify("+1 hour");

    $attempts = [
        function () use ($injection, $start, $end) : void { Event::createTimed($injection, "t", $start, $end); },
        function () use ($injection, $start, $end) : void { Event::createTimed("u", $injection, $start, $end); },
        function () use ($meeting, $injection) : void { $meeting->withLocation($injection); },
        function () use ($meeting) : void { $meeting->withDescription("a\x00b"); },
        function () use ($meeting) : void { $meeting->withUrl("https://example.com/\r\nX:1"); },
        function () use ($meeting) : void { $meeting->withUrl("javascript:alert(1)"); },
        function () use ($injection) : void { new Contact("a@example.com", $injection); },
        function () : void { new Contact("a@example.com", 'Bob "the builder"'); },
        function () : void { new Contact("a@example.com\r\nX:1"); },
        function () : void { new Attendee("not an address"); },
        function () use ($meeting) : void { new Calendar("a\nb", CalendarMethod::PUBLISH, $meeting); },
    ];

    foreach ($attempts as $attempt)
    {
        SmokeTest::expectException(\InvalidArgumentException::class, $attempt);
    }
});

$smoke->run("mistakes are refused where they're made", function () use ($meeting, $start) : void {
    $offset = new \DateTimeImmutable("2027-01-01 10:00+01:00");
    $series = $meeting->withRecurrence(RecurrenceRule::createDaily());
    $override = $series->createOverride($start, $start, $start->modify("+1 minute"));

    $attempts = [
        "named time zone" => function () use ($offset) : void {
            Event::createTimed("u", "t", $offset, $offset->modify("+1 hour"));
        },
        "end after" => function () use ($start) : void { Event::createTimed("u", "t", $start, $start); },
        "at least 1 day" => function () use ($start) : void { Event::createAllDay("u", "t", $start, 0); },
        "empty" => function () use ($start) : void { Event::createTimed("u", " ", $start, $start->modify("+1 hour")); },
        "every 1 or more" => function () : void { RecurrenceRule::createDaily(0); },
        "at least once" => function () : void { RecurrenceRule::createDaily()->withCount(0); },
        "position" => function () : void { RecurrenceRule::createMonthlyOnWeekday(Weekday::MONDAY, 5); },
        "before the event" => function () use ($meeting, $start) : void {
            $meeting->withRecurrence(RecurrenceRule::createDaily()->withUntil($start->modify("-1 day")));
        },
        "repeating event has times" => function () use ($meeting, $start) : void {
            $meeting->withExcludedStarts($start);
        },
        "can't repeat itself" => function () use ($override) : void {
            $override->withRecurrence(RecurrenceRule::createDaily());
        },
        "timed, repeating" => function () use ($meeting, $start) : void {
            $meeting->createOverride($start, $start, $start->modify("+1 minute"));
        },
        "sequence" => function () use ($meeting) : void { $meeting->withSequence(-1); },
        "latitude" => function () : void { new LatLon(91, 0); },
        "longitude" => function () : void { new LatLon(0, NAN); },
        "same time" => function () use ($meeting) : void {
            new Calendar("p", CalendarMethod::REQUEST, $meeting, $meeting);
        },
        "withCancelled" => function () use ($meeting) : void { new Calendar("p", CalendarMethod::CANCEL, $meeting); },
        "organiser" => function () use ($start) : void {
            $event = Event::createTimed("u", "t", $start, $start->modify("+1 hour"));
            new Calendar("p", CalendarMethod::REQUEST, $event);
        },
    ];

    foreach ($attempts as $message => $attempt)
    {
        SmokeTest::expectException(\InvalidArgumentException::class, $attempt, $message);
    }

    $published = Event::createTimed("u", "t", $start, $start->modify("+1 hour"));
    assert((new Calendar("p", CalendarMethod::PUBLISH, $published))->toString() !== "");
});

$smoke->run("events can be tentative, and happen on extra dates", function () use ($meeting, $start, $render) : void {
    $extra = $meeting->withTentative()->withExtraStarts($start->modify("+3 days"));
    $ics = $render($extra);
    assert($ics->has("STATUS:TENTATIVE"), $ics->getText());
    assert($ics->has("RDATE;TZID=Europe/London;VALUE=DATE-TIME:20270304T120000")
        || $ics->has("RDATE;TZID=Europe/London:20270304T120000"), $ics->getText());
    assert($meeting->withTentative()->withCancelled()->isTentative() === false);
    assert($meeting->withCancelled()->withTentative()->isCancelled() === false);
});
