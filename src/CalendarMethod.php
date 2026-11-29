<?php

/*
 * What a calendar is for (iTIP, RFC 5546), which decides what the recipient's calendar does with it. The email that
 * carries it has to say the same method in its content type.
 */

declare(strict_types = 1);

namespace Programster\iCal;


enum CalendarMethod : string
{
    # Here are some events, to add if you like. No reply is asked for.
    case PUBLISH = "PUBLISH";

    # An invitation, or a change to one already sent.
    case REQUEST = "REQUEST";

    # The events are cancelled, and should be removed.
    case CANCEL = "CANCEL";
}
