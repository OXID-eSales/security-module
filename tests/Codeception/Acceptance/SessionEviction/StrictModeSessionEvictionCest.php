<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\SecurityModule\Tests\Codeception\Acceptance\SessionEviction;

use OxidEsales\SecurityModule\Tests\Codeception\Support\AcceptanceTester;

/**
 * @group oe_security_module
 * @group oe_security_module_session_eviction
 */
final class StrictModeSessionEvictionCest extends SessionEvictionBaseCest
{
    public function strictModeLogsOutUnverifiableSession(AcceptanceTester $I): void
    {
        $I->wantToTest('strict mode logs out a session without login token and removes the remember-me cookie');
        $this->setSessionEvictionState(false);
        $this->loginWithRememberMeCookieOnly($I);
        $this->seeLoggedIn($I);

        $this->setSessionEvictionState(true, true);

        $this->seeLoggedOut($I);
        $I->dontSeeCookie(self::REMEMBER_ME_COOKIE);

        // ensure the user didnt came back by some reason on the next load
        $this->seeLoggedOut($I);
    }

    public function strictModeKeepsSessionWithLoginToken(AcceptanceTester $I): void
    {
        $I->wantToTest('strict mode keeps a session that was opened by a normal login');
        $this->setSessionEvictionState(true, true);

        $this->login($I);

        $this->seeLoggedIn($I);
        $this->seeLoggedIn($I);
    }

    public function nonStrictModeKeepsUnverifiableSession(AcceptanceTester $I): void
    {
        $I->wantToTest('without strict mode a session without login token stays logged in');
        $this->setSessionEvictionState(false);
        $this->loginWithRememberMeCookieOnly($I);
        $this->seeLoggedIn($I);

        $this->setSessionEvictionState(true);

        $this->seeLoggedIn($I);
    }
}
