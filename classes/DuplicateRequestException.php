<?php
/**
 * Oliy Ta'lim Portal - Takroriy faol murojaat uchun maxsus OOP istisno klassi (HTTP 409)
 */

class DuplicateRequestException extends RuntimeException
{
    private string $existingReferenceCode;

    public function __construct(string $message, string $existingReferenceCode = '', int $code = 409, ?Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
        $this->existingReferenceCode = $existingReferenceCode;
    }

    public function getExistingReferenceCode(): string
    {
        return $this->existingReferenceCode;
    }
}
