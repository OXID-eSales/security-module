<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\SecurityModule\Tests\Integration\SessionEviction;

use OxidEsales\Eshop\Core\Registry;
use OxidEsales\EshopCommunity\Core\Di\ContainerFacade;
use OxidEsales\EshopCommunity\Internal\Framework\Database\QueryBuilderFactoryInterface;
use OxidEsales\SecurityModule\SessionEviction\Facade\SessionEvictionFacadeInterface;
use OxidEsales\SecurityModule\Shared\Core\Utils as SecurityModuleUtils;
use OxidEsales\SecurityModule\Tests\Integration\IntegrationTestCase;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class UtilsCheckAccessRightsTest extends IntegrationTestCase
{
    private const ADMIN_USER_ID = 'securityModuleTestAdmin';
    private const ADMIN_USER_NAME = 'security-module-admin@oxid-esales.com';

    public function tearDown(): void
    {
        Registry::getSession()->deleteVariable('auth');

        parent::tearDown();
    }

    #[Test]
    public function checkAccessRightsDoesNotTriggerTheFacadeWhenNoAdminIsLoggedIn(): void
    {
        $sessionEvictionFacadeSpy = $this->createMock(SessionEvictionFacadeInterface::class);
        $sessionEvictionFacadeSpy->expects($this->never())
            ->method($this->anything());

        $sut = $this->getSut(
            sessionEvictionFacade: $sessionEvictionFacadeSpy
        );

        $this->assertFalse($sut->checkAccessRights());
    }

    #[Test]
    #[DataProvider('adminSessionValidityDataProvider')]
    public function checkAccessRightsFollowsTheAdminSessionValidityForLoggedInAdmin(
        bool $isAdminSessionValid
    ): void {
        $this->createAdminUser();
        Registry::getSession()->setVariable('auth', self::ADMIN_USER_ID);

        $sessionEvictionFacadeSpy = $this->createMock(SessionEvictionFacadeInterface::class);
        $sessionEvictionFacadeSpy->expects($this->once())
            ->method('isAdminSessionValid')
            ->willReturn($isAdminSessionValid);

        $sut = $this->getSut(
            sessionEvictionFacade: $sessionEvictionFacadeSpy
        );

        $this->assertSame($isAdminSessionValid, $sut->checkAccessRights());
    }

    public static function adminSessionValidityDataProvider(): Generator
    {
        yield 'valid admin session' => [
            'isAdminSessionValid' => true,
        ];
        yield 'evicted admin session' => [
            'isAdminSessionValid' => false,
        ];
    }

    private function getSut(
        SessionEvictionFacadeInterface $sessionEvictionFacade
    ): SecurityModuleUtils {
        /** @var SecurityModuleUtils $sut */
        $sut = $this->getStubBuilder(SecurityModuleUtils::class)
            ->onlyMethods(['getService'])
            ->getStub();
        $sut->method('getService')->willReturnCallback(
            fn(string $id) => $id === SessionEvictionFacadeInterface::class
                ? $sessionEvictionFacade
                : ContainerFacade::get($id)
        );

        return $sut;
    }

    private function createAdminUser(): void
    {
        $queryBuilder = $this->get(QueryBuilderFactoryInterface::class)->create();
        $queryBuilder->insert('oxuser')
            ->values([
                'OXID' => ':userId',
                'OXACTIVE' => 1,
                'OXRIGHTS' => ':rights',
                'OXSHOPID' => 1,
                'OXUSERNAME' => ':userName',
            ])
            ->setParameters([
                'userId' => self::ADMIN_USER_ID,
                'rights' => 'malladmin',
                'userName' => self::ADMIN_USER_NAME,
            ])
            ->execute();
    }
}
