<?php

namespace App\Exceptions;

use RuntimeException;

class SlotUnavailableException extends RuntimeException
{
    /**
     * @param  array<int, string>  $unavailableSlots
     */
    public function __construct(
        string $message = 'Slot yang dipilih sudah tidak tersedia.',
        public readonly array $unavailableSlots = []
    ) {
        parent::__construct($message);
    }
}
