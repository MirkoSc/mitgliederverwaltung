<?php

declare(strict_types=1);

namespace App\Listen;

/** The kinds of filter a list can offer. */
enum FilterArt
{
    /** One of a fixed set of options (select). */
    case Auswahl;

    /** A checkbox; unchecked means false, so it cannot default to true. */
    case Haken;

    /** A year (number field). */
    case Jahr;

    /** A calendar day (date field), kept as "Y-m-d". */
    case Datum;

    /**
     * A whole number within a range (number field), or '' for "not set" -
     * two of them make a range "von/bis" (age, year of birth; issue #146).
     */
    case Zahl;

    /**
     * Several of a fixed set of options (checkboxes), kept as their keys
     * joined by commas in the order of the options (the columns of the
     * list "Eigene Auswahl", issue #146).
     */
    case Mehrfach;
}
