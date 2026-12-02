<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\SecurityModule\Tests\Integration\SessionEviction;

use OxidEsales\Eshop\Application\Model\User;
use OxidEsales\Eshop\Core\Registry;
use OxidEsales\EshopCommunity\Core\Di\ContainerFacade;
use OxidEsales\SecurityModule\SessionEviction\Facade\SessionEvictionFacadeInterface;
use OxidEsales\SecurityModule\Shared\Model\User as SecurityModuleUser;
use OxidEsales\SecurityModule\Tests\Integration\IntegrationTestCase;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class UserLoadActiveUserVerificationTest extends IntegrationTestCase
{
    private const EXISTING_USER_NAME = 'user@oxid-esales.com';

    public function tearDown(): void
    {
        // there are two logins possible, frontend and admin, both use different session variables
        Registry::getSession()->deleteVariable('usr');
        Registry::getSession()->deleteVariable('auth');

        parent::tearDown();
    }

    #[Test]
    public function loadActiveUserDoesNotTriggerTheFacadeWhenNoUserIsLoggedIn(): void
    {
        $sessionEvictionFacadeSpy = $this->createMock(SessionEvictionFacadeInterface::class);
        $sessionEvictionFacadeSpy->expects($this->never())
            ->method($this->anything());

        $sut = $this->getSut(
            sessionEvictionFacade: $sessionEvictionFacadeSpy
        );

        $this->assertFalse($sut->loadActiveUser());
    }

    #[Test]
    #[DataProvider('loggedInUserDataProvider')]
    public function loadActiveUserRejectsAndLogsOutTheUserToBeEvicted(
        string $sessionUserIdKey,
        bool $forceAdmin
    ): void {
        $userId = $this->getUserIdByUserName(userName: self::EXISTING_USER_NAME);
        Registry::getSession()->setVariable($sessionUserIdKey, $userId);

        $sessionEvictionFacadeSpy = $this->createMock(SessionEvictionFacadeInterface::class);
        $sessionEvictionFacadeSpy->method('shouldUserBeEvicted')
            ->with($this->callback(fn(User $user): bool => $user->getId() === $userId))
            ->willReturn(true);
        $sessionEvictionFacadeSpy->expects($this->never())
            ->method('bindLoginTokenIfMissing');

        $sut = $this->getSut(
            sessionEvictionFacade: $sessionEvictionFacadeSpy
        );

        $this->assertFalse($sut->loadActiveUser($forceAdmin));
        $this->assertNull(Registry::getSession()->getVariable($sessionUserIdKey));
    }

    #[Test]
    #[DataProvider('loggedInUserDataProvider')]
    public function loadActiveUserKeepsTheUserNotToBeEvictedAndBindsMissingLoginToken(
        string $sessionUserIdKey,
        bool $forceAdmin
    ): void {
        $userId = $this->getUserIdByUserName(userName: self::EXISTING_USER_NAME);
        Registry::getSession()->setVariable($sessionUserIdKey, $userId);

        $sessionEvictionFacadeSpy = $this->createMock(SessionEvictionFacadeInterface::class);
        $sessionEvictionFacadeSpy->method('shouldUserBeEvicted')
            ->with($this->callback(fn(User $user): bool => $user->getId() === $userId))
            ->willReturn(false);
        $sessionEvictionFacadeSpy->expects($this->once())
            ->method('bindLoginTokenIfMissing')
            ->with($this->callback(fn(User $user): bool => $user->getId() === $userId));

        $sut = $this->getSut(
            sessionEvictionFacade: $sessionEvictionFacadeSpy
        );

        $this->assertTrue($sut->loadActiveUser($forceAdmin));
        $this->assertSame($userId, Registry::getSession()->getVariable($sessionUserIdKey));
    }

    public static function loggedInUserDataProvider(): Generator
    {
        yield 'storefront user' => [
            'sessionUserIdKey' => 'usr',
            'forceAdmin' => false,
        ];
        yield 'admin user' => [
            'sessionUserIdKey' => 'auth',
            'forceAdmin' => true,
        ];
    }

    private function getSut(
        SessionEvictionFacadeInterface $sessionEvictionFacade
    ): SecurityModuleUser {
        /** @var SecurityModuleUser $sut */
        $sut = $this->getStubBuilder(SecurityModuleUser::class)
            ->onlyMethods(['getService'])
            ->getStub();
        $sut->method('getService')->willReturnCallback(
            fn(string $id) => $id === SessionEvictionFacadeInterface::class
                ? $sessionEvictionFacade
                : ContainerFacade::get($id)
        );

        return $sut;
    }

    private function getUserIdByUserName(string $userName): string
    {
        $user = oxNew(User::class);

        return $user->getIdByUserName($userName);
    }
}
