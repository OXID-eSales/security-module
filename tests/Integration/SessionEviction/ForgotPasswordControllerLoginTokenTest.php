<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\SecurityModule\Tests\Integration\SessionEviction;

use OxidEsales\Eshop\Application\Model\User;
use OxidEsales\Eshop\Core\Registry;
use OxidEsales\Eshop\Core\Request;
use OxidEsales\EshopCommunity\Core\Di\ContainerFacade;
use OxidEsales\SecurityModule\SessionEviction\Facade\SessionEvictionFacadeInterface;
use OxidEsales\SecurityModule\Shared\Controller\ForgotPasswordController as SecurityModuleForgotPasswordController;
use OxidEsales\SecurityModule\Tests\Integration\IntegrationTestCase;
use PHPUnit\Framework\Attributes\Test;

final class ForgotPasswordControllerLoginTokenTest extends IntegrationTestCase
{
    private const EXISTING_USER_NAME = 'user@oxid-esales.com';
    private const RESET_SUCCESS_ACTION = 'forgotpwd?success=1';

    public function tearDown(): void
    {
        // a successful password reset logs the user in
        Registry::getSession()->deleteVariable('usr');
        $_POST = [];

        parent::tearDown();
    }

    #[Test]
    public function updatePasswordRequestsLoginTokenReplacementForTheResetUserWithTheNewPassword(): void
    {
        $user = $this->getUserByUserName(userName: self::EXISTING_USER_NAME);
        $userId = $user->getId();
        $updateId = $user->getUpdateId();
        $newPassword = 'Aa1!' . uniqid();

        $this->refreshRegistryRequestObjectWithNewPasswordFormFieldsValues(
            updateId: $updateId,
            password: $newPassword,
            passwordConfirmation: $newPassword
        );

        $sessionEvictionFacadeSpy = $this->createMock(SessionEvictionFacadeInterface::class);
        $sessionEvictionFacadeSpy->expects($this->once())
            ->method('replaceLoginToken')
            ->with($this->callback(function (User $user) use ($userId, $newPassword): bool {
                $isResetUser = $user->getId() === $userId;
                $hasNewPassword = $user->isSamePassword($newPassword);

                return $isResetUser && $hasNewPassword;
            }));

        $sut = $this->getSut(
            sessionEvictionFacade: $sessionEvictionFacadeSpy
        );

        $this->assertSame(self::RESET_SUCCESS_ACTION, $sut->updatePassword());
    }

    #[Test]
    public function updatePasswordDoesNotRequestLoginTokenReplacementWhenTheResetFails(): void
    {
        $user = $this->getUserByUserName(userName: self::EXISTING_USER_NAME);
        $updateId = $user->getUpdateId();

        $this->refreshRegistryRequestObjectWithNewPasswordFormFieldsValues(
            updateId: $updateId,
            password: 'Aa1!' . uniqid(),
            passwordConfirmation: 'Aa1!' . uniqid()
        );

        $sessionEvictionFacadeSpy = $this->createMock(SessionEvictionFacadeInterface::class);
        $sessionEvictionFacadeSpy->expects($this->never())
            ->method('replaceLoginToken');

        $sut = $this->getSut(
            sessionEvictionFacade: $sessionEvictionFacadeSpy
        );

        $this->assertNotSame(self::RESET_SUCCESS_ACTION, $sut->updatePassword());
    }

    private function refreshRegistryRequestObjectWithNewPasswordFormFieldsValues(
        string $updateId,
        string $password,
        string $passwordConfirmation
    ): void {
        $_POST = [
            'uid' => $updateId,
            'password_new' => $password,
            'password_new_confirm' => $passwordConfirmation,
        ];

        Registry::set(Request::class, new Request());
    }

    private function getSut(
        SessionEvictionFacadeInterface $sessionEvictionFacade
    ): SecurityModuleForgotPasswordController {
        /** @var SecurityModuleForgotPasswordController $sut */
        $sut = $this->getStubBuilder(SecurityModuleForgotPasswordController::class)
            ->onlyMethods(['getService'])
            ->getStub();
        $sut->method('getService')->willReturnCallback(
            fn(string $id) => $id === SessionEvictionFacadeInterface::class
                ? $sessionEvictionFacade
                : ContainerFacade::get($id)
        );

        return $sut;
    }

    private function getUserByUserName(string $userName): User
    {
        $user = oxNew(User::class);
        $userId = $user->getIdByUserName($userName);
        $user->load($userId);

        return $user;
    }
}
