programster/ical
================

![Tests](https://github.com/programster/package-ical/actions/workflows/tests.yml/badge.svg)

- [Requirements](#requirements)
- [Installation](#installation)
- [Quick start](#quick-start)
- [Design principles](#design-principles)
- [Documentation](docs/README.md)
- [Licence](#licence)

Make calendar invites, updates and cancellations (`.ics` files) that Google Calendar, Outlook and Apple Calendar
accept. It's a small, type-safe wrapper around
[spatie/icalendar-generator](https://github.com/spatie/icalendar-generator).


## Requirements
PHP 8.2, 8.3, 8.4, 8.5 or 8.6, with the `mbstring` extension.


## Installation
```bash
composer require programster/ical
```


## Quick start
An invitation to a meeting:

```php
use Programster\iCal\Attendee;
use Programster\iCal\Calendar;
use Programster\iCal\CalendarMethod;
use Programster\iCal\Contact;
use Programster\iCal\Event;

$london = new DateTimeZone("Europe/London");
$start = new DateTimeImmutable("2027-03-01 12:00", $london);

$meeting = Event::createTimed("meeting-1@example.com", "Catch up", $start, $start->modify("+1 hour"))
    ->withUrl("https://example.com/meeting/1")
    ->withLocation("https://example.com/meeting/1")
    ->withOrganiser(new Contact("ada@example.com", "Ada Lovelace"))
    ->withAttendees(new Attendee("bob@example.com", "Bob"));

$invite = new Calendar("-//Example//Meetings//EN", CalendarMethod::REQUEST, $meeting);
$ics = $invite->toString();
```

Change it later by sending the same UID with a higher sequence:

```php
$later = Event::createTimed("meeting-1@example.com", "Catch up", $start->modify("+1 day"), $start->modify("+25 hours"))
    ->withOrganiser(new Contact("ada@example.com", "Ada Lovelace"))
    ->withSequence(1);

$update = (new Calendar("-//Example//Meetings//EN", CalendarMethod::REQUEST, $later))->toString();
```

Cancel it:

```php
$cancelled = $meeting->withCancelled()->withSequence(2);
$cancellation = (new Calendar("-//Example//Meetings//EN", CalendarMethod::CANCEL, $cancelled))->toString();
```

A weekly meeting, with one week cancelled and another an hour later:

```php
use Programster\iCal\RecurrenceRule;

$series = $meeting
    ->withRecurrence(RecurrenceRule::createWeekly())
    ->withExcludedStarts($start->modify("+1 week"));

$moved = $series->createOverride(
    $start->modify("+2 weeks"),
    $start->modify("+2 weeks 1 hour"),
    $start->modify("+2 weeks 2 hours")
);

$calendar = new Calendar("-//Example//Meetings//EN", CalendarMethod::REQUEST, $series, $moved);
$ics = $calendar->toString();
```


## Design principles
* **Readonly objects.** Each `with...()` returns a new event, so a calendar can't change under you.
* **Mistakes are refused where they're made:** an event ending before it starts, a time in a bare offset rather than a
  time zone, a cancellation of an event that isn't cancelled, or an invitation with no organiser.
* **Nothing can break out.** Every value is checked, so a name or title from a user can't add lines to a calendar.


## Licence
MIT. See [LICENSE](LICENSE).
