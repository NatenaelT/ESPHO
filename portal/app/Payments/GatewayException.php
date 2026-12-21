<?php

namespace App\Payments;

use RuntimeException;

/** Transport or contract failure talking to a gateway. Retryable. */
class GatewayException extends RuntimeException {}
