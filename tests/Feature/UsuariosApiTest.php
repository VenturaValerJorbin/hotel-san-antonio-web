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
    public function test_json_create_and_update_use_existing_service_rules(): void
    {
        $admin=$this->personal('administrador');
        $this->actingAs($admin);
        $datos=['nombres'=>'Nuevo Personal', 'correo'=>' NUEVO_API@Test.Example ',
            'rol_id'=>Rol::where('nombre', 'recepcionista')->value('id'), 'activo'=>1,
            'password'=>'AccesoSeguro123!', 'password_confirmation'=>'AccesoSeguro123!'];
        $this->postJson('/admin/api/usuarios', $datos)->assertCreated()
            ->assertJsonPath('data.correo', 'nuevo_api@test.example')->assertDontSee('clave');
        $nuevo=Usuario::where('correo', 'nuevo_api@test.example')->firstOrFail();
        $this->putJson('/admin/api/usuarios/'.$nuevo->id, array_replace($datos,
            ['nombres'=>'Actualizado', 'password'=>'', 'password_confirmation'=>'']))
            ->assertOk()->assertJsonPath('data.nombres', 'Actualizado');
        $this->assertSame('Actualizado', $nuevo->fresh()->nombres);
    }
    public function test_json_write_rejects_invalid_data_and_reception(): void
    {
        $admin=$this->personal('administrador');
        $this->actingAs($admin)->postJson('/admin/api/usuarios', [])->assertUnprocessable()
            ->assertJsonValidationErrors(['nombres','correo','rol_id','activo','password']);
        $recepcion=$this->personal('recepcionista');
        $this->actingAs($recepcion)->postJson('/admin/api/usuarios', [])->assertForbidden();
    }
    public function test_personal_profile_rejects_another_users_id_even_with_a_valid_session(): void
    {
        $propio=$this->personal('recepcionista');
        $ajeno=$this->personal('recepcionista');
        $this->getJson('/admin/api/perfil/'.$propio->id)->assertUnauthorized();
        $this->actingAs($propio)->getJson('/admin/api/perfil/'.$propio->id)->assertOk()
            ->assertJsonPath('data.id', $propio->id)->assertDontSee($propio->clave);
        $this->getJson('/admin/api/perfil/'.$ajeno->id)->assertNotFound();
    }
    public function test_json_detail_uses_model_binding_and_does_not_include_password_hash(): void
    {
        $admin = $this->personal('administrador');
        $otroAdmin = $this->personal('administrador');
        $recepcion = $this->personal('recepcionista');
        $super = $this->personal('superadministrador');

        $this->actingAs($admin)->getJson('/admin/api/usuarios/'.$recepcion->id)->assertOk()
            ->assertJsonPath('data.id', $recepcion->id)->assertDontSee($recepcion->clave);
        $this->getJson('/admin/api/usuarios/'.$otroAdmin->id)->assertForbidden();
        $this->getJson('/admin/api/usuarios/999999999')->assertNotFound();

        $this->actingAs($super)->getJson('/admin/api/usuarios/'.$otroAdmin->id)->assertOk()
            ->assertJsonPath('data.id', $otroAdmin->id)->assertDontSee($otroAdmin->clave);
        $this->getJson('/admin/api/usuarios/'.$super->id)->assertForbidden();
    }
}
