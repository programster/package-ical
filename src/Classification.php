<?php

/*
 * Who an event may be shown to, which calendars can use when they're shared.
 */

declare(strict_types = 1);

namespace Programster\iCal;


enum Classification : string
{
    case PUBLIC = "PUBLIC";
    case PRIVATE = "PRIVATE";
    case CONFIDENTIAL = "CONFIDENTIAL";
}
