<?php

namespace App\Domain\Payments;

use RuntimeException;

/** A problem the shopper can be told about. */
class PaymentException extends RuntimeException {}
