<?php

namespace App\Noodle\Service\Exception;

use Throwable;

class BadRequestException extends ServiceException
{
    public function __construct(string $message = "", ?Throwable $previous = null)
    {
        parent::__construct($message, 400, $previous);
    }
}