<script setup>
import { ref, h, computed, nextTick } from 'vue';
import axios from 'axios';
import { ElMessageBox, ElButton } from 'element-plus';
import LayoutCuerpo from '@/Components/Biotica/LayoutCuerpo.vue';
import TablaFiltrable from "@/Components/Biotica/TablaFiltrable.vue";
import FormGrupoTaxonomico from '@/Pages/Socat/Grupos/FormGrupoTaxonomico.vue';
import NotificacionExitoErrorModal from "@/Components/Biotica/NotificacionExitoErrorModal.vue";
import BotonAceptar from '@/Components/Biotica/BotonAceptar.vue';
import BotonCancelar from '@/Components/Biotica/BotonCancelar.vue';

const props = defineProps({
    isModal: { type: Boolean,
               required: false,
               default: false },
    datosGrupo: Object,
    traspaso: {type: Boolean,
               required:false,
               default: true
    }
});


const emit = defineEmits(['cerrar']);
const tableRowClassName = ({ row }) => {
    const idFila = row.IdGrupoSCAT;
    const idSeleccionado = selectedRowId.value;
    if (idFila == null || idSeleccionado == null) return '';
    if (String(idFila) === String(idSeleccionado)) {
        return 'fila-seleccionada-verde';
    }
    return '';
};


const irAlRegistroEspecifico = async (idEncontrado) => {
    try {
        if (tablaRef.value) {
            tablaRef.value.limpiarTodosLosFiltros();
            tablaRef.value.selectedRow = { IdGrupoSCAT: idEncontrado };
        }
        selectedRowId.value = idEncontrado;
        const currentSort = tablaRef.value?.sorting || { prop: 'GrupoSCAT', order: 'asc' };
        const resPagina = await axios.post('/grupos-taxonomicos/obtener-pagina', {
            id: idEncontrado,
            perPage: 100,
            sortBy: currentSort.prop || 'GrupoSCAT',
            sortOrder: currentSort.order || 'asc'
        });

        const paginaDestino = resPagina.data.page;

        if (tablaRef.value) {
            await tablaRef.value.irAPagina(paginaDestino);
            await nextTick();
            const fila = currentData.value.find(d => String(d.IdGrupoSCAT) === String(idEncontrado));
            if (fila) {
                selectedRowId.value = fila.IdGrupoSCAT;
                tablaRef.value.selectedRow = fila;
                setTimeout(() => {
                    tablaRef.value.forzarFocoFilaVerde();
                }, 300);
            }
        }
    } catch (err) {
        console.error("Error al ir al registro:", err);
    }
};

const selectedRowId = ref(null);

const manejarClickFila = (row) => {
    selectedRowId.value = row ? row.IdGrupoSCAT : null;
};

const asociarSeleccionado = () => {
    if (!selectedRowId.value) {
        mostrarNotificacion("Aviso", "Por favor, seleccione un grupo de la lista para asociar.", "warning");
        return;
    }
    const row = currentData.value.find(r => r.IdGrupoSCAT === selectedRowId.value);
    if (row) {
        seleccionarGrupo(row);
    }
};

const cerrarVentana = () => {
    emit('cerrar');
    window.parent.postMessage({
        type: 'cerrarModal'
    }, '*');
};

const tablaRef = ref(null);
const currentData = ref([]);
const totalItems = ref(0);
const modalVisible = ref(false);
const grupoEditado = ref(null);
const guardandoDatosServer = ref(false);

const columnasDefinidas = ref([
    { prop: 'GrupoSCAT', label: 'Nombre del grupo', minWidth: '120', sortable: true, filtrable: true, align: 'left' },
    { prop: 'GrupoAbreviado', label: 'Abreviado', minWidth: '150', sortable: true, filtrable: true, align: 'left' },
    { prop: 'GrupoSNIB', label: 'Grupo SNIB', minWidth: '150', sortable: true, filtrable: true, align: 'left' }
]);

const notificacionVisible = ref(false);
const notificacionTitulo = ref("");
const notificacionMensaje = ref("");
const notificacionTipo = ref("info");
const notificacionDuracion = ref(5000);

const mostrarNotificacion = (titulo, mensaje, tipo = "info", duracion = 5000, esHtml = false) => {
    notificacionTitulo.value = titulo;
    notificacionMensaje.value = mensaje;
    notificacionTipo.value = tipo;
    notificacionDuracion.value = duracion;
    notificacionVisible.value = true;
};



function seleccionarGrupo(row) {
    const payload = {
        id: row.IdGrupoSCAT,
        nombre: row.GrupoSCAT
    };
    window.parent.postMessage({
        type: 'grupoTaxonomicoSeleccionado',
        payload: payload
    }, '*');
}


const mostrarNotificacionError = (titulo, mensaje, tipo = "error", duracion = 5000) => {
    notificacionTitulo.value = titulo;
    notificacionMensaje.value = mensaje;
    notificacionTipo.value = tipo;
    notificacionDuracion.value = duracion;
    notificacionVisible.value = true;
};

const cerrarNotificacion = () => {
    notificacionVisible.value = false;
};

const nuevoGrupo = () => {
    grupoEditado.value = null;
    modalVisible.value = true;
};
const editarGrupo = (grupo) => {
    grupoEditado.value = { ...grupo };
    modalVisible.value = true;
};
const cerrarModal = () => {
    modalVisible.value = false;
};


const handleFormGrupoSubmited = (datosDelFormulario) => {
    cerrarModal();
    const esEdicion = grupoEditado.value !== null;
    const mensajeDuplicado = esEdicion
        ? "El grupo taxonómico que desea modificar ya existe, las modificaciones no se realizaron."
        : "El grupo taxonómico que desea ingresar ya existe.";
    const registroExistenteLocal = currentData.value.find(grupo => {
        const mismoNombre = grupo.GrupoSCAT.trim().toLowerCase() === datosDelFormulario.GrupoSCAT.trim().toLowerCase();
        return esEdicion
            ? (mismoNombre && grupo.IdGrupoSCAT !== grupoEditado.value.IdGrupoSCAT)
            : mismoNombre;
    });

    /*if (registroExistenteLocal) {
        selectedRowId.value = registroExistenteLocal.IdGrupoSCAT;
        tablaRef.value.selectedRow = registroExistenteLocal;
        tablaRef.value.forzarFocoFilaVerde();
        mostrarNotificacion("Aviso", mensajeDuplicado, "warning");
        return;
    }*/
    if (registroExistenteLocal) {

        if (esEdicion) {

            // Conservar seleccionado el registro que se está editando
            selectedRowId.value = grupoEditado.value.IdGrupoSCAT;

            const filaOriginal = currentData.value.find(
                grupo => String(grupo.IdGrupoSCAT) ===
                        String(grupoEditado.value.IdGrupoSCAT)
            );

            if (tablaRef.value && filaOriginal) {
                tablaRef.value.selectedRow = filaOriginal;
            }

        } else {

            // Si es un alta, seleccionar el registro que ya existe
            selectedRowId.value = registroExistenteLocal.IdGrupoSCAT;

            if (tablaRef.value) {
                tablaRef.value.selectedRow = registroExistenteLocal;
            }
        }

        nextTick(() => {
            tablaRef.value?.forzarFocoFilaVerde();
        });

        mostrarNotificacion("Aviso", mensajeDuplicado, "warning");

        return;
    }


    const procederConGuardado = async () => {
        try {
            guardandoDatosServer.value = true;
            const payload = {
                GrupoSCAT: datosDelFormulario.GrupoSCAT,
                GrupoAbreviado: datosDelFormulario.GrupoAbreviado,
                GrupoSNIB: datosDelFormulario.GrupoSNIB,
            };

            if (!esEdicion) {
                const response = await axios.post("/grupos-taxonomicos", payload);

                mostrarNotificacion("Ingreso", "El grupo taxonómico ha sido ingresado correctamente.", "success");

                const nuevoId = response.data.grupo?.IdGrupoSCAT;
                if (nuevoId) await irAlRegistroEspecifico(nuevoId);
            } else {
                await axios.put(`/grupos-taxonomicos/${grupoEditado.value.IdGrupoSCAT}`, payload);
                mostrarNotificacion("Modificación", "El grupo taxonómico ha sido modificado correctamente.", "success");
                if (tablaRef.value) await tablaRef.value.fetchData();
                await nextTick();
                tablaRef.value.forzarFocoFilaVerde();
            }
        } catch (error) {
            if (error.response?.status === 400 && error.response.data.idExistente) {
                /*mostrarNotificacion("Aviso", mensajeDuplicado, "warning");
                await irAlRegistroEspecifico(error.response.data.idExistente);*/
                mostrarNotificacion("Aviso", mensajeDuplicado, "warning");

                if (esEdicion) {

                    // Mantener seleccionado el registro original
                    await irAlRegistroEspecifico(grupoEditado.value.IdGrupoSCAT);

                } else {

                    // Mostrar el registro que ya existe
                    await irAlRegistroEspecifico(error.response.data.idExistente);

                }
            } else if (error.response?.status === 422) {
                const errors = error.response.data.errors;
                let errorMsg = "Error:<ul>" + Object.values(errors).flat().map(e => `<li>${e}</li>`).join("") + "</ul>";
                mostrarNotificacion("Error", errorMsg, "error", 0, true);
            } else {
                mostrarNotificacionError("Error", "No se pudo procesar la solicitud.");
            }
        } finally {
            guardandoDatosServer.value = false;
        }
    };

    if (!esEdicion) {
        procederConGuardado();
    } else {
        const mensajeConsignacion = `¿Estás seguro de guardar los cambios para el grupo seleccionado?`;
        ElMessageBox({
            title: 'Confirmar modificación',
            showConfirmButton: false,
            showCancelButton: false,
            customClass: 'message-box-diseno-limpio',
            message: h('div', { class: 'custom-message-content' }, [
                h('div', { class: 'body-content' }, [
                    h('div', { class: 'custom-warning-icon-container' }, [h('div', { class: 'custom-warning-circle' }, '!')]),
                    h('div', { class: 'text-container' }, [h('p', null, mensajeConsignacion)])
                ]),
                h('div', { class: 'footer-buttons' }, [
                    h(BotonCancelar, { onClick: () => ElMessageBox.close() }),
                    h(BotonAceptar, {
                        onClick: () => { ElMessageBox.close(); procederConGuardado(); }
                    }),
                ])
            ])
        }).catch(() => { });
    }
};




const eliminarGrupo = (IdGrupoSCAT) => {
    const grupoAEliminar = currentData.value.find(g => g.IdGrupoSCAT === IdGrupoSCAT);
    const nombreGrupoEliminado = grupoAEliminar ? `"${grupoAEliminar.GrupoSCAT}"` : 'el registro seleccionado';

    const procederConEliminacion = async () => {
        try {
            ElMessageBox.close();
            await axios.delete(`/grupos-taxonomicos/${IdGrupoSCAT}`);
            if (tablaRef.value) {
                tablaRef.value.fetchData();
            }
            mostrarNotificacion("Eliminación", `El grupo taxonómico ha sido eliminado correctamente.`, "success");
        } catch (apiError) {
            mostrarNotificacionError('Aviso', `El grupo seleccionado no se puede eliminar. Es posible que esté asociado a un taxón o a una referencia bibliográfica.`, 'error');
        }
    };

    const cancelarEliminacion = () => { ElMessageBox.close(); };

    const mensaje = `¿Está seguro de eliminar el grupo seleccionado? Esta acción no se puede revertir.`;
    ElMessageBox({
        title: 'Confirmar eliminación', showConfirmButton: false, showCancelButton: false, customClass: 'message-box-diseno-limpio',
        message: h('div', { class: 'custom-message-content' }, [
            h('div', { class: 'body-content' }, [
                h('div', { class: 'custom-warning-icon-container' }, [h('div', { class: 'custom-warning-circle' }, '!')]),
                h('div', { class: 'text-container' }, [h('p', null, mensaje)])
            ]),
            h('div', { class: 'footer-buttons' }, [
                h(BotonCancelar, { onClick: cancelarEliminacion }),
                h(BotonAceptar, { onClick: procederConEliminacion }),
            ])
        ])
    }).catch(() => { });
};
</script>

<template>
    <LayoutCuerpo v-if="!props.isModal" :usar-app-layout="false" tituloPag="Grupos Taxonómicos"
        tituloArea="Catálogo de grupos taxonómicos">
        <div class="h-full flex flex-col">
            <TablaFiltrable @row-click="manejarClickFila" @row-dblclick="seleccionarGrupo" ref="tablaRef" :moduloSocat="'MnuCatGrpTax'"
                class="flex-grow" :columnas="columnasDefinidas" v-model:datos="currentData"  :row-class-name="tableRowClassName"
                v-model:total-items="totalItems" endpoint="/busca-grupo" id-key="IdGrupoSCAT" @editar-item="editarGrupo"
                @eliminar-item="eliminarGrupo" @nuevo-item="nuevoGrupo" :highlight-current-row="true">

                <template #actions>
                    <el-button type="primary" @click="asociarSeleccionado">
                        Asociar
                    </el-button>
                </template>
                <template #expand-column>
                    <el-table-column type="expand">
                        <template #default="{ row }">
                            <div class="expand-content-detail">
                                <p><strong>IdGrupoSCAT:</strong> {{ row.IdGrupoSCAT }}</p>
                                <p><strong>FechaCaptura:</strong> {{ row.FechaCaptura }}</p>
                                <p><strong>FechaModificacion:</strong> {{ row.FechaModificacion }}</p>
                            </div>
                        </template>
                    </el-table-column>
                </template>

            </TablaFiltrable>
        </div>
    </LayoutCuerpo>


    <div v-else class="modal-view-container">
        <div class="area-title" style="background-color: #d9e1eb; color: black; border-radius: 8px; height: 60px ;">
            <h2 style="margin-top: 14px; margin-left: 20px;">Catálogo de grupos taxonómicos</h2>
        </div>
        <div class="h-full flex flex-col flex-grow">
            <TablaFiltrable @row-click="manejarClickFila" @row-dblclick="seleccionarGrupo" ref="tablaRef"
                class="flex-grow" :columnas="columnasDefinidas" v-model:datos="currentData" :moduloSocat="'MnuCatGrpTax'"
                v-model:total-items="totalItems" endpoint="/busca-grupo" id-key="IdGrupoSCAT" @editar-item="editarGrupo"
                @eliminar-item="eliminarGrupo" @nuevo-item="nuevoGrupo" :mostrarTraspaso="props.traspaso"
                @traspasaBiblio="asociarSeleccionado" :botCerrar="props.isModal"
                @cerrar="cerrarVentana" :highlight-current-row="true" />
        </div>
    </div>

    <FormGrupoTaxonomico :visible="modalVisible" :gpoTaxEdit="grupoEditado" :accion="grupoEditado ? 'editar' : 'crear'"
        @cerrar="cerrarModal" @formSubmited="handleFormGrupoSubmited" />

    <Teleport to="body">
        <NotificacionExitoErrorModal :visible="notificacionVisible" :titulo="notificacionTitulo"
            :mensaje="notificacionMensaje" :tipo="notificacionTipo" :duracion="notificacionDuracion"
            @close="cerrarNotificacion" />
    </Teleport>
</template>

<style>
.message-box-diseno-limpio .el-message-box__header { border-bottom: none; }
.message-box-diseno-limpio .el-message-box__content { padding: 10px 20px 20px 20px; }
.custom-message-content { display: flex; flex-direction: column; }
.body-content { display: flex; align-items: center; gap: 15px; }
.text-container p { margin: 0; line-height: 1.5; color: #606266; }
.custom-warning-icon-container { flex-shrink: 0; }
.custom-warning-circle {
    width: 30px; height: 30px; border-radius: 90%;
    background-color: #F56C6C; color: white;
    display: flex; align-items: center; justify-content: center;
    font-size: 28px; font-weight: bold; line-height: 1;
}
.footer-buttons { display: flex; justify-content: flex-end; gap: 10px; margin-top: 35px; }

.el-table .current-row td.el-table__cell,
.el-table .fila-seleccionada-verde td.el-table__cell {
    background-color: #ddf6dd !important;
}

.el-table .current-row .cell,
.el-table .current-row td,
.el-table .fila-seleccionada-verde .cell,
.el-table .fila-seleccionada-verde td {
    color: #007bff !important;
    font-weight: bold;
}
</style>

<style scoped>
.expand-content-detail {
    padding: 10px 15px;
    background-color: #fdfdfd;
    font-size: 13px;
}

.modal-view-container {
    padding: 20px;
    height: 100%;
    display: flex;
    flex-direction: column;
    background-color: #fff;
}

.area-title {
    font-size: 1.25rem;
    font-weight: 600;
    color: #333;
    margin-bottom: 1rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #e2e8f0;
}

.el-table .fila-seleccionada-verde {
    --el-table-tr-bg-color: #ddf6dd !important;
}

.el-table .fila-seleccionada-verde:hover>td.el-table__cell {
    background-color: #cce8cc !important;
}

.tabla-grupos {
    --el-table-current-row-bg-color: #ddf6dd !important;
    --el-table-row-hover-bg-color: #cbf0cb !important;
}

.el-table .cell {
  word-break: break-word !important; /* Corta palabras largas de forma natural */
  line-height: 1.4 !important;
}

</style>
