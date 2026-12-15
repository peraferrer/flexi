<?php

declare(strict_types=1);

namespace App\Application\Notification;

use RuntimeException;

/**
 * A notification could not be delivered. A technical failure, not a business rule: the
 * notification stays pending for the next flush.
 */
final class NotificationFailed extends RuntimeException {}
