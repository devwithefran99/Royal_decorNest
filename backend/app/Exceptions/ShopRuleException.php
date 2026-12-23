<?php

namespace App\Exceptions;

use DomainException;

/** A shop rule said no (not enough stock, wrong order step). The message is safe to show to staff. */
class ShopRuleException extends DomainException {}
