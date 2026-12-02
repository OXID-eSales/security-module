<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

namespace OxidEsales\SecurityModule\SessionEviction\Infrastructure\Repository;

use OxidEsales\Eshop\Application\Model\User;

interface LoginTokenRepositoryInterface
{
    public function hasLoginToken(): bool;

    public function bindLoginToken(User $user): void;
}
