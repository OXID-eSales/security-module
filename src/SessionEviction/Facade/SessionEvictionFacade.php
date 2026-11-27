<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\SecurityModule\SessionEviction\Facade;

use OxidEsales\Eshop\Application\Model\User;

class SessionEvictionFacade implements SessionEvictionFacadeInterface
{
    public function verifyLoggedInUser(User $user): bool
    {
        return true;
    }

    public function markLoggedInUserAsVerified(User $user): void
    {
    }
}
