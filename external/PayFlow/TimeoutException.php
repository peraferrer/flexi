<?php

declare(strict_types=1);

namespace PayFlow;

use RuntimeException;

/**
 * ASSUMPTION (D81): PayFlow did not answer in time; the charge may or may not have happened.
 */
final class TimeoutException extends RuntimeException {}
