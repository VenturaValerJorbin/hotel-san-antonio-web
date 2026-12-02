<?php
namespace Tests\Feature;
use App\Models\{Rol, Usuario};
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class UsuariosApiTest extends TestCase
{
    use DatabaseTransactions;
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('hotel_san_antonio_testing', DB::connection()->getDatabaseName());
    }
    private function personal(string $rol): Usuario
    {
        return Usuario::create(['nombres'=>'Prueba API', 'correo'=>uniqid('api').'@test.example',
            'rol_id'=>Rol::where('nombre', $rol)->value('id'), 'clave'=>'ClaveSoloPruebas123!', 'activo'=>1]);
    }
    public function test_json_list_requires_admin_and_exposes_only_public_account_fields(): void
    {
        $this->getJson('/admin/api/usuarios')->assertUnauthorized();
        $recepcion=$this->personal('recepcionista');
        $this->actingAs($recepcion)->getJson('/admin/api/usuarios')->assertForbidden();
        $admin=$this->personal('administrador');
        $this->actingAs($admin)->getJson('/admin/api/usuarios?q=Prueba')->assertOk()
            ->assertJsonPath('data.0.nombres', 'Prueba API')
            ->assertJsonStructure(['data', 'meta'=>['pagina','ultima_pagina','total']])
            ->assertDontSee('clave')->assertDontSee('auth_version');
    }
    public function test_json_detail_uses_model_binding_and_does_not_include_password_hash(): void
    {
        $admin=$this->personal('administrador');
        $this->actingAs($admin)->getJson('/admin/api/usuarios/'.$admin->id)->assertOk()
            ->assertJsonPath('data.id', $admin->id)->assertDontSee($admin->clave);
        $this->getJson('/admin/api/usuarios/999999999')->assertNotFound();
    }
}
