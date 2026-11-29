<?php

/*
 * A day of the week, for events that repeat weekly.
 */

declare(strict_types = 1);

namespace Programster\iCal;


enum Weekday : string
{
    case MONDAY = "MO";
    case TUESDAY = "TU";
    case WEDNESDAY = "WE";
    case THURSDAY = "TH";
    case FRIDAY = "FR";
    case SATURDAY = "SA";
    case SUNDAY = "SU";
}
