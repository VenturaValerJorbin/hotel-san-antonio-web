<?php
namespace Tests;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
abstract class TestCase extends BaseTestCase
{
    // actingAs simula el login, incluida la versión de sesión registrada por AuthController.
    public function actingAs(\Illuminate\Contracts\Auth\Authenticatable $user, $guard = null)
    {
        $this->withSession(['auth_version' => $user->auth_version]);
        return parent::actingAs($user, $guard);
    }
}
