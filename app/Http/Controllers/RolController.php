<?php

namespace App\Http\Controllers;

use App\Models\Rol;
use App\Models\ModuloSocat;
use App\Models\RelModuloRol;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class RolController extends Controller
{
    private const CAMPOS = ['Altas', 'Bajas', 'Cambios', 'Visible'];

    private function acceso(Request $request, string $accion = 'puede_ver'): array
    {
        $acceso = $this->obtenerAcceso($request->user());
        abort_unless(
            $acceso && $acceso['puede_ver'] && $acceso[$accion],
            403, 'No cuentas con permiso para esta operación.'
        );
        return $acceso;
    }

    public function index(Request $request)
    {
        $acceso = $this->acceso($request);

        return Inertia::render('Users/AdministracionPerfiles', [
            'perfiles' => $this->perfiles(),
            'puedeEditar' => $acceso['puede_editar'],
            'puedeCrear' => $acceso['puede_crear'],
            'rutaPermisos' => route('permisos-perfiles.index'),
        ]);
    }

    public function store(Request $request)
    {
        $acceso = $this->acceso($request, 'puede_crear');
        $datos = $request->validate([
            'Perfil' => ['required', 'string', 'max:50'],
            'Nombre_Perfil' => ['required', 'string', 'max:100'],
            'Descripcion' => ['required', 'string', 'max:191'],
        ]);

        $datos = array_map('trim', $datos);
        $resultado = $this->crear($datos, $acceso, $request->user());

        Log::info('SOCAT: perfil creado', [
            'usuario_id' => $request->user()->getAuthIdentifier(),
            'perfil' => $resultado['rol'],
        ]);

        return response()->json($resultado, 201)->header('Cache-Control', 'no-store, private');
    }

    public function updateDatos(Request $request, int $idRol)
    {
        $acceso = $this->acceso($request, 'puede_editar');
        $datos = $request->validate([
            'revision' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/'],
            'Nombre_Perfil' => ['required', 'string', 'max:100'],
            'Descripcion' => ['required', 'string', 'max:191'],
        ]);
        $resultado = $this->actualizarDatos($idRol, array_map('trim', $datos), $acceso, $request->user());

        Log::info('SOCAT: datos de perfil actualizados', [
            'usuario_id' => $request->user()->getAuthIdentifier(),
            'IdRol' => $idRol,
            'antes' => $resultado['datos_anteriores'],
            'despues' => $resultado['rol'],
        ]);
        unset($resultado['datos_anteriores']);

        return response()->json($resultado)->header('Cache-Control', 'no-store, private');
    }

    public function show(Request $request, int $idRol)
    {
        $acceso = $this->acceso($request);
        return response()->json(
            $this->consultar($idRol, $acceso)
        )->header('Cache-Control', 'no-store, private');
    }

    public function update(Request $request, int $idRol)
    {
        $acceso = $this->acceso($request, 'puede_editar');

        $datos = $request->validate([
            'revision' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/'],
            'permisos' => ['required', 'array', 'min:1', 'max:5000'],
            'permisos.*' => ['required', 'array:IdModulo,Altas,Bajas,Cambios,Visible'],
            'permisos.*.IdModulo' => ['required', 'integer', 'min:1', 'distinct'],
            'permisos.*.Altas' => ['required', 'boolean'],
            'permisos.*.Bajas' => ['required', 'boolean'],
            'permisos.*.Cambios' => ['required', 'boolean'],
            'permisos.*.Visible' => ['required', 'boolean'],
        ]);

        $resultado = $this->guardar(
            $idRol, $acceso, $datos['revision'], $datos['permisos'], $request->user()
        );

        if ($resultado['cambios']) {
            // Registro de cambios después de confirmar la transacción.
            Log::info('SOCAT: permisos de perfil actualizados', [
                'usuario_id' => $request->user()->getAuthIdentifier(),
                'IdRol' => $idRol,
                'cambios' => $resultado['cambios'],
            ]);
        }

        unset($resultado['cambios']);

        return response()->json($resultado)->header('Cache-Control', 'no-store, private');
    }

    private function obtenerAcceso(?Authenticatable $usuario): ?array
    {
        $idRol = data_get($usuario, 'IdRol');
        if (!$usuario || !is_scalar($idRol) || !ctype_digit((string) $idRol) || (int) $idRol <= 0) {
            return null;
        }

        $db = $this->db();
        $modulos = ModuloSocat::on($db->getName())
            ->where('NombreModulo', config('socat-permisos.modulo_administracion'))
            ->select('IdModulo', 'NombreModulo')->limit(2)->get();

        // Si no está configurado correctamente, no autorizar.
        if ($modulos->count() !== 1 || $modulos->first()->NombreModulo !== config('socat-permisos.modulo_administracion')) return null;

        $idModulo = (int) $modulos->first()->IdModulo;
        $asignacion = $db->table('relmodulorol as r')
            ->join('Rol as p', 'p.IdRol', '=', 'r.IdRol')
            ->where('r.IdModulo', $idModulo)
            ->where('r.IdRol', (int) $idRol)
            ->first(['r.Visible', 'r.Altas', 'r.Cambios']);

        if (!$asignacion || (int) $asignacion->Visible !== 1) return null;

        $idAdmin = (int) config('socat-permisos.id_rol_administrador');
        if ($idAdmin <= 0 || !Rol::on($db->getName())->where('IdRol', $idAdmin)->exists()) return null;

        return [
            'id_modulo' => $idModulo,
            'id_rol' => (int) $idRol,
            'id_administrador' => $idAdmin,
            'es_administrador' => $idAdmin > 0 && (int) $idRol === $idAdmin,
            'puede_ver' => true,
            'puede_crear' => (int) $asignacion->Altas === 1,
            'puede_editar' => (int) $asignacion->Cambios === 1,
        ];
    }

    private static function puedeModificarRol(array $acceso, int $idRol): bool
    {
        if (!$acceso['puede_editar']) return false;
        // Solo el administrador principal puede modificar su perfil.
        if ($idRol === $acceso['id_administrador']) return $acceso['es_administrador'];
        // Un administrador delegado no puede elevar los permisos de su propio perfil.
        return $idRol !== $acceso['id_rol'];
    }

    private static function moduloProtegido(array $acceso, int $idRol, int $idModulo): bool
    {
        if (!self::puedeModificarRol($acceso, $idRol)) return true;
        if ($idModulo !== $acceso['id_modulo']) return false;
        // Únicamente el administrador principal delega este módulo a otros perfiles.
        // Su propio acceso administrativo no puede retirarse en esta pantalla.
        return !$acceso['es_administrador'] || $idRol === $acceso['id_administrador'];
    }

    // Serializa las escrituras de este catálogo y vuelve a verificar
    // el permiso del usuario dentro de la transacción.
    private function revalidarEscritura(Connection $db, array $acceso, Authenticatable $usuario, string $accion): array
    {
        $modulo = ModuloSocat::on($db->getName())
            ->where('IdModulo', $acceso['id_modulo'])->lockForUpdate()->first();
        abort_unless($modulo, 403, 'El módulo administrativo ya no existe.');
        $vigente = $this->obtenerAcceso($usuario);
        abort_unless($vigente && $vigente[$accion] && $vigente['id_modulo'] === $acceso['id_modulo'],
            403, 'No cuentas con permiso para esta operación.');
        return $vigente;
    }

    private function db(): Connection
    {
        return DB::connection(config('socat-permisos.connection'));
    }

    private function perfiles(): array
    {
        return Rol::on($this->db()->getName())
            ->select('IdRol', 'Perfil', 'Nombre_Perfil', 'Descripcion')
            ->orderBy('Nombre_Perfil')
            ->orderBy('IdRol')
            ->get()
            ->map(fn ($rol) => $this->normalizarRol($rol))
            ->all();
    }

    private function consultar(int $idRol, array $acceso): array
    {
        $rol = Rol::on($this->db()->getName())->where('IdRol', $idRol)->first();
        abort_unless($rol, 404, 'El perfil no existe.');

        return $this->instantanea($this->db(), $rol, $acceso);
    }

    /**
     * Aplicar solo las filas modificadas. No se eliminan asignaciones; se respetan los permisos protegidos.
     */
    private function guardar(int $idRol, array $acceso, string $revision, array $permisos, Authenticatable $usuario): array
    {
        abort_unless(self::puedeModificarRol($acceso, $idRol), 403, 'Este perfil está protegido.');
        $db = $this->db();

        return $db->transaction(function () use ($db, $idRol, $acceso, $revision, $permisos, $usuario) {
            $acceso = $this->revalidarEscritura($db, $acceso, $usuario, 'puede_editar');
            abort_unless(self::puedeModificarRol($acceso, $idRol), 403, 'Este perfil está protegido.');
            // Serializa los guardados de este módulo sobre el mismo perfil.
            $rol = Rol::on($db->getName())->toBase()->where('IdRol', $idRol)->lockForUpdate()->first();
            abort_unless($rol, 404, 'El perfil no existe.');

            $antes = $this->instantanea($db, $rol, $acceso);

            if (!hash_equals($antes['revision'], $revision)) {
                throw new HttpException(409, 'Los permisos cambiaron desde que abriste el perfil. Recarga y revisa los cambios antes de guardar.');
            }

            $porId = array_column($antes['permisos'], null, 'IdModulo');
            $filas = [];
            $cambios = [];
            $vistos = [];

            foreach ($permisos as $i => $item) {
                $idModulo = (int) $item['IdModulo'];
                if (!isset($porId[$idModulo]) || isset($vistos[$idModulo])) {
                    throw ValidationException::withMessages([
                        "permisos.$i.IdModulo" => 'El módulo no existe o aparece más de una vez.',
                    ]);
                }
                $vistos[$idModulo] = true;

                if (self::moduloProtegido($acceso, $idRol, $idModulo)) {
                    throw ValidationException::withMessages([
                        "permisos.$i.IdModulo" => 'No puedes modificar este permiso protegido.',
                    ]);
                }

                $original = array_intersect_key($porId[$idModulo], array_flip(self::CAMPOS));
                $nuevo = [];

                foreach (self::CAMPOS as $campo) {
                    $nuevo[$campo] = (bool) $item[$campo];
                }

                if ($original === $nuevo) {
                    continue;
                }

                $filas[] = ['IdRol' => $idRol, 'IdModulo' => $idModulo]
                    + array_map(fn (bool $v) => (int) $v, $nuevo);
                $cambios[] = ['IdModulo' => $idModulo, 'antes' => $original, 'despues' => $nuevo];
            }

            // Relación con PK compuesta (IdRol, IdModulo). Los campos que no
            // cambiaron quedan intocados; no hay borrados masivos.
            if ($filas) {
                foreach (array_chunk($filas, 300) as $lote) {
                    RelModuloRol::on($db->getName())->toBase()->upsert(
                        $lote, ['IdRol', 'IdModulo'], self::CAMPOS
                    );
                }
            }

            return $this->instantanea($db, $rol, $acceso) + [
                'cambios' => $cambios,
            ];
        }, 3);
    }

    private function crear(array $datos, array $acceso, Authenticatable $usuario): array
    {
        abort_unless($acceso['puede_crear'], 403);
        $db = $this->db();

        return $db->transaction(function () use ($db, $datos, $acceso, $usuario) {
            $acceso = $this->revalidarEscritura($db, $acceso, $usuario, 'puede_crear');
            // revalidarEscritura mantiene el bloqueo común para las altas,
            // incluso si Rol no tiene restricción UNIQUE sobre Perfil.
            $tabla = (new ModuloSocat())->getTable();

            $existe = Rol::on($db->getName())->toBase()->whereRaw('LOWER(Perfil) = ?', [
                mb_strtolower($datos['Perfil']),
            ])->exists();
            if ($existe) {
                throw ValidationException::withMessages(['Perfil' => 'Ya existe un perfil con esa clave.']);
            }
       
            $id = (int) Rol::on($db->getName())->toBase()->insertGetId([
                'Perfil' => $datos['Perfil'],
                'Nombre_Perfil' => $datos['Nombre_Perfil'],
                'Descripcion' => $datos['Descripcion'],
            ], 'IdRol');

            Log::info("Esto vale Id");
            Log::info($id);
            // SOCAT tiene componentes que esperan encontrar una relación por
            // cada módulo. Inicializar todas las filas con permisos en cero.
            $filas = $db->table($tabla)->pluck('IdModulo')->map(fn ($idModulo) => [
                'IdRol' => $id, 'IdModulo' => (int) $idModulo,
                'Altas' => 0, 'Bajas' => 0, 'Cambios' => 0, 'Visible' => 0,
            ])->all();

            foreach (array_chunk($filas, 300) as $lote) {
                RelModuloRol::on($db->getName())->toBase()->insert($lote);
            }

            $rol = Rol::on($db->getName())->toBase()->where('IdRol', $id)->first();
            return $this->instantanea($db, $rol, $acceso);
        }, 3);
    }

    private function actualizarDatos(int $idRol, array $datos, array $acceso, Authenticatable $usuario): array
    {
        abort_unless(self::puedeModificarRol($acceso, $idRol), 403, 'Este perfil está protegido.');
        $db = $this->db();

        return $db->transaction(function () use ($db, $idRol, $datos, $acceso, $usuario) {
            $acceso = $this->revalidarEscritura($db, $acceso, $usuario, 'puede_editar');
            abort_unless(self::puedeModificarRol($acceso, $idRol), 403, 'Este perfil está protegido.');
            $rol = Rol::on($db->getName())->toBase()->where('IdRol', $idRol)->lockForUpdate()->first();
            abort_unless($rol, 404, 'El perfil no existe.');

            $antes = $this->instantanea($db, $rol, $acceso);
            if (!hash_equals($antes['revision'], $datos['revision'])) {
                throw new HttpException(409, 'El perfil cambió desde que lo abriste. Recarga y vuelve a intentar.');
            }

            // Perfil es la clave interna; no se cambia después de su creación.
            Rol::on($db->getName())->toBase()->where('IdRol', $idRol)->update([
                'Nombre_Perfil' => $datos['Nombre_Perfil'],
                'Descripcion' => $datos['Descripcion'],
            ]);

            return $this->instantanea($db, Rol::on($db->getName())->toBase()->where('IdRol', $idRol)->first(), $acceso)
                + ['datos_anteriores' => $antes['rol']];
        }, 3);
    }

    private function normalizarRol(object $rol): array
    {
        return [
            'IdRol' => (int) $rol->IdRol,
            'Perfil' => $rol->Perfil,
            'Nombre_Perfil' => $rol->Nombre_Perfil,
            'Descripcion' => $rol->Descripcion,
        ];
    }

    private function instantanea(Connection $db, object $rol, array $acceso): array
    {
        $idRol = (int) $rol->IdRol;

        $permisos = $db->table((new ModuloSocat())->getTable().' as m')
            ->leftJoin('relmodulorol as r', function (JoinClause $join) use ($idRol) {
                $join->on('m.IdModulo', '=', 'r.IdModulo')->where('r.IdRol', '=', $idRol);
            })
            ->select('m.IdModulo', 'm.NombreModulo', 'm.Descripcion', 'r.Altas', 'r.Bajas', 'r.Cambios', 'r.Visible')
            ->orderBy('m.NombreModulo')
            ->orderBy('m.IdModulo')
            ->get()
            ->map(function ($fila) use ($acceso, $idRol) {
                return [
                    'IdModulo' => (int) $fila->IdModulo,
                    'NombreModulo' => $fila->NombreModulo,
                    'Descripcion' => $fila->Descripcion,
                    'Altas' => (int) $fila->Altas === 1,
                    'Bajas' => (int) $fila->Bajas === 1,
                    'Cambios' => (int) $fila->Cambios === 1,
                    'Visible' => (int) $fila->Visible === 1,
                    'administracion' => (int) $fila->IdModulo === $acceso['id_modulo'],
                    'protegido' => self::moduloProtegido($acceso, $idRol, (int) $fila->IdModulo),
                ];
            })->all();

        $version = array_map(function (array $fila) {
            return array_intersect_key($fila, array_flip(['IdModulo', ...self::CAMPOS]));
        }, $permisos);
        usort($version, fn ($a, $b) => $a['IdModulo'] <=> $b['IdModulo']);

        return [
            'rol' => $this->normalizarRol($rol),
            'permisos' => $permisos,
            'puedeModificarRol' => self::puedeModificarRol($acceso, $idRol),
            'revision' => hash('sha256', json_encode([$this->normalizarRol($rol), $acceso['id_modulo'], $version], JSON_THROW_ON_ERROR)),
        ];
    }
}
