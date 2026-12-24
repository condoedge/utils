<?php

namespace Condoedge\Utils\Contracts;

/** A page whose shape shows as soon as its link is clicked, until the page itself arrives. */
interface HasPagePlaceholder
{
    /**
     * Runs away from the page: read the current user, team or campaign, and nothing that needs a heavy query.
     *
     * @return \Condoedge\Utils\Kompo\Elements\PagePlaceholder|null null when no shape would be right for this user
     */
    public static function pagePlaceholder();
}
