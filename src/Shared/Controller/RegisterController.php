<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\SecurityModule\Shared\Controller;

use OxidEsales\SecurityModule\SessionEviction\Facade\SessionEvictionFacadeInterface;
use OxidEsales\SecurityModule\Shared\Infrastructure\Factory\UserModelFactoryInterface;

/**
 * @mixin \OxidEsales\Eshop\Application\Controller\RegisterController
 * @eshopExtension
 */
class RegisterController extends RegisterController_parent
{
    private const CONFIRM_SUCCESS_ACTION = 'register?confirmstate=1';

    public function confirmRegistration()
    {
        $userId = $this->getUserIdByUpdateId();
        $result = parent::confirmRegistration();

        if ($userId !== null && $result === self::CONFIRM_SUCCESS_ACTION) {
            $confirmedUser = $this->getService(UserModelFactoryInterface::class)->create();
            $confirmedUser->load($userId);
            $this->getService(SessionEvictionFacadeInterface::class)->replaceLoginToken($confirmedUser);
        }

        return $result;
    }

    private function getUserIdByUpdateId(): ?string
    {
        $user = $this->getService(UserModelFactoryInterface::class)->create();

        $user->loadUserByUpdateId((string) $this->getUpdateId());

        return $user->isLoaded() ? (string) $user->getId() : null;
    }
}
