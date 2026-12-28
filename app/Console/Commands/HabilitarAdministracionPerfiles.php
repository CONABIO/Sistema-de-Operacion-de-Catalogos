<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class HabilitarAdministracionPerfiles extends Command
{
    protected $signature = 'socat:habilitar-perfiles {--confirmar : Registrar el módulo y habilitarlo para el administrador configurado}';
    protected $description = 'Verificar o habilitar el módulo de administración de perfiles';

    public function handle(): int
    {
        $idRol = (int) config('socat-permisos.id_rol_administrador');
        $tabla = config('socat-permisos.tabla_modulos');
        if ($tabla !== 'modulosocat') {
            $this->error('El catálogo definitivo debe ser modulosocat.');
            return self::FAILURE;
        }

        $db = DB::connection(config('socat-permisos.connection'));
        $rol = $db->table('Rol')->where('IdRol', $idRol)->first();
        if (!$rol || $idRol <= 0) {
            $this->error('Configura SOCAT_ID_ROL_ADMINISTRADOR con el IdRol real del administrador.');
            return self::FAILURE;
        }

        $nombre = config('socat-permisos.modulo_administracion');
        $this->info("Conexión: ".$db->getName()." | Base: ".$db->getDatabaseName());
        $this->info("Tabla de módulos: $tabla | Perfil: {$rol->Perfil} (#$idRol)");

        $modulos = $db->table($tabla)->where('NombreModulo', $nombre)->get();
        if ($modulos->count() > 1 || ($modulos->count() === 1 && $modulos->first()->NombreModulo !== $nombre)) {
            $this->error('El nombre del módulo está duplicado o no coincide exactamente. Revisa el catálogo antes de continuar.');
            return self::FAILURE;
        }

        if (!$this->option('confirmar')) {
            $this->line($modulos->isEmpty() ? "Se crearía el módulo $nombre." : "Módulo existente: #".$modulos->first()->IdModulo);
            $this->warn('Modo consulta: no se modificó la base. Verifica el perfil y la tabla antes de ejecutar con --confirmar.');
            return self::SUCCESS;
        }

        if (!$this->confirm("¿Habilitar administración de perfiles para {$rol->Perfil} (#$idRol)?")) {
            return self::SUCCESS;
        }

        $db->transaction(function () use ($db, $tabla, $idRol, $nombre) {
            $rol = $db->table('Rol')->where('IdRol', $idRol)->lockForUpdate()->first();
            if (!$rol) throw new \RuntimeException('El perfil ya no existe.');
            $modulos = $db->table($tabla)->where('NombreModulo', $nombre)->lockForUpdate()->get();
            if ($modulos->count() > 1 || ($modulos->count() === 1 && $modulos->first()->NombreModulo !== $nombre)) throw new \RuntimeException('Módulo ambiguo.');

            $idModulo = $modulos->isEmpty()
                ? $db->table($tabla)->insertGetId([
                    'NombreModulo' => $nombre,
                    'Descripcion' => 'Administración y creación de perfiles de acceso',
                ], 'IdModulo')
                : $modulos->first()->IdModulo;

            // Todos los perfiles reciben una relación inicial sin permisos,
            // excepto aquellos que ya tienen una asignación (no se revoca).
            $filas = $db->table('Rol')->pluck('IdRol')->map(fn ($id) => [
                'IdRol' => (int) $id, 'IdModulo' => (int) $idModulo,
                'Altas' => 0, 'Bajas' => 0, 'Cambios' => 0, 'Visible' => 0,
            ])->all();
            foreach (array_chunk($filas, 300) as $lote) {
                $db->table('relmodulorol')->upsert($lote, ['IdRol','IdModulo'], ['IdModulo']);
            }
            $db->table('relmodulorol')->where('IdRol', $idRol)->where('IdModulo', $idModulo)
                ->update(['Altas' => 1, 'Cambios' => 1, 'Visible' => 1, 'Bajas' => 0]);
        }, 3);

        $this->info('Módulo habilitado. Los otros perfiles conservan sus permisos.');
        return self::SUCCESS;
    }
}
