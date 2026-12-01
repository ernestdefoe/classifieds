<?php

/*
 * This file is part of ramon/classifieds.
 */

namespace ErnestDefoe\Classifieds\Event;

use ErnestDefoe\Classifieds\Listing;
use Flarum\Discussion\Discussion;
use Flarum\User\User;

class ListingWasMarkedSold
{
    public function __construct(
        public Discussion $discussion,
        public Listing $listing,
        public User $user
    ) {
    }
}
