<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\SecurityModule\Tests\Unit\Shared\Service;

use OxidEsales\Eshop\Core\Utils;
use OxidEsales\SecurityModule\Shared\Service\RedirectService;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class RedirectServiceTest extends TestCase
{
    #[Test]
    public function redirectsToTheGivenUrl(): void
    {
        $url = 'https://' . uniqid() . '.example.test/';

        $utils = $this->createMock(Utils::class);
        $utils->expects($this->once())->method('redirect')->with($url);

        (new RedirectService($utils))->redirect($url);
    }
}
