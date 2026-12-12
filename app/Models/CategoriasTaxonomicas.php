<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CategoriasTaxonomicas extends Model
{
    use HasFactory;

    protected $connection = 'catcentral';// Conexión a 'catalogocentralizado'

    //Con esta instruccion se omite el ingreso de fechas en el modelo 
    public $timestamps = false;

    //Se asigna el nombre de la Tabla 
    protected $table = 'CategoriaTaxonomica';

    //Se asigna el nombre del campo llave primaria
    protected $primaryKey='IdCategoriaTaxonomica';

      //Se asignan los campos que podran ser actualizados 
    protected $guarded = [];


    protected $fillable = [
        'NombreCategoriaTaxonomica',
        'IdAscendente',
        'RutaIcono',   
        'IdNivel1',
        'IdNivel2',
        'IdNivel3',
        'IdNivel4',
        'IdNivel5',
        'IdNivel6',
        'IdNivel7',
        'IdNivel8',
        'IdNivel9',
        'IdNivel10',
        'IdNivel11',
        'IdNivel12',
    ];

    
    public function nombre()
    {
      return $this->belongsToMany(Nombre::class,'IdCategoriaTaxonomica');
    }

    //Función para cargar el combo de categorias en caso de nuevo taxon  
    /*public function scopeListaCat($query, $categoria){
      if($categoria->IdNivel4 === 0 && $categoria->IdNivel1 < 7)
      {
        $query->where([['IdNivel1', '=', $categoria->IdNivel1],
                       ['IdNivel2', '=', $categoria->IdNivel2],
                       ['IdNivel3', '>', $categoria->IdNivel3],
                       ['IdNivel4', '>=', $categoria->IdNivel4],
                       ['EstadoRegistro',true]])
              ->orWhere([['IdNivel1', '=', ($categoria->IdNivel1)+1],
                         ['IdNivel2', '=', $categoria->IdNivel2],
                         ['IdNivel3', '=', '0'],
                         ['EstadoRegistro',true]]);

      }
      else if($categoria->IdNivel4 === 0 && $categoria->IdNivel1 === 7)
      {
        $query->where([['IdNivel1', '=', $categoria->IdNivel1],
                       ['IdNivel2', '=', $categoria->IdNivel2],
                       ['IdNivel3', '>', $categoria->IdNivel3],
                       ['IdNivel4', '=', $categoria->IdNivel4],
                       ['EstadoRegistro',true]])
              ->orWhere([['IdNivel1', '=', ($categoria->IdNivel1)+1],
                         ['IdNivel2', '=', $categoria->IdNivel2],
                         ['IdNivel3', '=', '0'],
                         ['EstadoRegistro',true]]);
      }
      else
      {
        $query->where([['IdNivel1', '=', $categoria->IdNivel1],
                       ['IdNivel2', '=', $categoria->IdNivel2],
                       ['IdNivel3', '=', $categoria->IdNivel3],
                       ['IdNivel4', '>', $categoria->IdNivel4],
                       ['EstadoRegistro',true]])
              ->orWhere([['IdNivel1', '=', ($categoria->IdNivel1)+1],
                       ['IdNivel2', '=', $categoria->IdNivel2],
                       ['IdNivel3', '=', '0'],
                       ['EstadoRegistro',true]]);
      }
    }*/
    public function scopeListaCat($query, $categoria)
    {
        $ultimoNivel = 1;

        // Identificar el último nivel ocupado.
        for ($i = 1; $i <= 12; $i++) {
            if ($categoria->{'IdNivel' . $i} > 0) {
                $ultimoNivel = $i;
            }
        }

        return $query->where('EstadoRegistro', true)
            ->where(function ($consulta) use ($categoria, $ultimoNivel) {

                $consulta->where(function ($q) use ($categoria, $ultimoNivel) {

                    // Los niveles anteriores deben ser iguales.
                    for ($i = 1; $i < $ultimoNivel; $i++) {
                        $campo = 'IdNivel' . $i;

                        $q->where($campo, '=', $categoria->$campo);
                    }

                    // El último nivel ocupado debe ser mayor.
                    $campo = 'IdNivel' . $ultimoNivel;

                    $q->where($campo, '>', $categoria->$campo);

                })->orWhere(function ($q) use ($categoria) {

                    $q->where('IdNivel1', '=', $categoria->IdNivel1 + 1)
                      ->where('IdNivel2', '=', $categoria->IdNivel2)
                      ->where('IdNivel3', '=', 0);

                });
            });
    }
}
