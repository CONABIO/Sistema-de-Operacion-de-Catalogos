<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import LayoutCuerpo from '@/Components/Biotica/LayoutCuerpo.vue';
import { ElMessageBox } from 'element-plus';
import TablaFiltrable from '@/Components/Biotica/TablaFiltrable.vue';
import NuevoButton from '@/Components/Biotica/NuevoButton.vue';
import EditarButton from '@/Components/Biotica/EditarButton.vue';
import GuardarButton from '@/Components/Biotica/GuardarButton.vue';
import BotonAceptar from '@/Components/Biotica/BotonAceptar.vue';
import BotonCancelar from '@/Components/Biotica/BotonCancelar.vue';
import DialogGeneral from '@/Components/Biotica/DialogGeneral.vue';
import NotificacionExitoErrorModal from '@/Components/Biotica/NotificacionExitoErrorModal.vue';

const props = defineProps({
    perfiles: { type: Array, default: () => [] },
    puedeCrear: { type: Boolean, default: false },
    puedeEditar: { type: Boolean, default: false },
    rutaPermisos: { type: String, required: true },
});

const campos = ['Altas', 'Bajas', 'Cambios', 'Visible'];
const listaPerfiles = ref([...props.perfiles]);
const totalRegPerfiles = ref(listaPerfiles.value.length);
const refTablaPerfiles = ref(null);
const columnasDefinidas = ref([
    { prop: 'Perfil', label: 'Perfil', minWidth: '105', align: 'left', tipo: 'Texto', filtrable: true },
    { prop: 'Nombre_Perfil', label: 'Nombre del perfil', minWidth: '165', align: 'left', tipo: 'Texto', filtrable: true },
]);

const notificacionVisible = ref(false);
const notificacionTitulo = ref('');
const notificacionMensaje = ref('');
const notificacionTipo = ref('info');
const notificacionDuracion = ref(5000);

// El componente compartido dibuja el mensaje con v-html; escapar los
// valores procedentes de Laravel o de la base de datos antes de mostrarlos.
function mostrarNotificacion(titulo, mensaje, tipo = 'info', duracion = 5000) {
    notificacionTitulo.value = titulo;
    notificacionMensaje.value = String(mensaje ?? '')
        .replace(/&/g, '&amp;').replace(/</g, '&lt;')
        .replace(/>/g, '&gt;').replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;').replace(/\n/g, '<br>');
    notificacionTipo.value = tipo;
    notificacionDuracion.value = duracion;
    notificacionVisible.value = true;
}

function cerrarNotificacion() {
    notificacionVisible.value = false;
}
const rolActual = ref(null);
const puedeModificarRol = ref(false);
const dialogoPerfil = ref(false);
const editandoPerfil = ref(false);
const guardandoPerfil = ref(false);
const errorPerfil = ref('');
const formularioPerfil = ref({ Perfil: '', Nombre_Perfil: '', Descripcion: '' });
const filas = ref([]);
const revision = ref('');
const originales = ref(new Map());
const busqueda = ref('');
const filtroEstado = ref('todos');
const cargando = ref(false);
const guardando = ref(false);
const cambiando = ref(false);
const conflicto = ref(false);
const accesoRevocado = ref(false);
const errorCarga = ref('');

const rolSeleccionado = computed(() => listaPerfiles.value.find(p => Number(p.IdRol) === rolActual.value));
const eventosBloqueados = computed(() => cargando.value || guardando.value || cambiando.value || guardandoPerfil.value || dialogoPerfil.value);
const puedeModificar = computed(() => props.puedeEditar && puedeModificarRol.value && !accesoRevocado.value && !eventosBloqueados.value && !conflicto.value);

const normalizar = texto => String(texto ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
const tienePermisos = row => campos.some(campo => row[campo]);

const estaModificada = row => {
    const anterior = originales.value.get(row.IdModulo);
    return !!anterior && campos.some(campo => anterior[campo] !== row[campo]);
};

const modificadas = computed(() => filas.value.filter(row => !row.protegido && estaModificada(row)));

const visibles = computed(() => {
    const termino = normalizar(busqueda.value.trim());
    return filas.value.filter(row => {
        if (termino && !normalizar(row.NombreModulo + ' ' + (row.Descripcion ?? '')).includes(termino)) return false;
        return filtroEstado.value === 'todos'
            || (filtroEstado.value === 'con' && tienePermisos(row))
            || (filtroEstado.value === 'sin' && !tienePermisos(row))
            || (filtroEstado.value === 'modificados' && estaModificada(row));
    });
});

const editablesVisibles = computed(() => visibles.value.filter(row => !row.protegido && !row.administracion));
const asignados = computed(() => filas.value.filter(tienePermisos).length);

const url = id => props.rutaPermisos.replace(/\/$/, '') + '/' + encodeURIComponent(id);

function normalizarFilas(data) {
    return data.map(row => ({
        ...row,
        IdModulo: Number(row.IdModulo),
        protegido: row.protegido === true,
        administracion: row.administracion === true,
        ...Object.fromEntries(campos.map(campo => [campo, row[campo] === true])),
    }));
}

function aplicarRespuesta(data) {
    const nuevas = normalizarFilas(data.permisos ?? []);
    const rol = { ...data.rol, IdRol: Number(data.rol.IdRol) };
    const pos = listaPerfiles.value.findIndex(p => Number(p.IdRol) === rol.IdRol);
    const listaCambio = pos < 0 || ['Perfil', 'Nombre_Perfil', 'Descripcion']
        .some(campo => listaPerfiles.value[pos]?.[campo] !== rol[campo]);
    if (listaCambio) {
        const lista = [...listaPerfiles.value];
        if (pos >= 0) lista.splice(pos, 1, rol);
        else lista.push(rol);
        listaPerfiles.value = lista.sort((a, b) => String(a.Nombre_Perfil).localeCompare(String(b.Nombre_Perfil), 'es'));
        totalRegPerfiles.value = lista.length;
    }
    rolActual.value = rol.IdRol;
    puedeModificarRol.value = data.puedeModificarRol === true;
    filas.value = nuevas;
    originales.value = new Map(nuevas.map(row => [
        row.IdModulo, Object.fromEntries(campos.map(campo => [campo, row[campo]])),
    ]));
    revision.value = data.revision;
    conflicto.value = false;
    errorCarga.value = '';
}

function mensajeError(error, respaldo) {
    const datos = error.response?.data;
    const validaciones = datos?.errors ? Object.values(datos.errors).flat().join('\n') : '';
    if (error.response?.status === 403) {
        accesoRevocado.value = true;
        return 'Ya no tienes permiso para realizar esta operación. Consulta al administrador de SOCAT.';
    }
    return validaciones || datos?.message || respaldo;
}

async function cargarPerfil(id) {
    if (!id) return;
    cargando.value = true;
    errorCarga.value = '';
    try {
        const { data } = await axios.get(url(id), { headers: { Accept: 'application/json' } });
        aplicarRespuesta(data);
        filtroEstado.value = 'todos';
    } catch (error) {
        errorCarga.value = mensajeError(error, 'No fue posible consultar los permisos del perfil.');
        mostrarNotificacion('Aviso', errorCarga.value, 'error', 0);
    } finally {
        cargando.value = false;
    }
}

async function confirmarDescartar() {
    if (!modificadas.value.length) return true;
    try {
        await ElMessageBox.confirm(
            'Hay cambios sin guardar. ¿Deseas descartarlos?',
            'Cambios pendientes',
            { type: 'warning', confirmButtonText: 'Descartar cambios', cancelButtonText: 'Continuar editando' }
        );
        return true;
    } catch {
        return false;
    }
}

async function cambiarPerfil(id) {
    const nuevo = Number(id);
    if (!nuevo || nuevo === rolActual.value || eventosBloqueados.value || accesoRevocado.value) return;
    cambiando.value = true;
    try {
        if (await confirmarDescartar()) {
            await cargarPerfil(nuevo);
        }
    } finally {
        cambiando.value = false;
    }
}

async function recargar() {
    if (eventosBloqueados.value || !rolActual.value) return;
    cambiando.value = true;
    try {
        if (await confirmarDescartar()) await cargarPerfil(rolActual.value);
    } finally {
        cambiando.value = false;
    }
}

async function abrirFormularioPerfil(editar = false) {
    if (eventosBloqueados.value || accesoRevocado.value) return;
    if (editar ? !puedeModificar.value || !rolSeleccionado.value : !props.puedeCrear) return;
    cambiando.value = true;
    try {
        if (!(await confirmarDescartar())) return;
        // Al cambiar a otro perfil o editar sus datos descartamos únicamente
        // después de que el usuario lo haya autorizado.
        deshacerCambiosSinBloqueo();
        editandoPerfil.value = editar;
        formularioPerfil.value = editar
            ? { Perfil: rolSeleccionado.value.Perfil, Nombre_Perfil: rolSeleccionado.value.Nombre_Perfil, Descripcion: rolSeleccionado.value.Descripcion }
            : { Perfil: '', Nombre_Perfil: '', Descripcion: '' };
        errorPerfil.value = '';
        dialogoPerfil.value = true;
    } finally {
        cambiando.value = false;
    }
}

function deshacerCambiosSinBloqueo() {
    filas.value = filas.value.map(row => ({ ...row, ...originales.value.get(row.IdModulo) }));
    if (filtroEstado.value === 'modificados') filtroEstado.value = 'todos';
}

async function guardarDatosPerfil() {
    if (guardandoPerfil.value || accesoRevocado.value) return;
    const editar = editandoPerfil.value;
    if (editar ? !props.puedeEditar || !puedeModificarRol.value : !props.puedeCrear) return;
    const datos = Object.fromEntries(Object.entries(formularioPerfil.value).map(([k,v]) => [k, String(v ?? '').trim()]));
    if (!datos.Perfil || !datos.Nombre_Perfil || !datos.Descripcion) {
        errorPerfil.value = 'Completa todos los datos del perfil.';
        return;
    }

    guardandoPerfil.value = true;
    errorPerfil.value = '';
    try {
        const opciones = { headers: { Accept: 'application/json' } };
        console.log('Ruta de creación: ++++++', props.rutaPermisos);
        const respuesta = editar
            ? await axios.put(url(rolActual.value) + '/datos', { Nombre_Perfil: datos.Nombre_Perfil, Descripcion: datos.Descripcion, revision: revision.value }, opciones)
            : await axios.post(props.rutaPermisos, datos, opciones);
        aplicarRespuesta(respuesta.data);
        busqueda.value = '';
        filtroEstado.value = 'todos';
        dialogoPerfil.value = false;
        // La tabla compartida utiliza paginación y filtros locales. Tras
        // el alta o modificación, limpiar los filtros y enfocar su página.
        await nextTick();
        refTablaPerfiles.value?.limpiarTodosLosFiltros?.();
        const indice = listaPerfiles.value.findIndex(p => Number(p.IdRol) === rolActual.value);
        if (indice >= 0) await refTablaPerfiles.value?.irAPagina?.(Math.floor(indice / 10) + 1);
        mostrarNotificacion(editar ? 'Modificación' : 'Ingreso',
            editar ? 'Perfil actualizado correctamente.' : 'Perfil creado sin permisos. Ahora puedes configurarlos.', 'success');
    } catch (error) {
        errorPerfil.value = mensajeError(error, 'No fue posible guardar el perfil.');
        if (error.response?.status === 409) {
            conflicto.value = true;
            errorPerfil.value = 'El perfil cambió en otra sesión. Cierra este formulario y recarga.';
        }
    } finally {
        guardandoPerfil.value = false;
    }
}

function cambiarPermiso(row, campo, valor) {
    if (!puedeModificar.value || row.protegido || !campos.includes(campo)) return;
    row[campo] = valor === true;
}

function marcarColumna(campo, valor) {
    if (!puedeModificar.value || !campos.includes(campo)) return;
    // Se aplica exclusivamente al resultado visible del filtro.
    for (const row of editablesVisibles.value.slice()) {
        row[campo] = valor === true;
    }
}

function columnaCompleta(campo) {
    return editablesVisibles.value.length > 0 && editablesVisibles.value.every(row => row[campo]);
}

function columnaParcial(campo) {
    return editablesVisibles.value.some(row => row[campo]) && !columnaCompleta(campo);
}

function deshacerCambios() {
    if (eventosBloqueados.value || conflicto.value) return;
    deshacerCambiosSinBloqueo();
}

async function guardar() {
    if (!puedeModificar.value || !rolActual.value || !modificadas.value.length) return;
    // El bloqueo inicia antes del diálogo y permanece hasta que Axios termina.
    guardando.value = true;
    try {
        try {
            await ElMessageBox.confirm(
                `Vas a modificar los permisos de ${modificadas.value.length} módulo(s) del perfil "${rolSeleccionado.value?.Nombre_Perfil ?? rolActual.value}". ¿Confirmas los cambios?${modificadas.value.some(row => row.administracion) ? '\n\nTambién modificarás la autorización para administrar perfiles.' : ''}`,
                'Confirmar permisos',
                { type: 'warning', confirmButtonText: 'Guardar cambios', cancelButtonText: 'Cancelar' }
            );
        } catch { return; }

        const permisos = modificadas.value.map(row => ({
            IdModulo: row.IdModulo,
            ...Object.fromEntries(campos.map(campo => [campo, row[campo]])),
        }));
        const { data } = await axios.put(url(rolActual.value), { revision: revision.value, permisos }, {
            headers: { Accept: 'application/json' },
        });
        aplicarRespuesta(data);
        if (filtroEstado.value === 'modificados') filtroEstado.value = 'todos';
        mostrarNotificacion('Modificación', 'Permisos guardados correctamente.', 'success');
    } catch (error) {
        if (error.response?.status === 409) {
            conflicto.value = true;
            mostrarNotificacion('Aviso', 'Otra sesión cambió los permisos de este perfil. Recarga para revisar la versión actual.', 'warning', 0);
        } else {
            mostrarNotificacion('Error', mensajeError(error, 'No fue posible guardar los permisos.'), 'error', 0);
        }
    } finally {
        guardando.value = false;
    }
}

function clasePerfil({ row }) {
    // El resaltado se basa en el perfil efectivamente cargado, no en
    // el último clic (puede haber sido cancelado por cambios pendientes).
    return Number(row.IdRol) === rolActual.value ? 'fila-perfil-activo' : '';
}

function indicarFila({ row }) {
    return [estaModificada(row) ? 'fila-modificada' : '', row.protegido ? 'fila-protegida' : ''].filter(Boolean).join(' ');
}

function antesDeCerrar(event) {
    if (modificadas.value.length) {
        event.preventDefault();
        event.returnValue = '';
    }
}

let quitarEventoInertia;
onMounted(() => {
    if (props.perfiles.length) cargarPerfil(Number(props.perfiles[0].IdRol));
    window.addEventListener('beforeunload', antesDeCerrar);
    quitarEventoInertia = router.on('before', () => {
        if (!modificadas.value.length) return true;
        return window.confirm('Hay cambios de permisos sin guardar. ¿Deseas salir de esta pantalla?');
    });
});
onBeforeUnmount(() => {
    window.removeEventListener('beforeunload', antesDeCerrar);
    quitarEventoInertia?.();
});
</script>

<template>
    <LayoutCuerpo :usar-app-layout="true" titulo-pag="Perfiles" titulo-area="Administración de perfiles">
        <el-row :gutter="12" class="contenedor-perfiles">
            <el-col :xs="24" :sm="24" :md="9" :lg="8">
                <el-card class="box-card tree-card" shadow="never">
                    <template #header>
                        <div class="header-perfiles">
                            <span class="details-header-title">Catálogo de perfiles</span>

                            <div class="botonera-biotica">
                                <NuevoButton
                                    v-if="puedeCrear"
                                    toolPosicion="bottom"
                                    :habActTax="eventosBloqueados || accesoRevocado"
                                    @crear="abrirFormularioPerfil(false)"
                                />
                                <EditarButton
                                    v-if="puedeEditar"
                                    toolPosicion="bottom"
                                    :disabled="!puedeModificar || !rolSeleccionado"
                                    @editar="abrirFormularioPerfil(true)"
                                />
                            </div>
                        </div>
                    </template>

                    <!-- El componente compartido se usa tal como está.
                         La matriz de permisos de la derecha tiene sus
                         propios controles y no requiere modificarlo. -->
                    <TablaFiltrable
                        ref="refTablaPerfiles"
                        :columnas="columnasDefinidas"
                        :datos="listaPerfiles"
                        v-model:totalItems="totalRegPerfiles"
                        :id-key="'IdRol'"
                        :itemsPerPage="10"
                        :alturaTabla="360"
                        :mostrarNuevo="false"
                        :mostrarEditar="false"
                        :mostrarBorrar="false"
                        :mostrarGuardar="false"
                        :mostrarSalir="false"
                        :mostrar-switch-local="false"
                        :permitir-sin-seleccion="true"
                        :highlight-current-row="false"
                        :row-class-name="clasePerfil"
                        @row-click="fila => cambiarPerfil(fila?.IdRol)"
                    />

                    <div v-if="rolSeleccionado" class="descripcion-perfil">
                        <strong>{{ rolSeleccionado.Nombre_Perfil }}</strong>
                        <div>{{ rolSeleccionado.Descripcion }}</div>
                    </div>
                </el-card>
            </el-col>

            <el-col :xs="24" :sm="24" :md="15" :lg="16">
                <el-card class="box-card tree-card" shadow="never" v-loading="cargando">
                    <template #header>
                        <div class="header-perfiles">
                            <span class="details-header-title">
                                Permisos<span v-if="rolSeleccionado">: {{ rolSeleccionado.Nombre_Perfil }}</span>
                            </span>

                            <div class="botonera-biotica">
                                <el-button size="small" :disabled="eventosBloqueados || accesoRevocado || !rolActual"
                                    @click="recargar">Recargar</el-button>
                                <el-button size="small" :disabled="eventosBloqueados || conflicto || !modificadas.length"
                                    @click="deshacerCambios">Deshacer</el-button>
                                <GuardarButton
                                    v-if="puedeEditar"
                                    tooltip-content="Guardar permisos"
                                    :disabled="!puedeModificar || !modificadas.length"
                                    @confirmar="guardar"
                                />
                            </div>
                        </div>
                    </template>

                    <el-alert v-if="errorCarga" :title="errorCarga" type="error" :closable="false" show-icon />
                    <el-alert v-if="accesoRevocado" title="Ya no cuentas con acceso a esta operación."
                        type="warning" :closable="false" show-icon />
                    <el-alert v-if="conflicto" title="Los permisos cambiaron en otra sesión. Recarga antes de guardar."
                        type="warning" :closable="false" show-icon />

                    <el-empty v-if="!rolActual" description="Selecciona un perfil para consultar sus permisos." />

                    <template v-else>
                        <div class="filtros-permisos">
                            <el-input v-model="busqueda" placeholder="Buscar módulo o descripción" clearable
                                :disabled="eventosBloqueados" />
                            <el-select v-model="filtroEstado" :disabled="eventosBloqueados" style="width: 185px">
                                <el-option label="Todos los módulos" value="todos" />
                                <el-option label="Con permisos" value="con" />
                                <el-option label="Sin permisos" value="sin" />
                                <el-option label="Modificados" value="modificados" />
                            </el-select>
                        </div>

                        <el-table :data="visibles" row-key="IdModulo" style="width: 100%"
                            size="small" :border="true" height="420" :row-class-name="indicarFila"
                            empty-text="No se encontraron módulos">
                            <el-table-column label="Módulo" min-width="210">
                                <template #default="{ row }">
                                    <div class="nombre-modulo">{{ row.NombreModulo }}</div>
                                    <div class="descripcion-modulo">{{ row.Descripcion }}</div>
                                    <el-tag v-if="row.protegido && row.administracion" size="small" type="info">
                                        Protegido
                                    </el-tag>
                                </template>
                            </el-table-column>

                            <el-table-column v-for="campo in campos" :key="campo" :width="78" align="center">
                                <template #header>
                                    <div class="cabecera-casilla">
                                        <span>{{ campo }}</span>
                                        <el-checkbox :model-value="columnaCompleta(campo)"
                                            :indeterminate="columnaParcial(campo)"
                                            :disabled="!puedeModificar || !editablesVisibles.length"
                                            :aria-label="'Marcar ' + campo + ' en módulos filtrados'"
                                            @change="valor => marcarColumna(campo, valor)" />
                                    </div>
                                </template>
                                <template #default="{ row }">
                                    <el-checkbox :model-value="row[campo]"
                                        :disabled="!puedeModificar || row.protegido"
                                        :aria-label="campo + ' de ' + row.NombreModulo"
                                        @change="valor => cambiarPermiso(row, campo, valor)" />
                                </template>
                            </el-table-column>
                        </el-table>

                        <div class="resumen-permisos">
                            <span>{{ visibles.length }} de {{ filas.length }} módulos · {{ asignados }} con permisos</span>
                            <strong v-if="modificadas.length">{{ modificadas.length }} módulo(s) sin guardar</strong>
                            <span v-if="!puedeModificarRol">Solo consulta</span>
                        </div>
                        <p class="nota-permisos">
                            Las casillas de encabezado aplican a los módulos filtrados.
                            La administración de perfiles debe seleccionarse individualmente.
                        </p>
                    </template>
                </el-card>
            </el-col>
        </el-row>

        <DialogGeneral v-model="dialogoPerfil" :bot-cerrar="!guardandoPerfil" :press-esc="false" width="min(540px, 94vw)">
            <template #header>
                <span class="details-header-title">{{ editandoPerfil ? 'Modificar perfil' : 'Ingresar perfil' }}</span>
            </template>

            <el-form :model="formularioPerfil" label-position="top" :disabled="guardandoPerfil">
                <el-alert v-if="errorPerfil" :title="errorPerfil" type="error" :closable="false" show-icon />
                <el-form-item label="Perfil" required>
                    <el-input v-model="formularioPerfil.Perfil" maxlength="50" show-word-limit
                        :disabled="editandoPerfil" />
                </el-form-item>
                <el-form-item label="Nombre del perfil" required>
                    <el-input v-model="formularioPerfil.Nombre_Perfil" maxlength="100" show-word-limit />
                </el-form-item>
                <el-form-item label="Descripción" required>
                    <el-input v-model="formularioPerfil.Descripcion" type="textarea" :rows="3"
                        maxlength="191" show-word-limit />
                </el-form-item>
                <div class="acciones-modal-perfil">
                    <BotonCancelar :disabled="guardandoPerfil" @click="dialogoPerfil = false" />
                    <BotonAceptar :disabled="guardandoPerfil || accesoRevocado || (editandoPerfil && conflicto)"
                        @click="guardarDatosPerfil" />
                </div>
            </el-form>
        </DialogGeneral>

        <Teleport to="body">
            <NotificacionExitoErrorModal
                :visible="notificacionVisible" :titulo="notificacionTitulo"
                :mensaje="notificacionMensaje" :tipo="notificacionTipo"
                :duracion="notificacionDuracion" @close="cerrarNotificacion"
            />
        </Teleport>
    </LayoutCuerpo>
</template>

<style scoped>
.contenedor-perfiles { row-gap: 12px; }
.header-perfiles, .botonera-biotica {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}
.header-perfiles { justify-content: space-between; }
.details-header-title { font-size: 14px; font-weight: 600; }
.botonera-biotica { flex-shrink: 0; }
.descripcion-perfil { font-size: 13px; padding: 10px 3px 0; overflow-wrap: anywhere; }
.filtros-permisos { display: flex; flex-wrap: wrap; gap: 8px; margin: 8px 0; }
.filtros-permisos .el-input { flex: 1; min-width: 160px; }
.nombre-modulo { font-weight: 600; overflow-wrap: anywhere; }
.descripcion-modulo { color: var(--el-text-color-secondary); font-size: 12px; }
.cabecera-casilla { display: flex; flex-direction: column; align-items: center; }
.cabecera-casilla .el-checkbox { margin-right: 0; }
.resumen-permisos { display: flex; justify-content: space-between; gap: 8px; flex-wrap: wrap; font-size: 12px; margin-top: 8px; }
.resumen-permisos strong { color: var(--el-color-warning-dark-2); }
.nota-permisos { color: var(--el-text-color-secondary); font-size: 12px; margin-top: 8px; }
.acciones-modal-perfil { display: flex; justify-content: flex-end; gap: 10px; }
:deep(.fila-perfil-activo > td.el-table__cell) { background: var(--el-color-success-light-9) !important; }
:deep(.fila-modificada > td.el-table__cell) { background: var(--el-color-warning-light-9); }
</style>
