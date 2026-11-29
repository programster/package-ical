<?php

/*
 * A place's latitude and longitude, in degrees.
 */

declare(strict_types = 1);

namespace Programster\iCal;


final readonly class LatLon
{
    private float $m_latitude;
    private float $m_longitude;


    /**
     * @throws \InvalidArgumentException - if either is out of range.
     */
    public function __construct(float $latitude, float $longitude)
    {
        if (!($latitude >= -90 && $latitude <= 90))
        {
            throw new \InvalidArgumentException("A latitude must be a number from -90 to 90.");
        }

        if (!($longitude >= -180 && $longitude <= 180))
        {
            throw new \InvalidArgumentException("A longitude must be a number from -180 to 180.");
        }

        $this->m_latitude = $latitude;
        $this->m_longitude = $longitude;
    }


    # Accessors
    public function getLatitude() : float { return $this->m_latitude; }
    public function getLongitude() : float { return $this->m_longitude; }
}
