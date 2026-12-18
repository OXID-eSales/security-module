<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\SecurityModule\Shared\Component;

use OxidEsales\SecurityModule\Authentication\TwoFactorAuth\Exception\TwoFactorRequiredException;
use OxidEsales\SecurityModule\Captcha\Form\ShopFormCaptchaValidatorInterface;
use OxidEsales\SecurityModule\EmailVerification\Exception\EmailNotVerifiedException;
use OxidEsales\SecurityModule\EmailVerification\Facade\UserEmailVerificationFacadeInterface;
use OxidEsales\SecurityModule\EmailVerification\Service\PendingUserSessionInterface;
use OxidEsales\SecurityModule\Shared\Infrastructure\Factory\UserModelFactoryInterface;
use OxidEsales\SecurityModule\Shared\Service\RedirectServiceInterface;

/**
 * @mixin \OxidEsales\Eshop\Application\Component\UserComponent
 * @eshopExtension
 */
class UserComponent extends UserComponent_parent
{
    private const EMAIL_VERIFICATION_SENT_ACTION = 'oesm_email_verification?state=sent';

    private bool $verificationStarted = false;

    public function login()
    {
        if (!$this->getService(ShopFormCaptchaValidatorInterface::class)->isValid()) {
            $this->setLoginStatus(USER_LOGIN_FAIL);
            return 'user';
        }

        try {
            return parent::login();
        } catch (TwoFactorRequiredException | EmailNotVerifiedException $e) {
            $this->getService(RedirectServiceInterface::class)->redirect($e->getVerificationUrl());
            return 'user';
        }
    }

    public function createUser()
    {
        if (!$this->getService(ShopFormCaptchaValidatorInterface::class)->isValid()) {
            return false;
        }

        $result = parent::createUser();

        return $this->stopAtEmailVerification($result) ? self::EMAIL_VERIFICATION_SENT_ACTION : $result;
    }

    public function registerUser()
    {
        $result = parent::registerUser();

        return $this->verificationStarted ? self::EMAIL_VERIFICATION_SENT_ACTION : $result;
    }

    private function stopAtEmailVerification(mixed $createUserResult): bool
    {
        $userId = $this->getService(PendingUserSessionInterface::class)->getLoggedInUserId();
        if ($createUserResult === false || !$this->_blIsNewUser || $userId === null) {
            return false;
        }

        $verificationFacade = $this->getService(UserEmailVerificationFacadeInterface::class);
        if (!$verificationFacade->isEmailVerificationRequired($userId)) {
            return false;
        }

        $this->getService(UserModelFactoryInterface::class)->create()->logout();
        $verificationFacade->rememberPendingUser($userId);
        $this->verificationStarted = true;

        return true;
    }
}
