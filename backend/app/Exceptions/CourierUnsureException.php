<?php

namespace App\Exceptions;

use RuntimeException;

/** Steadfast did not answer clearly, so the parcels may or may not be there. */
class CourierUnsureException extends RuntimeException {}
