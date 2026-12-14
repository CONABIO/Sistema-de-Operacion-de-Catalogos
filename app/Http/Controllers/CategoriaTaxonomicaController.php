<?php

namespace App\Http\Controllers;

use App\Models\CategoriasTaxonomicas;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class CategoriaTaxonomicaController extends Controller
{
    private const MAX_NIVELES = 12;

    public function index()
    {
        $todosLosNodosPlanos = CategoriasTaxonomicas::query()
            ->orderBy('IdNivel1')
            ->orderBy('IdNivel2')
            ->orderBy('IdNivel3')
            ->orderBy('IdNivel4')
            ->orderBy('IdNivel5')
            ->orderBy('IdNivel6')
            ->orderBy('IdNivel7')
            ->orderBy('IdNivel8')
            ->orderBy('IdNivel9')
            ->orderBy('IdNivel10')
            ->orderBy('IdNivel11')
            ->orderBy('IdNivel12')
            ->get();


        $treeDataParaVisualizacion = $this->buildTreeFromParentId($todosLosNodosPlanos);

        return Inertia::render('Socat/Categorias/CategoriaTaxonomica', [
            'treeDataProp' => $treeDataParaVisualizacion,
            'flatTreeDataProp' => $todosLosNodosPlanos,
        ]);
    }

    public function cargaCatTax(){
        Log::info("Estoy entrando a la funcion correcta del controlador");
        $todosLosNodosPlanos = CategoriasTaxonomicas::query()
            ->orderBy('IdNivel1')
            ->orderBy('IdNivel2')
            ->orderBy('IdNivel3')
            ->orderBy('IdNivel4')
            ->orderBy('IdNivel5')
            ->orderBy('IdNivel6')
            ->orderBy('IdNivel7')
            ->orderBy('IdNivel8')
            ->orderBy('IdNivel9')
            ->orderBy('IdNivel10')
            ->orderBy('IdNivel11')
            ->orderBy('IdNivel12')
            ->get();


        $treeDataParaVisualizacion = $this->buildTreeFromParentId($todosLosNodosPlanos);
        
        return response()->json([ 'treeDataProp' => $treeDataParaVisualizacion,
                                  'flatTreeDataProp' => $todosLosNodosPlanos,]);
    }

    private function buildTreeFromParentId(Collection $nodes): array
    {
        if ($nodes->isEmpty()) {
            return [];
        }

        $tree = [];
        $nodeMap = [];
        $primaryKeyName = 'IdCategoriaTaxonomica';

        foreach ($nodes as $node) {
            $nodeArray = $node->toArray();
            $nodeArray['children'] = [];
            $nodeMap[$node->$primaryKeyName] = $nodeArray;
        }

        foreach ($nodeMap as $nodeId => &$node) {
            $parentId = $node['IdAscendente'];
            if ($parentId !== null && isset($nodeMap[$parentId])) {
                $nodeMap[$parentId]['children'][] = &$node;
            } else {
                $tree[] = &$node;
            }
        }

        unset($node);

        $sortChildren = function (&$nodes) use (&$sortChildren) {
            usort($nodes, function ($a, $b) {
                for ($i = 1; $i <= self::MAX_NIVELES; $i++) {
                    $levelKey = "IdNivel{$i}";
                    $diff = ($a[$levelKey] ?? 0) <=> ($b[$levelKey] ?? 0);
                    if ($diff !== 0) {
                        return $diff;
                    }
                }
                return 0;
            });

            foreach ($nodes as &$node) {
                if (!empty($node['children'])) {
                    $sortChildren($node['children']);
                }
            }
            unset($node);
        };

        $sortChildren($tree);

        return $tree;
    }


    public function store(Request $request)
    {

        $levelRules = [];
        for ($i = 1; $i <= self::MAX_NIVELES; $i++) {
            $levelRules["IdNivel{$i}"] = 'required|integer';
        }

        $validatedData = $request->validate(array_merge([
            'NombreCategoriaTaxonomica' => ['required', 'string', 'max:255'],
            'IdAscendente' => ['nullable', 'integer', 'exists:catcentral.CategoriaTaxonomica,IdCategoriaTaxonomica'],
        ], $levelRules));

        $validatedData['RutaIcono'] = '/storage/images/RERJvyv0qvxOR9of8BRobZjiodN2DK4euvMWNYkZ.png';

        $categoria = CategoriasTaxonomicas::create($validatedData);

        return response()->json([
            'newNowId' => $categoria->IdCategoriaTaxonomica
        ], 200);
    }

    public function update(Request $request, CategoriasTaxonomicas $categoria_taxonomica)
    {
        $validatedData = $request->validate([
            'NombreCategoriaTaxonomica' => [
                'required',
                'string',
                'max:255',
            ],
        ]);

        $categoria_taxonomica->update($validatedData);

        return response()->json([
                'success' => 'Categoría modificada con éxito.',
                'newNowId' => $categoria_taxonomica->IdCategoriaTaxonomica
        ], 200);
    }


    public function destroy(CategoriasTaxonomicas $categoria_taxonomica)
    {
        if ($categoria_taxonomica->IdCategoriaTaxonomica < 132) {
            throw ValidationException::withMessages([
                'message' => 'No es posible eliminar esta categoria taxonómica porque es parte de la información del sistema.'
            ]);
        }

        $tieneHijos = CategoriasTaxonomicas::where('IdAscendente', $categoria_taxonomica->IdCategoriaTaxonomica)->exists();
        if ($tieneHijos) {
            throw ValidationException::withMessages([
                'message' => 'No se puede eliminar porque tiene categorías dependientes (sub-niveles).'
            ]);
        }

        $tieneNombres = DB::connection('catcentral')->table('Nombre')
            ->where('IdCategoriaTaxonomica', $categoria_taxonomica->IdCategoriaTaxonomica)
            ->exists();

        if ($tieneNombres) {
            throw ValidationException::withMessages([
                'message' => 'No es posible eliminar esta categoría taxonómica porque tiene nombres asociados.'
            ]);
        }

        try {
            $categoria_taxonomica->delete();

            return response()->json([
                'success', 'Categoría eliminada con éxito.',
            ],200);    
        } catch (QueryException $e) {
            if ($e->getCode() === "23000" || (isset($e->errorInfo[1]) && $e->errorInfo[1] === 1451)) {
                throw ValidationException::withMessages([
                    'message' => 'No es posible eliminar esta categoría porque tiene nombres asociados.'
                ]);
            }
            throw $e;
        }
    }

    public function updateIcon(Request $request, CategoriasTaxonomicas $categoriaTaxonomica)
    {
        $request->validate([
            'RutaIcono' => 'nullable|string',
        ]);

        $categoriaTaxonomica->update([
            'RutaIcono' => $request->RutaIcono,
        ]);

        return response()->json([
            'success' => 'Ícono actualizado.'
        ], 200);    
    }
}
