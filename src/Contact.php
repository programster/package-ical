<?php

/*
 * Someone's email address and name, e.g. an event's organiser.
 */

declare(strict_types = 1);

namespace Programster\iCal;


readonly class Contact
{
    protected string $m_email;
    protected string $m_name;


    /**
     * @param string $email - their email address.
     *
     * @param string $name - their name, or "" for just the address.
     *
     * @throws \InvalidArgumentException - if the address isn't one, or the name has control characters or quotes.
     */
    public function __construct(string $email, string $name = "")
    {
        Check::assertEmail($email);
        Check::assertText($name, "name");

        if (str_contains($name, '"'))
        {
            throw new \InvalidArgumentException("A name can't have double quotes, which calendars can't hold.");
        }

        $this->m_email = $email;
        $this->m_name = $name;
    }


    # Accessors
    public function getEmail() : string { return $this->m_email; }
    public function getName() : string { return $this->m_name; }
}
