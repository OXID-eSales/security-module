<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

/**
 * Metadata version
 */

use OxidEsales\SecurityModule\Authentication\TwoFactorAuth\Settings\TwoFAShopSettings as TwoFactorAuthModuleSettings;
use OxidEsales\SecurityModule\FormSecurity\Service\ModuleSettingsService as FormSecurityModuleSettings;
use OxidEsales\SecurityModule\PasswordPolicy\Service\ModuleSettingsService as PasswordPolicyModuleSettings;
use OxidEsales\SecurityModule\Captcha\Service\ModuleSettingsService as CaptchaModuleSettings;
use OxidEsales\SecurityModule\SessionEviction\Service\ModuleSettingsService as SessionEvictionModuleSettings;
use OxidEsales\SecurityModule\Core\Module;
use OxidEsales\SecurityModule\EmailVerification\Settings\EmailVerificationSettings as EmailVerificationModuleSettings;

$sMetadataVersion = '2.1';

/**
 * Module information
 */
$aModule = [
    'id'          => Module::MODULE_ID,
    'title'       => 'OXID Security Module',
    'description' => [
        'en' => 'Tools to protect your shop and safeguard customer accounts.',
        'de' => 'Werkzeuge zum Schutz Ihres Shops und zur Sicherung von Kundenkonten.'
    ],
    'thumbnail'   => 'logo.png',
    'version'     => '5.0.0',
    'author'      => 'OXID eSales AG',
    'url'         => 'https://github.com/OXID-eSales/security-module',
    'email'       => 'info@oxid-esales.com',
    'extend'      => [
        \OxidEsales\Eshop\Application\Component\UserComponent::class => \OxidEsales\SecurityModule\Shared\Component\UserComponent::class,
        \OxidEsales\Eshop\Application\Controller\NewsletterController::class => \OxidEsales\SecurityModule\Captcha\Shop\NewsletterController::class,
        \OxidEsales\Eshop\Application\Controller\ForgotPasswordController::class => \OxidEsales\SecurityModule\Shared\Controller\ForgotPasswordController::class,
        \OxidEsales\Eshop\Application\Controller\RegisterController::class => \OxidEsales\SecurityModule\Shared\Controller\RegisterController::class,
        \OxidEsales\Eshop\Application\Model\User::class => \OxidEsales\SecurityModule\Shared\Model\User::class,
        \OxidEsales\Eshop\Core\InputValidator::class    => \OxidEsales\SecurityModule\Shared\Core\InputValidator::class,
        \OxidEsales\Eshop\Core\Utils::class             => \OxidEsales\SecurityModule\Shared\Core\Utils::class,
        \OxidEsales\Eshop\Core\ViewConfig::class        => \OxidEsales\SecurityModule\Shared\Core\ViewConfig::class
    ],
    'controllers' => [
        'captcha' => \OxidEsales\SecurityModule\Captcha\Controller\CaptchaController::class,
        'password' => \OxidEsales\SecurityModule\PasswordPolicy\Controller\PasswordAjaxController::class,
    ],
    'templates'   => [
    ],
    'events'      => [
    ],
    'blocks'      => [
    ],
    'settings'    => [
        //Password policy enable
        [
            'group' => 'password_policy',
            'name'  => PasswordPolicyModuleSettings::PASSWORD_POLICY_ENABLE,
            'type'  => 'bool',
            'value' => true
        ],

        //Password length requirements
        [
            'group' => 'password_policy',
            'name'  => PasswordPolicyModuleSettings::PASSWORD_MINIMUM_LENGTH,
            'type'  => 'num',
            'value' => 8
        ],

        //Password symbols requirements
        [
            'group' => 'password_policy',
            'name'  => PasswordPolicyModuleSettings::PASSWORD_UPPERCASE,
            'type'  => 'bool',
            'value' => true
        ],
        [
            'group' => 'password_policy',
            'name'  => PasswordPolicyModuleSettings::PASSWORD_LOWERCASE,
            'type'  => 'bool',
            'value' => true
        ],
        [
            'group' => 'password_policy',
            'name'  => PasswordPolicyModuleSettings::PASSWORD_DIGIT,
            'type'  => 'bool',
            'value' => true
        ],
        [
            'group' => 'password_policy',
            'name'  => PasswordPolicyModuleSettings::PASSWORD_SPECIAL_CHAR,
            'type'  => 'bool',
            'value' => true
        ],

        //Captcha
        [
            'group' => 'captcha',
            'name'  => CaptchaModuleSettings::CAPTCHA_ENABLE,
            'type'  => 'bool',
            'value' => true
        ],
        [
            'group' => 'captcha',
            'name'  => CaptchaModuleSettings::HONEYPOT_CAPTCHA_ENABLE,
            'type'  => 'bool',
            'value' => true
        ],
        [
            'group' => 'captcha',
            'name'  => CaptchaModuleSettings::CAPTCHA_LIFETIME,
            'type'  => 'select',
            'constraints' => '5min|15min|30min',
            'value' => '15min'
        ],

        //Form security
        [
            'group' => 'form_security',
            'name'  => FormSecurityModuleSettings::GET_FORM_STRIP_STOKEN,
            'type'  => 'bool',
            'value' => false
        ],

        //TwoFactorAuth settings
        [
            'group' => 'two_factor_auth',
            'name'  => TwoFactorAuthModuleSettings::ACTIVE,
            'type'  => 'bool',
            'value' => false
        ],
        [
            //todo-high: should be moved to the user settings (near by 2FA turning on switch)
            'group' => 'two_factor_auth',
            'name'  => TwoFactorAuthModuleSettings::TWO_FACTOR_TYPE,
            'type'  => 'select',
            'constraints' => 'otp',
            'value' => 'otp'
        ],
        [
            // Lifetime (seconds) of the oxapi 2FA challenge token; should cover the OTP window.
            'group' => 'two_factor_auth',
            'name'  => TwoFactorAuthModuleSettings::API_CHALLENGE_LIFETIME,
            'type'  => 'num',
            'value' => 300
        ],
        [
            // Lifetime (seconds) of the emailed OTP code. Upper bound for the API challenge lifetime.
            'group' => 'two_factor_auth',
            'name'  => TwoFactorAuthModuleSettings::OTP_CODE_LIFETIME,
            'type'  => 'num',
            'value' => 300
        ],

        //Email verification on registration
        [
            'group' => 'email_verification',
            'name'  => EmailVerificationModuleSettings::ACTIVE,
            'type'  => 'bool',
            'value' => false
        ],
        [
            'group' => 'email_verification',
            'name'  => EmailVerificationModuleSettings::LINK_LIFETIME,
            'type'  => 'num',
            'value' => 24
        ],

        //Session eviction
        [
            'group' => 'session_eviction',
            'name'  => SessionEvictionModuleSettings::SESSION_EVICTION_ENABLE,
            'type'  => 'bool',
            'value' => true
        ],
        [
            'group' => 'session_eviction',
            'name'  => SessionEvictionModuleSettings::SESSION_EVICTION_STRICT,
            'type'  => 'bool',
            'value' => true
        ],
    ],
];
