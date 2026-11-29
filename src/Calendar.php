<?php

/*
 * An iCalendar (.ics) file: its events, and what it's for (see CalendarMethod). Its text comes from toString(), which
 * includes each time zone its events use.
 */

declare(strict_types = 1);

namespace Programster\iCal;

use Spatie\IcalendarGenerator\Components\Calendar as SpatieCalendar;
use Spatie\IcalendarGenerator\Components\Event as SpatieEvent;
use Spatie\IcalendarGenerator\Enums\Classification as SpatieClassification;
use Spatie\IcalendarGenerator\Enums\EventStatus as SpatieEventStatus;
use Spatie\IcalendarGenerator\Properties\DateTimeProperty;
use Spatie\IcalendarGenerator\Properties\Parameter;
use Spatie\IcalendarGenerator\Properties\TextProperty;


final readonly class Calendar
{
    private string $m_productId;
    private CalendarMethod $m_method;

    /** @var list<Event> */
    private array $m_events;


    /**
     * @param string $productId - what made it, e.g. "-//Example Ltd//Meetings//EN".
     *
     * @param CalendarMethod $method - what it's for.
     *
     * @param Event $event - an event in it.
     *
     * @param Event ...$moreEvents - any others, e.g. changes to times of a repeating one.
     *
     * @throws \InvalidArgumentException - if the product ID isn't usable, two events are the same occurrence, a
     * cancellation has an event that isn't cancelled, or an invitation's events have no organiser.
     */
    public function __construct(string $productId, CalendarMethod $method, Event $event, Event ...$moreEvents)
    {
        Check::assertNotEmpty($productId, "product ID");
        $events = [$event, ...array_values($moreEvents)];
        $seen = [];

        foreach ($events as $each)
        {
            $key = $each->getUid() . "\n" . ($each->getRecurrenceId()?->getTimestamp() ?? "");

            if (isset($seen[$key]))
            {
                throw new \InvalidArgumentException("Two events have the UID \"{$each->getUid()}\" for the same time.");
            }

            $seen[$key] = true;

            if ($method === CalendarMethod::CANCEL && !$each->isCancelled())
            {
                throw new \InvalidArgumentException("A cancellation's events must be withCancelled().");
            }

            if ($method !== CalendarMethod::PUBLISH && $each->getOrganiser() === null)
            {
                $message = "Invitations and cancellations need an organiser: use withOrganiser().";
                throw new \InvalidArgumentException($message);
            }
        }

        $this->m_productId = $productId;
        $this->m_method = $method;
        $this->m_events = $events;
    }


    /**
     * The calendar's text, for an .ics file, or an email's text/calendar part.
     */
    public function toString() : string
    {
        $calendar = SpatieCalendar::create()->productIdentifier($this->m_productId);
        $calendar->appendProperty(TextProperty::create('METHOD', $this->m_method->value));

        $isZoneNeeded = false;

        foreach ($this->m_events as $event)
        {
            $calendar->event(self::convert($event));
            $isZoneNeeded = $isZoneNeeded || $event->getStart()->getTimezone()->getName() !== "UTC";
        }

        # spatie would add a pointless one for UTC, from each event's timestamp.
        if (!$isZoneNeeded)
        {
            $calendar->withoutAutoTimezoneComponents();
        }

        return $calendar->get() . "\r\n";
    }


    private static function convert(Event $event) : SpatieEvent
    {
        $converted = SpatieEvent::create($event->getTitle())->uniqueIdentifier($event->getUid());
        $isTimed = !$event->isAllDay();
        $converted->startsAt($event->getStart(), $isTimed)->endsAt($event->getEnd(), $isTimed);

        if ($event->isAllDay())
        {
            $converted->fullDay();
        }

        if ($event->getDescription() !== "")
        {
            $converted->description($event->getDescription());
        }

        if ($event->getLocation() !== "")
        {
            $converted->appendProperty(TextProperty::create('LOCATION', $event->getLocation()));
        }

        $latLon = $event->getLatLon();

        if ($latLon !== null)
        {
            $geo = sprintf('%.6F;%.6F', $latLon->getLatitude(), $latLon->getLongitude());
            $converted->appendProperty(TextProperty::create('GEO', $geo)->withoutEscaping());
        }

        if ($event->getUrl() !== "")
        {
            $converted->url($event->getUrl());
        }

        if ($event->getOrganiser() !== null)
        {
            $converted->appendProperty(self::createPersonProperty('ORGANIZER', $event->getOrganiser()));
        }

        foreach ($event->getAttendees() as $attendee)
        {
            $property = self::createPersonProperty('ATTENDEE', $attendee);
            $property->addParameter(Parameter::create('PARTSTAT', $attendee->getParticipationStatus()->value));

            if ($attendee->isReplyWanted())
            {
                $property->addParameter(Parameter::create('RSVP', 'TRUE', true));
            }

            $converted->appendProperty($property);
        }

        if ($event->getSequence() > 0)
        {
            $converted->sequence($event->getSequence());
        }

        $status = match (true) {
            $event->isCancelled() => SpatieEventStatus::Cancelled,
            $event->isTentative() => SpatieEventStatus::Tentative,
            default => SpatieEventStatus::Confirmed,
        };

        $converted->status($status);

        if ($event->getClassification() !== null)
        {
            $converted->classification(SpatieClassification::from($event->getClassification()->value));
        }

        $recurrence = $event->getRecurrence();

        if ($recurrence !== null)
        {
            # The start and end let spatie include every time zone change the repeats cross.
            $rule = $recurrence->compose($event->isAllDay());
            $converted->rruleAsString($rule, $event->getStart(), $recurrence->getUntil());

            foreach ($event->getExcludedStarts() as $excluded)
            {
                $converted->doNotRepeatOn($excluded, $isTimed);
            }
        }

        foreach ($event->getExtraStarts() as $extra)
        {
            $converted->repeatOn($extra, $isTimed);
        }

        $recurrenceId = $event->getRecurrenceId();

        if ($recurrenceId !== null)
        {
            $converted->appendProperty(DateTimeProperty::fromDateTime('RECURRENCE-ID', $recurrenceId, true, true));
        }

        return $converted;
    }


    /**
     * An ORGANIZER or ATTENDEE, written here, as the standard quotes a name, which spatie doesn't.
     */
    private static function createPersonProperty(string $name, Contact $person) : TextProperty
    {
        $property = TextProperty::create($name, "mailto:{$person->getEmail()}")->withoutEscaping();

        if ($person->getName() !== "")
        {
            # RFC 6868 writes a "^" as "^^". Quotes aren't allowed in names (see Contact).
            $quoted = '"' . str_replace('^', '^^', $person->getName()) . '"';
            $property->addParameter(Parameter::create('CN', $quoted, true));
        }

        return $property;
    }


    # Accessors
    public function getProductId() : string { return $this->m_productId; }
    public function getMethod() : CalendarMethod { return $this->m_method; }
}
