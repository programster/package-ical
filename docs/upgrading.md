Upgrading
=========

## 2.1.0
Nothing needs to change. **New: `RecurrenceRule::createYearly()`.**

## 2.0.0
A rewrite, as a small set of readonly, checked classes.

* **`new Event($calendarName, $eventName, $timeConfiguration, $prodId, ...)`** is now an `Event` from
  `Event::createTimed()` or `createAllDay()`, with `with...()` methods, in a
  `new Calendar($productId, CalendarMethod::REQUEST, $event)`. Print it with `toString()`, not by casting the event to
  a string. There's no calendar name.
* **`EventTimeConfig`** has gone: give the event `DateTimeImmutable`s. `createMultiDay()` is `createAllDay()` with a
  number of days.
* **`$uuid`** is now the UID, the first argument, which every event must have.
* **`$createdAt`** has gone. Use `withSequence()` to say which version is newer, adding 1 with each change.
* **`RecurConfig` and spatie's `RRule`** are now `RecurrenceRule`, with `withRecurrence()` and
  `withExcludedStarts()`. **`$repeatsOn`** is `withExtraStarts()`, and **`DateTimeCollection`** has gone.
* **`Location`** has gone: `withLocation()` takes one string (e.g. "Room 1, 1 High Street"), and `withGeo()` a
  `LatLon`.
* **`Attendee`** has the package's own `ParticipationStatus`, and **`AttendeeCollection`** is readonly.
* **Status and classification** are `withTentative()`, `withCancelled()` and the package's own `Classification`.
* **New:** methods (invite, cancel, publish), changes to single times of a repeating event, and checks on every value.
* **PHP 8.2 or later**, spatie/icalendar-generator 3.3, and brick/date-time is no longer needed.

## 1.0.0
Added repeating events, unique IDs and creation times.
