<?php

namespace AnonEx;

class AnonExException extends \Exception
{
    /** @var int|null */
    public $errorCode;

    /** @var string|null */
    public $description;

    public function __construct(string $message, $errorCode = null, ?string $description = null)
    {
        parent::__construct($message);
        $this->errorCode = $errorCode;
        $this->description = $description;
    }
}
