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
use OxidEsales\SecurityModule\Shared\Infrastructure\Factory\UserModelFactoryInterface;

class SessionEvictionFacade implements SessionEvictionFacadeInterface
{
    public function __construct(
        private readonly ModuleSettingsServiceInterface $settings,
        private readonly LoginTokenRepositoryInterface $loginTokenRepository,
        private readonly UserModelFactoryInterface $userModelFactory
    ) {
    }

    public function shouldUserBeEvicted(User $user): bool
    {
        if (!$this->settings->isEnabled()) {
            return false;
        }

        // Core already compared an existing login token with the password hash and logged out on mismatch
        if ($this->loginTokenRepository->hasLoginToken()) {
            return false;
        }

        if ($this->settings->isStrict()) {
            // A remember-me cookie is already verified against the current password hash by core
            if ($user->isLoadedFromCookie()) {
                return false;
            }

            // A session without a login token cannot be verified against the current password
            return true;
        }

        // Non-strict mode keeps the session without a login token
        return false;
    }

    public function bindLoginTokenIfMissing(User $user): void
    {
        if ($this->settings->isEnabled() && !$this->loginTokenRepository->hasLoginToken()) {
            $this->loginTokenRepository->bindLoginToken($user);
        }
    }

    public function replaceLoginToken(User $user): void
    {
        if ($this->settings->isEnabled()) {
            $this->loginTokenRepository->bindLoginToken($user);
        }
    }

    public function isAdminSessionValid(): bool
    {
        if (!$this->settings->isEnabled()) {
            return true;
        }

        return (bool) $this->userModelFactory->create()->loadAdminUser();
    }
}
