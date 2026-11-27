<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\SecurityModule\Tests\Unit\SessionEviction\Facade;

use OxidEsales\Eshop\Application\Model\User;
use OxidEsales\SecurityModule\SessionEviction\Facade\SessionEvictionFacade;
use OxidEsales\SecurityModule\SessionEviction\Facade\SessionEvictionFacadeInterface;
use OxidEsales\SecurityModule\SessionEviction\Infrastructure\Repository\LoginTokenRepositoryInterface;
use OxidEsales\SecurityModule\SessionEviction\Service\ModuleSettingsServiceInterface;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SessionEvictionFacadeTest extends TestCase
{
    #[Test]
    public function verifyLoggedInUserPassesWhenTheFeatureIsDisabled(): void
    {
        $settingsStub = $this->createConfiguredStub(ModuleSettingsServiceInterface::class, [
            'isEnabled' => false
        ]);

        $loginTokenRepositoryStub = $this->createStub(LoginTokenRepositoryInterface::class);

        $sut = $this->getSut(
            settings: $settingsStub,
            loginTokenRepository: $loginTokenRepositoryStub
        );

        $userStub = $this->createStub(User::class);
        $this->assertTrue($sut->verifyLoggedInUser($userStub));
    }

    #[Test]
    public function verifyLoggedInUserPassesWhenLoginTokenExists(): void
    {
        $settingsStub = $this->createConfiguredStub(ModuleSettingsServiceInterface::class, [
            'isEnabled' => true
        ]);

        $loginTokenRepositoryStub = $this->createConfiguredStub(LoginTokenRepositoryInterface::class, [
            'hasLoginToken' => true
        ]);

        $sut = $this->getSut(
            settings: $settingsStub,
            loginTokenRepository: $loginTokenRepositoryStub
        );

        $userStub = $this->createStub(User::class);
        $this->assertTrue($sut->verifyLoggedInUser($userStub));
    }

    #[Test]
    public function verifyLoggedInUserDoesNotRequestTokenBindingWhenOneExists(): void
    {
        $settingsStub = $this->createConfiguredStub(ModuleSettingsServiceInterface::class, [
            'isEnabled' => true
        ]);

        $loginTokenRepositorySpy = $this->createMock(LoginTokenRepositoryInterface::class);
        $loginTokenRepositorySpy->method('hasLoginToken')
            ->willReturn(true);
        $loginTokenRepositorySpy->expects($this->never())
            ->method('bindLoginToken');

        $sut = $this->getSut(
            settings: $settingsStub,
            loginTokenRepository: $loginTokenRepositorySpy
        );

        $userStub = $this->createStub(User::class);
        $sut->verifyLoggedInUser($userStub);
    }

    private function getSut(
        ModuleSettingsServiceInterface $settings,
        LoginTokenRepositoryInterface $loginTokenRepository
    ): SessionEvictionFacadeInterface {
        return new SessionEvictionFacade(
            settings: $settings,
            loginTokenRepository: $loginTokenRepository,
        );
    }
}
