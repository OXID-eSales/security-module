<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\SecurityModule\SessionEviction\Facade;

use OxidEsales\Eshop\Application\Model\User;
use OxidEsales\SecurityModule\SessionEviction\Infrastructure\Repository\LoginTokenRepositoryInterface;
use OxidEsales\SecurityModule\SessionEviction\Service\ModuleSettingsServiceInterface;

class SessionEvictionFacade implements SessionEvictionFacadeInterface
{
    public function __construct(
        private readonly ModuleSettingsServiceInterface $settings,
        private readonly LoginTokenRepositoryInterface $loginTokenRepository
    ) {
    }

    public function shouldUserBeEvicted(User $user): bool
    {
    }

    public function bindLoginTokenIfMissing(User $user): void
    {
    }

    public function replaceLoginToken(User $user): void
    {
    }
}
