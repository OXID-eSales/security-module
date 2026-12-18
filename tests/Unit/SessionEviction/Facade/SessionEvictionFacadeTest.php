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
use OxidEsales\SecurityModule\Shared\Infrastructure\Factory\UserModelFactoryInterface;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SessionEvictionFacadeTest extends TestCase
{
    #[Test]
    #[DataProvider('strictModeCasesDataProvider')]
    public function shouldUserBeEvictedIsFalseWithoutUsingTheLoginTokenRepositoryWhenTheFeatureIsDisabled(
        bool $isStrict
    ): void {
        $settingsStub = $this->createConfiguredStub(ModuleSettingsServiceInterface::class, [
            'isEnabled' => false,
            'isStrict' => $isStrict
        ]);

        $loginTokenRepositorySpy = $this->createMock(LoginTokenRepositoryInterface::class);
        $loginTokenRepositorySpy->expects($this->never())
            ->method($this->anything());

        $sut = $this->getSut(
            settings: $settingsStub,
            loginTokenRepository: $loginTokenRepositorySpy
        );

        $userStub = $this->createStub(User::class);
        $this->assertFalse($sut->shouldUserBeEvicted($userStub));
    }

    #[Test]
    #[DataProvider('strictModeCasesDataProvider')]
    public function shouldUserBeEvictedIsFalseWhenLoginTokenExists(
        bool $isStrict
    ): void {
        $settingsStub = $this->createConfiguredStub(ModuleSettingsServiceInterface::class, [
            'isEnabled' => true,
            'isStrict' => $isStrict
        ]);

        $loginTokenRepositoryStub = $this->createConfiguredStub(LoginTokenRepositoryInterface::class, [
            'hasLoginToken' => true
        ]);

        $sut = $this->getSut(
            settings: $settingsStub,
            loginTokenRepository: $loginTokenRepositoryStub
        );

        $userStub = $this->createStub(User::class);
        $this->assertFalse($sut->shouldUserBeEvicted($userStub));
    }

    #[Test]
    #[DataProvider('noLoginTokenEvictionCasesDataProvider')]
    public function shouldUserBeEvictedForUserWithoutLoginToken(
        bool $isStrict,
        bool $isLoadedFromCookie,
        bool $expectedResult
    ): void {
        $settingsStub = $this->createConfiguredStub(ModuleSettingsServiceInterface::class, [
            'isEnabled' => true,
            'isStrict' => $isStrict
        ]);

        $loginTokenRepositoryStub = $this->createConfiguredStub(LoginTokenRepositoryInterface::class, [
            'hasLoginToken' => false
        ]);

        $sut = $this->getSut(
            settings: $settingsStub,
            loginTokenRepository: $loginTokenRepositoryStub
        );

        $userStub = $this->createConfiguredStub(User::class, [
            'isLoadedFromCookie' => $isLoadedFromCookie
        ]);
        $this->assertSame($expectedResult, $sut->shouldUserBeEvicted($userStub));
    }

    #[Test]
    public function bindLoginTokenIfMissingDoesNotUseTheLoginTokenRepositoryWhenTheFeatureIsDisabled(): void
    {
        $settingsStub = $this->createConfiguredStub(ModuleSettingsServiceInterface::class, [
            'isEnabled' => false
        ]);

        $loginTokenRepositorySpy = $this->createMock(LoginTokenRepositoryInterface::class);
        $loginTokenRepositorySpy->expects($this->never())
            ->method($this->anything());

        $sut = $this->getSut(
            settings: $settingsStub,
            loginTokenRepository: $loginTokenRepositorySpy
        );

        $userStub = $this->createStub(User::class);
        $sut->bindLoginTokenIfMissing($userStub);
    }

    #[Test]
    public function bindLoginTokenIfMissingRequestsBindingForTheGivenUserWhenNoneExists(): void
    {
        $settingsStub = $this->createConfiguredStub(ModuleSettingsServiceInterface::class, [
            'isEnabled' => true
        ]);

        $userStub = $this->createStub(User::class);

        $loginTokenRepositorySpy = $this->createMock(LoginTokenRepositoryInterface::class);
        $loginTokenRepositorySpy->method('hasLoginToken')
            ->willReturn(false);
        $loginTokenRepositorySpy->expects($this->once())
            ->method('bindLoginToken')
            ->with($userStub);

        $sut = $this->getSut(
            settings: $settingsStub,
            loginTokenRepository: $loginTokenRepositorySpy
        );

        $sut->bindLoginTokenIfMissing($userStub);
    }

    #[Test]
    public function bindLoginTokenIfMissingDoesNotRequestBindingWhenLoginTokenExists(): void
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
        $sut->bindLoginTokenIfMissing($userStub);
    }

    #[Test]
    public function replaceLoginTokenDoesNotUseTheLoginTokenRepositoryWhenTheFeatureIsDisabled(): void
    {
        $settingsStub = $this->createConfiguredStub(ModuleSettingsServiceInterface::class, [
            'isEnabled' => false
        ]);

        $loginTokenRepositorySpy = $this->createMock(LoginTokenRepositoryInterface::class);
        $loginTokenRepositorySpy->expects($this->never())
            ->method($this->anything());

        $sut = $this->getSut(
            settings: $settingsStub,
            loginTokenRepository: $loginTokenRepositorySpy
        );

        $userStub = $this->createStub(User::class);
        $sut->replaceLoginToken($userStub);
    }

    #[Test]
    public function replaceLoginTokenRequestsBindingForTheGivenUserWithoutCheckingTheExistingLoginToken(): void
    {
        $settingsStub = $this->createConfiguredStub(ModuleSettingsServiceInterface::class, [
            'isEnabled' => true
        ]);

        $userStub = $this->createStub(User::class);

        $loginTokenRepositorySpy = $this->createMock(LoginTokenRepositoryInterface::class);
        $loginTokenRepositorySpy->expects($this->never())
            ->method('hasLoginToken');
        $loginTokenRepositorySpy->expects($this->once())
            ->method('bindLoginToken')
            ->with($userStub);

        $sut = $this->getSut(
            settings: $settingsStub,
            loginTokenRepository: $loginTokenRepositorySpy
        );

        $sut->replaceLoginToken($userStub);
    }

    #[Test]
    public function isAdminSessionValidIsTrueWithoutLoadingTheAdminUserWhenTheFeatureIsDisabled(): void
    {
        $settingsStub = $this->createConfiguredStub(ModuleSettingsServiceInterface::class, [
            'isEnabled' => false
        ]);

        $userModelFactorySpy = $this->createMock(UserModelFactoryInterface::class);
        $userModelFactorySpy->expects($this->never())
            ->method($this->anything());

        $sut = $this->getSut(
            settings: $settingsStub,
            userModelFactory: $userModelFactorySpy
        );

        $this->assertTrue($sut->isAdminSessionValid());
    }

    #[Test]
    #[DataProvider('adminUserLoadingCasesDataProvider')]
    public function isAdminSessionValidReflectsLoadingTheAdminUserWhenTheFeatureIsEnabled(
        ?bool $isAdminUserLoaded,
        bool $expectedResult
    ): void {
        $settingsStub = $this->createConfiguredStub(ModuleSettingsServiceInterface::class, [
            'isEnabled' => true
        ]);

        $userSpy = $this->createMock(User::class);
        $userSpy->expects($this->once())
            ->method('loadAdminUser')
            ->willReturn($isAdminUserLoaded);

        $userModelFactoryStub = $this->createConfiguredStub(UserModelFactoryInterface::class, [
            'create' => $userSpy
        ]);

        $sut = $this->getSut(
            settings: $settingsStub,
            userModelFactory: $userModelFactoryStub
        );

        $this->assertSame($expectedResult, $sut->isAdminSessionValid());
    }

    public static function adminUserLoadingCasesDataProvider(): Generator
    {
        yield 'admin user loaded' => [
            'isAdminUserLoaded' => true,
            'expectedResult' => true,
        ];
        yield 'admin user rejected' => [
            'isAdminUserLoaded' => false,
            'expectedResult' => false,
        ];
        yield 'admin user not found' => [
            'isAdminUserLoaded' => null,
            'expectedResult' => false,
        ];
    }

    public static function noLoginTokenEvictionCasesDataProvider(): Generator
    {
        yield 'strict mode, normal login evicts' => [
            'isStrict' => true,
            'isLoadedFromCookie' => false,
            'expectedResult' => true,
        ];
        yield 'strict mode, remember-me login keeps' => [
            'isStrict' => true,
            'isLoadedFromCookie' => true,
            'expectedResult' => false,
        ];
        yield 'non-strict mode, normal login keeps' => [
            'isStrict' => false,
            'isLoadedFromCookie' => false,
            'expectedResult' => false,
        ];
        yield 'non-strict mode, remember-me login keeps' => [
            'isStrict' => false,
            'isLoadedFromCookie' => true,
            'expectedResult' => false,
        ];
    }

    public static function strictModeCasesDataProvider(): Generator
    {
        yield 'strict mode' => [
            'isStrict' => true,
        ];
        yield 'non-strict mode' => [
            'isStrict' => false,
        ];
    }

    private function getSut(
        ?ModuleSettingsServiceInterface $settings = null,
        ?LoginTokenRepositoryInterface $loginTokenRepository = null,
        ?UserModelFactoryInterface $userModelFactory = null
    ): SessionEvictionFacadeInterface {
        return new SessionEvictionFacade(
            settings: $settings ?? $this->createStub(ModuleSettingsServiceInterface::class),
            loginTokenRepository: $loginTokenRepository ?? $this->createStub(LoginTokenRepositoryInterface::class),
            userModelFactory: $userModelFactory ?? $this->createStub(UserModelFactoryInterface::class)
        );
    }
}
