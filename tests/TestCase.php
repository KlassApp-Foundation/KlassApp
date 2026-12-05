<?php

namespace Tests;

use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        // The password rule checks a breach list over the network. Tests never call it: every
        // password passes unless a test binds its own verifier (see PasswordRuleTest).
        // A #[UnitTest] does not boot the framework, so there is no container to bind into.
        $this->app?->instance(UncompromisedVerifier::class, new class implements UncompromisedVerifier
        {
            public function verify($data)
            {
                return true;
            }
        });
    }
}
