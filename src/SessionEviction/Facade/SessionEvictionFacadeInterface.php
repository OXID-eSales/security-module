<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

namespace OxidEsales\SecurityModule\SessionEviction\Facade;

use OxidEsales\Eshop\Application\Model\User;

interface SessionEvictionFacadeInterface
{
    public function shouldUserBeEvicted(User $user): bool;

    public function bindLoginTokenIfMissing(User $user): void;

    public function replaceLoginToken(User $user): void;

    public function isAdminSessionValid(): bool;
}
