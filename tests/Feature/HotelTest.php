<?php
namespace Tests\Feature;

use App\Models\{Usuario,Rol,Reserva,Huesped,Habitacion,TipoHabitacion,Pago,MensajeContacto};
use App\Services\Reserva as ReservaService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\{DB,Hash,Http};
use Tests\TestCase;

class HotelTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDatabaseName() !== 'hotel_san_antonio_testing') {
            throw new \RuntimeException('Las pruebas solo pueden usar la base aislada.');
        }
    }
    private function personal(string $rol='administrador'): Usuario
    {
        return Usuario::create(['rol_id'=>Rol::where('nombre',$rol)->value('id'),'nombres'=>'Personal de prueba',
            'correo'=>$rol.'@test.example','clave'=>Hash::make('ClaveSoloPruebas123!'),'activo'=>1]);
    }
    private function tipoEjecutiva(): int
    {
        return (int) TipoHabitacion::where('nombre', 'Ejecutiva')->firstOrFail()->id;
    }

    private function datos(array $extra=[]): array
    {
        return array_replace(['tipo_id'=>$this->tipoEjecutiva(),'piso'=>0,'plan_pension_id'=>1,'fecha_ingreso'=>date('Y-m-d'),
            'fecha_salida'=>date('Y-m-d',strtotime('+2 days')),'tipo_documento'=>'DNI','numero_documento'=>'76543210',
            'nombre_completo'=>'Ana Torres','telefono'=>'914137531','correo'=>'ana@test.example',
            'modalidad_pago'=>'completo','metodo_pago'=>'yape','acepta'=>'on','num_huespedes'=>1],$extra);
    }
    public function test_public_pages_and_old_links_render(): void
    {
        foreach (['/','/habitaciones','/habitacion?id='.$this->tipoEjecutiva(),'/reservar','/restaurante','/puntos','/contacto','/comprobante',
            '/nosotros','/ubicacion','/recomendaciones','/terminos','/privacidad','/libro-reclamaciones','/login'] as $url) {
            $this->get($url)->assertOk()->assertSee('San Antonio');
        }
        $this->get('/views/publico/habitacion.php?id=1')->assertRedirect('/habitacion?id=1');
        $this->get('/habitacion?id=99999')->assertNotFound();
    }
    public function test_booking_requests_the_document_first_and_only_exposes_demo_data_locally(): void
    {
        $this->get('/reservar')
            ->assertOk()
            ->assertSeeInOrder(['id="tipo_documento"', 'id="numero_documento"', 'id="nombre_completo"'], false)
            ->assertDontSee('data-dni-demo', false);

        $this->app->instance('env', 'local');
        $this->get('/reservar')
            ->assertOk()
            ->assertSee('data-dni-demo="00000001"', false)
            ->assertSee('data-nombre-demo="Ana Pérez Demo"', false)
            ->assertDontSeeText('00000001');
    }

    public function test_all_admin_pages_require_login_and_roles(): void
    {
        foreach (['/admin/reservas','/admin/habitaciones','/admin/mensajes','/admin/disponibilidad','/admin/checkin?id=1'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $this->post('/admin/checkout',['id'=>1])->assertRedirect('/login');
        $this->actingAs($this->personal('recepcionista'));
        $this->get('/admin/reservas')->assertOk();
        $this->get('/admin/habitaciones')->assertForbidden();
        $this->post('/admin/habitaciones',[])->assertForbidden();
        $this->actingAs($this->personal());
        foreach (['/admin/reservas','/admin/habitaciones','/admin/mensajes','/admin/disponibilidad'] as $url) {
            $this->get($url)->assertOk();
        }
    }
    public function test_login_logout_and_inactive_user(): void
    {
        $user=$this->personal();
        $this->post('/login',['correo'=>$user->correo,'password'=>'incorrecta'])->assertSessionHasErrors('correo');
        $this->post('/login',['correo'=>$user->correo,'password'=>'ClaveSoloPruebas123!'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $user->update(['activo'=>0]);
        $this->post('/login',['correo'=>$user->correo,'password'=>'ClaveSoloPruebas123!'])->assertSessionHasErrors('correo');
    }
    public function test_reservation_checkin_checkout_and_points(): void
    {
        $this->post('/reservas',$this->datos())->assertSessionHasNoErrors()->assertRedirect('/comprobante/ver');
        $reserva=Reserva::whereHas('huesped',fn($q)=>$q->where('numero_documento','76543210'))->firstOrFail();
        $this->assertEquals('confirmada',$reserva->estado);
        $this->assertEquals(1,$reserva->pagos()->count());
        $this->get('/comprobante/ver')->assertOk()->assertSee($reserva->codigo)->assertHeader('Referrer-Policy', 'no-referrer');
        $this->get('/comprobante?codigo='.$reserva->codigo.'&numero_documento=76543210')->assertRedirect('/comprobante');
        $this->get('/views/publico/comprobante.php?codigo='.$reserva->codigo.'&numero_documento=76543210')
            ->assertRedirect('/comprobante');

        $this->get('/comprobante')->assertOk();
        $this->get('/comprobante/ver')->assertRedirect('/comprobante');
        $this->post('/comprobante', ['codigo' => $reserva->codigo, 'numero_documento' => '87654321'])
            ->assertRedirect('/comprobante');
        $this->get('/comprobante')->assertOk()->assertSee('No encontramos');
        $this->post('/comprobante', ['codigo' => $reserva->codigo, 'numero_documento' => '76543210'])
            ->assertRedirect('/comprobante/ver');
        $this->get('/comprobante/ver')->assertOk()->assertSee($reserva->codigo);
        $this->get('/comprobante/ver')->assertOk()->assertSee($reserva->codigo);
        $this->actingAs($this->personal());
        $this->get('/admin/checkin?id='.$reserva->id)->assertOk();
        $this->post('/admin/checkin',['id'=>$reserva->id,'habitacion_id'=>$reserva->habitacion_id])->assertRedirect('/admin/reservas');
        $this->assertEquals('checkin',$reserva->fresh()->estado);
        $this->get('/admin/reservas')->assertOk()->assertSee('_token');
        $this->post('/admin/checkout',['id'=>$reserva->id])->assertRedirect('/admin/reservas');
        $this->assertEquals('checkout',$reserva->fresh()->estado);
        $this->assertEquals('limpieza',$reserva->habitacion->fresh()->estado);
        $this->getJson('/consultar-puntos?tipo_documento=DNI&numero_documento=76543210')->assertOk()->assertJson(['ok'=>true,'encontrado'=>true]);
        $points=DB::table('movimiento_puntos')->where('reserva_id',$reserva->id)->count();
        $this->post('/admin/checkout',['id'=>$reserva->id]);
        $this->assertEquals($points,DB::table('movimiento_puntos')->where('reserva_id',$reserva->id)->count());
    }
    public function test_checkin_checkout_and_balance_capture_the_signed_in_employees(): void
    {
        $huesped = Huesped::create([
            'tipo_documento' => 'DNI', 'numero_documento' => '76543210', 'nombre_completo' => 'Ana Torres',
            'telefono' => '914137531', 'correo' => 'ana@test.example',
        ]);
        DB::table('movimiento_puntos')->insert(['huesped_id' => $huesped->id, 'tipo' => 'ajuste', 'puntos' => 100]);
        $this->post('/reservas', $this->datos(['modalidad_pago' => 'fraccionado']))->assertSessionHas('flash.ok', true);
        $reserva = Reserva::where('huesped_id', $huesped->id)->sole();

        $entrada = $this->personal();
        $salida = $this->personal('recepcionista');
        $this->actingAs($entrada)
            ->post('/admin/checkin', ['id' => $reserva->id, 'habitacion_id' => $reserva->habitacion_id])
            ->assertSessionHas('flash.ok', true);
        $this->actingAs($salida)
            ->post('/admin/checkout', ['id' => $reserva->id])
            ->assertSessionHas('flash.ok', true);

        $reserva->refresh();
        $this->assertEquals($entrada->id, $reserva->usuario_checkin_id);
        $this->assertEquals($salida->id, $reserva->usuario_checkout_id);
        $this->assertNotNull($reserva->checkin_at);
        $this->assertNotNull($reserva->checkout_at);
        $this->assertEquals($salida->id, $reserva->pagos()->where('tipo', 'saldo')->sole()->usuario_id);
    }

    public function test_checkin_consults_only_the_booked_guest_dni_for_authorized_staff(): void
    {
        config(['services.verificape.api_key' => 'clave-ficticia']);
        Http::preventStrayRequests();

        $dni = '01234567';
        $proveedor = 'https://api.verificape.com/v2/dni/simple/'.$dni;
        Http::fake([$proveedor => Http::response([
            'success' => true,
            'data' => ['dni' => $dni, 'fullName' => 'CARLA EJEMPLO PRUEBA', 'names' => 'CARLA'],
            'creditsRemaining' => 249,
        ])]);

        $this->post('/reservas', $this->datos(['numero_documento' => $dni]))->assertSessionHasNoErrors();
        $reserva = Reserva::whereHas('huesped', fn ($query) => $query->where('numero_documento', $dni))->sole();
        $ruta = route('admin.checkin.dni', $reserva);
        $this->postJson($ruta)->assertUnauthorized();
        Http::assertNothingSent();

        $personal = $this->personal('recepcionista');
        $permiso = $personal->rol->permisos()->where('nombre', 'reservas.checkin')->sole();
        $personal->rol->permisos()->detach($permiso->id);
        $this->actingAs($personal)->postJson($ruta)->assertForbidden();
        Http::assertNothingSent();

        $personal->rol->permisos()->attach($permiso->id);
        $this->get('/admin/checkin?id='.$reserva->id)->assertOk()->assertSee('Consultar DNI');
        $this->postJson($ruta, ['numero_documento' => '99999999'])
            ->assertOk()
            ->assertExactJson(['nombre_completo' => 'CARLA EJEMPLO PRUEBA']);

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->url() === $proveedor
            && $request->method() === 'GET'
            && $request->hasHeader('Authorization', 'Bearer clave-ficticia'));
        $this->assertSame('Ana Torres', $reserva->huesped->fresh()->nombre_completo);
        $this->assertSame('confirmada', $reserva->fresh()->estado);
    }

    public function test_checkin_handles_unconfigured_service_and_document_lookup_failures(): void
    {
        config(['services.verificape.api_key' => null]);
        Http::preventStrayRequests();
        $proveedor = 'https://api.verificape.com/v2/dni/simple/01234567';
        Http::fake([$proveedor => Http::sequence()
            ->pushStatus(404)
            ->pushStatus(402)
            ->push(['success' => true, 'data' => ['dni' => '99999999', 'fullName' => 'DNI DISTINTO']])]);

        $this->post('/reservas', $this->datos(['numero_documento' => '01234567']))->assertSessionHasNoErrors();
        $reserva = Reserva::whereHas('huesped', fn ($query) => $query->where('numero_documento', '01234567'))->sole();
        $this->actingAs($this->personal('recepcionista'));
        $ruta = route('admin.checkin.dni', $reserva);

        $this->postJson($ruta)->assertServiceUnavailable();
        config(['services.verificape.api_key' => 'clave-ficticia']);

        $reserva->update(['estado' => 'cancelada']);
        $this->postJson($ruta)->assertUnprocessable();
        $reserva->update(['estado' => 'confirmada']);
        Http::assertNothingSent();

        $this->postJson($ruta)->assertNotFound();
        $this->postJson($ruta)->assertTooManyRequests();
        $this->postJson($ruta)->assertServiceUnavailable();
        Http::assertSentCount(3);
    }

    public function test_returning_guests_keep_email_when_a_new_reservation_leaves_it_blank(): void
    {
        $this->post('/reservas', $this->datos())->assertSessionHas('flash.ok', true);
        $huesped = Huesped::where('numero_documento', '76543210')->firstOrFail();

        $sinCorreo = $this->datos([
            'fecha_ingreso' => today()->addDays(2)->toDateString(),
            'fecha_salida' => today()->addDays(3)->toDateString(),
            'telefono' => '914137532',
        ]);
        unset($sinCorreo['correo']);
        $this->post('/reservas', $sinCorreo)->assertSessionHas('flash.ok', true);
        $this->assertSame('ana@test.example', $huesped->fresh()->correo);
        $this->assertSame('914137532', $huesped->fresh()->telefono);

        $this->post('/reservas', $this->datos([
            'fecha_ingreso' => today()->addDays(3)->toDateString(),
            'fecha_salida' => today()->addDays(4)->toDateString(),
            'correo' => 'nuevo@test.example',
        ]))->assertSessionHas('flash.ok', true);
        $this->assertSame('nuevo@test.example', $huesped->fresh()->correo);
    }

    public function test_invalid_reservations_leave_no_records(): void
    {
        $before=Reserva::count();
        $this->post('/reservas',$this->datos(['fecha_ingreso'=>'invalida','beneficios'=>'texto']))
            ->assertSessionHasErrors(['fecha_ingreso','beneficios']);
        $this->post('/reservas',$this->datos(['acepta'=>'no']))->assertSessionHasErrors('acepta');
        $this->post('/reservas',$this->datos(['piso'=>8]))->assertSessionHasErrors('piso');
        $this->post('/reservas',$this->datos(['fecha_salida'=>date('Y-m-d',strtotime('+31 days'))]))->assertSessionHasErrors('fecha_salida');
        $this->assertEquals($before,Reserva::count());
        $this->assertFalse(Huesped::where('numero_documento','76543210')->exists());
    }
    public function test_failure_rolls_back_guest_and_booking(): void
    {
        $service=app(ReservaService::class);
        try {
            $service->reservar($this->datos(['modalidad_pago'=>'fraccionado']));
            $this->fail('No debe permitir pago fraccionado sin puntos.');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('puntos',$e->getMessage());
        }
        $this->assertFalse(Huesped::where('numero_documento','76543210')->exists());
    }
    public function test_availability_excludes_overlap_but_allows_adjacent_dates(): void
    {
        $tipo=TipoHabitacion::create(['nombre'=>'Prueba única','descripcion'=>'Prueba','capacidad'=>1,'precio_noche'=>100]);
        Habitacion::create(['numero'=>'T901','piso'=>1,'tipo_id'=>$tipo->id,'estado'=>'disponible']);
        $service=app(ReservaService::class);
        $service->reservar($this->datos(['tipo_id'=>$tipo->id]));
        try {
            $service->reservar($this->datos(['tipo_id'=>$tipo->id,'numero_documento'=>'87654321']));
            $this->fail('Debe impedir una reserva superpuesta.');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('disponibles',$e->getMessage());
        }
        $next=$service->reservar($this->datos(['tipo_id'=>$tipo->id,'fecha_ingreso'=>date('Y-m-d',strtotime('+2 days')),'fecha_salida'=>date('Y-m-d',strtotime('+3 days'))]));
        $this->assertNotEmpty($next['codigo']);
    }
    public function test_room_in_cleaning_blocks_today_but_preserves_future_availability(): void
    {
        $room = Habitacion::where('numero', '201')->firstOrFail();
        $service = app(ReservaService::class);
        $catalogue = app(\App\Repositories\TipoHabitacion::class);
        $room->update(['estado' => 'limpieza']);
        $libresHoy = $catalogue->disponibles(today()->toDateString(), today()->addDay()->toDateString());
        $this->assertArrayNotHasKey($room->tipo_id, $libresHoy);
        $this->post('/reservas', $this->datos(['tipo_id' => $room->tipo_id]))
            ->assertSessionHas('flash.ok', false);
        $room->update(['estado' => 'disponible']);

        $booking = $service->reservar($this->datos(['tipo_id' => $room->tipo_id]));
        $reservation = Reserva::where('codigo', $booking['codigo'])->firstOrFail();
        $room->update(['estado' => 'limpieza']);

        $this->actingAs($this->personal());
        $this->post('/admin/checkin', ['id' => $reservation->id, 'habitacion_id' => $room->id])
            ->assertSessionHas('flash.ok', false);
        $this->assertSame('confirmada', $reservation->fresh()->estado);

        $hab = collect($service->tablero(today()->toDateString(), 7)['filas'])->firstWhere('numero', '201');
        $this->assertSame('limpieza', $hab['celdas'][0]);
        $this->assertEquals(1, $catalogue->disponibles(
            today()->addDays(2)->toDateString(), today()->addDays(3)->toDateString()
        )[$room->tipo_id]);

        $room->update(['estado' => 'disponible']);
        $this->post('/admin/checkin', ['id' => $reservation->id, 'habitacion_id' => $room->id])
            ->assertRedirect('/admin/reservas');
        $this->assertSame('checkin', $reservation->fresh()->estado);
    }

    public function test_open_checkin_blocks_the_next_arrival_past_checkout_date(): void
    {
        $room = Habitacion::where('numero', '201')->firstOrFail();
        $service = app(ReservaService::class);
        $first = $service->reservar($this->datos([
            'tipo_id' => $room->tipo_id,
            'fecha_ingreso' => today()->subDay()->toDateString(),
            'fecha_salida' => today()->toDateString(),
        ]));
        $occupant = Reserva::where('codigo', $first['codigo'])->firstOrFail();
        $next = $service->reservar($this->datos(['tipo_id' => $room->tipo_id, 'numero_documento' => '87654321']));
        $arrival = Reserva::where('codigo', $next['codigo'])->firstOrFail();
        $actor = $this->personal();
        $service->registrarCheckin($occupant->id, $room->id, '', $actor->id);
        $room->update(['estado' => 'disponible']);

        $this->assertSame([], $service->detalleCheckin($arrival->id)['libres']);
        $hab = collect($service->tablero(today()->toDateString(), 7)['filas'])->firstWhere('numero', '201');
        $this->assertSame('ocupada', $hab['celdas'][0]);
        $this->actingAs($actor);
        $this->post('/admin/checkin', ['id' => $arrival->id, 'habitacion_id' => $room->id])
            ->assertSessionHas('flash.ok', false);
        $this->assertSame('confirmada', $arrival->fresh()->estado);
        $this->assertSame(1, Reserva::where('habitacion_id', $room->id)->where('estado', 'checkin')->count());
    }

    public function test_inventory_prices_availability_and_booked_room_type(): void
    {
        $pisos = Habitacion::where('activo', 1)
            ->selectRaw('piso, COUNT(*) as cantidad')->groupBy('piso')->orderBy('piso')->pluck('cantidad', 'piso')->all();
        $this->assertEquals([1 => 6, 2 => 10, 3 => 9], $pisos);
        $this->assertDatabaseMissing('habitacion', ['numero' => '306']);
        $this->assertEquals(170, Habitacion::where('numero', '101')->firstOrFail()->tipo->precio_noche);

        $tipo = TipoHabitacion::where('nombre', 'Ejecutiva especial')->firstOrFail();
        $this->get('/habitacion?id='.$tipo->id)->assertOk()->assertSee('Con frigobar y agua caliente.');
        $reserva = app(ReservaService::class)->reservar($this->datos(['tipo_id' => $tipo->id, 'piso' => 1]));
        $this->assertSame('103', $reserva['habitacion']);
        $this->assertEquals(280, $reserva['total']);

        $fechas = $this->datos();
        $libres = app(\App\Repositories\TipoHabitacion::class)->disponibles($fechas['fecha_ingreso'], $fechas['fecha_salida']);
        $this->assertEquals(1, $libres[$tipo->id]);

        $confirmada = Reserva::where('codigo', $reserva['codigo'])->firstOrFail();
        $this->assertSame('Ejecutiva', $confirmada->tipo_habitacion_nombre);
        $confirmada->habitacion->update(['tipo_id' => TipoHabitacion::where('nombre', 'Matrimonial')->firstOrFail()->id]);

        $detalle = app(ReservaService::class)->detalleCheckin($confirmada->id);
        $this->assertSame('Ejecutiva', $detalle['tipo']);
        $this->assertEquals($tipo->id, $detalle['tipo_id']);
        $this->assertEquals(140, $detalle['precio_noche']);
        $this->assertSame(['104'], array_column($detalle['libres'], 'numero'));
    }

    public function test_contact_and_room_crud(): void
    {
        $this->post('/contacto',['nombre'=>'Ana Torres','correo'=>'ana@test.example','telefono'=>'914137531','asunto'=>'consulta','mensaje'=>'Consulta de habitaciones disponibles.'])->assertRedirect('/contacto');
        $message=MensajeContacto::where('correo','ana@test.example')->firstOrFail();
        $this->actingAs($this->personal());
        $this->post('/admin/mensajes/leido',['id'=>$message->id])->assertRedirect('/admin/mensajes');
        $this->assertEquals(1,$message->fresh()->leido);
        $data=['numero'=>'T999','piso'=>1,'tipo_id'=>$this->tipoEjecutiva(),'estado'=>'disponible','descripcion'=>'Prueba'];
        $this->post('/admin/habitaciones',$data)->assertSessionHasNoErrors()->assertRedirect('/admin/habitaciones');
        $room=Habitacion::where('numero','T999')->firstOrFail();
        $this->post('/admin/habitaciones',$data+['id'=>$room->id])->assertRedirect('/admin/habitaciones');
        $this->post('/admin/habitaciones/eliminar',['id'=>$room->id])->assertRedirect('/admin/habitaciones');
        $this->assertNull($room->fresh());
    }
    public function test_superadmin_can_create_and_edit_rooms_with_the_same_permission_as_the_panel(): void
    {
        $this->actingAs($this->personal('superadministrador'));
        $this->get('/admin/habitaciones')->assertOk()
            ->assertSee('25 habitaciones registradas')
            ->assertSee('Piso 1 · 6')->assertSee('Piso 2 · 10')->assertSee('Piso 3 · 9')
            ->assertDontSee('Piso 4');
        $datos = [
            'numero' => 'T997', 'piso' => 1, 'tipo_id' => $this->tipoEjecutiva(),
            'estado' => 'disponible', 'descripcion' => 'Habitación de prueba',
        ];

        $this->post('/admin/habitaciones', array_replace($datos, ['piso' => 8]))
            ->assertSessionHasErrors('piso');
        $this->assertDatabaseMissing('habitacion', ['numero' => 'T997']);

        $this->post('/admin/habitaciones', $datos)->assertSessionHas('flash.ok', true);
        $habitacion = Habitacion::where('numero', 'T997')->sole();
        $this->get('/admin/habitaciones')->assertOk()
            ->assertSee('26 habitaciones registradas')->assertSee('Piso 1 · 7');
        $this->post('/admin/habitaciones', array_replace($datos, [
            'id' => $habitacion->id, 'estado' => 'limpieza',
        ]))->assertSessionHas('flash.ok', true);
        $this->assertSame('limpieza', $habitacion->fresh()->estado);
    }

    public function test_csrf_protects_public_forms(): void
    {
        $this->app['env']='local'; // Laravel omite CSRF por defecto durante las pruebas.
        $this->post('/comprobante', [])->assertStatus(419);
        $this->post('/contacto',[])->assertStatus(419);
        $this->post('/reservas',[])->assertStatus(419);
        $this->post('/login',[])->assertStatus(419);
    }
    public function test_invalid_points_query_and_rate_limit(): void
    {
        $this->getJson('/consultar-puntos?tipo_documento[]=DNI')->assertStatus(400);
        $this->getJson('/consultar-puntos?tipo_documento=DNI&numero_documento=11111111')->assertStatus(400);
        for ($i=0;$i<16;$i++) $response=$this->getJson('/consultar-puntos?tipo_documento=DNI&numero_documento=76543210');
        $response->assertStatus(429);
    }
    public function test_existing_schema_is_adopted_without_changing_records(): void
    {
        $before=DB::table('habitacion')->orderBy('id')->get()->toJson();
        $migration=require database_path('migrations/2026_10_14_000001_adopt_hotel_schema.php');
        $migration->up();
        $this->assertEquals($before,DB::table('habitacion')->orderBy('id')->get()->toJson());
    }
}
