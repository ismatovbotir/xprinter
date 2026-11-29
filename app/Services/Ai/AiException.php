<?php

namespace App\Services\Ai;

use RuntimeException;

/** The assistant could not produce an answer: disabled, over the limit, refused, or the API failed. */
class AiException extends RuntimeException {}
