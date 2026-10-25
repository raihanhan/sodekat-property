<?php

namespace App\Policies;

/**
 * Deleting a contact detaches it from its listings (nullOnDelete), which then
 * fall back to the default WhatsApp number from the site settings.
 */
class PropertyContactPolicy extends AdminResourcePolicy {}
