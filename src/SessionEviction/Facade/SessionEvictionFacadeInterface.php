<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

namespace OxidEsales\SecurityModule\SessionEviction\Facade;

use OxidEsales\Eshop\Application\Model\User;

interface SessionEvictionFacadeInterface
{
    public function verifyLoggedInUser(User $user): bool;

    public function markLoggedInUserAsVerified(User $user): void;
}
