<?php

namespace App\Http\Controllers;

use App\Models\Region;
use App\Models\TipoRegion;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

class RegionController extends Controller
{
    /*Juan Carlos Mora 10/06/2026
    Se modifica la funcion para que funcione por medio de axios y inertia en la carga de datos*/
    public function index()
    {
        $data = $this->cargaInicio();

        return Inertia::render('Socat/Regiones/indexRegion', [
            'treeDataProp' => $data['treeData'],
            'tiposDeRegionProp' => $data['todosLosTiposDeRegion'],
            'tiposDeRegionTreeProp' => $data['tiposDeRegionTree'],
        ]);
    }

    private function cargaInicio(){

        $todosLosNodosRegiones = Region::orderBy('NombreRegion')
                                       ->get()
                                       ->all();
        $treeData = $this->buildRegionTree($todosLosNodosRegiones);
        $todosLosTiposDeRegion = TipoRegion::orderBy('Nivel1')
                                           ->orderBy('Nivel2')
                                           ->orderBy('Nivel3')
                                           ->orderBy('Nivel4')
                                           ->orderBy('Nivel5')
                                           ->get();
        $tiposDeRegionTree = $this->buildTipoRegionTree($todosLosTiposDeRegion);

        return ['todosLosNodosRegiones' => $todosLosNodosRegiones,
                'treeData' => $treeData,
                'todosLosTiposDeRegion' => $todosLosTiposDeRegion,
                'tiposDeRegionTree' => $tiposDeRegionTree];
    }

    public function cargaRegiones() {
        return response()->json($this->cargaInicio());
    }

     /*Juan Carlos Mora 10/06/2026*/

    private function buildRegionTree(array $elements): array
    {
        if (count($elements) === 0) {
            return [];
        }
        $nodes = [];
        foreach ($elements as $el) {
            $el->children = [];
            $nodes[$el->IdRegion] = $el;
        }
        $rootNodes = [];
        foreach ($nodes as $nodeId => $node) {
            if ($node->IdRegionAsc && isset($nodes[$node->IdRegionAsc]) && $node->IdRegion != $node->IdRegionAsc) {
                $parent = $nodes[$node->IdRegionAsc];
                $tempChildren = $parent->children;
                $tempChildren[] = $node;
                $parent->children = $tempChildren;
            } else {
                $rootNodes[] = $node;
            }
        }
        return $rootNodes;
    }

    private function buildTipoRegionTree(Collection $nodes): array
    {
        if ($nodes->isEmpty()){
            return [];
        }
        $tree = [];
        $nodeMap = [];
        foreach ($nodes as $node) {
            $nodeArray = $node->toArray();
            $nodeArray['children'] = [];
            $key = $this->getNodeKeyFromLevels($node);
            $nodeMap[$key] = $nodeArray;
        }
        foreach ($nodeMap as $key => &$node) {
            $parentKey = $this->getParentKeyFromNodeKey($key);
            if ($parentKey && isset($nodeMap[$parentKey])) {
                $nodeMap[$parentKey]['children'][] = &$node;
            } else {
                $tree[] = &$node;
            }
        }
        return $tree;
    }


    private function getParentKeyFromNodeKey($key)
    {
        $parts = explode('_', substr($key, 1));
        array_pop($parts);
        if (empty($parts)) {
            return null;
        }
        return 'L' . implode('_', $parts);
    }


    private function getNodeKeyFromLevels($node)
    {
        $levels = [];
        for ($i = 1; $i <= 5; $i++) {
            if ($node->{"Nivel{$i}"} > 0) {
                $levels[] = $node->{"Nivel{$i}"};
            } else {
                break;
            }
        }
        return 'L' . implode('_', $levels);
    }



    /*public function store(Request $request)
    {
        $validatedData = $request->validate([
            'NombreRegion' => 'required|string|max:255',
            'IdTipoRegion' => 'required|integer',
            'ClaveRegion' => 'nullable|string|max:255',
            'Abreviado' => 'nullable|string|max:255',
            'opcionNivel' => 'required|string|in:raiz,mismo,inferior',
            'idNodoReferencia' => 'nullable|integer',
        ]);

        DB::transaction(function () use ($validatedData) {
            $idPadreFinal = null;
            $nodoReferencia = null;

            if ($validatedData['idNodoReferencia']) {
                $nodoReferencia = Region::find($validatedData['idNodoReferencia']);
            }
            if ($validatedData['opcionNivel'] === 'mismo' && $nodoReferencia) {
                $idPadreFinal = $nodoReferencia->IdRegionAsc;
            } elseif ($validatedData['opcionNivel'] === 'inferior' && $nodoReferencia) {
                $idPadreFinal = $nodoReferencia->IdRegion;
            } else {
                $cualquierNodo = Region::first();
                $idPadreFinal = $cualquierNodo ? $cualquierNodo->IdRegion : null;
            }
            $nuevaRegion = Region::create([
                'NombreRegion' => $validatedData['NombreRegion'],
                'IdTipoRegion' => $validatedData['IdTipoRegion'],
                'ClaveRegion' => $validatedData['ClaveRegion'],
                'Abreviado' => $validatedData['Abreviado'],
                'IdRegionAsc' => $idPadreFinal ?? 1,
                'DatoActivo' => 1,
                'FechaCaptura' => now(),
            ]);
            $esHermanoDeRaiz = ($validatedData['opcionNivel'] === 'mismo' && $nodoReferencia && $nodoReferencia->IdRegion == $nodoReferencia->IdRegionAsc);

            if ($validatedData['opcionNivel'] === 'raiz' || $esHermanoDeRaiz) {
                $nuevaRegion->IdRegionAsc = $nuevaRegion->IdRegion;
                $nuevaRegion->save();
            }
        });

        //return back()->with('success', 'Región creada correctamente.');
        return redirect()->back()
            ->with([
                'success' => 'Región creada correctamente.',
                'newNodeId' => $region->IdRegion
            ]);
    }*/

    public function store(Request $request)
    {
            
        $validatedData = $request->validate([
            'NombreRegion' => 'required|string|max:255',
            'IdTipoRegion' => 'required|integer',
            'ClaveRegion' => 'nullable|string|max:255',
            'Abreviado' => 'nullable|string|max:255',
            'opcionNivel' => 'required|string|in:raiz,mismo,inferior',
            'idNodoReferencia' => 'nullable|integer',
        ]);

        $nuevaRegion = DB::transaction(function () use ($validatedData) {

            $idPadreFinal = null;
            $nodoReferencia = null;

            if (!empty($validatedData['idNodoReferencia'])) {
                $nodoReferencia = Region::find(
                    $validatedData['idNodoReferencia']
                );
            }

            if ($validatedData['opcionNivel'] === 'mismo' && $nodoReferencia) {

                $idPadreFinal = $nodoReferencia->IdRegionAsc;

            } elseif ($validatedData['opcionNivel'] === 'inferior' && $nodoReferencia) {

                $idPadreFinal = $nodoReferencia->IdRegion;

            } else {

                $cualquierNodo = Region::first();

                $idPadreFinal = $cualquierNodo
                    ? $cualquierNodo->IdRegion
                    : null;
            }

            $nuevaRegion = Region::create([
                'NombreRegion' => $validatedData['NombreRegion'],
                'IdTipoRegion' => $validatedData['IdTipoRegion'],
                'ClaveRegion' => $validatedData['ClaveRegion'] ?? null,
                'Abreviado' => $validatedData['Abreviado'] ?? null,
                'IdRegionAsc' => $idPadreFinal ?? 1,
                'DatoActivo' => 1,
                'FechaCaptura' => now(),
            ]);

            $esHermanoDeRaiz = (
                $validatedData['opcionNivel'] === 'mismo'
                && $nodoReferencia
                && $nodoReferencia->IdRegion == $nodoReferencia->IdRegionAsc
            );

            if ($validatedData['opcionNivel'] === 'raiz' || $esHermanoDeRaiz) {

                $nuevaRegion->IdRegionAsc = $nuevaRegion->IdRegion;

                $nuevaRegion->save();
            }

            // Retornar el modelo creado dentro de la transacción.
            return $nuevaRegion;
        });

        return back()->with([
            'success' => 'Región creada correctamente.',
            'newNodeId' => $nuevaRegion->IdRegion,
        ]);
    }


    public function update(Request $request, Region $region)
    {
        $validatedData = $request->validate([
            'NombreRegion' => 'required|string|max:255',
            'IdTipoRegion' => 'required|integer',
            'ClaveRegion' => 'nullable|string|max:255',
            'Abreviado' => 'nullable|string|max:255',
        ]);
        $region->update($validatedData);
        return back()->with('success', 'Región actualizada.');
    }


    public function destroy(Region $region)
    {
        $id = $region->IdRegion;
        $nombre = strtoupper(trim($region->NombreRegion ?? ''));

        if (in_array($nombre, ['MÉXICO', 'MEXICO', 'ND', 'MEXICO/ND/ND'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'message' => 'La región seleccionada es parte de la información protegida del sistema y no puede ser eliminada.'
            ]);
        }

        $tieneHijosInternos = Region::where('IdRegionAsc', $id)
            ->where('IdRegion', '!=', $id)
            ->exists();

        if ($tieneHijosInternos) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'message' => 'No es posible eliminar esta región porque tiene subregiones que dependen de ella.'
            ]);
        }

        $conn = 'catcentral';
        $schema = DB::connection($conn)->getSchemaBuilder();

        if ($schema->hasTable('RelNombreRegion')) {
            $enNombreRegion = DB::connection($conn)->table('RelNombreRegion')
                ->where('IdRegion', $id)
                ->exists();

            if ($enNombreRegion) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'message' => 'No es posible eliminar la región seleccionada porque está asignada a la distribución de especies taxonómicas.'
                ]);
            }
        }

        if ($schema->hasTable('RelNombreCatalogoRegion')) {
            $enCatRegion = DB::connection($conn)->table('RelNombreCatalogoRegion')
                ->where('IdRegion', $id)
                ->exists();

            if ($enCatRegion) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'message' => 'No es posible eliminar la región seleccionada porque tiene características de taxones asociadas.'
                ]);
            }
        }

        $tablaNomComun = $schema->hasTable('RelNomNomComunRegion')
            ? 'RelNomNomComunRegion'
            : ($schema->hasTable('RelNomComunRegion') ? 'RelNomComunRegion' : null);

        if ($tablaNomComun) {
            $enNomComun = DB::connection($conn)->table($tablaNomComun)
                ->where('IdRegion', $id)
                ->exists();

            if ($enNomComun) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'message' => 'No es posible eliminar la región seleccionada porque tiene nombres comunes asociados.'
                ]);
            }
        }

        if ($schema->hasTable('RelRegionSitio')) {
            $enSitio = DB::connection($conn)->table('RelRegionSitio')
                ->where('IdRegion', $id)
                ->exists();

            if ($enSitio) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'message' => 'No es posible eliminar la región seleccionada porque tiene sitios de colecta asociados.'
                ]);
            }
        }

        if ($region->IdRegion == $region->IdRegionAsc) {
            $otroNodo = Region::where('IdRegion', '!=', $region->IdRegion)->first();
            if ($otroNodo) {
                $region->IdRegionAsc = $otroNodo->IdRegion;
                $region->save();
            } else {
                DB::statement('SET FOREIGN_KEY_CHECKS=0');
            }
        }

        try {
            $region->delete();
        } catch (\Illuminate\Database\QueryException $e) {
            if ($e->getCode() == "23000" || (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1451)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'message' => 'No es posible eliminar la región seleccionada porque se encuentra asociada a otros registros en el sistema.'
                ]);
            }
            throw $e;
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }

        return back()->with('success', 'Región eliminada correctamente.');
    }
}
