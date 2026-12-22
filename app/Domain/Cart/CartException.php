<?php

namespace App\Domain\Cart;

use RuntimeException;

/** A problem the shopper can act on. The message is shown to them as it is. */
class CartException extends RuntimeException {}
