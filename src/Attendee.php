<?php

/*
 * Someone invited to an event.
 */

declare(strict_types = 1);

namespace Programster\iCal;


final readonly class Attendee extends Contact
{
    private ParticipationStatus $m_participationStatus;
    private bool $m_isReplyWanted;


    /**
     * @param string $email - their email address.
     *
     * @param string $name - their name, or "".
     *
     * @param ParticipationStatus $participationStatus - whether they've said they're coming.
     *
     * @param bool $isReplyWanted - whether their calendar should ask them to reply (RSVP).
     */
    public function __construct(
        string $email,
        string $name = "",
        ParticipationStatus $participationStatus = ParticipationStatus::NEEDS_ACTION,
        bool $isReplyWanted = true
    )
    {
        parent::__construct($email, $name);
        $this->m_participationStatus = $participationStatus;
        $this->m_isReplyWanted = $isReplyWanted;
    }


    # Accessors
    public function getParticipationStatus() : ParticipationStatus { return $this->m_participationStatus; }
    public function isReplyWanted() : bool { return $this->m_isReplyWanted; }
}
