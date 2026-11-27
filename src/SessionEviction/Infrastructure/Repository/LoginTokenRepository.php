<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\SecurityModule\SessionEviction\Infrastructure\Repository;

use OxidEsales\Eshop\Application\Model\User;
use OxidEsales\EshopCommunity\Internal\Framework\Session\SessionInterface;

class LoginTokenRepository implements LoginTokenRepositoryInterface
{
    private const SHOP_LOGIN_TOKEN_KEY = 'login-token';

    public function __construct(
        private readonly SessionInterface $session
    ) {
    }

    public function hasLoginToken(): bool
    {
        return (string) $this->session->get(self::SHOP_LOGIN_TOKEN_KEY) !== '';
    }

    public function bindLoginToken(User $user): void
    {
        $user->setSessionLoginToken();
    }
}
