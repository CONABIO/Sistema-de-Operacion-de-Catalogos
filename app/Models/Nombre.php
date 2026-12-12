<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Nombre extends Model
{
    private const MODELO_NOMBRE = 'App\Models\Nombre';
    private const TABLA_NOMBRE = 'Nombre.*';

    use HasFactory;

    protected $connection = 'catcentral';// Conexión a 'catalogocentralizado'

    //Con esta instruccion se omite el ingreso de fechas en el modelo 
    public $timestamps = false;

    //Se asigna el nombre de la Tabla 
    protected $table = 'Nombre';

    //Se asigna el nombre del campo llave primaria
    protected $primaryKey='IdNombre';

    //Se asignan los campos que podran ser actualizados 
    protected $guarded = [];

    //optiene las relaciones de ascendentes
    public function padre()
    {
        return $this->belongsTo(self::MODELO_NOMBRE, 'IdNombreAscendente');
    }

    //Se indica la relacion de hijos de un taxon 
    public function hijos()
    {
        return $this->hasMany(self::MODELO_NOMBRE, 'IdNombreAscendente');
    }

    //Se indica la relacion de ascendente obliggatorio 
    public function ascendOblig()
    {
        return $this->belongsTo(self::MODELO_NOMBRE,'IdAscendObligatorio');
    }

    //Se indica la relacion de hijos del ascendente obligatorio
    public function ascendObligHijos()
    {
        return $this->hasMany(self::MODELO_NOMBRE, 'IdAscendObligatorio');
    }

    //Se declara la relacion de uno a uno de las categorias 
    public function categoria()
    {
        return $this->belongsTo(CategoriasTaxonomicas::class, 'IdCategoriaTaxonomica');
    }

    //Se declara la relacion de uno a uno con la tabla scat 
    public function scat()
    {
        return $this->hasOne(Scat::class, 'IdNombre');
    }

    //Se declara la relacion de uno a muchos con la tabla Nombre_Relacion 
    public function nombreRel()
    {
        return $this->hasMany(Nombre_Relacion::class,'IdNombre');
    }
  
    //Se declara la relacion de uno a muchos con la tabla Nombre_Relacion 
    public function nombreRelVal()
    {
        return $this->hasOne(Nombre_Relacion::class,'IdNombreRel', 'IdNombre');
    }

    public function relNombreAutor()
    {
        return $this->hasMany(RelNombreAutor::class, 'IdNombre');
    }

    public function relNombreCat()
    {
        return $this->hasMany(RelNombreCatalogo::class,'IdNombre');
    }

    public function relNombreRegion()
    {
        return $this->hasMany(RelNombreRegion::class,'IdNombre');
    }
  
    //Función para buscar por nombre
    public function scopeNombres($query, $nombres) {
    	if ($nombres) {
    		return $query->where('Nombre','like',"%$nombres%")
                         ->where('EstadoRegistro', '=', 1);
    	}
    }

    public function scopeConteoSimple($query, $categ, $catalog){
        return $query
                    ->whereIn('SCAT.IdGrupoSCAT', $catalog)
                    ->whereIn('Nombre.IdCategoriaTaxonomica', $categ)
                    ->where('Nombre.EstadoRegistro', 1)
                    ->join(
                        'SCAT',
                        'SCAT.IdNombre',
                        '=',
                        'Nombre.IdNombre'
                    )
                    ->join(
                        'CategoriaTaxonomica',
                        'CategoriaTaxonomica.IdCategoriaTaxonomica',
                        '=',
                        'Nombre.IdCategoriaTaxonomica'
                    );
    }

    public function scopeConteoTaxon($query, $categ, $catalog, $taxon){
        return $query
                    ->whereIn('SCAT.IdGrupoSCAT', $catalog)
                    ->whereIn('Nombre.IdCategoriaTaxonomica', $categ)
                    ->whereRaw('LOWER(Nombre.NombreCompleto) LIKE LOWER(?)', ["%$taxon%"])
                    ->where('Nombre.EstadoRegistro', 1)
                    ->join(
                        'SCAT', 
                        'SCAT.IdNombre', 
                        '=', 
                        'Nombre.IdNombre'
                    )
                    ->join(
                        'CategoriaTaxonomica', 
                        'CategoriaTaxonomica.IdCategoriaTaxonomica', 
                        '=', 
                        'Nombre.IdCategoriaTaxonomica'
                    );
    }

    //Funación para buscar por idcat
    public function scopeFiltraArbol($query, $categ, $catalog)
    {
        if ($catalog) {
            $query->select(
                        self::TABLA_NOMBRE,
                        'CategoriaTaxonomica.NombreCategoriaTaxonomica',
                        'CategoriaTaxonomica.IdNivel2',
                        'CategoriaTaxonomica.IdNivel1',
                        'CategoriaTaxonomica.IdNivel3',
                        'CategoriaTaxonomica.IdNivel4',
                        'CategoriaTaxonomica.IdNivel5',
                        'CategoriaTaxonomica.IdNivel6',
                        'CategoriaTaxonomica.IdNivel7',
                        'CategoriaTaxonomica.IdNivel8',
                        'CategoriaTaxonomica.IdNivel9',
                        'CategoriaTaxonomica.IdNivel10',
                        'CategoriaTaxonomica.IdNivel11',
                        'CategoriaTaxonomica.IdNivel12'
                    )
                    ->whereIn('SCAT.IdGrupoSCAT', $catalog)
                    ->whereIn('Nombre.IdCategoriaTaxonomica', $categ)
                    ->where('Nombre.EstadoRegistro', 1)
                    ->join(
                        'SCAT',
                        'SCAT.IdNombre',
                        '=',
                        'Nombre.IdNombre'
                    )
                    ->join(
                        'CategoriaTaxonomica',
                        'CategoriaTaxonomica.IdCategoriaTaxonomica',
                        '=',
                        'Nombre.IdCategoriaTaxonomica'
                    )
                    ->orderBy('CategoriaTaxonomica.IdNivel2')
                    ->orderBy('Nombre.NombreCompleto')
                    ->orderBy('CategoriaTaxonomica.IdNivel1')
                    ->orderBy('CategoriaTaxonomica.IdNivel3')
                    ->orderBy('CategoriaTaxonomica.IdNivel4')
                    ->orderBy('CategoriaTaxonomica.IdNivel5')
                    ->orderBy('CategoriaTaxonomica.IdNivel6')
                    ->orderBy('CategoriaTaxonomica.IdNivel7')
                    ->orderBy('CategoriaTaxonomica.IdNivel8')
                    ->orderBy('CategoriaTaxonomica.IdNivel9')
                    ->orderBy('CategoriaTaxonomica.IdNivel10')
                    ->orderBy('CategoriaTaxonomica.IdNivel11')
                    ->orderBy('CategoriaTaxonomica.IdNivel12')
                    ->orderBy('Nombre.IdNombre');
        }
        return $query;
    }
    
    //Funcion para buscar por taxon con filtro de categoria y catalogos
    public function scopeFiltraArbolTaxCat($query, $categ, $catalog, $taxon) 
    {
        if ($categ) {
            return $query->select(
                                self::TABLA_NOMBRE, 
                                'CategoriaTaxonomica.NombreCategoriaTaxonomica',
                                'CategoriaTaxonomica.IdNivel2',
                                'CategoriaTaxonomica.IdNivel1',
                                'CategoriaTaxonomica.IdNivel3',
                                'CategoriaTaxonomica.IdNivel4',
                                'CategoriaTaxonomica.IdNivel5',
                                'CategoriaTaxonomica.IdNivel6',
                                'CategoriaTaxonomica.IdNivel7',
                                'CategoriaTaxonomica.IdNivel8',
                                'CategoriaTaxonomica.IdNivel9',
                                'CategoriaTaxonomica.IdNivel10',
                                'CategoriaTaxonomica.IdNivel11',
                                'CategoriaTaxonomica.IdNivel12'
                            )
                          ->whereIn('SCAT.IdGrupoSCAT', $catalog)
                          ->whereIn('Nombre.IdCategoriaTaxonomica', $categ)
                          ->whereRaw('LOWER(Nombre.NombreCompleto) LIKE LOWER(?)', ["%$taxon%"])
                          ->where('Nombre.EstadoRegistro', 1)
                          ->join(
                                'SCAT', 
                                'SCAT.IdNombre', 
                                '=', 
                                'Nombre.IdNombre'
                            )
                          ->join(
                                'CategoriaTaxonomica', 
                                'CategoriaTaxonomica.IdCategoriaTaxonomica', 
                                '=', 
                                'Nombre.IdCategoriaTaxonomica'
                            )
                          ->orderBy('CategoriaTaxonomica.IdNivel2')
                          ->orderBy('Nombre.NombreCompleto')
                          ->orderBy('CategoriaTaxonomica.IdNivel1')
                          ->orderBy('CategoriaTaxonomica.IdNivel3')
                          ->orderBy('CategoriaTaxonomica.IdNivel4')
                          ->orderBy('CategoriaTaxonomica.IdNivel5')
                          ->orderBy('CategoriaTaxonomica.IdNivel6')
                          ->orderBy('CategoriaTaxonomica.IdNivel7')
                          ->orderBy('CategoriaTaxonomica.IdNivel8')
                          ->orderBy('CategoriaTaxonomica.IdNivel9')
                          ->orderBy('CategoriaTaxonomica.IdNivel10')
                          ->orderBy('CategoriaTaxonomica.IdNivel11')
                          ->orderBy('CategoriaTaxonomica.IdNivel12')
                          ->orderBy('Nombre.IdNombre');
        }
        return $query;
    }

    public function scopeCargaHijos($query, $id) 
    {
        if ($id) {
            return $query->select(self::TABLA_NOMBRE, 'CategoriaTaxonomica.NombreCategoriaTaxonomica')
                ->where('Nombre.IdNombreAscendente', $id)
                ->where('Nombre.IdNombre', '<>', $id)
                ->where('Nombre.EstadoRegistro', 1)
                ->join('CategoriaTaxonomica', 'CategoriaTaxonomica.IdCategoriaTaxonomica', '=', 'Nombre.IdCategoriaTaxonomica')
                ->orderBy('CategoriaTaxonomica.IdNivel2')
                ->orderBy('Nombre.NombreCompleto')
                ->orderBy('CategoriaTaxonomica.IdNivel1')
                ->orderBy('CategoriaTaxonomica.IdNivel3')
                ->orderBy('CategoriaTaxonomica.IdNivel4')
                ->orderBy('CategoriaTaxonomica.IdNivel5')
                ->orderBy('CategoriaTaxonomica.IdNivel6')
                ->orderBy('CategoriaTaxonomica.IdNivel7')
                ->orderBy('CategoriaTaxonomica.IdNivel8')
                ->orderBy('CategoriaTaxonomica.IdNivel9')
                ->orderBy('CategoriaTaxonomica.IdNivel10')
                ->orderBy('CategoriaTaxonomica.IdNivel11')
                ->orderBy('CategoriaTaxonomica.IdNivel12');
        }
        return $query;
    }

    public function scopeCargaRelaciones($query, $id)
    {
        if ($id) {
            $query = Nombre::query()
                    ->selectRaw('
                        Tipo_Relacion.IdTipoRelacion,
                        Tipo_Relacion.RutaIcono AS TipoRelIcono,
                        Tipo_Relacion.Descripcion,
                        Nombre.IdNombre,
                        Nombre.NombreCompleto,
                        Nombre.Estatus,
                        Nombre.SistClasCatDicc,
                        Nombre.NombreAutoridad,
                        COUNT(DISTINCT RelacionBibliografia.IdBibliografia) AS Biblio,
                        CategoriaTaxonomica.IdNivel2,
                        CategoriaTaxonomica.RutaIcono AS CategIcono,
                        CategoriaTaxonomica.NombreCategoriaTaxonomica AS NombreCategoria,
                        Nombre_Relacion.FechaCaptura,
                        Nombre_Relacion.FechaModificacion,
                        Nombre_Relacion.Observaciones,
                        Nombre_Relacion.IdNombre AS RelIdNom,
                        Nombre_Relacion.IdNombreRel AS RelIdNomRel
                        ')
                    ->join('CategoriaTaxonomica', 'Nombre.IdCategoriaTaxonomica', '=', 'CategoriaTaxonomica.IdCategoriaTaxonomica')
                    ->join('Nombre_Relacion', function($join){
                        $join->on('Nombre.IdNombre', '=', 'Nombre_Relacion.IdNombre')
                            ->orOn('Nombre.IdNombre', '=', 'Nombre_Relacion.IdNombreRel');
                    })
                    ->join('Tipo_Relacion', 'Tipo_Relacion.IdTipoRelacion', '=', 'Nombre_Relacion.IdTipoRelacion')
                    ->leftJoin('RelacionBibliografia', function($join){
                        $join->on('RelacionBibliografia.IdNombre', '=', 'Nombre_Relacion.IdNombre')
                            ->on('RelacionBibliografia.IdNombreRel', '=', 'Nombre_Relacion.IdNombreRel')
                            ->on('RelacionBibliografia.IdTipoRelacion', '=', 'Nombre_Relacion.IdTipoRelacion');
                    })
                    ->where(function($q) use ($id){
                        $q->where('Nombre_Relacion.IdNombre', '=', $id)
                        ->orWhere('Nombre_Relacion.IdNombreRel', '=', $id);
                    })
                    ->where('Nombre.EstadoRegistro', '=', 1)
                    ->where('Nombre.IdNombre', '!=', $id)
                    ->groupByRaw('
                        Tipo_Relacion.IdTipoRelacion, Tipo_Relacion.RutaIcono, Tipo_Relacion.Descripcion,
                        Nombre.IdNombre, Nombre.NombreCompleto, Nombre.Estatus, Nombre.SistClasCatDicc,
                        Nombre.NombreAutoridad, CategoriaTaxonomica.IdNivel2, CategoriaTaxonomica.RutaIcono,
                        CategoriaTaxonomica.NombreCategoriaTaxonomica, Nombre_Relacion.FechaCaptura, 
                        Nombre_Relacion.FechaModificacion, Nombre_Relacion.Observaciones, 
                        Nombre_Relacion.IdNombre, Nombre_Relacion.IdNombreRel
                    ')
                    ->orderByRaw('Tipo_Relacion.IdTipoRelacion ASC, Nombre.NombreCompleto ASC');
            return $query;
        }
    }

    public function scopeCargaReferencias($query, $id) {
    	if ($id) {
            $query->where('Nombre.IdNombre', '=', $id)
                  ->selectRaw('Bibliografia.IdBibliografia, Bibliografia.Autor, Bibliografia.Anio,
                               Bibliografia.TituloPublicacion AS Titulo, 
                               Bibliografia.CitaCompleta AS Cita,
                               RelNombreBiblio.Observaciones AS ObsRelNom')
                  ->OrderByRaw('Bibliografia.IdBibliografia, Bibliografia.Autor, Bibliografia.Anio,
                                Bibliografia.TituloPublicacion, Bibliografia.CitaCompleta')
                  ->join('RelNombreBiblio', 'RelNombreBiblio.IdNombre', '=', 'Nombre.IdNombre')
                  ->join('Bibliografia', 'Bibliografia.IdBibliografia', '=', 'RelNombreBiblio.IdBibliografia');
            return $query;
        }
    }

    public function scopeConteoRelacionados($query, $idNombre)
    {
        $query
            ->from('snib.nombre_taxonomia as nt')
            ->leftJoin(
                'snib.ejemplar_curatorial as e',
                'nt.llavenombre',
                '=',
                'e.llavenombre'
            )
            ->join(
                'catalogocentralizado._TransformaTablaNombre_snib as t',
                'nt.idnombre',
                '=',
                't.IdNombre'
            )
            ->where(function ($query) use ($idNombre) {
                $query->where('t.IdNombreRel', $idNombre)
                    ->orWhere('nt.IdNombre', $idNombre);
            })
            ->where('e.estadoregistro', '')
            ->where('nt.estadoregistro', 'NOT LIKE', '%En proceso de integrac%');

        return $query;
    }
}
