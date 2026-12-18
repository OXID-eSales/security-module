<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\SecurityModule\Shared\Core;

use OxidEsales\SecurityModule\SessionEviction\Facade\SessionEvictionFacadeInterface;

/**
 * @mixin \OxidEsales\Eshop\Core\Utils
 * @eshopExtension
 */
class Utils extends Utils_parent
{
    public function checkAccessRights()
    {
        return parent::checkAccessRights()
            && $this->getService(SessionEvictionFacadeInterface::class)->isAdminSessionValid();
    }
}
