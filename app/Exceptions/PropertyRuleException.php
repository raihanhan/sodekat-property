<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A property business rule prevented an action. The message is shown to administrators.
 */
class PropertyRuleException extends RuntimeException {}
