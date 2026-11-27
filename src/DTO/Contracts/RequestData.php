<?php

declare(strict_types=1);

namespace NSilver\ClickMerchant\DTO\Contracts;

interface RequestData
{
    public function toArray(): array;
}
