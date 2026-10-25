<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * An uploaded file was rejected as an image. The message is shown to administrators.
 */
class InvalidImageException extends RuntimeException {}
