<?php

namespace App\Exceptions;

use RuntimeException;

class ParticipantAlreadyClaimedException extends RuntimeException
{
    public function __construct(
        string $message = 'Nama ini sudah diklaim dengan email lain. Hubungi panitia bila ada kesalahan.'
    ) {
        parent::__construct($message);
    }
}
