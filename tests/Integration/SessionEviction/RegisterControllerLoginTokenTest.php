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
use OxidEsales\SecurityModule\Shared\Controller\RegisterController as SecurityModuleRegisterController;
use OxidEsales\SecurityModule\Tests\Integration\IntegrationTestCase;
use PHPUnit\Framework\Attributes\Test;

final class RegisterControllerLoginTokenTest extends IntegrationTestCase
{
    private const EXISTING_USER_NAME = 'user@oxid-esales.com';
    private const CONFIRM_SUCCESS_ACTION = 'register?confirmstate=1';

    public function tearDown(): void
    {
        // a successful registration confirmation logs the user in
        Registry::getSession()->deleteVariable('usr');
        $_POST = [];

        parent::tearDown();
    }

    #[Test]
    public function confirmRegistrationRequestsLoginTokenReplacementForTheConfirmedUser(): void
    {
        $user = $this->getUserByUserName(userName: self::EXISTING_USER_NAME);
        $userId = $user->getId();
        $updateId = $user->getUpdateId();

        $this->refreshRegistryRequestObjectWithUpdateIdValue(
            updateId: $updateId
        );

        $sessionEvictionFacadeSpy = $this->createMock(SessionEvictionFacadeInterface::class);
        $sessionEvictionFacadeSpy->expects($this->once())
            ->method('replaceLoginToken')
            ->with($this->callback(fn(User $user): bool => $user->getId() === $userId));

        $sut = $this->getSut(
            sessionEvictionFacade: $sessionEvictionFacadeSpy
        );

        $this->assertSame(self::CONFIRM_SUCCESS_ACTION, $sut->confirmRegistration());
    }

    private function refreshRegistryRequestObjectWithUpdateIdValue(
        string $updateId
    ): void {
        $_POST = [
            'uid' => $updateId,
        ];

        Registry::set(Request::class, new Request());
    }

    private function getSut(
        SessionEvictionFacadeInterface $sessionEvictionFacade
    ): SecurityModuleRegisterController {
        /** @var SecurityModuleRegisterController $sut */
        $sut = $this->getStubBuilder(SecurityModuleRegisterController::class)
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
