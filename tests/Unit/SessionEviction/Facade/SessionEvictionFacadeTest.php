<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\SecurityModule\Tests\Unit\SessionEviction\Facade;

use OxidEsales\Eshop\Application\Model\User;
use OxidEsales\SecurityModule\SessionEviction\Facade\SessionEvictionFacade;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SessionEvictionFacadeTest extends TestCase
{
    #[Test]
    public function verifyLoggedInUserAcceptsTheLoadedUser(): void
    {
        $sut = $this->getSut();

        $this->assertTrue($sut->verifyLoggedInUser($this->createStub(User::class)));
    }

    private function getSut(): SessionEvictionFacade
    {
        return new SessionEvictionFacade();
    }
}
