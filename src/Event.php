<?php

/*
 * An event: a timed one (createTimed()), or one on whole days (createAllDay()). It's readonly: each with...() method
 * returns a new event with that set.
 *
 * Every event has a UID, which stays the same for as long as it exists. Send a change with the same UID and a higher
 * sequence (withSequence()), and calendars update the event they have, rather than adding another.
 *
 * A repeating event takes a RecurrenceRule (withRecurrence()). Cancel one of its times with withExcludedStarts(), or
 * change one by adding another event, with the same UID, for that time alone (createOverride()).
 */

declare(strict_types = 1);

namespace Programster\iCal;


/**
 * @phpstan-type EventValues array{
 *     uid: string,
 *     title: string,
 *     start: \DateTimeImmutable,
 *     end: \DateTimeImmutable,
 *     isAllDay: bool,
 *     description: string,
 *     location: string,
 *     latLon: LatLon|null,
 *     url: string,
 *     organiser: Contact|null,
 *     attendees: AttendeeCollection,
 *     sequence: int,
 *     isCancelled: bool,
 *     isTentative: bool,
 *     classification: Classification|null,
 *     recurrence: RecurrenceRule|null,
 *     excludedStarts: list<\DateTimeImmutable>,
 *     extraStarts: list<\DateTimeImmutable>,
 *     recurrenceId: \DateTimeImmutable|null
 * }
 *
 * @phpstan-type EventChanges array{
 *     uid?: string,
 *     title?: string,
 *     start?: \DateTimeImmutable,
 *     end?: \DateTimeImmutable,
 *     isAllDay?: bool,
 *     description?: string,
 *     location?: string,
 *     latLon?: LatLon|null,
 *     url?: string,
 *     organiser?: Contact|null,
 *     attendees?: AttendeeCollection,
 *     sequence?: int,
 *     isCancelled?: bool,
 *     isTentative?: bool,
 *     classification?: Classification|null,
 *     recurrence?: RecurrenceRule|null,
 *     excludedStarts?: list<\DateTimeImmutable>,
 *     extraStarts?: list<\DateTimeImmutable>,
 *     recurrenceId?: \DateTimeImmutable|null
 * }
 */
final readonly class Event
{
    private string $m_uid;
    private string $m_title;
    private \DateTimeImmutable $m_start;
    private \DateTimeImmutable $m_end;
    private bool $m_isAllDay;
    private string $m_description;
    private string $m_location;
    private ?LatLon $m_latLon;
    private string $m_url;
    private ?Contact $m_organiser;
    private AttendeeCollection $m_attendees;
    private int $m_sequence;
    private bool $m_isCancelled;
    private bool $m_isTentative;
    private ?Classification $m_classification;
    private ?RecurrenceRule $m_recurrence;

    /** @var list<\DateTimeImmutable> */
    private array $m_excludedStarts;

    /** @var list<\DateTimeImmutable> */
    private array $m_extraStarts;

    private ?\DateTimeImmutable $m_recurrenceId;


    /**
     * @param EventValues $values - every property, by its name without the prefix.
     */
    private function __construct(array $values)
    {
        $this->m_uid = $values['uid'];
        $this->m_title = $values['title'];
        $this->m_start = $values['start'];
        $this->m_end = $values['end'];
        $this->m_isAllDay = $values['isAllDay'];
        $this->m_description = $values['description'];
        $this->m_location = $values['location'];
        $this->m_latLon = $values['latLon'];
        $this->m_url = $values['url'];
        $this->m_organiser = $values['organiser'];
        $this->m_attendees = $values['attendees'];
        $this->m_sequence = $values['sequence'];
        $this->m_isCancelled = $values['isCancelled'];
        $this->m_isTentative = $values['isTentative'];
        $this->m_classification = $values['classification'];
        $this->m_recurrence = $values['recurrence'];
        $this->m_excludedStarts = $values['excludedStarts'];
        $this->m_extraStarts = $values['extraStarts'];
        $this->m_recurrenceId = $values['recurrenceId'];
    }


    /**
     * Create an event from a start to an end time. It's written in the start's time zone.
     *
     * @param string $uid - its identifier, unique to it, e.g. "meeting-{id}@example.com".
     *
     * @param string $title - its title.
     *
     * @param \DateTimeImmutable $start - when it starts, in a named time zone, or UTC.
     *
     * @param \DateTimeImmutable $end - when it ends.
     *
     * @return Event
     *
     * @throws \InvalidArgumentException - if it ends before it starts, or anything isn't usable.
     */
    public static function createTimed(
        string $uid,
        string $title,
        \DateTimeImmutable $start,
        \DateTimeImmutable $end
    ) : Event
    {
        Check::assertNamedTimeZone($start);

        if ($end <= $start)
        {
            throw new \InvalidArgumentException("An event has to end after it starts.");
        }

        return self::createNew($uid, $title, $start, $end->setTimezone($start->getTimezone()), false);
    }


    /**
     * Create an event on one or more whole days. Only the date of $firstDay is used.
     *
     * @param string $uid - its identifier, unique to it.
     *
     * @param string $title - its title.
     *
     * @param \DateTimeImmutable $firstDay - its first day.
     *
     * @param int $numDays - how many days it lasts.
     *
     * @return Event
     *
     * @throws \InvalidArgumentException - if it lasts no days, or anything isn't usable.
     */
    public static function createAllDay(
        string $uid,
        string $title,
        \DateTimeImmutable $firstDay,
        int $numDays = 1
    ) : Event
    {
        if ($numDays < 1)
        {
            throw new \InvalidArgumentException("An all day event lasts at least 1 day.");
        }

        $start = new \DateTimeImmutable($firstDay->format("Y-m-d"), new \DateTimeZone("UTC"));
        return self::createNew($uid, $title, $start, $start->modify("+{$numDays} days"), true);
    }


    public function withDescription(string $description) : Event
    {
        Check::assertText($description, "description", allowsNewLines: true);
        return $this->with(['description' => $description]);
    }


    /**
     * Get the event with where it is, as text, e.g. an address, or a video meeting's URL.
     */
    public function withLocation(string $location) : Event
    {
        Check::assertText($location, "location");
        return $this->with(['location' => $location]);
    }


    public function withGeo(LatLon $latLon) : Event
    {
        return $this->with(['latLon' => $latLon]);
    }


    public function withUrl(string $url) : Event
    {
        Check::assertUrl($url);
        return $this->with(['url' => $url]);
    }


    public function withOrganiser(Contact $organiser) : Event
    {
        return $this->with(['organiser' => $organiser]);
    }


    /**
     * Get the event with who's invited. Each person a calendar is sent to can see everyone listed in it.
     */
    public function withAttendees(Attendee ...$attendees) : Event
    {
        return $this->with(['attendees' => new AttendeeCollection(...$attendees)]);
    }


    /**
     * Get the event as a newer version: start at 0, and add 1 with each change sent.
     */
    public function withSequence(int $sequence) : Event
    {
        if ($sequence < 0)
        {
            throw new \InvalidArgumentException("A sequence number can't be negative.");
        }

        return $this->with(['sequence' => $sequence]);
    }


    /**
     * Get the event marked as cancelled. Send it in a calendar with the CANCEL method.
     */
    public function withCancelled() : Event
    {
        return $this->with(['isCancelled' => true, 'isTentative' => false]);
    }


    /**
     * Get the event marked as tentative: it may not happen.
     */
    public function withTentative() : Event
    {
        return $this->with(['isTentative' => true, 'isCancelled' => false]);
    }


    /**
     * Get the event also happening at other times, beside any it repeats at. Give each as when it starts.
     * @throws \InvalidArgumentException - if it's a change to one time of a repeating event.
     */
    public function withExtraStarts(\DateTimeImmutable ...$starts) : Event
    {
        if ($this->m_recurrenceId !== null)
        {
            throw new \InvalidArgumentException("A change to one time of a repeating event can't repeat itself.");
        }

        $converted = [];

        foreach ($starts as $start)
        {
            $converted[] = $this->convertToOwnTime($start);
        }

        return $this->with(['extraStarts' => $converted]);
    }


    public function withClassification(Classification $classification) : Event
    {
        return $this->with(['classification' => $classification]);
    }


    /**
     * Get the event repeating.
     * @throws \InvalidArgumentException - if it's a change to one time of a repeating event, which can't repeat itself.
     */
    public function withRecurrence(RecurrenceRule $recurrence) : Event
    {
        if ($this->m_recurrenceId !== null)
        {
            throw new \InvalidArgumentException("A change to one time of a repeating event can't repeat itself.");
        }

        $until = $recurrence->getUntil();

        if ($until !== null && $until < $this->m_start)
        {
            throw new \InvalidArgumentException("The repeats end before the event first starts.");
        }

        return $this->with(['recurrence' => $recurrence]);
    }


    /**
     * Get the repeating event without some of its times, e.g. cancelled ones. Give each as the time it would have
     * started. For an all day event, only the date is used.
     *
     * @throws \InvalidArgumentException - if it doesn't repeat yet.
     */
    public function withExcludedStarts(\DateTimeImmutable ...$starts) : Event
    {
        if ($this->m_recurrence === null)
        {
            $message = "Only a repeating event has times to leave out. Set withRecurrence() first.";
            throw new \InvalidArgumentException($message);
        }

        $converted = [];

        foreach ($starts as $start)
        {
            $converted[] = $this->convertToOwnTime($start);
        }

        return $this->with(['excludedStarts' => $converted]);
    }


    /**
     * Create a change to one time of this repeating event, e.g. moved an hour later. It has the same UID, and is put
     * in the calendar as another event, alongside this one or on its own. Then use with...() methods for what differs.
     *
     * @param \DateTimeImmutable $originalStart - the time it would have started.
     *
     * @param \DateTimeImmutable $start - when it starts now.
     *
     * @param \DateTimeImmutable $end - when it ends now.
     *
     * @return Event
     *
     * @throws \InvalidArgumentException - if this event doesn't repeat, or is all day, or the times are wrong.
     */
    public function createOverride(
        \DateTimeImmutable $originalStart,
        \DateTimeImmutable $start,
        \DateTimeImmutable $end
    ) : Event
    {
        if ($this->m_recurrence === null || $this->m_isAllDay)
        {
            throw new \InvalidArgumentException("Only a timed, repeating event has a time to change.");
        }

        if ($end <= $start)
        {
            throw new \InvalidArgumentException("An event has to end after it starts.");
        }

        return $this->with([
            'start' => $this->convertToOwnTime($start),
            'end' => $this->convertToOwnTime($end),
            'recurrence' => null,
            'excludedStarts' => [],
            'extraStarts' => [],
            'recurrenceId' => $this->convertToOwnTime($originalStart),
        ]);
    }


    private static function createNew(
        string $uid,
        string $title,
        \DateTimeImmutable $start,
        \DateTimeImmutable $end,
        bool $isAllDay
    ) : Event
    {
        Check::assertNotEmpty($uid, "UID");
        Check::assertNotEmpty($title, "title");

        return new Event([
            'uid' => $uid,
            'title' => $title,
            'start' => $start,
            'end' => $end,
            'isAllDay' => $isAllDay,
            'description' => "",
            'location' => "",
            'latLon' => null,
            'url' => "",
            'organiser' => null,
            'attendees' => new AttendeeCollection(),
            'sequence' => 0,
            'isCancelled' => false,
            'isTentative' => false,
            'classification' => null,
            'recurrence' => null,
            'excludedStarts' => [],
            'extraStarts' => [],
            'recurrenceId' => null,
        ]);
    }


    /**
     * @param EventChanges $changes - the properties that differ.
     */
    private function with(array $changes) : Event
    {
        $values = [
            'uid' => $this->m_uid,
            'title' => $this->m_title,
            'start' => $this->m_start,
            'end' => $this->m_end,
            'isAllDay' => $this->m_isAllDay,
            'description' => $this->m_description,
            'location' => $this->m_location,
            'latLon' => $this->m_latLon,
            'url' => $this->m_url,
            'organiser' => $this->m_organiser,
            'attendees' => $this->m_attendees,
            'sequence' => $this->m_sequence,
            'isCancelled' => $this->m_isCancelled,
            'isTentative' => $this->m_isTentative,
            'classification' => $this->m_classification,
            'recurrence' => $this->m_recurrence,
            'excludedStarts' => $this->m_excludedStarts,
            'extraStarts' => $this->m_extraStarts,
            'recurrenceId' => $this->m_recurrenceId,
        ];

        return new Event(array_merge($values, $changes));
    }


    /**
     * A time as this event writes its own: in its time zone, or, for an all day event, just its date.
     */
    private function convertToOwnTime(\DateTimeImmutable $time) : \DateTimeImmutable
    {
        return $this->m_isAllDay
            ? new \DateTimeImmutable($time->format("Y-m-d"), new \DateTimeZone("UTC"))
            : $time->setTimezone($this->m_start->getTimezone());
    }


    # Accessors
    public function getUid() : string { return $this->m_uid; }
    public function getTitle() : string { return $this->m_title; }
    public function getStart() : \DateTimeImmutable { return $this->m_start; }
    public function getEnd() : \DateTimeImmutable { return $this->m_end; }
    public function isAllDay() : bool { return $this->m_isAllDay; }
    public function getDescription() : string { return $this->m_description; }
    public function getLocation() : string { return $this->m_location; }
    public function getLatLon() : ?LatLon { return $this->m_latLon; }
    public function getUrl() : string { return $this->m_url; }
    public function getOrganiser() : ?Contact { return $this->m_organiser; }
    public function getAttendees() : AttendeeCollection { return $this->m_attendees; }
    public function getSequence() : int { return $this->m_sequence; }
    public function isCancelled() : bool { return $this->m_isCancelled; }
    public function isTentative() : bool { return $this->m_isTentative; }
    public function getClassification() : ?Classification { return $this->m_classification; }
    public function getRecurrence() : ?RecurrenceRule { return $this->m_recurrence; }

    /** @return list<\DateTimeImmutable> */
    public function getExcludedStarts() : array { return $this->m_excludedStarts; }

    /** @return list<\DateTimeImmutable> */
    public function getExtraStarts() : array { return $this->m_extraStarts; }

    public function getRecurrenceId() : ?\DateTimeImmutable { return $this->m_recurrenceId; }
}
