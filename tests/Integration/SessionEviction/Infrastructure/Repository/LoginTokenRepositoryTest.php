<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\SecurityModule\Tests\Integration\SessionEviction\Infrastructure\Repository;

use OxidEsales\Eshop\Application\Model\User;
use OxidEsales\EshopCommunity\Internal\Framework\Session\SessionInterface;
use OxidEsales\SecurityModule\SessionEviction\Infrastructure\Repository\LoginTokenRepository;
use OxidEsales\SecurityModule\SessionEviction\Infrastructure\Repository\LoginTokenRepositoryInterface;
use OxidEsales\SecurityModule\Tests\Integration\IntegrationTestCase;
use PHPUnit\Framework\Attributes\Test;

final class LoginTokenRepositoryTest extends IntegrationTestCase
{
    private const EXISTING_USER_NAME = 'user@oxid-esales.com';

    public function setUp(): void
    {
        oxNew(User::class)->logout();

        parent::setUp();
    }

    public function tearDown(): void
    {
        oxNew(User::class)->logout();

        parent::tearDown();
    }

    #[Test]
    public function hasLoginTokenIsTrueWhenTheShopHasSetTheToken(): void
    {
        $user = $this->getUserByUserName(userName: self::EXISTING_USER_NAME);
        $user->setSessionLoginToken();

        $sut = $this->getSut();

        $this->assertTrue($sut->hasLoginToken());
    }

    #[Test]
    public function hasLoginTokenIsFalseWhenTheSessionHasNoToken(): void
    {
        $sut = $this->getSut();

        $this->assertFalse($sut->hasLoginToken());
    }

    #[Test]
    public function bindLoginTokenSetsALoginToken(): void
    {
        $user = $this->getUserByUserName(userName: self::EXISTING_USER_NAME);

        $sut = $this->getSut();

        $this->assertFalse($sut->hasLoginToken());

        $sut->bindLoginToken($user);

        $this->assertTrue($sut->hasLoginToken());
    }

    private function getSut(): LoginTokenRepositoryInterface
    {
        return new LoginTokenRepository(
            session: $this->get(SessionInterface::class)
        );
    }

    private function getUserByUserName(string $userName): User
    {
        $user = oxNew(User::class);
        $user->load($user->getIdByUserName($userName));

        return $user;
    }
}
