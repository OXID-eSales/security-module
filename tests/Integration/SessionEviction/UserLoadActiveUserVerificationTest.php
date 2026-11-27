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
    public function loadActiveUserDoesNotVerifyAnythingWhenNoUserIsLoggedIn(): void
    {
        $sessionEvictionFacadeSpy = $this->createMock(SessionEvictionFacadeInterface::class);
        $sessionEvictionFacadeSpy->expects($this->never())
            ->method('verifyLoggedInUser');

        $sut = $this->getSut(
            sessionEvictionFacade: $sessionEvictionFacadeSpy
        );

        $this->assertFalse($sut->loadActiveUser());
    }

    #[Test]
    #[DataProvider('sessionVerificationResultDataProvider')]
    public function loadActiveUserVerifiesTheLoggedInUser(
        bool $sessionVerificationResult,
        bool $expectedLoadActiveUserResult
    ): void {
        $userId = $this->getUserIdByUserName(userName: self::EXISTING_USER_NAME);
        Registry::getSession()->setVariable('usr', $userId);

        $sessionEvictionFacadeSpy = $this->createMock(SessionEvictionFacadeInterface::class);
        $sessionEvictionFacadeSpy->expects($this->once())
            ->method('verifyLoggedInUser')
            ->with($this->callback(fn(User $user): bool => $user->getId() === $userId))
            ->willReturn($sessionVerificationResult);

        $sut = $this->getSut(
            sessionEvictionFacade: $sessionEvictionFacadeSpy
        );

        $this->assertSame($expectedLoadActiveUserResult, $sut->loadActiveUser());
    }

    #[Test]
    #[DataProvider('sessionVerificationResultDataProvider')]
    public function loadActiveUserWithForceAdminVerifiesTheLoggedInAdmin(
        bool $sessionVerificationResult,
        bool $expectedLoadActiveUserResult
    ): void {
        $userId = $this->getUserIdByUserName(userName: self::EXISTING_USER_NAME);
        Registry::getSession()->setVariable('auth', $userId);

        $sessionEvictionFacadeSpy = $this->createMock(SessionEvictionFacadeInterface::class);
        $sessionEvictionFacadeSpy->expects($this->once())
            ->method('verifyLoggedInUser')
            ->with($this->callback(fn(User $user): bool => $user->getId() === $userId))
            ->willReturn($sessionVerificationResult);

        $sut = $this->getSut(
            sessionEvictionFacade: $sessionEvictionFacadeSpy
        );

        $this->assertSame($expectedLoadActiveUserResult, $sut->loadActiveUser(true));
    }

    public static function sessionVerificationResultDataProvider(): Generator
    {
        yield 'verified session' => [
            'sessionVerificationResult' => true,
            'expectedLoadActiveUserResult' => true,
        ];
        yield 'unverified session' => [
            'sessionVerificationResult' => false,
            'expectedLoadActiveUserResult' => false,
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
