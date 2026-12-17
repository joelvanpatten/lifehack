<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Raised when AlphaVantage cannot provide a usable monthly series.
 *
 * Callers should treat this as "the stored series is still the best data we
 * have" and leave the database untouched.
 */
class AlphaVantageException extends RuntimeException {}
