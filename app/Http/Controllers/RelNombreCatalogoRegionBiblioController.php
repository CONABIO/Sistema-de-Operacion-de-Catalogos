<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\RelNombreCatalogoBiblio;
use App\Models\RelNombreCatalogoRegionBiblio;

class RelNombreCatalogoRegionBiblioController extends Controller
{
    private const MENSAJE_ERROR = "Asociación general (sin región) guardada";
    /**
     * CASO 1: Obtener bibliografía vinculada a una característica Y una región específica
     */
    public function obtenerBiblioCaractRegion(Request $request) {
        try {
            $bibliografias = DB::connection('catcentral')
                ->table('RelNombreCatalogoRegionBiblio as pivot')
                ->join('Bibliografia as b', 'pivot.IdBibliografia', '=', 'b.IdBibliografia')
                ->where('pivot.IdNombre', $request->query('IdNombre'))
                ->where('pivot.IdCatNombre', $request->query('IdCatNombre'))
                ->where('pivot.IdRegion', $request->query('IdRegion'))
                ->where('pivot.IdTipoDistribucion', $request->query('IdTipoDistribucion'))
                ->select('b.IdBibliografia', 'b.Autor', 'b.Anio', 'b.CitaCompleta', 'pivot.Observaciones')
                ->get();
            return response()->json($bibliografias);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * CASO 2: Obtener bibliografía vinculada SOLO a la característica (Sin región)
     * Esta consulta busca en la tabla RelNombreCatalogoBiblio (la de tu primera imagen)
     */
    public function obtenerBiblioCaractSolo(Request $request) {
        try {
            $bibliografias = DB::connection('catcentral')
                ->table('RelNombreCatalogoBiblio as pivot')
                ->join('Bibliografia as b', 'pivot.IdBibliografia', '=', 'b.IdBibliografia')
                ->where('pivot.IdNombre', $request->query('IdNombre'))
                ->where('pivot.IdCatNombre', $request->query('IdCatNombre'))
                ->select('b.IdBibliografia', 'b.Autor', 'b.Anio', 'b.CitaCompleta', 'pivot.Observaciones')
                ->get();

            return response()->json($bibliografias);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * GUARDADO 2: Asociar bibliografía SOLO a la Característica (Tabla RelNombreCatalogoBiblio)
     */
    public function asociarBiblioCaract(Request $request)
    {
        try{

            $relaciones = $request->idsCaract;
            $biblio = $request->idsBiblio;
            $idTaxon = $request->idTaxon;

            DB::connection('catcentral')->transaction(function () use (
                    $relaciones,
                    $biblio,
                    $idTaxon
                ){

                foreach($relaciones as $rel => $relAct){
                    
                    foreach($biblio as $bib =>$biblioRel){
                        if($relAct['tipo'] === "caracteristica"){
                            log::info("Es caracteristicas");
                            log::info("IdNombre: ". $idTaxon);
                            log::info("IdCatNombre: ". $relAct['id']);
                            log::info("IdBibliografia: ". $biblioRel['id']);
                            $existe = RelNombreCatalogoBiblio::where("IdNombre", $idTaxon)
                                                            ->where("IdCatNombre", $relAct['id'])
                                                            ->where("IdBibliografia", $biblioRel['id'])
                                                            ->first();  
                            if(!$existe){
                                $rel = RelNombreCatalogoBiblio::create([
                                        'IdNombre' => $idTaxon,
                                        'IdCatNombre' => $relAct['id'],
                                        'IdBibliografia' => $biblioRel['id'],
                                        'Observaciones' => $biblioRel['observacionRel']
                                    ]);
                            }else{
                                Log::info("Existe");
                                $obsNueva = trim($biblioRel['observacionRel'] ?? '');
                                $obsAct = trim($existe->Observaciones ?? '');

                                if($obsNueva !== ''){
                                    $existe -> Observaciones = $obsAct === ''
                                        ? $obsNueva
                                        : $obsAct . '; ' . $obsNueva;

                                    $existe->save();
                                }
                            }
                        }else{
                            $idCaracteristica = explode('-', $relAct['treeKey'])[1];
                            log::info("Es regiones");  
                            log::info("IdNombre: " . $idTaxon);
                            log::info("IdCatNombre: " .  $idCaracteristica);
                            log::info("IdRegion: " . $relAct['id']);
                            log::info("IdBibliografia: " . $biblioRel['id']); 
                            log::info("IdDistribucion: " . $relAct['tipDistribucion']);  
                            
                            $existe = RelNombreCatalogoRegionBiblio::where("IdNombre", $idTaxon)
                                                                ->where("IdCatNombre",  $idCaracteristica)
                                                                ->where("IdRegion", $relAct['id'])
                                                                ->where("IdTipoDistribucion", $relAct['tipDistribucion'])
                                                                ->where("IdBibliografia", $biblioRel['id'])
                                                                ->first(); 
                            if(!$existe){
                                $rel = RelNombreCatalogoRegionBiblio::create([
                                            'IdNombre' => $idTaxon,
                                            'IdCatNombre' => $idCaracteristica,
                                            'IdRegion' => $relAct['id'],
                                            'IdTipoDistribucion' => $relAct['tipDistribucion'],
                                            'Observaciones' => $biblioRel['observacionRel'],
                                            'IdBibliografia' => $biblioRel['id']
                                        ]);
                            }else{
                                Log::info("Existe region");

                                $obsNueva = trim($biblioRel['observacionRel'] ?? '');
                                $obsAct = trim($existe->Observaciones ?? '');

                                if($obsNueva !== ''){
                                    $existe -> Observaciones = $obsAct === ''
                                        ? $obsNueva
                                        : $obsAct . '; ' . $obsNueva;

                                    $existe->save();
                                }
                            }
                        }
                    }
                }
            });

            return response()->json([
                'success' => true,
                'message' => 'Bibliografías asociadas correctamente'
            ]);

        }catch (\Throwable $e) {

            Log::error("Error al asociar bibliografías", [
                'mensaje' => $e->getMessage(),
                'archivo' => $e->getFile(),
                'linea' => $e->getLine()
            ]);
        }
    }

    public function eliminarBiblioCaractSolo(Request $request)
    {
        try {
            DB::connection('catcentral')
                ->table('RelNombreCatalogoBiblio')
                ->where('IdNombre', $request->params['IdNombre'])
                ->where('IdCatNombre', $request->params['IdCatNombre'])
                ->where('IdBibliografia',$request->params['Biblio'])
                ->delete();

            return response()->json(['message' => 'Relación eliminada'], 200);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function eliminarBiblioCaractRegion(Request $request)
    {   
        try {
            DB::connection('catcentral')
                ->table('RelNombreCatalogoRegionBiblio')
                ->where('IdNombre', $request->idNombre)
                ->where('IdCatNombre', $request->idCatNombre)
                ->where('IdRegion', $request->idRegion)
                ->where('IdTipoDistribucion', $request->idTipDist)
                ->where('IdBibliografia', $request->biblio)
                ->delete();

            return response()->json(['message' => 'Relación eliminada'], 200);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function actualizaObsBiblioCaract(Request $request){       
        try {
 
            $relBiblio = RelNombreCatalogoBiblio::where('IdNombre', $request->params['idNombre'])
                                                ->where('IdCatNombre',  $request->params['idCaract'])
                                                ->where('IdBibliografia',  $request->params['Biblio'])
                                                ->update(['Observaciones' => $request->params['observaciones'],
                                                                'usuario' => $request->params['usuario'] ?? 'sistema']);

            return response()->json(['message' => self::MENSAJE_ERROR]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function actualizaObsBiblioCaractReg(Request $request){

        try {
             $relBiblio = RelNombreCatalogoRegionBiblio::where('IdNombre', $request->params['idNombre'])
                                                       ->where('IdCatNombre', $request->params['idCaract'])
                                                       ->where('IdRegion', $request->params['idRegion'])
                                                       ->where('IdTipoDistribucion', $request->params['idTipDis'])
                                                       ->where('IdBibliografia',  $request->params['Biblio'])
                                                       ->update(['Observaciones' => $request->params['observaciones'],
                                                                       'usuario' => $request->params['usuario'] ?? 'sistema']);

            return response()->json(['message' => self::MENSAJE_ERROR]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
