<?php

/*
 * Whether an attendee has said they're coming.
 */

declare(strict_types = 1);

namespace Programster\iCal;


enum ParticipationStatus : string
{
    case NEEDS_ACTION = "NEEDS-ACTION";
    case ACCEPTED = "ACCEPTED";
    case DECLINED = "DECLINED";
    case TENTATIVE = "TENTATIVE";
}
