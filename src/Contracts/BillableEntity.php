<?php

declare(strict_types=1);

namespace Cable8mm\Sparko\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;

interface BillableEntity
{
    public function isAccessibleBy(Authenticatable $user): bool;
}
