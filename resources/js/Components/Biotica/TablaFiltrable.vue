<script setup>
import { ref, watch, onMounted, computed, nextTick, reactive } from 'vue';
import axios from 'axios';
import { ElTable, ElTableColumn, ElPagination, ElCard, ElIcon, ElButton, ElDropdown, ElDropdownMenu, ElDropdownItem, ElInput } from 'element-plus';
import { Search, CircleClose, Management } from '@element-plus/icons-vue';
import NuevoButton from '@/Components/Biotica/NuevoButton.vue';
import EditarButton from '@/Components/Biotica/EditarButton.vue';
import EliminarButton from '@/Components/Biotica/EliminarButton.vue';
import TipoBusqueda from '@/Components/Biotica/TipoBusqueda.vue';
import BotonSalir from '@/Components/Biotica/SalirButton.vue';
import BotonTraspaso from '@/Components/Biotica/BtnTraspaso.vue';
import GuardarButton from '@/Components/Biotica/GuardarButton.vue';
import BotonRegiones from '@/Components/Biotica/BtnRegiones.vue';
import SwitchBusqueda from '@/Components/Biotica/SwitchBusqueda.vue';
import BotonNomComun from '@/Components/Biotica/BtnNomComunes.vue';
import BotonTipoDist from '@/Components/Biotica/BtnTipoDist.vue';
import usePermisos from '@/composables/usePermisos';

const { permisos } = usePermisos();

const inputsFiltro = ref({});
const datosTabla = ref([]);
const editarSelect = ref(null);
const selectedRow = ref(null);
const currentPage = ref(1);
const filtros = ref({});
const sorting = ref({ prop: null, order: null });
const tipoDeBusqueda = ref('inicia');

const props = defineProps({
    columnas: { type: Array, required: true },
    datos: { type: Array, required: true, default: [] },
    totalItems: { type: Number, required: true },
    itemsPerPage: { type: Number, default: 100 },
    endpoint: { type: String, required: false, default: "" },
    idKey: { type: String, required: false },
    botCerrar: { type: Boolean, default: false },
    mostrarTraspaso: { type: Boolean, default: false },
    mostrarNuevo: { type: Boolean, default: true },
    mostrarEditar: { type: Boolean, default: true },
    mostrarBorrar: { type: Boolean, default: true },
    mostrarGuardar: { type: Boolean, default: false },
    mostrarRegion: { type: Boolean, default: false },
    mostrarNomComun: { type: Boolean, default: false },
    mostrarTipoDist: { type: Boolean, default: false },
    rowClassName: { type: Function, default: null },
    mostrarBiblio: { type: Boolean, default: false },
    valoresOpcion: { type: Array, required: false, default: [] },
    habOpciones: { type: Boolean, default: true },
    permitirSinSeleccion: { type: Boolean, default: false },
    tipoBusquedaExterno: { type: String, default: '' },
    mostrarSwitchLocal: { type: Boolean, default: true },
    mostrarSeleccionable: { type: Boolean, default: false },
    moduloSocat: { type: String, default: '' },
    alturaTabla: {
        type: Number,
        default: 550
    },
    highlightCurrentRow: {
        type: Boolean,
        default: true
    },
    asignaTrasp: {
        type: String,
        required: false,
        default: "izq"
    },
    mostrarSalir: {
        type: Boolean,
        required: false,
        default: true
    },
    deshabilitarGuardar: { type: Boolean, default: false },
});

watch(() => props.tipoBusquedaExterno, (nuevoValor) => {
    if (nuevoValor && nuevoValor !== tipoDeBusqueda.value) {
        tipoDeBusqueda.value = nuevoValor;
    }
}, { immediate: true });

const onBiblio = () => emit('abrir-Biblio');

const handleVisibleChange = (visible, prop) => {
    if (visible) {
        nextTick(() => {
            const inputRef = inputsFiltro.value[prop];
            if (inputRef) {
                inputRef.focus();
            }
        });
    }
};

const hasPermisos = (modulo) => {
    if (!props.moduloSocat) return false;

    const permiso = permisos.find(
        item => item.NombreModulo === props.moduloSocat
    );

    return permiso?.[modulo] ?? false;
    
  };

const buscarExterno = async (columna, valor) => {
    filtros.value[columna] = valor;
    currentPage.value = 1;
    await fetchData();
};


const limpiarTodosLosFiltros = () => {
    Object.keys(filtros.value).forEach(key => {
        filtros.value[key] = '';
    });
};

const irAPagina = async (numeroPagina) => {
    currentPage.value = numeroPagina;
    await fetchData();
};

const limpiarEdicion = () => {
    editarSelect.value = null;
};


const handleRowClickInterno = (row) => {
    if (!row) return;
    if (editarSelect.value !== null) {
        const key = props.idKey || 'id';
        const idActual = String(editarSelect.value[key]);
        const idNuevo = String(row[key]);

        if (idActual !== idNuevo) {
            nextTick(() => {
                tableRefInterna.value?.setCurrentRow(editarSelect.value);
            });
            return;
        }
    }

    selectedRow.value = row;
    tableRefInterna.value?.setCurrentRow(row);
    emit('row-click', row);
};

const onEditarInterno = () => {
    if (selectedRow.value) {
        if (props.mostrarGuardar) {
            editarSelect.value = selectedRow.value;
        }
        emit('editar-item', selectedRow.value);
    }
};

const onEliminarInterno = () => {
    if (!selectedRow.value) return;

    if (selectedRow.value[props.idKey]) {
        emit('eliminar-item', selectedRow.value[props.idKey]);
    } else {
        emit('eliminar-item', selectedRow.value);
    }
};

const rowClassNameInterno = ({ row }) => {
    if (props.rowClassName) return props.rowClassName({ row });
    return '';
};


const tableRefInterna = ref(null);

const forzarFocoFilaVerde = async () => {
    await nextTick();
    setTimeout(() => {
        if (!tableRefInterna.value) return;
        const filaVerde = tableRefInterna.value.$el.querySelector('.fila-seleccionada-verde');

        if (filaVerde) {
            filaVerde.scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });
        } else {
            const filaCurrent = tableRefInterna.value.$el.querySelector('.current-row');
            if (filaCurrent) {
                filaCurrent.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
    }, 400);
};

const setFiltroExterno = (campo, valor) => {
    filtros.value[campo] = valor;
    onFiltroInput();
};

const setCurrentRow = (row) => {
    if (tableRefInterna.value?.$el) {
        tableRefInterna.value.$el
            .querySelectorAll('.fila-seleccionada-verde')
            .forEach(el => el.classList.remove('fila-seleccionada-verde'));
    }
    selectedRow.value = row;
    tableRefInterna.value?.setCurrentRow(row);
};


const clearCurrentRow = () => {
    if (tableRefInterna.value?.$el) {
        tableRefInterna.value.$el
            .querySelectorAll('.fila-seleccionada-verde')
            .forEach(el => el.classList.remove('fila-seleccionada-verde'));
    }
    selectedRow.value = null;
    editarSelect.value = null;
    tableRefInterna.value?.setCurrentRow(null);
    emit('row-click', null);
};

const emit = defineEmits([
    'update:datos',
    'update:totalItems',
    'editar-item',
    'eliminar-item',
    'nuevo-item',
    'row-dblclick',
    'row-click',
    'traspasaBiblio',
    'traspasaSeleccionado',
    'cerrar',
    'abrir-Biblio',
    'guardar',
    'lista-Actual',
    'abrirNomComun',
    'abrirTipoDist',
    'selection-change', // NUEVO
]);


watch(() => props.columnas, (nuevasColumnas) => {
    const nuevosFiltros = {};
    if (nuevasColumnas) {
        nuevasColumnas.forEach(col => {
            if (col.filtrable) {
                nuevosFiltros[col.prop] = '';
            }
        });
    }
    filtros.value = nuevosFiltros;
}, { immediate: true, deep: true });

watch(tipoDeBusqueda, () => {
    onFiltroInput();
});

watch(
    () => props.datos,
    (newDatos) => {
        if (!newDatos || newDatos.length === 0) {
            datosTabla.value = [];
            selectedRow.value = null;
            return;
        }
        datosTabla.value = newDatos;
        nextTick(() => {
            const currentSelectedId = selectedRow.value ? selectedRow.value[props.idKey] : null;
            const coincidencia = newDatos.find(r => String(r[props.idKey]) === String(currentSelectedId));

            if (coincidencia) {
                selectedRow.value = coincidencia;
                tableRefInterna.value?.setCurrentRow(coincidencia);
            }
        });
    },
    { immediate: true, deep: true }
);

const onExpandChange = (row) => {
    selectedRow.value = row
    tableRefInterna.value?.setCurrentRow(row)
    emit('row-click', row)
}


const accionModal = computed(() => {
    return props.botCerrar ? "cerrar" : "salida"
}
);

const paginatedDatos = computed(() => {
    if (props.endpoint === "") {
        const start = (currentPage.value - 1) * props.itemsPerPage;
        const end = start + props.itemsPerPage;
        return datosTabla.value.slice(start, end);
    } else {
        return props.datos;
    }
});

const tableKey = ref(0);

const busquedaLocal = async () => {
    if (Array.isArray(filtros.value)) {
        filtros.value.forEach(objeto => {
            if (objeto && typeof objeto === 'object') {
                Object.entries(objeto).forEach(([campo, valor]) => {

                });
            }
        });
    }
}

const Guardar = () => {
    if (props.deshabilitarGuardar) return;
    emit('guardar', 'guardar');
    editarSelect.value = null;
}

const obtenerTextoFiltro = (valor) => {
    if (valor === null || valor === undefined) {
        return '';
    }

    if (typeof valor === 'object') {
        return String(
            valor.texto ??
            valor.descripcion ??
            valor.label ??
            ''
        ).toLowerCase();
    }

    return String(valor).toLowerCase();
};

const fetchData = async () => {
    try {
        if (props.endpoint === "") {
            let resultado = [...props.datos];
            Object.keys(filtros.value).forEach(campo => {
                const valorFiltro = filtros.value[campo]?.toString().toLowerCase();
                if (valorFiltro) {
                    resultado = resultado.filter(item => {
                        //const valorItem = item[campo]?.toString().toLowerCase() || '';
                        const valorItem = obtenerTextoFiltro(item[campo]);
                        if (tipoDeBusqueda.value === 'inicia') {
                            return valorItem.startsWith(valorFiltro);
                        } else if (tipoDeBusqueda.value === 'contiene') {
                            return valorItem.includes(valorFiltro);
                        } else if (tipoDeBusqueda.value === 'termina') {
                            return valorItem.endsWith(valorFiltro);
                        }
                        return true;
                    });
                }
            });
            datosTabla.value = resultado;
            emit('update:totalItems', resultado.length);
            return;
        }
        const idPreviamenteSeleccionado = selectedRow.value ? selectedRow.value[props.idKey] : null;
        const response = await axios.get(props.endpoint, {
            params: {
                filtros: filtros.value,
                tipo_busqueda: tipoDeBusqueda.value,
                page: currentPage.value,
                perPage: props.itemsPerPage,
                sortBy: sorting.value.prop,
                sortOrder: sorting.value.order,
            }
        });

        const resultados = response.data.data || [];
        const total = response.data.total !== undefined ? response.data.total : (response.data.totalItems || 0);

        emit('update:datos', resultados);
        emit('update:totalItems', total);

        await nextTick();

        if (resultados.length > 0) {
            const coincidencia = resultados.find(r => String(r[props.idKey]) === String(idPreviamenteSeleccionado));

            if (coincidencia) {
                selectedRow.value = coincidencia;
                tableRefInterna.value?.setCurrentRow(coincidencia);
                emit('row-click', coincidencia);
            }
        }
    } catch (error) {
        console.error(`Error en fetchData:`, error);
    }
};

watch(paginatedDatos, (newPaginated) => {
    if (newPaginated && newPaginated.length > 0) {
        const currentSelectedId = selectedRow.value ? selectedRow.value[props.idKey] : null;
        const existsInPaginated = newPaginated.some(row =>
            String(row[props.idKey]) === String(currentSelectedId)
        );

        if (!existsInPaginated || !selectedRow.value) {
            nextTick(() => {
                if (!props.permitirSinSeleccion) {
                    selectedRow.value = newPaginated[0];
                    if (tableRefInterna.value) {
                        tableRefInterna.value.setCurrentRow(newPaginated[0]);
                    }
                    emit('row-click', newPaginated[0]);
                }
            });
        }
    }
}, { immediate: true });


let debounceTimer;

const onFiltroInput = () => {
    currentPage.value = 1;
    fetchData();
};

const limpiarFiltro = (campo) => {
    if (filtros.value[campo]) {
        filtros.value[campo] = '';
        currentPage.value = 1;
        fetchData();
    }
};

const handleSortChange = ({ prop, order }) => {
    sorting.value.prop = prop;
    sorting.value.order = order === 'ascending' ? 'asc' : 'desc';
    currentPage.value = 1;
    fetchData();
};

const handlePageChange = (page) => {
    currentPage.value = page;
    fetchData();
};

const cambioLista = (valor, row) => {
    emit('lista-Actual', valor);
}

const activarEdicionDesdePadre = (row) => {
    selectedRow.value = row;
    editarSelect.value = row;
};

const onEditar = (item) => emit('editar-item', item);
const onEliminar = (id) => emit('eliminar-item', id);
const onNuevo = () => emit('nuevo-item');
const onRecuperaMarcado = () => emit('traspasaBiblio');
const abrirNomCom = () => emit('abrirNomComun')
const abrirTipoDist = () => emit('abrirTipoDist')

const handleSelectionChangeInterno = (selection) => {
    emit('selection-change', selection);
};

const cerrarModal = () => {
    emit('cerrar');
};


onMounted(fetchData);

defineExpose({
    fetchData,
    forzarFocoFilaVerde,
    setFiltroExterno,
    irAPagina,
    limpiarTodosLosFiltros,
    sorting,
    selectedRow,
    setCurrentRow,
    clearCurrentRow,
    activarEdicionDesdePadre,
    buscarExterno,
    limpiarEdicion
});
</script>

<template>
    <el-card class="box-card-inner-table">
        <template #header>
            <div class="header-container" style="flex-grow: 1; margin-top: -4px; margin-bottom: -12px;">
                <div class="right">
                    <slot name="header-title">
                        <SwitchBusqueda v-if="props.mostrarSwitchLocal" v-model="tipoDeBusqueda" />
                    </slot>
                </div>
                <div class="left">
                    <div class="botonera-biotica">
                        <BotonTraspaso :icono="props.asignaTrasp" v-if="props.mostrarTraspaso && hasPermisos('Altas')"
                            @traspasa="onRecuperaMarcado" />
                        <NuevoButton @crear="onNuevo" v-if="props.mostrarNuevo && hasPermisos('Altas')" />
                        <BotonRegiones style="flex-shrink: 0; min-width: max-content;" v-if="props.mostrarRegion" />
                        <EditarButton :disabled="!selectedRow" @editar="onEditarInterno" v-if="props.mostrarEditar && hasPermisos('Cambios')" />

                        <EliminarButton :disabled="!selectedRow" @eliminar="onEliminarInterno"
                            v-if="props.mostrarBorrar && hasPermisos('Bajas')" />
                        <GuardarButton @click="Guardar" style="flex-shrink: 0; min-width: max-content;"
                            v-if="props.mostrarGuardar && hasPermisos('Cambios')" :disabled="props.deshabilitarGuardar"  />
                        <BotonSalir v-if="props.mostrarSalir" :accion="accionModal" @salir="cerrarModal" />
                        <div v-if="props.mostrarBiblio">
                            <el-tooltip class="item" effect="dark" content="Bibliografia">
                                <el-button @click="onBiblio" circle style="flex-shrink: 0;
                            background-color: #509165; color: white;">
                                    <el-icon>
                                        <Management />
                                    </el-icon>
                                </el-button>
                            </el-tooltip>
                        </div>
                        <BotonTipoDist v-if="props.mostrarTipoDist" @click="abrirTipoDist" />

                    </div>
                </div>
            </div>
        </template>
        <div class="table-responsive ">
            <el-table
                :key="tableKey"
                ref="tableRefInterna"
                style="width: 100%;"
                size="small"
                :highlight-current-row="props.highlightCurrentRow"
                :data="paginatedDatos"
                :row-key="props.idKey"
                :row-class-name="props.rowClassName || rowClassNameInterno"
                @row-click="handleRowClickInterno"
                @expand-change="onExpandChange"
                :border="true"
                :height="props.alturaTabla"
                @sort-change="handleSortChange"
                @selection-change = "handleSelectionChangeInterno">
                <slot name="expand-column"></slot>
                <el-table-column v-if = "props.mostrarSeleccionable" type="selection" width="100" />
                <el-table-column v-for="col in props.columnas" :key="col.prop" :prop="col.prop"
                    :min-width="col.minWidth || '150'" :sortable="col.sortable ? 'custom' : false"
                    :align="col.align || 'left'">
                    <template #header>
                        <div class="custom-header">
                            <span>{{ col.label }}</span>
                            <el-dropdown v-if="col.filtrable" trigger="click" :hide-on-click="false"
                                @visible-change="(visible) => handleVisibleChange(visible, col.prop)">
                                <el-button @click.stop circle size="small" class="header-filter-button"
                                    :type="filtros[col.prop] ? 'primary' : ''" style="margin-left: 10px;">
                                    <el-icon>
                                        <Search />
                                    </el-icon>
                                </el-button>
                                <template #dropdown>
                                    <el-dropdown-menu>
                                        <el-dropdown-item class="filter-dropdown-item">
                                            <div @click.stop>
                                                <el-input :ref="el => { if (el) inputsFiltro[col.prop] = el }"
                                                    v-model="filtros[col.prop]"
                                                    :placeholder="`Filtrar por ${col.label}`"
                                                    @keyup.enter="onFiltroInput" clearable @clear="onFiltroInput">
                                                </el-input>
                                            </div>
                                        </el-dropdown-item>
                                    </el-dropdown-menu>
                                </template>
                            </el-dropdown>
                        </div>
                    </template>

                    <template #default="{ row }">
                        <template v-if="col.tipo === 'imagenTexto'">
                            <div style="display: flex; align-items: center; gap: 6px;">
                                <span v-if="row[col.prop]?.svg" v-html="row[col.prop].svg"
                                    style="height: 25px; width: 25px;"></span>
                                <img v-else-if="row[col.prop]?.url" :src="row[col.prop].url" alt="icono"
                                    style="height: 25px; width: 25px;" />
                                <span>{{ row[col.prop]?.texto }}</span>
                            </div>
                        </template>

                        <template v-else-if="col.tipo === 'textarea'">
                            <el-input v-model="row[col.prop]" style="width: 100%;" :rows="2" type="textarea" readonly />
                        </template>

                        <template v-else-if="col.tipo === 'lista'">
                            <el-select v-if="row[col.prop]" v-model="row[col.prop].id" placeholder="Seleccione"
                                @change="cambioLista($event, row)" :disabled="editarSelect !== row">
                                <el-option v-for="item in valoresOpcion" :key="item.id" :label="item.descripcion"
                                    :value="item.id" />
                            </el-select>
                        </template>

                        <template v-else>
                            <span>{{ row[col.prop] }}</span>
                        </template>

                    </template>

                </el-table-column>
            </el-table>
        </div>

        <div v-if="totalItems > 0" class="pagination-container-wrapper">
            <el-pagination :current-page="currentPage" :page-size="props.itemsPerPage" :total="props.totalItems"
                @current-change="handlePageChange" layout="prev, pager, next, total" background
                class="main-pagination-style">
            </el-pagination>
        </div>
    </el-card>
</template>

<style>
.filter-dropdown-item.el-dropdown-menu__item {
    padding: 5px 10px !important;
    background-color: transparent !important;
    cursor: default !important;
}

.filter-dropdown-item.el-dropdown-menu__item:hover {
    background-color: transparent !important;
}

.el-input-group__append .el-button {
    border-radius: 0 var(--el-border-radius-base) var(--el-border-radius-base) 0;
}
</style>


<style scoped>

/* Dar suficiente altura a todos los encabezados */
:deep(.el-table th.el-table__cell) {
    height: 65px !important;
    padding: 8px 10px !important;
    vertical-align: middle !important;
}

/* Permitir que se vea todo el contenido */
:deep(th.el-table-column--selection .cell) {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 5px;
    height: auto !important;
    min-height: 42px;
    overflow: visible !important;
    line-height: normal !important;
}

/* Checkbox completo */
:deep(th.el-table-column--selection .el-checkbox) {
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 !important;
    height: 18px;
    flex-shrink: 0;
}

/* Texto completo debajo del checkbox */
:deep(th.el-table-column--selection .cell::after) {
    content: "Marcar todo";
    display: block;
    margin: 0;
    font-size: 12px;
    line-height: 18px;
    color: #606266;
    white-space: nowrap;
    flex-shrink: 0;
}

/* Cambiar texto cuando todos estén marcados */
:deep(th.el-table-column--selection:has(.el-checkbox.is-checked) .cell::after) {
    content: "Desmarcar todo";
}

/* ------------------------------------------------------------------------ */

.box-card-inner-table {
    border: 1px solid #e4e7ed !important;
    box-shadow: none !important;
    border-radius: 6px !important;
    overflow: hidden;
}

:deep(.el-card__header) {
    padding: 15px 20px !important;
    border-bottom: 1px solid #e4e7ed !important;
    background-color: #fff;
}

.header-container {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.card-header-title {
    font-weight: 500;
    color: #303133;
}

.table-responsive {
    width: auto;
    max-width: none;
    margin-top: -15px;
    margin-bottom: -15px;
    margin-left: -15px;
    margin-right: -15px;
    overflow: hidden;
    position: relative;
}

.action-buttons-container {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 10px;
}

.pagination-container-wrapper {
    display: flex;
    justify-content: flex-start;
    padding-top: 20px;
    margin-bottom: -15px;
}

:deep(.el-table) {
    border-radius: 0 !important;
    border-top: none !important;
    border-left: none !important;
    border-right: none !important;
    border-bottom: 1px solid #ebeef5 !important;
    box-shadow: none !important;
}

:deep(.el-table th.el-table__cell) {
    background-color: #fafafa !important;
    color: #606266 !important;
    font-weight: 500 !important;
    text-align: center !important;
    padding: 10px 10px !important;
    font-size: 14px !important;
    border-bottom: 1px solid #ebeef5 !important;
}

:deep(.el-table td.el-table__cell) {
    padding: 4px 10px !important;
    font-size: 14px !important;
    color: #303133;
    border-bottom: 1px solid #ebeef5 !important;
}


:deep(.main-pagination-style button),
:deep(.main-pagination-style .el-pager li) {
    background-color: #fff !important;
    border: 1px solid #dcdfe6 !important;
    border-radius: 4px !important;
    font-size: 13px !important;
    min-width: 30px !important;
    height: 30px !important;
    line-height: 28px !important;
}

:deep(.main-pagination-style .el-pager li.is-active) {
    background-color: #409eff !important;
    color: white !important;
    border-color: #409eff !important;
}

:deep(.el-table th.is-sortable .cell) {
    position: relative;
    padding-left: 20px;
}

:deep(.el-table th.is-sortable .caret-wrapper) {
    position: absolute;
    left: 2px;
    top: 50%;
    transform: translateY(-50%);
}

.custom-header {
    align-items: center;
    width: 100%;
    gap: 8px;
    margin-left: 20px;
}

.custom-header>span {
    flex-grow: 1;
    text-align: left;
}

.header-filter-button {
    flex-shrink: 0;
}

.form-actions {
    display: flex;
    justify-content: flex-end;
    margin-top: 4px;
    margin-right: 35px;
    gap: 4px;
}

.botonera-biotica {
    display: flex;
    gap: 12px;
    align-items: center;

}

.right-header-content {
    display: flex;
    justify-content: flex-end;
}

.form-actions {
    display: flex;
    gap: 30px;
    justify-content: flex-end;
    margin-bottom: 15px;
    margin-top: 4px;
    margin-right: 35px;
}

:deep(.el-table__inner-wrapper) {
    overflow-x: auto !important;
}

:deep(.el-table__body-wrapper) {
    overflow-x: auto !important;
}

:deep(.el-scrollbar__bar.is-horizontal) {
    height: 12px !important;
    opacity: 1 !important;
    background: rgba(0, 0, 0, 0.05);
    bottom: 0;
    z-index: 10;
}

:deep(.el-scrollbar__thumb) {
    background-color: #909399 !important;
    border-radius: 10px;
}

:deep(.el-table__header-wrapper) {
    overflow: hidden !important;
}


:deep(.el-table .current-row td.el-table__cell),
:deep(.el-table .fila-seleccionada-verde td.el-table__cell) {
    background-color: #ddf6dd !important;
    color: #007bff !important;
    font-weight: bold;
}

:deep(.el-table .current-row:hover > td.el-table__cell),
:deep(.el-table .fila-seleccionada-verde:hover > td.el-table__cell) {
    background-color: #ddf6dd !important;
}
</style>



