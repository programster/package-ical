Events
======

* `Event::createTimed($uid, $title, $start, $end)`: written in the start's time zone, which must be a named one (e.g.
  `Europe/London`) or `UTC`.
* `Event::createAllDay($uid, $title, $firstDay, $numDays)`: whole days, using only the date.

| Method | Sets |
|---|---|
| `withDescription()` | a description, which can be several lines |
| `withLocation()` | where it is, as text, e.g. an address or a meeting's URL |
| `withGeo(new LatLon($latitude, $longitude))` | where it is, on a map |
| `withUrl()` | an http or https link |
| `withOrganiser()` | who's inviting, needed to invite or cancel |
| `withAttendees()` | who's invited. Everyone sent the calendar can see them all |
| `withSequence()` | its version: 0, then 1 more with each change sent |
| `withCancelled()` | marks it cancelled |
| `withTentative()` | marks it as perhaps not happening |
| `withExtraStarts()` | other times it also happens, beside any it repeats at |
| `withClassification()` | who may see it |

The **UID** identifies an event for as long as it exists. Make it unique, e.g. `meeting-{id}@yourdomain`, and keep it.

## Methods
A `Calendar`'s method says what it is: `REQUEST` an invitation or change, `CANCEL` a cancellation, `PUBLISH` events to
add, with no reply.
