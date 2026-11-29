<?php

/*
 * The people invited to an event.
 */

declare(strict_types = 1);

namespace Programster\iCal;

use Programster\Collections\AbstractReadonlyCollection;


/**
 * @extends AbstractReadonlyCollection<Attendee>
 */
final readonly class AttendeeCollection extends AbstractReadonlyCollection
{
    public function __construct(Attendee ...$attendees)
    {
        parent::__construct(...$attendees);
    }
}
