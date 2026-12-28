<?php

namespace Tests\Feature;

use App\Http\Controllers\RolController;
use Illuminate\Auth\GenericUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PermisosPerfilesIntegracionTest extends TestCase
{
    private const CONEXION = 'permisos_socat_prueba_memoria';
    private const URL = '/__pruebas-permisos-perfiles__';

    protected function setUp(): void
    {
        parent::setUp();

        if (!extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('Se requiere pdo_sqlite.');
        }

        config([
            'database.connections.'.self::CONEXION => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'socat-permisos.connection' => self::CONEXION,
            'socat-permisos.modulo_administracion' => 'AdmPermisosPerfiles',
            'socat-permisos.tabla_modulos' => 'modulosocat',
            'socat-permisos.id_rol_administrador' => 1,
            'session.driver' => 'array',
        ]);
        DB::purge(self::CONEXION);
        $this->assertSame(':memory:', DB::connection(self::CONEXION)->getDatabaseName());

        $schema = Schema::connection(self::CONEXION);
        $schema->create('Rol', function (Blueprint $t) {
            $t->id('IdRol');
            $t->string('Perfil', 50);
            $t->string('Nombre_Perfil', 100);
            $t->string('Descripcion', 191);
            $t->timestamp('FechaCaptura')->useCurrent();
        });
        $schema->create('modulosocat', function (Blueprint $t) {
            $t->id('IdModulo');
            $t->string('NombreModulo', 150);
            $t->string('Descripcion', 191);
        });
        $schema->create('relmodulorol', function (Blueprint $t) {
            $t->unsignedBigInteger('IdRol');
            $t->unsignedBigInteger('IdModulo');
            foreach (['Altas', 'Bajas', 'Cambios', 'Visible'] as $campo) {
                $t->boolean($campo)->nullable()->default(false);
            }
            $t->primary(['IdRol', 'IdModulo']);
        });
        $db = DB::connection(self::CONEXION);
        $db->table('Rol')->insert([
            ['IdRol'=>1, 'Perfil'=>'admin', 'Nombre_Perfil'=>'Administrador', 'Descripcion'=>'Administra'],
            ['IdRol'=>2, 'Perfil'=>'consulta', 'Nombre_Perfil'=>'Consulta', 'Descripcion'=>'Solo consulta'],
            ['IdRol'=>3, 'Perfil'=>'captura', 'Nombre_Perfil'=>'Captura', 'Descripcion'=>'Capturista'],
        ]);
        $db->table('modulosocat')->insert([
            ['IdModulo'=>9, 'NombreModulo'=>'AdmPermisosPerfiles', 'Descripcion'=>'Permisos'],
            ['IdModulo'=>11, 'NombreModulo'=>'Regiones', 'Descripcion'=>'Catálogo de regiones'],
            ['IdModulo'=>12, 'NombreModulo'=>'Bibliografia', 'Descripcion'=>'Bibliografía'],
        ]);
        $db->table('relmodulorol')->insert([
            $this->fila(1, 9, true, false, true, true),
            $this->fila(2, 9, false, false, false, true),
            $this->fila(3, 11, true, false, null, true),
            $this->fila(2, 11, true, false, false, true),
        ]);

        // Se comprueban las mismas acciones del controlador sin depender
        // del prefijo de las rutas que ya existe en el proyecto.
        Route::middleware('auth')->group(function () {
            Route::post(self::URL, [RolController::class, 'store']);
            Route::put(self::URL.'/{idRol}/datos', [RolController::class, 'updateDatos']);
            Route::get(self::URL.'/{idRol}', [RolController::class, 'show']);
            Route::put(self::URL.'/{idRol}', [RolController::class, 'update']);
        });
    }

    protected function tearDown(): void
    {
        DB::purge(self::CONEXION);
        parent::tearDown();
    }

    private function fila(int $rol, int $modulo, $a, $b, $c, $v): array
    {
        return ['IdRol'=>$rol,'IdModulo'=>$modulo,'Altas'=>$a,'Bajas'=>$b,'Cambios'=>$c,'Visible'=>$v];
    }

    private function login(int $idRol): void
    {
        $this->actingAs(new GenericUser(['id'=>100 + $idRol,'IdRol'=>$idRol]), 'web');
    }

    private function revision(int $idRol = 3): string
    {
        return $this->getJson(self::URL.'/'.$idRol)->assertOk()->json('revision');
    }

    private function permiso(int $idModulo, bool $a, bool $b, bool $c, bool $v): array
    {
        return ['IdModulo'=>$idModulo,'Altas'=>$a,'Bajas'=>$b,'Cambios'=>$c,'Visible'=>$v];
    }

    public function test_acceso_requiere_permiso_del_modulo(): void
    {
        $this->getJson(self::URL.'/3')->assertUnauthorized();

        $this->login(3);
        $this->getJson(self::URL.'/3')->assertForbidden();

        $this->login(2);
        $this->getJson(self::URL.'/3')->assertOk();

        $this->putJson(self::URL.'/3', [
            'revision'=>$this->revision(), 'permisos'=>[$this->permiso(12,true,true,true,true)]
        ])->assertForbidden();
    }

    public function test_lista_todos_los_modulos_incluso_sin_relacion_y_normaliza_null(): void
    {
        $this->login(1);
        $respuesta = $this->getJson(self::URL.'/3')->assertOk();
        $filas = collect($respuesta->json('permisos'))->keyBy('IdModulo');

        $this->assertCount(3, $filas);
        $this->assertFalse($filas[12]['Altas']);
        $this->assertFalse($filas[12]['Visible']);
        $this->assertFalse($filas[11]['Cambios']);
        $this->assertTrue($filas[11]['Altas']);
        $this->assertFalse($filas[9]['protegido']);
        $this->assertTrue($filas[9]['administracion']);
    }

    public function test_guarda_nueva_y_existente_sin_duplicar_ni_tocar_otro_rol(): void
    {
        $this->login(1);
        $rev = $this->revision();
        $cambios = [$this->permiso(11,true,true,false,true), $this->permiso(12,false,false,true,true)];

        $this->putJson(self::URL.'/3', ['revision'=>$rev, 'permisos'=>$cambios])->assertOk();
        $db = DB::connection(self::CONEXION);
        $this->assertSame(2, $db->table('relmodulorol')->where('IdRol',3)->count());
        $this->assertSame(1, (int) $db->table('relmodulorol')->where('IdRol',3)->where('IdModulo',11)->value('Bajas'));
        $this->assertSame(1, (int) $db->table('relmodulorol')->where('IdRol',3)->where('IdModulo',12)->value('Cambios'));
        $this->assertSame(0, (int) $db->table('relmodulorol')->where('IdRol',2)->where('IdModulo',11)->value('Bajas'));

        $this->putJson(self::URL.'/3', ['revision'=>$rev, 'permisos'=>$cambios])->assertStatus(409);
        $this->assertSame(2, $db->table('relmodulorol')->where('IdRol',3)->count());
    }

    public function test_delegado_no_puede_conceder_administracion_ni_modificar_su_perfil_o_el_principal(): void
    {
        $db = DB::connection(self::CONEXION);
        $db->table('relmodulorol')->where('IdRol',2)->where('IdModulo',9)->update(['Cambios'=>true]);
        $this->login(2);

        $this->putJson(self::URL.'/3', [
            'revision'=>$this->revision(),
            'permisos'=>[$this->permiso(11,false,false,false,false),$this->permiso(9,true,true,true,true)],
        ])->assertUnprocessable();
        $this->assertSame(1, (int) $db->table('relmodulorol')->where('IdRol',3)->where('IdModulo',11)->value('Altas'));
        $this->assertFalse($db->table('relmodulorol')->where('IdRol',3)->where('IdModulo',9)->exists());

        foreach ([1,2] as $id) {
            $this->putJson(self::URL.'/'.$id, [
                'revision'=>$this->revision($id),
                'permisos'=>[$this->permiso(11,true,true,true,true)],
            ])->assertForbidden();
        }
    }

    public function test_administrador_delega_permisos_pero_no_puede_retirarse_su_acceso(): void
    {
        $this->login(1);
        $this->putJson(self::URL.'/3', [
            'revision'=>$this->revision(),
            'permisos'=>[$this->permiso(9,true,false,true,true)],
        ])->assertOk();
        $this->putJson(self::URL.'/1', [
            'revision'=>$this->revision(1),
            'permisos'=>[$this->permiso(9,false,false,false,false)],
        ])->assertUnprocessable();
        $this->login(3);
        $this->getJson(self::URL.'/2')->assertOk();
    }

    public function test_crear_perfil_requiere_altas_y_desactiva_todos_los_permisos(): void
    {
        $datos = ['Perfil'=>'nuevo', 'Nombre_Perfil'=>'Nuevo perfil', 'Descripcion'=>'Para pruebas'];
        $this->login(2);
        $this->postJson(self::URL, $datos)->assertForbidden();
        $this->login(1);
        $respuesta = $this->postJson(self::URL, $datos)->assertCreated();
        $id = $respuesta->json('rol.IdRol');
        $this->assertNotNull($id);

        $db = DB::connection(self::CONEXION);
        $this->assertSame(3, $db->table('relmodulorol')->where('IdRol',$id)->count());
        foreach ($respuesta->json('permisos') as $fila) {
            foreach (['Altas','Bajas','Cambios','Visible'] as $campo) $this->assertFalse($fila[$campo]);
        }
        $this->postJson(self::URL, array_merge($datos, ['Perfil'=>'NUEVO']))->assertUnprocessable();
        $this->assertSame(4, $db->table('Rol')->count());
    }

    public function test_editar_datos_preserva_clave_y_requiere_revision(): void
    {
        $this->login(1);
        $datos = ['revision'=>$this->revision(), 'Nombre_Perfil'=>'Captura editada', 'Descripcion'=>'Actualizado', 'Perfil'=>'no-cambiar'];
        $this->putJson(self::URL.'/3/datos', $datos)->assertOk()->assertJsonPath('rol.Perfil', 'captura');
        $this->putJson(self::URL.'/3/datos', $datos)->assertStatus(409);
        $this->login(2);
        $this->putJson(self::URL.'/3/datos', $datos)->assertForbidden();
    }

    public function test_no_acepta_modulo_inexistente_duplicado_ni_flags_invalidos(): void
    {
        $this->login(1);
        $rev = $this->revision();
        foreach ([
            [$this->permiso(999,true,true,true,true)],
            [$this->permiso(11,true,true,true,true),$this->permiso(11,true,true,false,true)],
            [['IdModulo'=>11,'Altas'=>'sí','Bajas'=>false,'Cambios'=>false,'Visible'=>true]],
        ] as $permisos) {
            $this->putJson(self::URL.'/3', ['revision'=>$rev,'permisos'=>$permisos])->assertUnprocessable();
        }
    }

    public function test_al_quitar_todos_los_permisos_no_borra_la_relacion(): void
    {
        $this->login(1);
        $this->putJson(self::URL.'/3', [
            'revision'=>$this->revision(),
            'permisos'=>[$this->permiso(11,false,false,false,false)],
        ])->assertOk();

        $fila = DB::connection(self::CONEXION)->table('relmodulorol')->where('IdRol',3)->where('IdModulo',11)->first();
        $this->assertNotNull($fila);
        foreach (['Altas','Bajas','Cambios','Visible'] as $campo) $this->assertSame(0, (int) $fila->$campo);
    }

    public function test_permiso_revocado_en_el_servidor_bloquea_el_guardado(): void
    {
        $this->login(1);
        $rev = $this->revision();

        DB::connection(self::CONEXION)->table('relmodulorol')->where('IdRol',1)->where('IdModulo',9)->update(['Cambios'=>false]);
        $this->putJson(self::URL.'/3', [
            'revision'=>$rev, 'permisos'=>[$this->permiso(11,false,false,false,false)]
        ])->assertForbidden();
    }

    public function test_modulo_admin_ausente_o_duplicado_no_autoriza(): void
    {
        $this->login(1);
        $this->getJson(self::URL.'/3')->assertOk();

        DB::connection(self::CONEXION)->table('modulosocat')->insert([
            'IdModulo'=>17,'NombreModulo'=>'AdmPermisosPerfiles','Descripcion'=>'Duplicado',
        ]);
        $this->getJson(self::URL.'/3')->assertForbidden();

        config(['socat-permisos.modulo_administracion'=>'NoExiste']);
        $this->getJson(self::URL.'/3')->assertForbidden();
    }

    public function test_sin_configurar_rol_principal_no_otorga_acceso(): void
    {
        config(['socat-permisos.id_rol_administrador' => 0]);
        $this->login(1);
        $this->getJson(self::URL.'/3')->assertForbidden();
    }

    public function test_perfil_inexistente_genera_404(): void
    {
        $this->login(1);
        $this->getJson(self::URL.'/999')->assertNotFound();
    }
}
