<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\SecurityModule\Tests\Unit\Captcha\Form;

use OxidEsales\Eshop\Core\Exception\StandardException;
use OxidEsales\Eshop\Core\Request;
use OxidEsales\Eshop\Core\UtilsView;
use OxidEsales\SecurityModule\Captcha\Form\ShopFormCaptchaValidator;
use OxidEsales\SecurityModule\Captcha\Service\CaptchaServiceInterface;
use OxidEsales\SecurityModule\Captcha\Service\ModuleSettingsServiceInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ShopFormCaptchaValidatorTest extends TestCase
{
    #[Test]
    #[DataProvider('enabledCaptchaDataProvider')]
    public function isValidWhenCaptchaValidationPasses(bool $captchaEnabled, bool $honeyPotEnabled): void
    {
        $request = $this->createStub(Request::class);

        $captchaService = $this->createMock(CaptchaServiceInterface::class);
        $captchaService->expects($this->once())->method('validate')->with($request);

        $utilsView = $this->createMock(UtilsView::class);
        $utilsView->expects($this->never())->method('addErrorToDisplay');

        $sut = new ShopFormCaptchaValidator(
            $captchaService,
            $this->getSettingsStub($captchaEnabled, $honeyPotEnabled),
            $request,
            $utilsView
        );

        $this->assertTrue($sut->isValid());
    }

    #[Test]
    #[DataProvider('enabledCaptchaDataProvider')]
    public function isInvalidAndShowsErrorWhenCaptchaValidationFails(bool $captchaEnabled, bool $honeyPotEnabled): void
    {
        $message = uniqid('error');

        $captchaService = $this->createStub(CaptchaServiceInterface::class);
        $captchaService->method('validate')->willThrowException(new StandardException($message));

        $utilsView = $this->createMock(UtilsView::class);
        $utilsView->expects($this->once())->method('addErrorToDisplay')->with($message);

        $sut = new ShopFormCaptchaValidator(
            $captchaService,
            $this->getSettingsStub($captchaEnabled, $honeyPotEnabled),
            $this->createStub(Request::class),
            $utilsView
        );

        $this->assertFalse($sut->isValid());
    }

    #[Test]
    public function isValidWithoutValidationWhenNoCaptchaIsEnabled(): void
    {
        $captchaService = $this->createMock(CaptchaServiceInterface::class);
        $captchaService->expects($this->never())->method('validate');

        $utilsView = $this->createMock(UtilsView::class);
        $utilsView->expects($this->never())->method('addErrorToDisplay');

        $sut = new ShopFormCaptchaValidator(
            $captchaService,
            $this->getSettingsStub(false, false),
            $this->createStub(Request::class),
            $utilsView
        );

        $this->assertTrue($sut->isValid());
    }

    public static function enabledCaptchaDataProvider(): \Generator
    {
        yield 'image captcha only' => [true, false];
        yield 'honeypot only' => [false, true];
        yield 'both' => [true, true];
    }

    private function getSettingsStub(bool $captchaEnabled, bool $honeyPotEnabled): ModuleSettingsServiceInterface
    {
        return $this->createConfiguredStub(
            ModuleSettingsServiceInterface::class,
            ['isCaptchaEnabled' => $captchaEnabled, 'isHoneyPotCaptchaEnabled' => $honeyPotEnabled]
        );
    }
}
