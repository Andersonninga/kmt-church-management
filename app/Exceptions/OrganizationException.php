<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when an organizational business rule is violated
 * (e.g. registering under an inactive parent, invalid transfer).
 * Rendered as a flash error message - see bootstrap/app.php.
 */
class OrganizationException extends RuntimeException
{
}
