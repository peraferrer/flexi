<?php

declare(strict_types=1);

namespace Mailer;

use RuntimeException;

/**
 * ASSUMPTION (D81): Mailer could not deliver a notice.
 */
final class MailerException extends RuntimeException {}
