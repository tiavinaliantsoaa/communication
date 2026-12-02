<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function choisirMotDePasse(string $actuel, string $nouveau = 'Perso12345'): void
    {
        $this->put(route('password.premiere.update'), [
            'current_password' => $actuel,
            'password' => $nouveau,
            'password_confirmation' => $nouveau,
        ])->assertRedirect(route('ecole.dashboard'));
    }
}
