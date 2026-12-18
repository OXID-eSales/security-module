<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\SecurityModule\Tests\Integration\Shared\Core;

use OxidEsales\Eshop\Application\Model\User;
use OxidEsales\Eshop\Core\Exception\InputException;
use OxidEsales\Eshop\Core\Exception\UserException;
use OxidEsales\Eshop\Core\Registry;
use OxidEsales\EshopCommunity\Internal\Container\ContainerFactory;
use OxidEsales\EshopCommunity\Tests\Integration\IntegrationTestCase;
use OxidEsales\SecurityModule\PasswordPolicy\Service\ModuleSettingsServiceInterface;
use OxidEsales\SecurityModule\Shared\Core\InputValidator;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\DataProvider;

#[AllowMockObjectsWithoutExpectations]
class InputValidatorTest extends IntegrationTestCase
{
    #[DataProvider('dataProviderPasswordError')]
    public function testInputValidationError($password, $expectedException): void
    {
        $this->setPasswordState(true);

        $userModelMock = $this->createMock(User::class);

        $validator = oxNew(InputValidator::class);
        $exception = $validator->checkPassword($userModelMock, $password, $password);

        $this->assertInstanceOf(InputException::class, $exception);
        $this->assertStringContainsString($expectedException, $exception->getMessage());
    }

    public static function dataProviderPasswordError(): iterable
    {
        yield [
            'Sh0rt.',
            sprintf(Registry::getLang()->translateString('ERROR_PASSWORD_MIN_LENGTH'), 8)
        ];

        yield [
            'o1234S678',
            Registry::getLang()->translateString('ERROR_PASSWORD_MISSING_SPECIAL_CHARACTER')
        ];

        yield [
            'Password!',
            Registry::getLang()->translateString('ERROR_PASSWORD_MISSING_DIGIT')
        ];

        yield [
            'passw0rd!',
            Registry::getLang()->translateString('ERROR_PASSWORD_MISSING_UPPER_CASE')
        ];

        yield [
            'PASSW0RD!',
            Registry::getLang()->translateString('ERROR_PASSWORD_MISSING_LOWER_CASE')
        ];
    }

    public function testPasswordCheck(): void
    {
        $password = 'Str0ng-passw0rd!';

        $userModelMock = $this->createMock(User::class);

        $validator = oxNew(InputValidator::class);
        $result = $validator->checkPassword($userModelMock, $password, $password);

        $this->assertNull($result);
    }

    public function testShopPasswordCheck(): void
    {
        $password = 'Str0ng-passw0rd!';

        $userModelMock = $this->createMock(User::class);

        $validator = oxNew(InputValidator::class);
        $exception = $validator->checkPassword($userModelMock, $password, $password . rand());

        $this->assertInstanceOf(UserException::class, $exception);
        $this->assertSame(
            Registry::getLang()->translateString('ERROR_MESSAGE_PASSWORD_DO_NOT_MATCH'),
            $exception->getMessage()
        );
    }

    #[DataProvider('dataProviderNoPassword')]
    public function testNoPasswordSkipsThePasswordPolicy(
        ?string $password,
        bool $shouldCheckPasswordLength,
        ?string $expectedError
    ): void {
        $this->setPasswordState(true);

        $validator = oxNew(InputValidator::class);
        $exception = $validator->checkPassword(
            $this->createMock(User::class),
            $password,
            $password,
            $shouldCheckPasswordLength
        );

        $this->assertSame($expectedError, $exception?->getMessage());
    }

    public static function dataProviderNoPassword(): iterable
    {
        $emptyPasswordError = Registry::getLang()->translateString('ERROR_MESSAGE_INPUT_EMPTYPASS');

        yield 'null password' => [null, false, null];
        yield 'empty password' => ['', false, null];
        yield 'null password with length check' => [null, true, $emptyPasswordError];
        yield 'empty password with length check' => ['', true, $emptyPasswordError];
    }

    public function testInputValidatorPasswordConstrainsAreSkipped(): void
    {
        $this->setPasswordState();

        $userModelMock = $this->createMock(User::class);

        $password = '12345678';

        $validator = oxNew(InputValidator::class);
        $result = $validator->checkPassword($userModelMock, $password, $password);

        $this->assertNull($result);
    }

    private function setPasswordState(bool $state = false)
    {
        return ContainerFactory::getInstance()
            ->getContainer()
            ->get(ModuleSettingsServiceInterface::class)
            ->saveIsPasswordPolicyEnabled($state);
    }
}
