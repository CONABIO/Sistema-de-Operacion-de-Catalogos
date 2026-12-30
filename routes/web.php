<?php

use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Application;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AutorTaxonController;
use App\Http\Controllers\BibliografiaController;
use App\Http\Controllers\CaracteristicasController;
use App\Http\Controllers\CategoriaTaxonomicaController;
use App\Http\Controllers\GraficasController;
use App\Http\Controllers\GrupoTaxonomicoController;
use App\Http\Controllers\NombreComunController;
use App\Http\Controllers\NombresArbolController;
use App\Http\Controllers\NombresController;
use App\Http\Controllers\ObjetoExternoController;
use App\Http\Controllers\RegionController;
use App\Http\Controllers\TipoRegionController;
use App\Http\Controllers\TipoRelacionController;
use App\Http\Controllers\TiposDistribucionController;
use App\Http\Controllers\TokenController;
use App\Http\Controllers\RelNombresController;
use App\Http\Controllers\RelNomNomComunRegionBiblioController;
use App\Http\Controllers\RelNombreCatalogoRegionBiblioController;
use App\Http\Controllers\RelNombreNomComunController;
use App\Http\Controllers\RelNombreCaracteristicasController;
use App\Http\Controllers\RelNombreRegionController;
use App\Http\Controllers\TraspasoInformacionController;
use App\Http\Controllers\RolController;
use App\Models\Mime;

const RUTA_AUTORES = '/autores';

Route::get('/', function () {
    return Inertia::render('Auth/Login', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', function () {
        return Inertia::render('Dashboard');
    })->name('dashboard');


    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/cargar-usuarios', [UserController::class, 'cargaUsuarios']);
    Route::get('/carga-perfiles', [UserController::class, 'cargaPerfiles']);
    Route::delete('/elimina-usuario', [UserController::class, 'eliminaUsuario']);
    Route::post('/actualizaUsr', [UserController::class, 'cambiaPerfil']);
    
    //Rutas definidas para Socat
    Route::get('/busca-autor', [AutorTaxonController::class, 'buscaAutor']);
    Route::get(RUTA_AUTORES, [AutorTaxonController::class, 'Index'])->name('autorTaxon.index');


    //Rutas de perfiles
    Route::prefix('administracion/permisos-perfiles')->name('permisos-perfiles.')->group(function () {
        Route::get('/', [RolController::class, 'index'])->name('index');
        Route::post('/', [RolController::class, 'store'])->name('store');
        Route::get('/{idRol}', [RolController::class, 'show'])->whereNumber('idRol')->name('show');
        Route::put('/{idRol}/datos', [RolController::class, 'updateDatos'])->whereNumber('idRol')->name('datos');
        Route::put('/{idRol}', [RolController::class, 'update'])->whereNumber('idRol')->name('update');
    });
});


Route::middleware(['auth:sanctum', 'verified'])->get('/generate-token', [TokenController::class, 'generateToken'])->name('generate.token');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get(RUTA_AUTORES, [AutorTaxonController::class, 'index'])->name('autorTaxon.index');
    Route::get('/autores/create', [AutorTaxonController::class, 'create'])->name('autores.create');
    Route::post(RUTA_AUTORES, [AutorTaxonController::class, 'store'])->name('autores.store');
    Route::get('/autores/{autor}/edit', [AutorTaxonController::class, 'edit'])->name('autores.edit');
    Route::put('/autores/{id}', [AutorTaxonController::class, 'update'])->name('autores.update');
    Route::delete('/autores/{id}', [AutorTaxonController::class, 'destroy'])->name('autores.destroy');
    Route::get('/autores/{id}/relaciones', [AutorTaxonController::class, 'relaciones'])->name('autores.relaciones');
    Route::get('busca-autoresRel', [AutorTaxonController::class, 'buscaAutoresRel']);
    Route::post('/autores/obtener-pagina', [AutorTaxonController::class, 'obtenerPaginaDeAutor']);


    Route::get('/busca-grupo', [GrupoTaxonomicoController::class, 'buscaGrupo'])->name('buscaGrupo');
    Route::get('/grupos-taxonomicos', [GrupoTaxonomicoController::class, 'index'])->name('grupoTaxonomico.index');
    Route::get('/grupos-taxonomicos/create', [GrupoTaxonomicoController::class, 'create'])->name('gruposTaxonomicos.create');
    Route::post('/grupos-taxonomicos', [GrupoTaxonomicoController::class, 'store'])->name('gruposTaxonomicos.store');
    Route::get('/grupos-taxonomicos/{grupo_taxonomico}/edit', [GrupoTaxonomicoController::class, 'edit'])->name('gruposTaxonomicos.edit');
    Route::put('/grupos-taxonomicos/{IdGrupoSCAT}', [GrupoTaxonomicoController::class, 'update'])->name('gruposTaxonomicos.update');
    Route::delete('/grupos-taxonomicos/{IdGrupoSCAT}', [GrupoTaxonomicoController::class, 'destroy'])->name('gruposTaxonomicos.destroy');
    Route::post('/grupos-taxonomicos/obtener-pagina', [GrupoTaxonomicoController::class, 'obtenerPaginaDeGrupo']);


    Route::get('/tipos-distribucion', [TiposDistribucionController::class, 'index'])->name('tiposDistribucion.index');
    Route::get('/tipos-distribucion/create', [TiposDistribucionController::class, 'create'])->name('tiposDistribucion.create');
    Route::post('/tipos-distribucion', [TiposDistribucionController::class, 'store'])->name('tiposDistribucion.store');
    Route::get('/tipos-distribucion/{IdTipoDistribucion}/edit', [TiposDistribucionController::class, 'edit'])->name('tiposDistribucion.edit');
    Route::put('/tipos-distribucion/{IdTipoDistribucion}', [TiposDistribucionController::class, 'update'])->name('tiposDistribucion.update');
    Route::delete('/tipos-distribucion/{IdTipoDistribucion}', [TiposDistribucionController::class, 'destroy'])->name('tiposDistribucion.destroy');
    Route::post('/tipos-distribucion/obtener-pagina', [TiposDistribucionController::class, 'obtenerPaginaDeTipoDistribucion']);

    Route::get('/busca-tipo-distribucion', [TiposDistribucionController::class, 'buscaTipoDistribucion'])->name('buscaTipoDistribucion');
    Route::get('/carga-tipos-distribucion', [TiposDistribucionController::class, 'cargaTiposDist']);

    Route::get('/nombres-comunes', [NombreComunController::class, 'index'])->name('nombresComunes.index');
    Route::get('/nombres-comunes/create', [NombreComunController::class, 'create'])->name('nombresComunes.create');
    Route::post('/nombres-comunes', [NombreComunController::class, 'store'])->name('nombresComunes.store');
    Route::get('/nombres-comunes/{IdNomComun}/edit', [NombreComunController::class, 'edit'])->name('nombresComunes.edit');
    Route::put('/nombres-comunes/{IdNomComun}', [NombreComunController::class, 'update'])->name('nombresComunes.update');
    Route::delete('/nombres-comunes/{IdNomComun}', [NombreComunController::class, 'destroy'])->name('nombresComunes.destroy');
    Route::post('/nombres-comunes/obtener-pagina', [NombreComunController::class, 'obtenerPaginaDeNombreComun']);

    Route::get('/busca-nombre-comun', [NombreComunController::class, 'buscaNombreComun'])->name('buscaNombreComun');

    Route::get('/cargaCatNomComun', [NombreComunController::class, 'cargaNomComun']);

    //Juan Carlos Mora cargo solo los nombres comunes por taxón
    Route::get('cargar-nomcomun-taxon/{id}', [NombreComunController::class, 'cargaNombresComunes']);

    Route::get('/arbol', [GraficasController::class, 'getData'])->name('grafica.arbol');

    Route::get('/categoria-taxonomica', [CategoriaTaxonomicaController::class, 'index'])->name('categoria-taxonomica.index');

    Route::get('/Nombre', [NombresArbolController::class, 'Index'])->name('nombreTax.index');
    Route::get('/cargar-nomArb', [NombresArbolController::class, 'fetchNomArb']);
    Route::get('/cargar-hijos-nomArb/{id}', [NombresArbolController::class, 'fetchHijos']);
    Route::get('/carga-taxon/{id}', [NombresArbolController::class, 'cargaTaxon']);

    Route::get('/valCamEstatus', [NombresArbolController::class, 'validaCambio']);
    Route::put('/mueveTaxones', [NombresArbolController::class, 'mueveTaxa']);
    Route::get('/carga-list-grp', [NombresArbolController::class, 'cargaListGrupos']);
    Route::get('/cargar-comSnib', [NombresArbolController::class, 'cargaComSnib']);
    Route::get('/carga-categ', [NombresArbolController::class, 'cargaCategorias']);
    Route::post('/nombres-store', [NombresArbolController::class, 'store']);
    Route::put('/actualiza-nombre/{id}', [NombresArbolController::class, 'update']);
    Route::put('/baja-nombre/{id}', [NombresArbolController::class, 'bajaTax']);
    Route::post('/alta-RelacionesBiblioNombre', [NombresArbolController::class, 'altaBiblioNombre']);
    Route::put('/actualiza-RelBiblioNombre', [NombresArbolController::class, 'actualizaObsNomBiblio']);
    Route::delete('/elimina-RelBiblioNombre', [NombresArbolController::class, 'eliminaRelBiblio']);
    Route::get('/actualizaReferenciasNombre', [NombresArbolController::class, 'muestraReferencias']);
    Route::get('cargar-contBusq', [NombresArbolController::class, 'cargaConteosBusq']);

    Route::get('/carga-AcumuladoSnib', [NombresArbolController::class, 'cargaComAcum']);

    Route::post('/alta-RelacionesTax', [RelNombresController::class, 'altaRelaciones']);
    Route::get('/carga-RelacionesTax', [RelNombresController::class, 'cargaRelaciones']);
    Route::delete('/elimina-RelacionesTax', [RelNombresController::class, 'destroy']);
    Route::put('/actualiza-RelacionesTax', [RelNombresController::class, 'update']);
    Route::put('/actualiza-RelBasSin', [RelNombresController::class, 'relBasSin']);
    Route::put('/actualiza-RelacionesBiblio', [RelNombresController::class, 'updRelBiblio']);
    Route::delete('/elimina-RelacionesBiblio', [RelNombresController::class, 'destroyBiblio']);
    Route::post('/alta-RelacionesBiblio', [RelNombresController::class, 'altaRelacionesBiblio']);

    Route::get('/carga-Biblio', [BibliografiaController::class, 'fetchBibliografia'])->name('biblio.fetch');
    Route::get('/busca-Biblio', [BibliografiaController::class, 'buscaBibliografia']);
    Route::put('/bibliografias/{id}', [BibliografiaController::class, 'update'])->name('bibliografias.update');
    Route::delete('/bibliografias/{bibliografia}', [BibliografiaController::class, 'destroy'])->name('bibliografias.destroy');
    Route::get('/bibliografias-api', [BibliografiaController::class, 'indexApi'])->name('bibliografias.api');
    Route::get('/bibliografiasIndex', [BibliografiaController::class, 'index'])->name('bibliografias.index');
    Route::post('/bibliografias', [BibliografiaController::class, 'store'])->name('bibliografias.store');
    Route::post('/bibliografias/obtener-pagina', [BibliografiaController::class, 'obtenerPaginaDeBiblio']);


    Route::delete('/caracteristicas-taxon/{id}', [CaracteristicasController::class, 'destroy'])
        ->name('caracteristicasTaxon.destroy');

    Route::put('/caracteristicas-taxon/{id}', [CaracteristicasController::class, 'update'])
        ->name('caracteristicasTaxon.update');

    Route::post('/caracteristicas-taxon', [CaracteristicasController::class, 'store'])
        ->name('caracteristicas-taxon.store');

    Route::get('/caracteristicas-taxon', [CaracteristicasController::class, 'index'])
        ->name('caracteristicas-taxon.index');

    Route::get('/cargar-caracteristicas',[CaracteristicasController::class, 'cargaCaracteristicas']);

    Route::get('/cargaCaracTaxon/{id}', [CaracteristicasController::class, 'cargaCaracteristicasTaxon']);

    Route::get('/cargaRegionesTaxon/{id}', [CaracteristicasController::class, 'cargaRegionesNombre']);


    Route::prefix('tipos-relacion')->name('tipos-relacion.')->group(function () {
        Route::get('/', [TipoRelacionController::class, 'index'])->name('index');
        Route::get('/cargaInicial',[TipoRelacionController::class, 'cargaTipoRelacion'])->name('carga-Inicial');
        Route::post('/', [TipoRelacionController::class, 'store'])->name('store');
        Route::put('/{tipoRelacion}', [TipoRelacionController::class, 'update'])->name('update');
        Route::delete('/{tipoRelacion}', [TipoRelacionController::class, 'destroy'])->name('destroy');
    });


    Route::prefix('tipos-region')->name('tipos-region.')->group(function () {
        Route::get('/', [TipoRegionController::class, 'index'])->name('index');
        Route::post('/', [TipoRegionController::class, 'store'])->name('store');
        Route::put('/{tipoRegion}', [TipoRegionController::class, 'update'])->name('update');
        Route::delete('/{tipoRegion}', [TipoRegionController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('regiones')->name('regiones.')->group(function () {
        Route::get('/', [RegionController::class, 'index'])->name('index');
        Route::post('/', [RegionController::class, 'store'])->name('store');
        Route::put('/{region}', [RegionController::class, 'update'])->name('update');
        Route::delete('/{region}', [RegionController::class, 'destroy'])->name('destroy');
    });
    Route::get('/carga-regiones',[RegionController::class, 'cargaRegiones']);


    Route::get('/api/bibliografias/{bibliografia}/grupos-taxonomicos', [BibliografiaController::class, 'getGruposTaxonomicos']);

    Route::post('/bibliografias/asociar-grupo', [BibliografiaController::class, 'asociarGrupo'])->name('bibliografias.asociarGrupo');

    Route::put('/bibliografias/asociar-grupo/actualizar', [BibliografiaController::class, 'actualizarAsociacion'])->name('bibliografias.asociarGrupo.actualizar');

    Route::delete('/bibliografias/asociar-grupo/eliminar', [BibliografiaController::class, 'eliminarAsociacion'])->name('bibliografias.asociarGrupo.eliminar');


    //OBJETOS EXTERNOS CRUD Y VISTA  ________________________________________________________________

    Route::get('/objetos-externos', [ObjetoExternoController::class, 'index'])
        ->name('objetos-externos.index');

    Route::get('/api/objetos-externos', [ObjetoExternoController::class, 'apiIndex'])
        ->name('api.objetos-externos.index');

    Route::post('/objetos-externos', [ObjetoExternoController::class, 'store'])
        ->name('objetos-externos.store');

    Route::put('/objetos-externos/{objetoExterno}', [ObjetoExternoController::class, 'update'])
        ->name('objetos-externos.update');

    Route::delete('/objetos-externos/{objetoExterno}', [ObjetoExternoController::class, 'destroy'])
        ->name('objetos-externos.destroy');

    Route::get('/api/mimes', function () {
        return Mime::orderBy('Extension')->get();
    });

    Route::post('/objetos-externos/obtener-pagina', [ObjetoExternoController::class, 'obtenerPaginaDeObjeto']);
    Route::get('/busca-objeto-externo', [ObjetoExternoController::class, 'buscaObjetoExterno']);


    //________________________________________________________________________________________________


    Route::post('/cargar-ascendentes', [NombresController::class, 'cargarAscendentes'])->name('nombres.cargarAscendentes');

    Route::get('/api/bibliografias/{bibliografiaId}/objetos-externos', [BibliografiaController::class, 'getObjetosExternos'])
        ->name('bibliografias.objetosExternos.get');

    Route::post('/bibliografias/asociar-objeto', [BibliografiaController::class, 'asociarObjetoExterno'])
        ->name('bibliografias.asociarObjeto');

    Route::delete('/bibliografias/eliminar-asociacion-objeto', [BibliografiaController::class, 'eliminarAsociacionObjeto'])
        ->name('bibliografias.asociarObjeto.eliminar');



    //---------------------------------------------------------
    Route::get('/cargar-tipoRel', [TipoRelacionController::class, 'inicioTipRel']);

    Route::get('/cargar-relaciones',[TipoRelacionController::class, 'cargaRelaciones']);

    Route::get('/cargaCategoriasTax', [CategoriaTaxonomicaController::class, 'cargaCatTax']);

    Route::get('categorias-taxonomicas', [CategoriaTaxonomicaController::class, 'index'])
        ->name('categorias-taxonomicas.index');

    Route::post('categorias-taxonomicas', [CategoriaTaxonomicaController::class, 'store'])
        ->name('categorias-taxonomicas.store');

    Route::put('categorias-taxonomicas/{categoria_taxonomica:IdCategoriaTaxonomica}', [CategoriaTaxonomicaController::class, 'update'])
        ->name('categorias-taxonomicas.update');

    Route::delete('categorias-taxonomicas/{categoria_taxonomica}', [CategoriaTaxonomicaController::class, 'destroy'])
        ->name('categorias-taxonomicas.destroy');

    Route::put('categorias-taxonomicas/{categoriaTaxonomica}/update-icon', [CategoriaTaxonomicaController::class, 'updateIcon'])
        ->name('categorias-taxonomicas.updateIcon');

    Route::put('/tipos-relacion/{tipo_relacion}/update-icon', [TipoRelacionController::class, 'updateIcon'])->name('tipos-relacion.updateIcon');


    Route::get('/obtener-biblio-nomcomun-region/{idNomComun}/{idRegion}/{idNombre}', [RelNomNomComunRegionBiblioController::class, 'obtenerBiblioNomComunRegion']);
    Route::post('/asociar-biblio-nomcomun-region', [RelNomNomComunRegionBiblioController::class, 'asociarBiblioNomComunRegion']);
    Route::post('/asociar-biblio-nomcomun-region-bloque', [RelNomNomComunRegionBiblioController::class, 'asociarBiblioNomComunRegionBloque']);
    Route::get('/obtener-biblio-caract-region', [RelNombreCatalogoRegionBiblioController::class, 'obtenerBiblioCaractRegion']);


    Route::get('/obtener-biblio-caract-region', [RelNombreCatalogoRegionBiblioController::class, 'obtenerBiblioCaractRegion']);
    //Route::post('/asociar-biblio-caract-region', [RelNombreCatalogoRegionBiblioController::class, 'asociarBiblioCaractRegion']);/* ************* */

    Route::get('/obtener-biblio-caract-solo', [RelNombreCatalogoRegionBiblioController::class, 'obtenerBiblioCaractSolo']);
    Route::post('/asociar-biblio-caract-bloque', [RelNombreCatalogoRegionBiblioController::class, 'asociarBiblioCaract']);

    Route::delete('/eliminar-biblio-caract-region', [RelNombreCatalogoRegionBiblioController::class, 'eliminarBiblioCaractRegion']);
    Route::post('/eliminar-biblio-nomcomun-region', [RelNomNomComunRegionBiblioController::class, 'eliminarBiblioNomComunRegion']);

    Route::post('/actualizar-obs-nomcomun-region', [RelNomNomComunRegionBiblioController::class, 'actualizarObservacion']);
    Route::put('/actualizar-obs-relacion-base', [RelNomNomComunRegionBiblioController::class, 'actualizarObsRelacionBase']);
    Route::put('/actualizar-obs-nomcomun-base', [App\Http\Controllers\RelNomNomComunRegionBiblioController::class, 'actualizarObsNomComunBase']);


    Route::post('/eliminar-biblio-caract-solo', [RelNombreCatalogoRegionBiblioController::class, 'eliminarBiblioCaractSolo']);
    Route::post('/eliminar-biblio-nomcomun-region', [RelNomNomComunRegionBiblioController::class, 'eliminarBiblioNomComunRegion']);

    Route::post('/actualizar-obs-biblio-caract', [RelNombreCatalogoRegionBiblioController::class, 'actualizaObsBiblioCaract']);
    Route::post('/actualizar-obs-biblio-caract-Reg', [RelNombreCatalogoRegionBiblioController::class, 'actualizaObsBiblioCaractReg']);

    //------------------------------------------------------------------------------------------------------------------------------------------
    //Rutas para alta y baja de relaciones de nombre comun
    Route::post('alta-relNom-Nomcomun', [RelNombreNomComunController::class, 'altaRelNomComun']);

    //Rutas para alta y bajas de relaciones de taxon a caracteristicas
    Route::post('alta-relTaxon-Caract', [RelNombreCaracteristicasController::class, 'altaRelTaxCaract']);
    Route::post('alta-relTaxon-Caract-Reg', [RelNombreCaracteristicasController::class, 'altaRelTaxCaractReg']);

    Route::put('actualiza-Caract-Taxon', [RelNombreCaracteristicasController::class, 'actCaractTaxon']);
    Route::put('actualiza-Caract-Taxon-Reg', [RelNombreCaracteristicasController::class, 'actCaractTaxonReg']);
    Route::delete('eliminar-Caract-Taxon-Reg', [RelNombreCaracteristicasController::class, 'eliminaRegCaractReg']);
    Route::delete('eliminar-Caract-Taxon', [RelNombreCaracteristicasController::class, 'eliminaRegCaract']);


    Route::delete('/eliminar-asociacion-nomcomun', [RelNomNomComunRegionBiblioController::class, 'eliminarRelacionNomComun']);


    //RUTAS DE RELACION DE TAXON CON REGION Y BIBLIOGRAFÍA
    Route::post('/alta-relNombre-Region', [RelNombreRegionController::class, 'store']);
    Route::post('/asociar-biblio-region-taxon', [RelNombreRegionController::class, 'asociarBiblio']);
    Route::delete('/eliminar-region-taxon', [RelNombreRegionController::class, 'eliminarRegionTaxon']);
    Route::get('/obtener-biblio-region-taxon/{idNombre}/{idRegion}/{idTipoDist}', [RelNombreRegionController::class, 'obtenerBiblioRegionTaxon']);

    Route::get('/obtener-pagina', [RelNombreRegionController::class, 'obtenerPagina']);



    // ASOCIAR OBJETO EXTERNO

    Route::post('/asociaciones-objetos/asociar', [BibliografiaController::class, 'asociarObjetoExterno'])
        ->name('bibliografias.asociarObjeto');

    Route::delete('/asociaciones-objetos/eliminar', [BibliografiaController::class, 'eliminarAsociacionObjeto'])
        ->name('bibliografias.asociarObjeto.eliminar');

    Route::put('/asociaciones-objetos/actualizar', [BibliografiaController::class, 'actualizarAsociacionObjeto'])
        ->name('bibliografias.asociarObjeto.actualizar');

    //Se generan las rutas para traspaso de datos del sinonimo al valido 
    Route::put('/traspaso-NombresComunes', [TraspasoInformacionController::class, 'traspasoNomCom']);
    
    Route::put('/traspaso-Regiones', [TraspasoInformacionController::class, 'traspasoRegiones']);

    Route::put('/traspaso-Caracteristicas', [TraspasoInformacionController::class, 'traspasoCaract']);

    Route::put('/traspaso-Relaciones', [TraspasoInformacionController::class, 'traspasoRelaciones']);
    
});
