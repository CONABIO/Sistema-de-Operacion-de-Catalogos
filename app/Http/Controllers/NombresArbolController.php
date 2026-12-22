<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Nombre;
use App\Models\CategoriasTaxonomicas;
use App\Models\AutorTaxon;
use App\Models\GrupoScat;
use App\Models\Nombre_Relacion;
use App\Models\Scat;
use App\Models\RelNombreAutor;
use App\Models\RelNombreBiblio;
use App\Helpers\Helpers;
use Inertia\Inertia;
use App\Http\Requests\RequestScat;
use App\Http\Requests\RequestNombre;
use App\Http\Requests\RequestRelNomAutor;
use App\Http\Requests\RequestActualizaNombreRelBiblio;
use Illuminate\Support\Facades\Validator;
use App\Http\Requests\RequestAltaRelBiblioNombre;
use App\Http\Requests\RequestEliminaNombreRelBiblio;
use App\Models\Traits\OptimizaConsultasNombre;
use Exception;

class NombresArbolController extends Controller
{

    use OptimizaConsultasNombre;

    private const ESTADO_VALIDO = 'Válido';
    private const ESTADO_CORRECTO = 'Correcto';

    public function index(){

        $gruposTax = $this->filtroGruposSCAT();

        $categorias = $this->filtroCateg();

        return Inertia::render('Socat/NombreTaxonomico/Nombre',[
            'gruposTax' => $gruposTax, 
            'categoriasTax' => $categorias
        ]);
    }

    public function cargaConteosBusq(Request $request){
        
        $categ = explode(',', $request->categ);
        $catalog = explode(',', $request->catalog);

        if (!empty($request->taxon)) {
            $conteo = Nombre::conteoTaxon($categ, $catalog, $request->taxon)->count();
        }else{
            $conteo = Nombre::conteoSimple($categ, $catalog)->count();
        }
        
        return response()->json([$conteo]);
    }

    public function cargaTaxon($id){
        
        $relacionesBase = ['categoria', 'scat', 'scat.grupoScat','padre', 
                           'hijos', 'ascendOblig','ascendObligHijos',
                           'relNombreRegion','relNombreAutor', 'nombreRel'];

        $nombres = Nombre::with($relacionesBase)
                         ->where ('IdNombre', $id)
                         ->get();

        $data = $this->procesarNombresBatch($nombres);

        return $data;

    }

    public function fetchNomArb(Request $request)
    {      
        $valor = $request->categ ?? $request->idNombre ?? '';
        
        // Determinar relaciones mínimas necesarias
        $relacionesBase = ['categoria', 'scat', 'scat.grupoScat','padre', 
                           'hijos', 'ascendOblig','ascendObligHijos',
                           'relNombreRegion','relNombreAutor', 'nombreRel'];

        if ($request->has('taxon')) {

            if (!empty($request->categ)) {
                $categ = explode(',', $request->categ);
                $catalog = explode(',', $request->catalog);
                $taxon = $request->taxon;

                $nombres = Nombre::filtraArbolTaxCat($categ, $catalog, $taxon)
                    ->with($relacionesBase)
                    ->cursorPaginate(50); // Reducir paginación
                    
            } else {
                $taxon = $request->taxon;

                $nombres = Nombre::filtraArbolTax($taxon)
                    ->with($relacionesBase)
                    ->cursorPaginate(50);
            }
            
        } elseif ($request->has('catalog')) {
            $categ = explode(',', $request->categ);
            $catalog = explode(',', $request->catalog);
            
            $relacionesExtendidas = array_merge($relacionesBase, [
                'ascendObligHijos','relNombreRegion','relNombreAutor'
            ]);

            $query = Nombre::filtraArbol($categ, $catalog)
            ->with($relacionesExtendidas);

            $nombres = $query->cursorPaginate(50);

        } elseif ($request->has('idNombre')) {
            $valor = $request->idNombre;
            
            $relacionesExtendidas = array_merge($relacionesBase, [
                'ascendObligHijos','relNombreRegion','relNombreAutor'
            ]);
            
            $nombres = Nombre::where('IdNombre', $valor)
                ->with($relacionesExtendidas)
                ->get();
                
        } else {
            $relacionesExtendidas = array_merge($relacionesBase, [
                'ascendObligHijos','relNombreRegion','relNombreAutor'
            ]);
            
            $nombres = Nombre::where('IdCategoriaTaxonomica', 1)
                ->with($relacionesExtendidas)
                ->limit(100)
                ->get();
        }

        // Procesar datos en batch (método del Trait)
        $data = $this->procesarNombresBatch($nombres);

        $categorias = explode(',', $request->categ);
        $categComp = CategoriasTaxonomicas::wherein('IdCategoriaTaxonomica', $categorias)->get();

        return response()->json([$data, $nombres, $valor, $categComp]);
    }

    public function fetchHijos($id)
    {
        // Relaciones mínimas necesarias
        $relacionesBase = ['categoria', 'scat', 'scat.grupoScat','padre', 
                           'hijos', 'ascendOblig','ascendObligHijos',
                           'relNombreRegion','relNombreAutor', 'nombreRel'];
        
        $nombres = Nombre::cargaHijos($id)
            ->with($relacionesBase)
            ->get();
        
        // Procesar datos en batch (método del Trait)
        $ids[] = $id;
        $dataRef = $this->obtenerReferenciasBatch($ids);

        $data = $this->procesarNombresBatch($nombres);
        
        return response()->json([$data, $dataRef]);
    }    

    protected function relacionNombre($relaciones){
        $reldata= [];
        foreach($relaciones as $relacion)
        {
            switch($relacion->Estatus )
            {
                case 1:
                    $status = "Sinonimo";     
                break;
                case 6;
                    $status = "NA";     
                break;
                case -9:
                    $status = "ND";     
                break;
                default:
                    if($relacion->IdNivel2 === 0)
                    {
                        $status = self::ESTADO_CORRECTO;
                    }else{
                        $status = self::ESTADO_VALIDO;
                    }
                break;
            }

            if($relacion->Biblio > 0)
            {
                $biblio = Helpers::IMG_LIBRO_VERDE;
            }
            else
            {
                $biblio = Helpers::IMG_LIBRO_ROJO;
            }
            
            $newRel = [ 'TipoRelacion' => [ 'idTipoRel' => $relacion->IdTipoRelacion,
                                            'texto' => $relacion->Descripcion, 
                                            'svg' => $relacion->TipoRelIcono],                    
                        'idNombre' => $relacion->IdNombre, 
                        'Nombrecompleto' => ['texto' => $relacion->NombreCompleto." ".$relacion->NombreAutoridad." - ".$status." - ".$relacion->SistClasCatDicc,
                                               'url' => $relacion->CategIcono,
                                               'estatus' => $status],
                        'Biblio' => ['texto'=> '',
                                       'url'=>$biblio],
                        'FechaCaptura' => $relacion->FechaCaptura,
                        'FechaModificacion' => $relacion->FechaModificacion,
                        'Observaciones' => $relacion->Observaciones  
                       ];
            
            array_push($reldata, $newRel);
        }

        return $reldata;
    }

    public function filtroGruposSCAT(){
        $grupoSnib = GrupoScat::select('GrupoSNIB')
                              ->distinct()
                              ->Orderby('GrupoSNIB')                              
                              ->get();

        $data = [];
        $numCat = 1;

        foreach($grupoSnib as $grupo)
        {
            $hijos = GrupoScat::select('IdGrupoSCAT','GrupoSCAT')
                              ->where('GrupoSNIB','=',$grupo->GrupoSNIB)
                              ->orderBy('GrupoSCAT')
                              ->get();

            $childrens = [];
            
            foreach($hijos as $hijo)
            {
                $newChildren = ['id' => $hijo->IdGrupoSCAT,
                               'label' => $hijo->GrupoSCAT,
                               'catalogo' => $grupo->GrupoSNIB];
                
                array_push($childrens, $newChildren);
            }

            $newHijo = [ 'id' => 'A'.$numCat, 
                         'label' => $grupo->GrupoSNIB, 
                         'children' => $childrens,
                         'catalogo' => $grupo->GrupoSNIB
                        ];
            
            array_push($data, $newHijo);
            
            $numCat++;
        }

        return response()->json($data);
    }

    public function filtroCateg()
    {
        $categ = CategoriasTaxonomicas::select('NombreCategoriaTaxonomica as label',
                                               'RutaIcono',
                                                DB::raw('group_concat(IdCategoriaTaxonomica) as value')
                                            )
                                        ->groupBy('NombreCategoriaTaxonomica', 'RutaIcono')
                                        ->orderByRaw('IdNivel1 ASC, IdNivel2 ASC, IdNivel3 ASC, IdNivel4 ASC,
                                                      IdNivel5 ASC, IdNivel6 ASC, IdNivel7 ASC, IdNivel8 ASC,
                                                      IdNivel9 ASC, IdNivel10 ASC, IdNivel11 ASC, IdNivel12 ASC')
                                        ->get();
        
        return $categ;
    }

    public function cargaListGrupos()
    {

        $listGrupos =  GrupoScat::orderByRaw('GrupoSCAT')->get();

        $lista = [];

        foreach ($listGrupos as $regList) {

            $newReg = [
                'id' => $regList->IdGrupoSCAT,
                'label' => $regList->GrupoSCAT . '-' . $regList->GrupoAbreviado . '-' . $regList->GrupoSNIB
            ];

            array_push($lista, $newReg);
        }

        return $lista;
    }

    public function validaCambio(Request $request)
    {
        switch ($request->estatusInicio) {
            case 1:
                $tiposRel = Nombre_Relacion::where('IdNombre', '=', $request->nomAct)
                    ->whereIn('IdTipoRelacion', [1, 2])
                    ->count();

                if ($tiposRel > 0) {
                    return false;
                }

                return true;

                break;
            case 2:
                $hijos = Nombre::where('IdNombreAscendente', '=', $request->nomAct)
                    ->where('Estatus', '=', 2)
                    ->count();

                $tipoRel = Nombre_Relacion::where('IdNombre', '=', $request->nomAct)
                    ->whereIn('IdTipoRelacion', [1, 2])
                    ->count();

                if ($hijos > 0 || $tipoRel > 0) {
                    return false;
                }

                return true;

                break;

            case 6:
                $tipoRel = Nombre_Relacion::where('IdNombre', '=', $request->nomAct)
                    ->whereIn('IdTipoRelacion', [1, 2])
                    ->count();

                if ($tipoRel > 0) {
                    return false;
                }

                return true;

                break;
            case -9:
                $tipoRel = Nombre_Relacion::where('IdNombre', '=', $request->nomAct)
                    ->whereIn('IdTipoRelacion', [1, 2])
                    ->count();

                if ($tipoRel > 0) {
                    return false;
                }

                return true;

                break;
            default:
            break;
        }
    }

    public function  cargaComSnib(Request $request)
    {

        $query = "SELECT COUNT(DISTINCT nt.comentarioscat) AS NumComEjemplares, COUNT(nt.llavenombre) AS NumEjemplares
                  FROM snib.nombre_taxonomia nt 
                        INNER JOIN catalogocentralizado._TransformaTablaNombre_snib t ON 
                                    nt.idnombre = t.IdNombre
                  WHERE t.IdNombreRel = ". $request->idNombre . " Or nt.IdNombre = " . $request->idNombre . ";";

        $resultado = DB::connection('snib')->select($query);

        
        $nombre = Nombre::with('RelNombreCat')
                        ->find($request->idNombre);

        $numRelCat = $nombre->RelNombreCat->count();

        return response()->json(['snib' => $resultado,
                                  'relNombreCat' => $numRelCat
        ]);
    }

    //carga comentarios del snib 
    public function cargaComAcum(Request $request)
    {

        $resultado = DB::connection('snib')->table('snib.nombre_taxonomia')
            ->join('catalogocentralizado._TransformaTablaNombre_snib', 'nombre_taxonomia.idnombre', '=', '_TransformaTablaNombre_snib.idNombre')
            ->select(DB::raw('nombre_taxonomia.idnombre, nombre_taxonomia.comentarioscat, count(1) AS Conteo'))
            ->where('_TransformaTablaNombre_snib.IdNombreRel', '=', $request->idNombre)
            ->orWhere('nombre_taxonomia.idnombre', '=', $request->idNombre)
            ->groupBy('nombre_taxonomia.idnombre', 'nombre_taxonomia.comentarioscat')
            ->get();

            $resultado = $resultado->map(function ($row) {
                $row->Detalle = DB::connection('catcentral')
                        ->table('snib.nombre_taxonomia')
                        ->join('catalogocentralizado._TransformaTablaNombre_snib', 'nombre_taxonomia.idnombre', '=', '_TransformaTablaNombre_snib.idNombre')
                                ->select('nombre_taxonomia.llavenombre','nombre_taxonomia.comentarioscat')
                                    ->where('nombre_taxonomia.comentarioscat', $row->comentarioscat)
                                    ->where('nombre_taxonomia.idnombre', $row->idnombre)
                                ->distinct()
                                ->get();
                return $row;
            });

        return $resultado;
    }

    //Carga lista de categorias taxonomicas descendentes 
    public function cargaCategorias(Request $request)
    {
        $ordenamiento = "IdNivel1 ASC, IdNivel2 ASC, IdNivel3 ASC, IdNivel4 ASC,
                         IdNivel5 ASC, IdNivel6 ASC, IdNivel7 ASC, IdNivel8 ASC,
                         IdNivel9 ASC, IdNivel10 ASC, IdNivel1 ASC, IdNivel12 ASC";

        if ($request->idNombre === '1') {
            $categorias = CategoriasTaxonomicas::where('IdAscendente', '=', $request->idNombre)
                ->where('IdCategoriaTaxonomica', '<>', $request->idNombre)
                ->select('IdCategoriaTaxonomica', 'NombreCategoriaTaxonomica')
                ->OrderByRaw($ordenamiento)
                ->get();
        } else {
            $categorias = CategoriasTaxonomicas::where('IdAscendente', '=', $request->idNombre)
                ->where('IdCategoriaTaxonomica', '<>', $request->idNombre)
                ->where('IdNivel2', '=', $request->IdNivel2)
                ->select('IdCategoriaTaxonomica', 'NombreCategoriaTaxonomica')
                ->OrderByRaw($ordenamiento)
                ->get();

            if ($request->IdNivel1 < 7) {
                $idNiv = $request->IdNivel1 + 1;
                $categ = CategoriasTaxonomicas::where('IdNivel1', '=', $idNiv)
                    ->where('IdNivel2', '=', $request->IdNivel2)
                    ->where('IdNivel3', '=', '0')
                    ->where('IdNivel4', '=', '0')
                    ->select('IdCategoriaTaxonomica', 'NombreCategoriaTaxonomica')
                    ->OrderByRaw($ordenamiento)
                    ->get();

                $categorias = $categorias->merge($categ);
            }
        }

        $lista = [];

        foreach ($categorias as $regList) {

            $newReg = [
                'id' => $regList->IdCategoriaTaxonomica,
                'label' => $regList->NombreCategoriaTaxonomica
            ];

            array_push($lista, $newReg);
        }
        
        return $lista;
    }

    //Funcion para dar de alta un taxon 
    public function store(Request $request)
    {
        $nodoRaiz = $request->raiz;

        // Validar por separado usando los FormRequest
        $datosNombre = Validator::make(
            $request->all(), 
            (new RequestNombre)->rules()
        )->validate();
        
        $datosScat = Validator::make(
            $request->all(),
            (new RequestScat)->rules()
        )->validate();
        
        $datosRelNomAutor = Validator::make(
            $request->all(),
            (new RequestRelNomAutor)->rules()
        )->validate();
                
        try {

            DB::transaction(function () use ($datosNombre, 
                                             $datosScat, 
                                             $datosRelNomAutor, 
                                             $nodoRaiz,
                                             &$nombres) {

                $nomAscendente = Nombre::find($datosNombre['nombreTaxon']['IdAscendente']);
                
                $grupoScat =  GrupoScat::find($datosScat['scat']['Grupo']);

                $nombre = Nombre::create([
                    'IdCategoriaTaxonomica' => $datosNombre['nombreTaxon']['categoria']['id'],
                    'IdNombreAscendente' => $datosNombre['nombreTaxon']['IdAscendente'],
                    'IdAscendObligatorio' => $datosNombre['nombreTaxon']['IdAscenOblig'],
                    'Nombre' => $datosNombre['nombreTaxon']['NombreTax']['nombreTaxon'],
                    'NombreAutoridad' => $datosNombre['nombreTaxon']['NombreTax']['nombreAutoridad'],
                    'Estatus' => $datosNombre['nombreTaxon']['NombreTax']['estatusTax'],
                    'OtrasObservaciones' => $datosNombre['nombreTaxon']['NombreTax']['otrasObservaciones'],
                    'CitaNomenclatural' => $datosNombre['nombreTaxon']['NombreTax']['citaNomenclatural'],
                    'SistClasCatDicc' => $datosNombre['nombreTaxon']['NombreTax']['sistClassDicc'],
                    'Anotacion' => $datosNombre['nombreTaxon']['NombreTax']['anotacionTaxon'],
                    'EstadoRegistro' => '1',
                    'Fuente' => 'SOCAT',
                    'ModificadoPor' => $datosNombre['nombreTaxon']['alias'],
                    'FechaModificacion' => now()->toDateTimeString()
                ]);
                
                if($nodoRaiz){
                    $nombre->update([
                        'IdNombreAscendente' => $nombre->IdNombre, 
                        'IdAscendObligatorio' =>  $nombre->IdNombre
                    ]);
                }

                $ascen = Helpers::listaAscen($nombre);
                $ascenOblig = Helpers::listaAscenOblig($nombre);
                $nomComp = Helpers::nombreCompleto($nombre);
                $taxonComp = Helpers::taxonCompleto($nombre);

                $nombre->update([
                    'Ascendentes' => $ascen,
                    'AscendentesObligatorios' => $ascenOblig,
                    'NombreCompleto' => $nomComp,
                    'TaxonCompleto' => $taxonComp
                ]);

                $nombre->scat()->create([
                    'IdNombre' => $nombre->IdNombre,
                    'IDCAT' => $grupoScat['IdGrupoSCAT'] . $grupoScat['GrupoAbreviado'],
                    'Nivel_de_revision' => $datosScat['scat']['NivelRevision'],
                    'HomonimiaSNIB' => $datosScat['scat']['HomonimiaSnib'],
                    'ValidacionSNIB' => $datosScat['scat']['ValidacionSnib'],
                    'ListaInvasoras' => $datosScat['scat']['IdInvasora'],
                    'Publico' => $datosNombre['nombreTaxon']['NombreTax']['estado'],
                    'IdGrupoSCAT' => $datosScat['scat']['Grupo'],
                    'FechaModificacion' => now()->toDateTimeString(),
                    'IdCITES' => $datosScat['scat']["idCites"],
                    'IdIUCN' => $datosScat['scat']["idIUCN"],
                    'IdCOL' => $datosScat['scat']["idCol"],
                    'ModificadoPor' => $datosNombre['nombreTaxon']['alias']
                ]);

                $autorNombre = [];

                foreach ($datosRelNomAutor['relNombreAutor']['listAutor'] as $autor) {

                    $newReg = [
                        'IdNombre' => $nombre->IdNombre,
                        'IdAutorTaxon' => $autor['IdAutorTaxon'],
                        'CadInicio' => $autor['CadInicio'],
                        'CadFinal' => $autor['CadFinal']
                    ];

                    array_push($autorNombre, $newReg);
                }

                try{
                    RelNombreAutor::insert($autorNombre);
                }catch(Exception $e){
                    Log::info($e);
                }

                $nombres = Nombre::with([
                    'padre',
                    'hijos',
                    'ascendOblig',
                    'ascendObligHijos',
                    'relNombreCat',
                    'categoria',
                    'scat',
                    'nombreRel',
                    'nombreRelVal',
                    'relNombreAutor',
                    'relNombreRegion',
                    'scat.grupoScat'
                ])
                    ->find($nombre['IdNombre']);

            });

            DB::commit(); // Confirma la transacción

            if ($nombres->EstadoRegistro === 1) {
                switch ($nombres->Estatus) {
                    case 1:
                        $status = "Sinonimo";
                        break;
                    case 6;
                        $status = "NA";
                        break;
                    case -9:
                        $status = "ND";
                        break;
                    default:
                        switch ($nombres->Nombre) {
                            case 'Animalia':
                                $status = self::ESTADO_VALIDO;
                                break;
                            case 'Plantae':
                            case 'Fungi':
                            case 'Protozoa':
                            case 'Archaea':
                            case 'Bacteria':
                            case 'Chromista':
                                $status = self::ESTADO_CORRECTO;
                                break;
                            default:
                                if ($nombres->categoria->IdNivel2 === 0) {
                                    $status = self::ESTADO_CORRECTO;
                                } else {
                                    $status = self::ESTADO_VALIDO;
                                }
                        }
                        break;
                }

                $nomCat = $nombres->categoria->NombreCategoriaTaxonomica .
                    " - Autor taxón Estatus Sist. Clas./Catálogo de autoridad/Diccionario ";
                $etiqueta = $nombres->NombreCompleto . " " . $nombres->NombreAutoridad . " - " . $status . " - " . $nombres->SistClasCatDicc;

                $query = "select count(1) as conteo 
                          from snib.nombre_taxonomia nt 
                               left join snib.ejemplar_curatorial e on nt.llavenombre = e.llavenombre 
                               inner join catalogocentralizado._TransformaTablaNombre_snib t on nt.idnombre = t.IdNombre
                          where (t.IdNombreRel = " . $nombres->IdNombre . " or nt.IdNombre = " . $nombres->IdNombre . ") 
                            and (e.estadoregistro = '' and nt.estadoregistro NOT LIKE '%En proceso de integraci%')";

                $resp = DB::select($query);

                $newHijo = [
                    'id' => $nombres->IdNombre,
                    'label' => $etiqueta,
                    'children' => [],
                    'texto' => $nomCat,
                    'estatus' => $status,
                    'numEjemp' => $resp[0]->conteo,
                    'completo' => $nombres
                ];
            }

            return  response()->json([
                'status' => 200,
                'message' => 'El taxón se dio de alta con éxito.',
                'nombreNuevo' => $newHijo
            ]);
        } catch (\Exception $e) {
            Log::info($e);
            DB::rollBack(); // Realiza el rollback si hay un error

            return  response()->json([
                'status' => 400,
                'message' => 'Error: ' . $e->getMessage(), // Mostrar el mensaje de error
            ]);
        }
    }

    //Funcion para guardar la imagen
    public function guardaImagen(Request $request)
    {

        if ($request->hasFile('image')) {

            $imagePath = $request->file('image')->store('images', 'public');

            return response()->json(['image_path' => $imagePath]);
        }

        return response()->json(['error' => 'No se ha proporcionado ninguna imagen'], 400);
    }

    //Funcion para actualizar el nombre del taxon 
    public function update(Request $request, $id)
    {
        // Validar por separado usando los FormRequest
        $datosNombre = Validator::make(
            $request->all(), 
            (new RequestNombre)->rules()
        )->validate();
        
        $datosScat = Validator::make(
            $request->all(),
            (new RequestScat)->rules()
        )->validate();
        
        $datosRelNomAutor = Validator::make(
            $request->all(),
            (new RequestRelNomAutor)->rules()
        )->validate();
        
        try {
            // Aquí comienza la transacción
            DB::transaction(
                function () use ($datosNombre, $datosScat, $datosRelNomAutor, $id, &$nombres) {
                    
                    $nombre = Nombre::find($id);
                    
                    $nombre->update([
                        'Estatus' => $datosNombre['nombreTaxon']['NombreTax']['estatusTax'],
                        'IdNombreAscendente' => $datosNombre['nombreTaxon']['IdAscendente'],
                        'Anotacion' => $datosNombre['nombreTaxon']['NombreTax']['anotacionTaxon'],
                        'CitaNomenclatural' => $datosNombre['nombreTaxon']['NombreTax']['citaNomenclatural'],
                        'NombreAutoridad' => $datosNombre['nombreTaxon']['NombreTax']['nombreAutoridad'],
                        'Nombre' => $datosNombre['nombreTaxon']['NombreTax']['nombreTaxon'],
                        'OtrasObservaciones' => $datosNombre['nombreTaxon']['NombreTax']['otrasObservaciones'],
                        'SistClasCatDicc' => $datosNombre['nombreTaxon']['NombreTax']['sistClassDicc'],
                        'IdCategoriaTaxonomica' => $datosNombre['nombreTaxon']['categoria']['id'],
                        'ModificadoPor' => $nombre->ModificadoPor . ',' . $datosNombre['nombreTaxon']['alias']
                    ]);

                    $nomComp = Helpers::nombreCompleto($nombre);
                    $taxonComp = Helpers::taxonCompleto($nombre);

                    $nombre->update([
                        'NombreCompleto' => $nomComp,
                        'TaxonCompleto' => $taxonComp
                    ]);

                    $this->actualizaNombreHijos($nombre);

                    $nombre->scat()->update([
                        'IdGrupoSCAT' => $datosScat['scat']['Grupo'],
                        'HomonimiaSNIB' => $datosScat['scat']['HomonimiaSnib'],
                        'Nivel_de_revision' => $datosScat['scat']['NivelRevision'],
                        'Publico' => $datosNombre['nombreTaxon']['NombreTax']['estado'],
                        'ValidacionSNIB' => $datosScat['scat']['ValidacionSnib'],
                        'ListaInvasoras' => $datosScat['scat']['IdInvasora'],
                        'IdCITES' => $datosScat['scat']["idCites"],
                        'IdIUCN' => $datosScat['scat']["idIUCN"],
                        'IdCOL' => $datosScat['scat']["idCol"]
                    ]);
                    
                    if (count($datosRelNomAutor['relNombreAutor']['listAutor']) > 0) {

                        $relAutor = RelNombreAutor::where('IdNombre', '=',  $id);
                        $relAutor->delete();
                        
                        $autorNombre = [];

                        foreach ($datosRelNomAutor['relNombreAutor']['listAutor'] as $autor) {
                            $newReg = [
                                'IdNombre' => $nombre->IdNombre,
                                'IdAutorTaxon' => $autor['IdAutorTaxon'],
                                'CadInicio' => $autor['CadInicio'],
                                'CadFinal' => $autor['CadFinal'],
                                'FechaModificacion' => now()->toDateTimeString()
                            ];
                            
                            array_push($autorNombre, $newReg);
                        }
                        
                        try{
                            RelNombreAutor::insert($autorNombre);
                        }catch(Exception $e){
                            Log::info($e);
                        }
                    }

                    $nombres = Nombre::with([
                        'padre',
                        'hijos',
                        'ascendOblig',
                        'ascendObligHijos',
                        'relNombreCat',
                        'categoria',
                        'scat',
                        'nombreRel',
                        'nombreRelVal',
                        'relNombreAutor',
                        'relNombreRegion',
                        'scat.grupoScat'
                    ])->find($id);
                }
            );

            DB::commit(); // Confirma la transacción

            if ($nombres->EstadoRegistro === 1) {
                switch ($nombres->Estatus) {
                    case 1:
                        $status = "Sinonimo";
                        break;
                    case 6;
                        $status = "NA";
                        break;
                    case -9:
                        $status = "ND";
                        break;
                    default:
                        switch ($nombres->Nombre) {
                            case 'Animalia':
                                $status = self::ESTADO_VALIDO;
                                break;
                            case 'Plantae':
                            case 'Fungi':
                            case 'Protozoa':
                            case 'Archaea':
                            case 'Bacteria':
                            case 'Chromista':
                                $status = self::ESTADO_CORRECTO;
                                break;
                            default:
                                if ($nombres->categoria->IdNivel2 === 0) {
                                    $status = self::ESTADO_CORRECTO;
                                } else {
                                    $status = self::ESTADO_VALIDO;
                                }
                        }
                        break;
                }
                
                $nomCat = $nombres->categoria->NombreCategoriaTaxonomica .
                    " - Autor taxón Estatus Sist. Clas./Catálogo de autoridad/Diccionario ";
                $etiqueta = $nombres->NombreCompleto . " " . $nombres->NombreAutoridad . " - " . $status . " - " . $nombres->SistClasCatDicc;
             
                $query = "select count(1) as conteo 
                          from snib.nombre_taxonomia nt 
                               left join snib.ejemplar_curatorial e on nt.llavenombre = e.llavenombre 
                               inner join catalogocentralizado._TransformaTablaNombre_snib t on nt.idnombre = t.IdNombre
                          where (t.IdNombreRel = " . $nombres->IdNombre . " or nt.IdNombre = " . $nombres->IdNombre . ") 
                            and (e.estadoregistro = '' and nt.estadoregistro NOT LIKE '%En proceso de integraci%')";

                $resp = DB::select($query);
                
                $newHijo = [
                    'id' => $nombres->IdNombre,
                    'label' => $etiqueta,
                    'children' => [],
                    'texto' => $nomCat,
                    'estatus' => $status,
                    'numEjemp' => $resp[0]->conteo,
                    'completo' => $nombres
                ];
            }

            return  response()->json([
                'status' => 200,
                'message' => 'El taxón fue modificado con éxito.',
                'nombreMod' => $newHijo
            ]);
        } catch (Exception $e) {
            // Si hay un error, Laravel hace un ROLLBACK automáticamente
            return response()->json([
                'status' => 400,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }

    public function mueveTaxa(Request $request)
    {
        $nombre = Nombre::with(['padre', 'hijos', 'ascendOblig', 'ascendObligHijos', 'categoria'])
            ->find($request['taxonRecibir']);

        $nombreAct = Nombre::with(['padre', 'hijos', 'ascendOblig', 'ascendObligHijos', 'categoria'])
            ->find($request['taxonMover']);

        DB::begintransaction();

        try {

            if ($nombre->categoria->IdNivel3 === 0) {
                $nombreAct->update([
                    'IdNombreAscendente' => $nombre['IdNombre'],
                    'IdAscendObligatorio' => $nombre['IdNombre'],
                    'ModificadoPor' => $nombreAct->ModificadoPor . ", " . $request['alias']
                ]);
            } else {
                $nombreAct->update([
                    'IdNombreAscendente' => $nombre['IdNombre'],
                    'IdAscendObligatorio' => $nombre['IdAscendObligatorio'],
                    'ModificadoPor' => $nombreAct->ModificadoPor . ", " . $request['alias']
                ]);
            }

            $nombreAct = Nombre::with(['padre', 'hijos', 'ascendOblig', 'ascendObligHijos', 'categoria'])
                ->find($request['taxonMover']);

            $ascen = Helpers::listaAscen($nombreAct);
            $ascenOblig = Helpers::listaAscenOblig($nombreAct);
            $nomComp = Helpers::nombreCompleto($nombreAct);
            $taxonComp = Helpers::taxonCompleto($nombreAct);

            $nombreAct->update([
                'Ascendentes' => $ascen,
                'AscendentesObligatorios' => $ascenOblig,
                'NombreCompleto' => $nomComp,
                'TaxonCompleto' => $taxonComp
            ]);

            $this->actualizaHijos($nombreAct);

            DB::commit();

            $categ = explode(',', $request['categorias']);
            $catalog = explode(',', $request['grupos']);

            $nombres = Nombre::filtraArbol($categ, $catalog)
                ->with([
                    'padre',
                    'hijos',
                    'ascendOblig',
                    'ascendObligHijos',
                    'relNombreCat',
                    'categoria',
                    'scat',
                    'nombreRel',
                    'nombreRelVal',
                    'relNombreAutor',
                    'relNombreRegion',
                    'scat.grupoScat'
                ])
                ->cursorPaginate(150);

            return  response()->json([
                'status' => 200,
                'message' => 'Los taxones se movieron con éxito.',
                'nombre' => $nombres
            ]);
        } catch (\Exception $e) {
            //Si se presenta un error se aplicara un rollback
            DB::rollback();
            return  response()->json([
                'status' => 400,
                'message' => 'No se puede hacer el movimiento del taxón.',
            ]);
        }
    }

    public function actualizaHijos($nombre)
    {

        foreach ($nombre->hijos as $hijo) {

            $ascen = Helpers::listaAscen($hijo);
            $ascenOblig = Helpers::listaAscenOblig($hijo);
            $nomComp = Helpers::nombreCompleto($hijo);
            $taxonComp = Helpers::taxonCompleto($hijo);

            $hijo->update([
                'Ascendentes' => $ascen,
                'AscendentesObligatorios' => $ascenOblig,
                'NombreCompleto' => $nomComp,
                'TaxonCompleto' => $taxonComp
            ]);

            $this->actualizaHijos($hijo);
        }
    }

    public function actualizaNombreHijos($nombre)
    {

        foreach ($nombre->hijos as $hijo) {
 
            $nomComp = Helpers::nombreCompleto($hijo);
  
            $taxonComp = Helpers::taxonCompleto($hijo);

            $hijo->update([
                'NombreCompleto' => $nomComp,
                'TaxonCompleto' => $taxonComp
            ]);

            $this->actualizaHijos($hijo);
        }
    }

    public function bajaTax(Request $request, $id)
    {
        $nombre = Nombre::find($id);

        if ($nombre) {
            $nombre->EstadoRegistro = 0;
            $nombre->ModificadoPor = $nombre->ModificadoPor . ",Eliminado por " . $request['alias'];
            
            $nombre->save();

            return  response()->json([
                'status' => 200,
                'Id' => $id,
                'message' => 'El taxón fue eliminado con éxito.',
            ]);
        } else {
            return response()->json([
                'status' => 404,
                'message' => 'Registro no encontrado',
            ]);
        }
    }

    public function altaBiblioNombre(Request $request){
        
        $data = $request->all();
        
        $idsBiblio = $data['data']['biblioRel'];
        $taxAct = $data['data']['taxAct'];

        try{
            DB::beginTransaction();

            foreach($idsBiblio as $clave => $valor){
                Log::info("Esto vale valor");
                Log::info($valor['id']);
                Log::info($valor['observacionRel']);

                $rel = RelNombreBiblio::create([
                    'IdNombre' => $taxAct,                    
                    'IdBibliografia' => $valor['id'],
                    'Observaciones' => $valor['observacionRel']
                ]);
            }
           
            DB::commit();

            $referencias = Nombre::cargaReferencias($taxAct)
                             ->get();
 
            return $referencias;

        }catch(\Exception $e){
            DB::rollBack();
            throw $e;
        }
    }

    public function actualizaObsNomBiblio(RequestActualizaNombreRelBiblio $request){
        
        $data = $request->input('data');

        DB::beginTransaction();

        try {
            $relacion = RelNombreBiblio::where('IdNombre', $data['idNombre'])
                                       ->where('IdBibliografia', $data['idBiblio'])
                                       ->update(['Observaciones' => $data['observacion']]);

            DB::commit();

            $referencias = Nombre::cargaReferencias($data['idNombre'])
                             ->get();                              

            return $referencias;

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['error' => 'Error al eliminar la relación.'], 500);
        } 
    }

    public function eliminaRelBiblio(RequestEliminaNombreRelBiblio $request){
       
        $data = $request->input();
        
        DB::beginTransaction();

        try {

            $relacion = RelNombreBiblio::where('IdNombre', $data['taxAct'])
                                       ->where('IdBibliografia', $data['idBiblio'])                                            
                                       ->delete();

            DB::commit();
        
            $referencias = Nombre::cargaReferencias($data['taxAct'])
                             ->get();                              

            return $referencias;

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['error' => 'Error al eliminar la relación.'], 500);
        } 
        
    }

    public function muestraReferencias(Request $request){

        $referencias = Nombre::cargaReferencias($request['taxAct'])
                             ->get();                              

            return $referencias;
    }

    public function cargarAscendentes(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer',
        ]);
 
        $ids = $validated['ids'];
 
        if (empty($ids)) {
            return response()->json([]);
        }
        $nombreTable = (new Nombre())->getTable();
        $categoriasTable = (new CategoriasTaxonomicas())->getTable();
        $nombres = Nombre::whereIn("{$nombreTable}.IdNombre", $ids)
            ->with('categoria')
            ->join($categoriasTable, "{$nombreTable}.IdCategoriaTaxonomica", '=', "{$categoriasTable}.IdCategoriaTaxonomica")
            ->orderBy("{$categoriasTable}.IdNivel1", 'asc')
            ->orderBy("{$categoriasTable}.IdNivel2", 'asc')
            ->orderBy("{$categoriasTable}.IdNivel3", 'asc')
            ->orderBy("{$categoriasTable}.IdNivel4", 'asc')
            ->orderBy("{$categoriasTable}.IdNivel5", 'asc')
            ->orderBy("{$categoriasTable}.IdNivel6", 'asc')
            ->orderBy("{$categoriasTable}.IdNivel7", 'asc')
            ->orderBy("{$categoriasTable}.IdNivel8", 'asc')
            ->orderBy("{$categoriasTable}.IdNivel9", 'asc')
            ->orderBy("{$categoriasTable}.IdNivel10", 'asc')
            ->orderBy("{$categoriasTable}.IdNivel11", 'asc')
            ->orderBy("{$categoriasTable}.IdNivel12", 'asc')
            ->select("{$nombreTable}.*")
            ->get();
        $formattedNombres = $nombres->map(function ($nombre) {
            $rutaIcono = optional($nombre->categoria)->RutaIcono ?? '/images/icons/default.svg';
            return [
                'id' => $nombre->IdNombre,
                'label' => trim($nombre->Nombre . ' ' . $nombre->NombreAutoridad),
                'children' => [],
                'completo' => [
                    'NombreCompleto' => $nombre->Nombre,
                    'NombreAutoridad' => $nombre->NombreAutoridad,
                    'categoria' => [
                        'RutaIcono' => $rutaIcono
                    ]
                ]
            ];
        });
 
        return response()->json($formattedNombres);
    }
}
