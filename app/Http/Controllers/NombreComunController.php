<?php

namespace App\Http\Controllers;

use App\Models\NomComun;
use App\Models\RelNomNomComunRegion;
use App\Models\RelNomNomComunRegionBiblio;
use App\Models\Region;
use App\Helpers\Helpers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Traits\OptimizaConsultasRegiones;
use Inertia\Inertia;

class NombreComunController extends Controller
{
    use OptimizaConsultasRegiones;

    public function index()
    {

        $nombresComunes = NomComun::orderBy('NomComun')->paginate(100);

        return Inertia::render('Socat/Nombres/NombreComun', [
            'datosNombreComun' => [
                'data' => $nombresComunes->items(),
                'totalItems' => $nombresComunes->total(),
                'currentPage' => $nombresComunes->currentPage(),
                'nextPageUrl' => $nombresComunes->nextPageUrl(),
                'prevPageUrl' => $nombresComunes->previousPageUrl(),
            ],
        ]);
    }

    public function cargaNomComun()
    {
        $nombresComunes = NomComun::orderBy('NomComun')->paginate(100);

        return response()->json($nombresComunes);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return response()->json(['message' => 'Método create no implementado'], 501);
    }


    public function show($id)
    {
        $nombreComun = NomComun::find($id);

        if (!$nombreComun) {
            return response()->json(['message' => 'Nombre Común no encontrado'], 404);
        }

        return response()->json($nombreComun);
    }


    public function edit($id)
    {
        return response()->json(['message' => 'Método edit no implementado'], 501);
    }



    public function store(Request $request)
    {
        $existing = NomComun::where(DB::raw('lower(NomComun)'), strtolower($request->NomComun))
            ->where(DB::raw('lower(Lengua)'), strtolower($request->Lengua ?? ''))
            ->first();

        if ($existing) {
            return response()->json([
                'status' => 400,
                'message' => 'Ya existe un registro con el mismo nombre y lengua.',
                'idExistente' => $existing->IdNomComun
            ], 400);
        }

        try {
            $nombreComun = new NomComun();
            $nombreComun->NomComun = $request->NomComun;
            $nombreComun->Observaciones = $request->Observaciones;
            $nombreComun->Lengua = $request->Lengua;
            $nombreComun->FechaCaptura = now();
            $nombreComun->FechaModificacion = now();
            $nombreComun->save();

            return response()->json([
                'data' => $nombreComun,
                'message' => 'Nombre Común creado exitosamente',
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error al crear'], 500);
        }
    }

    public function update(Request $request, $IdNomComun)
    {
        $nombreComun = NomComun::find($IdNomComun);
        if (!$nombreComun){
                return response()->json(['message' => 'Not found'], 404);
            }
        $existing = NomComun::where(DB::raw('lower(NomComun)'), strtolower($request->NomComun))
            ->where(DB::raw('lower(Lengua)'), strtolower($request->Lengua ?? ''))
            ->where('IdNomComun', '!=', $IdNomComun)
            ->first();

        if ($existing) {
            return response()->json([
                'status' => 400,
                'message' => 'Ya existe otro registro con los mismos datos.',
                'idExistente' => $existing->IdNomComun
            ], 400);
        }

        try {
            $nombreComun->NomComun = $request->NomComun;
            $nombreComun->Observaciones = $request->Observaciones;
            $nombreComun->Lengua = $request->Lengua;
            $nombreComun->FechaModificacion = now();
            $nombreComun->save();

            return response()->json(['data' => $nombreComun, 'message' => 'Actualizado exitosamente'], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error al actualizar'], 500);
        }
    }

    public function obtenerPaginaDeNombreComun(Request $request)
    {
        $id = $request->id;
        $perPage = $request->perPage ?? 100;
        $sortBy = $request->sortBy ?? 'NomComun';
        $sortOrder = $request->sortOrder ?? 'asc';

        $registroReferencia = NomComun::find($id);
        if (!$registroReferencia){
                return response()->json(['page' => 1]);
            }

        $operador = (strtolower($sortOrder) === 'asc') ? '<' : '>';

        $posicion = NomComun::where(function ($query) use ($registroReferencia, $operador, $sortBy) {
            $valor = $registroReferencia->{$sortBy};
            $query->where(DB::raw("LOWER(`$sortBy`)"), $operador, strtolower($valor))
                ->orWhere(function ($q) use ($registroReferencia, $sortBy, $valor) {
                    $q->where(DB::raw("LOWER(`$sortBy`)"), '=', strtolower($valor))
                        ->where('IdNomComun', '<', $registroReferencia->IdNomComun);
                });
        })->count();

        $pagina = floor($posicion / $perPage) + 1;
        return response()->json(['page' => (int)$pagina]);
    }


    public function destroy($IdNomComun)
    {
        $nombreComun = NomComun::find($IdNomComun);

        if (!$nombreComun) {
            Log::warning("Nombre Común no encontrado con ID: {$IdNomComun}");
            return response()->json(['message' => 'Nombre común no encontrado'], 404);
        }

        try {
            $tieneBiblio = RelNomNomComunRegionBiblio::where('IdNomComun', $IdNomComun)->exists();
            if ($tieneBiblio) {
                return response()->json([
                    'message' => 'No se puede eliminar el nombre común; tiene referencias bibliográficas asociadas.',
                    'origen' => 'RelNomNomComunRegionBiblio'
                ], 409);
            }

            $tieneRegion = RelNomNomComunRegion::where('IdNomComun', $IdNomComun)->exists();
            if ($tieneRegion) {
                return response()->json([
                    'message' => 'No es posible eliminar el nombre común seleccionado, ya que está asociado a un nombre científico.',
                    'origen' => 'RelNomNomComunRegion'
                ], 409);
            }

            $nombreComun->delete();

            return response()->json(['message' => 'Nombre Común eliminado exitosamente'], 200);

        } catch (\Exception $e) {
            Log::error("Error al eliminar Nombre Común con ID: {$IdNomComun}: {$e->getMessage()}");
            return response()->json(['message' => 'Error al eliminar nombre común'], 500);
        }
    }

    public function buscaNombreComun(Request $request)
    {
        $validated = $request->validate([
            'filtros' => 'nullable|array',
            'filtros.NomComun' => 'nullable|string',
            'filtros.Observaciones' => 'nullable|string',
            'filtros.Lengua' => 'nullable|string',
            'tipo_busqueda' => 'nullable|string|in:inicia,contiene,termina',
            'page' => 'nullable|integer|min:1',
            'perPage' => 'nullable|integer|min:1',
            'sortBy' => 'nullable|string|in:NomComun,Observaciones,Lengua',
            'sortOrder' => 'nullable|string|in:asc,desc,ascending,descending',
        ]);

        $filtros = $validated['filtros'] ?? [];
        $tipo_busqueda = $validated['tipo_busqueda'] ?? 'contiene';
        $page = $validated['page'] ?? 1;
        $perPage = $validated['perPage'] ?? 100;
        $sortBy = $validated['sortBy'] ?? null;
        $sortOrderInput = $validated['sortOrder'] ?? null;

        $query = NomComun::query();

        foreach ($filtros as $campo => $valor) {
            if (!empty($valor)) {
                if (in_array($campo, ['NomComun', 'Observaciones', 'Lengua'])) {
                    switch ($tipo_busqueda) {
                        case 'inicia':
                            $query->where(DB::raw("LOWER(`{$campo}`)"), 'like', strtolower($valor) . '%');
                            break;
                        case 'termina':
                            $query->where(DB::raw("LOWER(`{$campo}`)"), 'like', '%' . strtolower($valor));
                            break;
                        default:
                            $query->where(DB::raw("LOWER(`{$campo}`)"), 'like', '%' . strtolower($valor) . '%');
                            break;
                    }
                }
            }
        }

        if ($sortBy && $sortOrderInput) {
            $sortOrder = (in_array($sortOrderInput, ['ascending', 'asc'])) ? 'asc' : 'desc';
            $query->orderByRaw("LOWER(`{$sortBy}`) {$sortOrder}");
        } else {
            $query->orderByRaw('LOWER(`NomComun`) asc');
        }

        $result = $query->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'data' => $result->items(),
            'totalItems' => $result->total(),
            'currentPage' => $result->currentPage(),
            'nextPageUrl' => $result->nextPageUrl(),
            'prevPageUrl' => $result->previousPageUrl(),
        ]);
    }

public function cargaNombresComunes($IdNombre)
{
    $datos = RelNomNomComunRegion::from('RelNomNomComunRegion as rnncr')
        ->leftJoin('RelNomNomComunRegionBiblio as rnncrb', function ($join){
            $join->on('rnncrb.IdNomComun', 'rnncr.IdNomComun')
                 ->on('rnncrb.IdNombre', 'rnncr.IdNombre')
                 ->on('rnncrb.IdRegion', 'rnncr.IdRegion');
        })
        ->join('NomComun as nc', 'nc.IdNomComun', 'rnncr.IdNomComun')
        ->select('rnncr.IdNomComun', 'nc.NomComun', 'nc.Lengua', 'nc.Observaciones AS ObsNomCom',
                 'rnncr.IdNombre', 'rnncr.IdRegion', 'rnncr.Observaciones AS ObsRel',
                DB::raw('COUNT(rnncrb.IdBibliografia) as BiblioCount')
        )
        ->where('rnncr.IdNombre', $IdNombre)
        ->groupBy('rnncr.IdNomComun', 'rnncr.IdNombre', 'rnncr.IdRegion', 'nc.NomComun', 'nc.Lengua', 'nc.Observaciones', 'rnncr.Observaciones')
        ->orderBy('nc.NomComun', 'asc')
        ->get();

    $idsRegiones = $datos->pluck('IdRegion')->unique();
    $todosLosNodosRegiones = Region::orderBy('NombreRegion')->get()->keyBy('IdRegion')->all();
    $treeData = $this->buildRegionTreeBatch($todosLosNodosRegiones);
    $regionesIndexadas = $this->aplanadoAscendencia($treeData, $idsRegiones);

    $agrupado = $datos->groupBy('IdNomComun')->map(function ($registro) use ($regionesIndexadas){
        $valor = $registro->first();

        $totalBiblioPadre = $registro->sum('BiblioCount');
        $urlBiblioPadre = $totalBiblioPadre > 0 ? Helpers::IMG_LIBRO_VERDE : Helpers::IMG_LIBRO_ROJO;

        return [
            'id' => $valor->IdNomComun,
            'IdNomComun' => $valor->IdNomComun,
            'NombreComun' => $valor->NomComun,
            'Lengua' => $valor->Lengua,
            'Observaciones' => $valor->ObsNomCom,
            'Biblio' => ['texto' => '', 'url' => $urlBiblioPadre],
            'Regiones' => $registro->map(function ($item) use ($regionesIndexadas) {
                $urlBiblio = $item->BiblioCount > 0 ? Helpers::IMG_LIBRO_VERDE : Helpers::IMG_LIBRO_ROJO;

                return [
                    'id' => 'reg-' . $item->IdRegion . '-' . $item->IdNomComun,
                    'IdRegion' => $item->IdRegion,
                    'IdNomComun' => $item->IdNomComun,
                    'Region' => $regionesIndexadas[$item->IdRegion]['Region'] ?? '',
                    'Biblio' => ['texto'=> '', 'url' => $urlBiblio],
                    'Observaciones' => $item->ObsRel,
                    'ObservacionesReg' => $item->ObsRel,
                ];
            })
            ->sortBy('Region')
            ->values()
        ];
    });

    $resultadoFinal = $agrupado->sortBy('NombreComun')->values();

    return response()->json($resultadoFinal);
}

public function relaciones($IdNomComun)
    {
        $nombreComun = NomComun::find($IdNomComun);

        if (!$nombreComun) {
            return response()->json(['message' => 'Nombre común no encontrado'], 404);
        }

        $relaciones = RelNomNomComunRegion::from('RelNomNomComunRegion as rnncr')
            ->join('Nombre as n', 'n.IdNombre', '=', 'rnncr.IdNombre')
            ->leftJoin('Region as r', 'r.IdRegion', '=', 'rnncr.IdRegion')
            ->where('rnncr.IdNomComun', $IdNomComun)
            ->select('n.IdNombre', 'n.Nombre', 'r.IdRegion', 'r.NombreRegion')
            ->distinct()
            ->orderBy('n.Nombre')
            ->get();

        return response()->json(['relaciones' => $relaciones]);
    }
}
