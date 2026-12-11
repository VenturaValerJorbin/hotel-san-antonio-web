<?php
namespace Tests\Feature;
use App\Models\{Usuario, Rol, Permiso};
use App\Services\Usuarios;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\{DB, Hash};
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;
class UsuariosPermisosTest extends TestCase
{
    use DatabaseTransactions;
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('hotel_san_antonio_testing', DB::connection()->getDatabaseName());
    }
    private function personal(string $rol = 'administrador'): Usuario
    {
        return Usuario::create(['nombres'=>'Personal de prueba', 'correo'=>uniqid('personal').'@test.example',
            'rol_id'=>Rol::where('nombre', $rol)->value('id'), 'clave'=>'ClaveSoloPruebas123!', 'activo'=>1]);
    }
    private function datos(array $extra = []): array
    {
        return array_replace(['nombres'=>'Nuevo Personal', 'correo'=>'nuevo@test.example',
            'rol_id'=>Rol::where('nombre', 'recepcionista')->value('id'), 'activo'=>1,
            'password'=>'AccesoSeguro123!', 'password_confirmation'=>'AccesoSeguro123!'], $extra);
    }
    public function test_users_and_permissions_are_admin_only_including_direct_requests(): void
    {
        $this->get('/admin/usuarios')->assertRedirect('/login');
        $this->post('/admin/usuarios', $this->datos())->assertRedirect('/login');
        $recepcion = $this->personal('recepcionista');
        $this->actingAs($recepcion);
        $this->get('/admin/usuarios')->assertForbidden();
        $this->get('/admin/permisos')->assertForbidden()->assertSee('Acceso denegado');
        $this->post('/admin/usuarios', $this->datos())->assertForbidden();
        $this->put('/admin/usuarios/'.$recepcion->id, $this->datos())->assertForbidden();
        $this->put('/admin/permisos/'.$recepcion->rol_id, ['permisos'=>[]])->assertForbidden();
        $this->assertDatabaseMissing('usuario', ['correo'=>'nuevo@test.example']);
    }
    public function test_admin_creates_edits_and_deactivates_users_without_deleting_them(): void
    {
        $admin=$this->personal();
        $this->actingAs($admin);
        foreach (['/admin/usuarios', '/admin/usuarios/create', '/admin/permisos'] as $url) $this->get($url)->assertOk();
        $this->post('/admin/usuarios', $this->datos(['correo'=>' NUEVO@Test.Example ']))->assertSessionHasNoErrors()->assertRedirect('/admin/usuarios');
        $nuevo=Usuario::where('correo', 'nuevo@test.example')->firstOrFail();
        $this->assertTrue(Hash::check('AccesoSeguro123!', $nuevo->clave));
        $this->assertNotSame('AccesoSeguro123!', $nuevo->clave);
        $this->get('/admin/usuarios/'.$nuevo->id.'/edit')->assertOk()->assertDontSee($nuevo->clave, false);
        $clave=$nuevo->clave;
        $this->put('/admin/usuarios/'.$nuevo->id, $this->datos(['nombres'=>'Nombre actualizado', 'password'=>'', 'password_confirmation'=>'']))
            ->assertSessionHasNoErrors()->assertRedirect('/admin/usuarios');
        $this->assertSame($clave, $nuevo->fresh()->clave);
        $this->put('/admin/usuarios/'.$nuevo->id, $this->datos(['activo'=>0, 'password'=>'', 'password_confirmation'=>'']))->assertSessionHasNoErrors();
        $this->assertFalse($nuevo->fresh()->activo);
        $this->assertSame(2, $nuevo->fresh()->auth_version);
        $this->get('/admin/usuarios?buscar=nuevo%40test.example')->assertOk()->assertSee('nuevo@test.example');
    }
    public function test_invalid_data_does_not_create_accounts_or_flash_passwords(): void
    {
        $this->actingAs($this->personal());
        $antes=Usuario::count();
        $this->post('/admin/usuarios', $this->datos(['password'=>'corta','password_confirmation'=>'otra','rol_id'=>999999]))
            ->assertSessionHasErrors(['password','rol_id'])->assertSessionMissing('_old_input.password');
        $this->post('/admin/usuarios', $this->datos(['password'=>['valor inesperado']]))->assertSessionHasErrors('password');
        $this->assertSame($antes, Usuario::count());
        $this->post('/admin/usuarios', $this->datos())->assertSessionHasNoErrors();
        $this->post('/admin/usuarios', $this->datos())->assertSessionHasErrors('correo');
    }
    public function test_admin_cannot_edit_own_account_or_another_admin_in_users(): void
    {
        $admin = $this->personal();
        $otroAdmin = $this->personal();
        $this->actingAs($admin);

        $this->put('/admin/usuarios/'.$admin->id, $this->datos([
            'correo' => $admin->correo, 'activo' => 0, 'rol_id' => $admin->rol_id,
        ]))->assertForbidden();
        $this->putJson('/admin/api/usuarios/'.$otroAdmin->id, [])->assertForbidden();
        $this->assertTrue($admin->fresh()->activo);
        $this->assertSame($admin->rol_id, $admin->fresh()->rol_id);
    }

    public function test_service_rejects_account_changes_by_reception(): void
    {
        $admin = $this->personal();
        $actor = $this->personal('recepcionista');

        try {
            app(Usuarios::class)->guardar($admin, $this->datos(['activo' => 0]), $actor);
            $this->fail('Recepción no tiene autorización para guardar cuentas.');
        } catch (HttpException $error) {
            $this->assertSame(403, $error->getStatusCode());
            $this->assertTrue($admin->fresh()->activo);
        }
    }

    public function test_superadmin_can_manage_admin_accounts_and_permissions(): void
    {
        $super = $this->personal('superadministrador');
        $admin = $this->personal();
        $this->actingAs($super);

        $this->get('/admin/usuarios/'.$admin->id.'/edit')->assertOk();
        $this->putJson('/admin/api/usuarios/'.$admin->id, $this->datos([
            'correo' => $admin->correo, 'activo' => 0, 'rol_id' => $admin->rol_id,
        ]))->assertOk()->assertJsonPath('data.activo', false);
        $this->assertFalse($admin->fresh()->activo);

        $this->put('/admin/permisos/'.$admin->rol_id, ['permisos' => ['reservas.ver']])
            ->assertSessionHasNoErrors()->assertRedirect('/admin/permisos');
        $this->assertTrue($admin->rol->permisos()->where('nombre', 'reservas.ver')->exists());
        $this->assertFalse($admin->rol->permisos()->where('nombre', 'usuarios.gestionar')->exists());

        $this->put('/admin/permisos/'.$super->rol_id, ['permisos' => []])->assertForbidden();
        $this->putJson('/admin/api/usuarios/'.$super->id, [])->assertForbidden();
        $this->assertTrue($super->fresh()->activo);
    }
    public function test_permissions_can_be_revoked_and_granted_independently(): void
    {
        $admin=$this->personal(); $recepcion=$this->personal('recepcionista');
        $this->actingAs($admin)->put('/admin/permisos/'.$recepcion->rol_id,
            ['permisos'=>['disponibilidad.ver','habitaciones.gestionar']])->assertSessionHasNoErrors();
        $this->actingAs($recepcion);
        $this->get('/admin/reservas')->assertForbidden();
        $this->post('/admin/checkin',['id'=>1,'habitacion_id'=>1])->assertForbidden();
        $this->post('/admin/checkout',['id'=>1])->assertForbidden();
        $this->get('/admin/disponibilidad')->assertOk()->assertDontSee('href="http://localhost/admin/reservas"',false);
        $this->get('/admin/habitaciones')->assertOk();
        $this->get('/admin')->assertRedirect('/admin/disponibilidad');
    }
    public function test_admin_permissions_cannot_be_removed_or_delegated_to_reception(): void
    {
        $admin=$this->personal(); $recepcion=$this->personal('recepcionista');
        $this->actingAs($admin);
        $this->put('/admin/permisos/'.$admin->rol_id, ['permisos'=>[]])->assertForbidden();
        $this->put('/admin/permisos/'.$recepcion->rol_id, ['permisos'=>['usuarios.gestionar']])->assertSessionHasErrors('permisos.0');
        $this->put('/admin/permisos/'.$recepcion->rol_id, ['permisos'=>['inventado']])->assertSessionHasErrors('permisos.0');
        $this->put('/admin/permisos/'.$recepcion->rol_id, ['permisos'=>['reservas.checkin']])->assertSessionHasErrors('permisos');
    }
    public function test_disabled_and_outdated_sessions_are_rejected(): void
    {
        $user=$this->personal('recepcionista');
        $this->actingAs($user)->withSession(['auth_version'=>0])->get('/admin/reservas')->assertRedirect('/login');
        $this->assertGuest();
        $user->update(['activo'=>false]);
        $this->actingAs($user)->get('/admin/reservas')->assertRedirect('/login');
        $this->assertGuest();
    }
    public function test_password_reset_revokes_previous_sessions_and_profile_edit_preserves_session(): void
    {
        $admin = $this->personal();
        $user = $this->personal('recepcionista');
        $this->actingAs($admin)->put('/admin/usuarios/'.$user->id, $this->datos(['correo' => $user->correo]))
            ->assertSessionHasNoErrors();
        $this->assertSame(2, $user->fresh()->auth_version);
        $this->actingAs($user->fresh())->withSession(['auth_version' => 1])
            ->get('/admin/reservas')->assertRedirect('/login');

        $this->actingAs($admin)->patch('/admin/mi-perfil', ['nombres' => 'Nombre actualizado'])
            ->assertSessionHasNoErrors()->assertRedirect('/admin/mi-perfil');
        $this->assertSame('Nombre actualizado', $admin->fresh()->nombres);
        $this->assertSame(1, $admin->fresh()->auth_version);
        $this->assertSame(1, session('auth_version'));
        $this->get('/admin/mi-perfil')->assertOk()->assertSee('Nombre actualizado');
    }
    public function test_forms_escape_stored_names_and_require_csrf(): void
    {
        $admin = $this->personal();
        $recepcion = $this->personal('recepcionista');
        $recepcion->update(['nombres' => '<b>Nombre de prueba</b>']);
        $this->actingAs($admin)->get('/admin/usuarios')
            ->assertSee('&lt;b&gt;Nombre de prueba&lt;/b&gt;', false)
            ->assertDontSee('<b>Nombre de prueba</b>', false);
        $this->app['env'] = 'local';
        $this->post('/admin/usuarios', $this->datos())->assertStatus(419);
        $this->put('/admin/usuarios/'.$recepcion->id, $this->datos())->assertStatus(419);
        $this->put('/admin/permisos/'.$recepcion->rol_id, ['permisos' => []])->assertStatus(419);
    }
    public function test_panel_header_shows_the_current_accounts_role_and_name(): void
    {
        foreach (['administrador' => 'Administrador', 'recepcionista' => 'Recepcionista',
            'superadministrador' => 'Superadministrador'] as $rol => $etiqueta) {
            $usuario = $this->personal($rol);
            $usuario->update(['nombres' => 'Cuenta de prueba '.$etiqueta]);

            $this->actingAs($usuario)->get('/admin/reservas')->assertOk()->assertSeeInOrder([
                '<span class="panel-cuenta-rol">'.$etiqueta.'</span>',
                '<strong class="panel-cuenta-nombre">'.$usuario->nombres.'</strong>',
            ], false);
        }
    }

    public function test_staff_without_permissions_gets_a_useful_landing_page(): void
    {
        $user=$this->personal('recepcionista');
        $user->rol->permisos()->detach();
        $this->actingAs($user)->get('/admin')->assertOk()->assertSee('aún no tiene secciones habilitadas');
    }
}
