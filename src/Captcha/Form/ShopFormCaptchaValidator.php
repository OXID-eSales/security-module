<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\SecurityModule\Captcha\Form;

use OxidEsales\Eshop\Core\Exception\StandardException;
use OxidEsales\Eshop\Core\Request;
use OxidEsales\Eshop\Core\UtilsView;
use OxidEsales\SecurityModule\Captcha\Service\CaptchaServiceInterface;
use OxidEsales\SecurityModule\Captcha\Service\ModuleSettingsServiceInterface;

class ShopFormCaptchaValidator implements ShopFormCaptchaValidatorInterface
{
    public function __construct(
        private readonly CaptchaServiceInterface $captchaService,
        private readonly ModuleSettingsServiceInterface $settingsService,
        private readonly Request $request,
        private readonly UtilsView $utilsView
    ) {
    }

    public function isValid(): bool
    {
        if (!$this->settingsService->isCaptchaEnabled() && !$this->settingsService->isHoneyPotCaptchaEnabled()) {
            return true;
        }

        try {
            $this->captchaService->validate($this->request);
        } catch (StandardException $e) {
            $this->utilsView->addErrorToDisplay($e->getMessage());
            return false;
        }

        return true;
    }
}
