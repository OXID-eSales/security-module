<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\SecurityModule\Shared\Service;

use OxidEsales\Eshop\Core\Utils;

class RedirectService implements RedirectServiceInterface
{
    public function __construct(
        private readonly Utils $utils
    ) {
    }

    public function redirect(string $url): void
    {
        $this->utils->redirect($url);
    }
}
