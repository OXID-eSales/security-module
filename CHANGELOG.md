# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [5.0.0] - unreleased

### Added
- Session Eviction: when enabled, changing a user's password logs the user out of all their
  sessions on the next request, including the session that performed the change, for storefront
  customers and admin users
  - Module settings `oeSecuritySessionEvictionEnable` and `oeSecuritySessionEvictionStrict`
    ("hard exit"), both off by default
  - Without strict mode, a session that already existed when the setting was enabled is only covered
    after its next request; one that stays idle until the password change remains logged in
  - Strict mode logs out sessions without a verifiable login state the same way the shop logs out a
    session after a password change: the login, the selected payment data and the remember-me cookie
    are removed, the session and its basket are kept. Sessions opened by passwordless customer
    impersonation — with no verifiable login token — are logged out as well. Any login that runs the
    normal password check is unaffected
- Strip session token (stoken) from GET form URLs (search, attribute filter) via new Form Security admin setting.
  The session id (sid) is still emitted when the shop needs it (e.g. cookieless sessions), so the session/basket is not
  lost on submit.
- Optional email verification on storefront registration: login (storefront and OXAPI) only after confirming
  the email address
  - Module settings `oeSecurityEmailVerificationEnabled` and `oeSecurityEmailVerificationLinkLifetime`
  - Verification page `cl=oesm_email_verification`
  - Table `oesm_email_verification`, column `oxuser.OEEMAILVERIFIED`, CMS content `oesmemailverification`
  - A successful password reset confirms a pending email verification, in the storefront and via OXAPI
    (`customerPasswordReset` of `oxid-esales/graphql-storefront`)
  - `ERROR_MESSAGE_USER_USEREXISTS` now points customers to "Forgot password" before contacting the support
- Allow installation with graphql-base `b-7.7.x-beta`
- Explicit conflict with OXID eShop 7.7 and higher

### Changed
- Update module to work with OXID eShop 7.6
- `UserModelFactoryInterface` and `UserModelFactory` moved from `Authentication\TwoFactorAuth\Infrastructure\Factory`
  to `Shared\Infrastructure\Factory`
- `UserComponent` extension moved from `Captcha\Shop\UserComponent` to `Shared\Component\UserComponent`
- Update `oxid-esales/graphql-base` requirement to `^14.0` (the version for OXID eShop 7.6)
- `PendingAwareRefreshTokenService::refreshToken()` now returns `Lcobucci\JWT\UnencryptedToken` instead of `string`,
  following the `RefreshTokenServiceInterface` change in `oxid-esales/graphql-base` 14

## [4.0.2] - 2026-08-26

### Changed
- Clarified the 4.0.0 changelog: two-factor authentication is available for the
  storefront and the OXAPI. It does not protect the admin panel login.

## [4.0.1] - 2026-08-20

### Fixed
- The `oxid-esales/graphql-base` requirement is now a stable version constraint (`^13.1`) instead of
  a development branch. Version 4.0.0 cannot be installed in a shop project that uses the default
  (stable) minimum stability — use 4.0.1 or later.

## [4.0.0] - 2026-08-20

### Added
- Two-factor authentication for the OXAPI: `login` / `token` queries issue a
  short-lived challenge token for 2FA-enabled users; `verifyTwoFactorLogin` /
  `verifyTwoFactorToken` mutations exchange a valid OTP for full access (and
  refresh) tokens. Requires `oxid-esales/graphql-base`.
- Module setting `oeSecurityTwoFactorAuthApiChallengeLifetime` (default 300s)
  controls the API challenge token's exchange window.
- Configurable OTP code lifetime via `oeSecurityTwoFactorAuthOtpCodeLifetime`
  (default 300 seconds). Replaces the previous hardcoded 5-minute value
  in `OtpChallengeStateService`. Applies to both the storefront
  and API 2FA flows.
- Admin help texts for the four `two_factor_auth` module settings
  (`Enabled`, `Type`, `ApiChallengeLifetime`, `OtpCodeLifetime`) in
  English and German.
- OXAPI `resendTwoFactorOtp` mutation: re-issues the OTP for a valid
  `mfa_pending` challenge token, respecting the OtpSendPolicyService resend
  cooldown.
- OXAPI `setTwoFactorAuth(enabled)` mutation: lets an authenticated user
  enable or disable their own 2FA preference.
- CMS-editable, branded HTML 2FA OTP email (per-language subject + body via oxcontents) with a plain-text fallback

### Changed
- Updated to work with OXID eShop 7.5.x
- Minimum PHP version is now 8.3, tested with up to PHP 8.5
- Failed OXAPI 2FA verifications now surface as a client-aware GraphQL error
  (`Invalid or expired two-factor code`) instead of `Internal server error`.
- The API 2FA challenge JWT's `mfa_exp` claim is now clamped to
  `min(ApiChallengeLifetime, OtpCodeLifetime)`. An operator who sets
  `ApiChallengeLifetime > OtpCodeLifetime` gets the effective shorter
  lifetime rather than a Bearer that outlives the underlying OTP.

## [3.0.0] - 2026-05-12

### Added
- Two-Factor Authentication (2FA) with email OTP verification

### Fixed
- Captcha validation moved from User model to UserComponent to prevent API login failures

## [2.1.0] - 2026-01-14

### Added
- Extracted reusable Twig code into captcha.html.twig and password.html.twig

### Changed
- Show multiple errors on invalid password

## [2.0.0] - 2025-06-11
This is the stable release of v2.0.0. No changes have been made since v2.0.0-rc.3.

## [2.0.0-rc.3] - 2025-06-04

### Fixed
- Missing information from contact form email

## [2.0.0-rc.2] - 2025-05-22

### Added
- Image Captcha and Honeypot protection for checkout without registration form
- Shared/Model/User::shouldValidateCaptcha allowing customization of conditions needed to run checkValues

### Fixed
- Checkout process is no longer blocked when Image Captcha or Honeypot protection is enabled

## [2.0.0-rc.1] - 2025-04-29

### Added
- Image Captcha Protection to prevent automated bot submissions.
- Audio Captcha Support for accessibility, allowing users to hear the captcha text.
- Honeypot Captcha to detect and block bots without disrupting user experience.
- Support of PHP 8.4

### Fixed
- Password validators are no longer used when password policy is disabled
- Error in shop core settings forms

## [1.0.0] - 2024-11-27
This is the stable release of v1.0.0. No changes have been made since v1.0.0-rc.1.

## [1.0.0-rc.1] - 2024-11-06

### Added
- Password strength validators for length, uppercase, lowercase, digit and special characters
- Ajax widget for password strength visual indicator
- Frontend progress bar style indication for password strength
- Button for generating strong password
- Button for show/hide password in password fields

[4.0.1]: https://github.com/OXID-eSales/security-module/compare/v4.0.0...v4.0.1
[4.0.0]: https://github.com/OXID-eSales/security-module/compare/v3.0.0...v4.0.0
[3.0.0]: https://github.com/OXID-eSales/security-module/compare/v2.1.0...v3.0.0
[2.1.0]: https://github.com/OXID-eSales/security-module/compare/v2.0.0...v2.1.0
[2.0.0]: https://github.com/OXID-eSales/security-module/compare/v2.0.0-rc.3...v2.0.0
[2.0.0-rc.3]: https://github.com/OXID-eSales/security-module/compare/v2.0.0-rc.2...v2.0.0-rc.3
[2.0.0-rc.2]: https://github.com/OXID-eSales/security-module/compare/v2.0.0-rc.1...v2.0.0-rc.2
[2.0.0-rc.1]: https://github.com/OXID-eSales/security-module/compare/v1.0.0...v2.0.0-rc.1
[1.0.0]: https://github.com/OXID-eSales/security-module/compare/v1.0.0-rc.1...v1.0.0
[1.0.0-rc.1]: https://github.com/OXID-eSales/security-module/releases/tag/v1.0.0-rc.1
