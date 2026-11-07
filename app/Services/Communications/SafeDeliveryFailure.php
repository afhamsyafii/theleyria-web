<?php

namespace App\Services\Communications;

class SafeDeliveryFailure extends \RuntimeException
{
    public function __construct(public readonly string $category)
    {
        parent::__construct('Communication delivery did not complete.');
    }
}
