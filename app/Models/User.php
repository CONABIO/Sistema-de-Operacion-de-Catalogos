<?php

namespace App\Models;

use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Facades\DB;
use Laravel\Jetstream\HasProfilePhoto;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasApiTokens;

    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory;
    use HasProfilePhoto;
    use Notifiable;
    use TwoFactorAuthenticatable;

    protected $connection = 'socat'; 

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        // Asegurar conexión
        $this->setConnection($this->connection);
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'IdRol',
        'Alias',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'profile_photo_url',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function rol()
    {
        return $this->belongsTo(rol::class,'IdRol', 'IdRol');
    }

    /*public function scopePermisos($query, $idUsuario) {
        if ($idUsuario) {
            // Esto está bien configurado, con los nombres de tablas correctos
            return DB::select("
                        SELECT modulosocat_Resp.NombreModulo,
                               relmodulorol.Altas,
                               relmodulorol.Bajas,
                               relmodulorol.Cambios,
                               relmodulorol.Visible
                        FROM users
                             INNER JOIN relmodulorol ON users.IdRol = relmodulorol.IdRol
                             INNER JOIN modulosocat_Resp ON relmodulorol.IdModulo = modulosocat_Resp.IdModulo
                             WHERE users.id = ?",[$idUsuario]);
        }
        return $query;
    }*/

    public function scopePermisos($query, $idUsuario)
    {
        if (!$idUsuario) {
            return $query;
        }

        $modulos = (new ModuloSocat())->getTable();

        // Utilizar la misma conexión y catálogo que la administración.
        return DB::connection($this->getConnectionName())->table('users as u')
            ->join('relmodulorol as r', 'u.IdRol', '=', 'r.IdRol')
            ->join($modulos.' as m', 'r.IdModulo', '=', 'm.IdModulo')
            ->where('u.id', $idUsuario)
            ->select('m.NombreModulo', 'r.Altas', 'r.Bajas', 'r.Cambios', 'r.Visible')
            ->get()->map(function ($fila) {
                // 0 y 1 numéricos para conservar la semántica de las vistas.
                foreach (['Altas', 'Bajas', 'Cambios', 'Visible'] as $campo) {
                    $fila->$campo = (int) ((int) $fila->$campo === 1);
                }
                return $fila;
            })->all();
    }
}
