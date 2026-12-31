<script setup>
import { ref, h, computed, onMounted, onUnmounted, nextTick } from 'vue';
import { ElMessageBox, ElTableColumn, ElButton } from 'element-plus';
import LayoutCuerpo from '@/Components/Biotica/LayoutCuerpo.vue';
import axios from 'axios';
import TablaFiltrable from "@/Components/Biotica/TablaFiltrable.vue";
import FormBibliografia from '@/Pages/Socat/Bibliografia/FormBibliografia.vue';
import DialogGeneral from "@/Components/Biotica/DialogGeneral.vue";
import NotificacionExitoErrorModal from "@/Components/Biotica/NotificacionExitoErrorModal.vue";
import BotonAceptar from '@/Components/Biotica/BotonAceptar.vue';
import BotonCancelar from '@/Components/Biotica/BotonCancelar.vue';
import NuevoButton from '@/Components/Biotica/NuevoButton.vue';
import EditarButton from '@/Components/Biotica/EditarButton.vue';
import EliminarButton from '@/Components/Biotica/EliminarButton.vue';
import GuardarButton from '@/Components/Biotica/GuardarButton.vue';
import BotonSalir from '@/Components/Biotica/SalirButton.vue';
import ObjetoExterno from '@/Pages/Socat/ObjetosExternos/CuerpoObjetoExterno.vue';
import usePermisos from '@/composables/usePermisos';

const { permisos } = usePermisos();


const agregarObjeto = () => {
  if (!selectedBibliografia.value) {
    mostrarNotificacion("Advertencia", "Por favor, seleccione una bibliografía de la tabla principal primero.", "warning");
    return;
  }
  esModalObjetosVisible.value = true;
};

const grupoTableRef = ref(null);
const objetoTableRef = ref(null);

const selectedRowId = ref(null);

const selectedObjetoId = ref(null);
const selectedObjetoRow = ref(null);
const esModalEditarObjetoVisible = ref(false);

const observacionRel = ref('');

const objetoParaEditar = ref({
  IdBibliografia: null,
  IdObjeto: null,
  objeto: '',
  observaciones: ''
});

const tieneObjetoSeleccionado = computed(() => {
  return datosObjetos.value.length > 0 && selectedObjetoRow.value !== null;
});

const handleObjetoRowClick = (row) => {
  if (!row) return;
  const idKey = row.IdObjetoExterno ? 'IdObjetoExterno' : (row.IdObjeto ? 'IdObjeto' : 'id');
  selectedObjetoId.value = row[idKey];
  selectedObjetoRow.value = row;
  selectedGrupoId.value = null;
  selectedGrupoRow.value = null;
  if (grupoTableRef.value) {
    grupoTableRef.value.setCurrentRow(null);
  }
  if (objetoTableRef.value) {
    objetoTableRef.value.setCurrentRow(row);
  }
};

const rowObjetoClassName = ({ row }) => {
  if (!row || !selectedObjetoRow.value) return '';

  if (row === selectedObjetoRow.value) {
    return 'fila-seleccionada-verde';
  }

  const idKey = row.IdObjetoExterno ? 'IdObjetoExterno' : (row.IdObjeto ? 'IdObjeto' : 'id');
  const rowId = row[idKey];
  if (selectedObjetoId.value != null && rowId != null && String(rowId) === String(selectedObjetoId.value)) {
    return 'fila-seleccionada-verde';
  }

  return '';
};

const cerrarModalObjetos = () => {
  esModalObjetosVisible.value = false;
  if (selectedBibliografia.value) {
    handleRowClick(selectedBibliografia.value);
  }
};

const abrirModalEditarObjeto = (filaObjeto) => {
  if (!filaObjeto) return;
  const idKey = filaObjeto.IdObjetoExterno ? 'IdObjetoExterno' : (filaObjeto.IdObjeto ? 'IdObjeto' : 'id');
  objetoParaEditar.value = {
    ...filaObjeto,
    IdBibliografia: filaObjeto.IdBibliografia || selectedBibliografia.value?.IdBibliografia,
    IdObjeto: filaObjeto[idKey],
    objeto: filaObjeto.objeto,
    observaciones: filaObjeto.observaciones
  };
  esModalEditarObjetoVisible.value = true;
};

const guardarObservacionesObjeto = async () => {
  const idValue = objetoParaEditar.value?.IdObjeto || objetoParaEditar.value?.IdObjetoExterno || objetoParaEditar.value?.id;
  if (!objetoParaEditar.value?.IdBibliografia || !idValue) {
    mostrarNotificacion('Aviso', 'Faltan datos para actualizar el objeto.', 'warning');
    return;
  }

  const idObjetoEditado = idValue;
  try {
    await axios.put(route('bibliografias.asociarObjeto.actualizar'), {
      IdBibliografia: objetoParaEditar.value.IdBibliografia,
      IdObjetoExterno: idObjetoEditado,
      Observaciones: objetoParaEditar.value.observaciones
    });
    mostrarNotificacion('Modificación', 'Las observaciones han sido actualizadas exitosamente.', 'success');
    esModalEditarObjetoVisible.value = false;
    await handleRowClick(selectedBibliografia.value, null, idObjetoEditado);
  } catch (error) {
    const mensajeError = error.response?.data?.message || 'No se pudieron guardar los cambios.';
    mostrarNotificacion('Aviso', mensajeError, 'warning');
    console.error("Error al guardar observaciones del objeto:", error.response);
  }
};

const confirmarEliminacionObjeto = (filaObjeto) => {
  const idKey = filaObjeto?.IdObjetoExterno ? 'IdObjetoExterno' : (filaObjeto?.IdObjeto ? 'IdObjeto' : 'id');
  const idObjetoVal = filaObjeto?.[idKey];
  if (!idObjetoVal) {
    mostrarNotificacion('Aviso', 'Por favor, seleccione un objeto externo de la lista para poder eliminarlo.', 'warning');
    return;
  }

  if (!selectedBibliografia.value?.IdBibliografia && !filaObjeto?.IdBibliografia) {
    mostrarNotificacion('Aviso', 'Faltan datos para eliminar la asociación (bibliografía no encontrada).', 'warning');
    return;
  }

  const procederConEliminacionObjeto = async () => {
    try {
      ElMessageBox.close();

      await axios.delete(route('bibliografias.asociarObjeto.eliminar'), {
        data: {
          IdBibliografia: selectedBibliografia.value?.IdBibliografia || filaObjeto.IdBibliografia,
          IdObjetoExterno: idObjetoVal
        }
      });

      mostrarNotificacion('Eliminación', 'El objeto externo ha sido desasociado correctamente.', 'success');

      handleRowClick(selectedBibliografia.value);
      selectedObjetoId.value = null;
      selectedObjetoRow.value = null;

    } catch (error) {
      const mensajeError = error.response?.data?.message || 'No se pudo desasociar el objeto.';
      mostrarNotificacion('Aviso', mensajeError, 'warning');
    }
  };

  const mensaje = `¿Estás seguro de que quieres desasociar el objeto externo seleccionado de esta referencia bibliográfica? Esta acción no se puede revertir.`;

  ElMessageBox({
    title: "Confirmar eliminación",
    showConfirmButton: false,
    showCancelButton: false,
    customClass: "message-box-diseno-limpio",
    message: h('div', { class: 'custom-message-content' }, [
      h('div', { class: 'body-content' }, [
        h('div', { class: 'custom-warning-icon-container' }, [
          h('div', { class: 'custom-warning-circle' }, '!')
        ]),
        h('div', { class: 'text-container' }, [
          h('p', null, mensaje)
        ])
      ]),
      h('div', { class: 'footer-buttons' }, [
        h(BotonCancelar, { onClick: () => ElMessageBox.close() }),
        h(BotonAceptar, {
          texto: "Sí, Eliminar",
          onClick: procederConEliminacionObjeto
        }),
      ]),
    ]),
  }).catch(() => {
  });
};

const selectedGrupoId = ref(null);
const selectedGrupoRow = ref(null);
const tieneGrupoSeleccionado = computed(() => {
  return datosGrupos.value.length > 0 && selectedGrupoRow.value !== null;
});

const moduloSocat = ref('MnuCatBiblio');
const moduloSocatGrp = ref('RelBiblioGrp');
const moduloSocatObj = ref('RelBiblioObj');

const cerrarBiblio = async (bibliografiasSeleccionadas) => {
    console.log("Estoy entrando a la relacion para verificar si entro de verdad");
    dialogFormVisibleBiblio.value = false;

    if (!bibliografiasSeleccionadas || bibliografiasSeleccionadas.length === 0) return;
    if (!idNomComunSeleccionado.value || !idRegionSeleccionada.value) {
        alert("Por favor seleccione un nombre común y una región primero");
        return;
    }

    try {
        const response = await axios.post('/asociar-biblio-nomcomun-region', {
            IdNomComun: idNomComunSeleccionado.value,
            IdRegion: idRegionSeleccionada.value,
            idsBibliografias: bibliografiasSeleccionadas
        });

        if (response.status === 200) {
            await cargarBibliografiasRelacionadas();

        }
    } catch (error) {
        console.error("Error al asociar bibliografía:", error);
        alert("Error al guardar la asociación");
    }
};

const hasPermisos = (etiqueta, modulo) => {
    if (!etiqueta || !modulo) return false;

    const permiso = permisos.find(
      item => item.NombreModulo === etiqueta
    );

    return permiso?.[modulo] ?? false;
};

const handleGrupoRowClick = (row) => {
  if (!row) return;
  const idKey = row.IdGrupoSCAT ? 'IdGrupoSCAT' : (row.IdGrupo ? 'IdGrupo' : (row.id_grupo_scat ? 'id_grupo_scat' : 'id'));
  selectedGrupoId.value = row[idKey] ?? row.id;
  selectedGrupoRow.value = row;

  // Limpiar objeto externo
  selectedObjetoId.value = null;
  selectedObjetoRow.value = null;
  if (objetoTableRef.value) {
    objetoTableRef.value.setCurrentRow(null);
  }
  if (grupoTableRef.value) {
    grupoTableRef.value.setCurrentRow(row);
  }
};

const rowGrupoClassName = ({ row }) => {
  if (!row || !selectedGrupoRow.value) return '';

  if (row === selectedGrupoRow.value) {
    return 'fila-seleccionada-verde';
  }

  const idKey = row.IdGrupoSCAT ? 'IdGrupoSCAT' : (row.IdGrupo ? 'IdGrupo' : (row.id_grupo_scat ? 'id_grupo_scat' : 'id'));
  const rowId = row[idKey];
  if (selectedGrupoId.value != null && rowId != null && String(rowId) === String(selectedGrupoId.value)) {
    return 'fila-seleccionada-verde';
  }

  return '';
};


const agregarGrupo = () => {
  if (!selectedBibliografia.value) {
    mostrarNotificacion("Advertencia", "Por favor, seleccione una bibliografía de la tabla principal primero.", "warning");
    return;
  }
  esModalGruposVisible.value = true;
};

const manejarClickFila = (row) => {
  selectedGrupoId.value = null;
  selectedGrupoRow.value = null;
  selectedObjetoId.value = null;
  selectedObjetoRow.value = null;
  selectedRowId.value = row.IdBibliografia;
  handleRowClick(row);
};

const tableRowClassName = ({ row }) => {
  if (String(row.IdBibliografia) === String(selectedRowId.value)) {
    return 'fila-seleccionada-verde';
  }
  return '';
};

const irAlRegistroEspecifico = async (idEncontrado) => {
  try {
    if (tablaRef.value) {
      tablaRef.value.limpiarTodosLosFiltros();
    }
    const currentSort = tablaRef.value?.sorting || { prop: 'Autor', order: 'asc' };
    const resPagina = await axios.post('/bibliografias/obtener-pagina', {
      id: idEncontrado,
      perPage: 100,
      sortBy: currentSort.prop || 'Autor',
      sortOrder: currentSort.order || 'asc'
    });
    const paginaDestino = resPagina.data.page;
    if (tablaRef.value) {
      await tablaRef.value.irAPagina(paginaDestino);
      await nextTick();
      const fila = localTableData.value.find(d => String(d.IdBibliografia) === String(idEncontrado));
      if (fila) {
        selectedRowId.value = idEncontrado;
        tablaRef.value.selectedRow = fila;
        handleRowClick(fila);

        setTimeout(() => {
          tablaRef.value.forzarFocoFilaVerde();
        }, 200);
      }
    }
  } catch (err) {
    console.error("Error al redirigir:", err);
  }
};

const tablaRef = ref(null);
const localTableData = ref([]);
const total = ref(0);
const dialogFormVisible = ref(false);
const rowEdit = ref({});
const accBiblio = ref('');
const cita = ref('');
const observ = ref('');
const datosGrupos = ref([]);
const loadingGrupos = ref(false);
const esModalGruposVisible = ref(false);
const selectedBibliografia = ref(null);
const datosObjetos = ref([]);

const biblioRelacion = ref([]);

const loadingObjetos = ref(false);
const esModalObjetosVisible = ref(false);

const esModalEditarGrupoVisible = ref(false);
const grupoParaEditar = ref({
  IdBibliografia: null,
  IdGrupoSCAT: null,
  grupo: '',
  observaciones: ''
});

const emit = defineEmits(['cerrarBiblio','asociar']);

const columnasDefinidas = ref([
  { prop: "Autor", label: "Autor(es)", minWidth: 160, sortable: 'custom', filtrable: true, align: 'left' },
  { prop: "Anio", label: "Año(s)", minWidth: 150, sortable: 'custom', filtrable: true, align: 'left' },
  { prop: "TituloSubPublicacion", label: "Título de la sub publicación", minWidth: 300, sortable: 'custom', filtrable: true, align: 'left' },
  { prop: "TituloPublicacion", label: "Título de la publicación", minWidth: 250, sortable: 'custom', filtrable: true, align: 'left' },
  { prop: "EditoresCompiladores", label: "Editor(es) / compilador(es)", minWidth: 250, sortable: 'custom', filtrable: false, align: 'left' },
  { prop: "NumeroVolumenAnio", label: "Número, volumen, año, mes(es)", minWidth: 260, sortable: 'custom', filtrable: false, align: 'left' },
  { prop: "EditorialPaisPagina", label: "Editorial, país, lugar, páginas", minWidth: 300, sortable: 'custom', filtrable: false, align: 'left' },
  { prop: "ISBNISSN", label: "ISBN / ISSN / DOI", minWidth: 200, sortable: 'custom', filtrable: true, align: 'left' },
  { prop: "Observaciones", label: "Observaciones", minWidth: 200, sortable: 'custom', filtrable: true, align: 'left' }
]);

const notificacionVisible = ref(false);
const notificacionTitulo = ref("");
const notificacionMensaje = ref("");
const notificacionTipo = ref("info");
const notificacionDuracion = ref(5000);

const props = defineProps({
  isModal: {
    type: Boolean,
    default: false
  },
  traspaso: {
    type: Boolean,
    default: false
  },
  biblioAct: {
    type: Array,
     default: () => []
  }
});


const abrirModalEditar = (filaGrupo) => {
  if (!filaGrupo) return;
  grupoParaEditar.value = {
    ...filaGrupo,
    IdBibliografia: filaGrupo.IdBibliografia || selectedBibliografia.value?.IdBibliografia
  };
  esModalEditarGrupoVisible.value = true;
};

const guardarObservaciones = async () => {
  if (!grupoParaEditar.value?.IdBibliografia || !grupoParaEditar.value?.IdGrupoSCAT) {
    mostrarNotificacion('Aviso', 'Faltan datos para actualizar el grupo.', 'warning');
    return;
  }
  const idGrupoEditado = grupoParaEditar.value.IdGrupoSCAT;
  try {
    await axios.put(route('bibliografias.asociarGrupo.actualizar'), {
      IdBibliografia: grupoParaEditar.value.IdBibliografia,
      IdGrupoSCAT: idGrupoEditado,
      Observaciones: grupoParaEditar.value.observaciones
    });
    mostrarNotificacion('Modificación', 'Las observaciones han sido actualizadas exitosamente.', 'success');
    esModalEditarGrupoVisible.value = false;
    await handleRowClick(selectedBibliografia.value, idGrupoEditado, null);
  } catch (error) {
    const mensajeError = error.response?.data?.message || 'No se pudieron guardar los cambios.';
    mostrarNotificacion('Aviso', mensajeError, 'warning');
    console.error("Error al guardar observaciones:", error.response);
  }
};


const confirmarEliminacionGrupo = (filaGrupo) => {
  if (!filaGrupo?.IdBibliografia || !filaGrupo?.IdGrupoSCAT) {
    mostrarNotificacion('Aviso', 'Por favor, seleccione un grupo taxonómico de la lista para poder eliminarlo.', 'warning');
    return;
  }

  const procederConEliminacion = async () => {
    try {
      ElMessageBox.close();

      await axios.delete(route('bibliografias.asociarGrupo.eliminar'), {
        data: {
          IdBibliografia: filaGrupo.IdBibliografia,
          IdGrupoSCAT: filaGrupo.IdGrupoSCAT
        }
      });

      mostrarNotificacion('Eliminación', 'El grupo taxonómico ha sido desasociado correctamente.', 'success');

      handleRowClick(selectedBibliografia.value);
      selectedGrupoId.value = null;
      selectedGrupoRow.value = null;

    } catch (error) {
      const mensajeError = error.response?.data?.message || 'No se pudo desasociar el grupo.';
      mostrarNotificacion('Aviso', mensajeError, 'warning');
      console.error("Error al eliminar asociación:", error.response);
    }
  };

  const mensaje = `¿Estás seguro de que quieres desasociar el grupo taxonómico seleccionado de esta referencia bibliográfica? Esta acción no se puede revertir.`;

  ElMessageBox({
    title: "Confirmar eliminación",
    showConfirmButton: false,
    showCancelButton: false,
    customClass: "message-box-diseno-limpio",
    message: h('div', { class: 'custom-message-content' }, [
      h('div', { class: 'body-content' }, [
        h('div', { class: 'custom-warning-icon-container' }, [
          h('div', { class: 'custom-warning-circle' }, '!')
        ]),
        h('div', { class: 'text-container' }, [
          h('p', null, mensaje)
        ])
      ]),
      h('div', { class: 'footer-buttons' }, [
        h(BotonCancelar, { onClick: () => ElMessageBox.close() }),
        h(BotonAceptar, {
          texto: "Sí, Eliminar",
          onClick: procederConEliminacion
        }),
      ]),
    ]),
  }).catch(() => {
  });
};




const mostrarNotificacion = (titulo, mensaje, tipo = "info", duracion = 5000) => {
  notificacionTitulo.value = titulo;
  notificacionMensaje.value = mensaje;
  notificacionTipo.value = tipo;
  notificacionDuracion.value = duracion;
  notificacionVisible.value = true;
};

const mostrarNotificacionError = (titulo, mensaje, tipo = "info", duracion = 5000) => {
  notificacionTitulo.value = titulo;
  notificacionMensaje.value = mensaje;
  notificacionTipo.value = tipo;
  notificacionDuracion.value = 0;
  notificacionVisible.value = true;
};


const cerrarNotificacion = () => { notificacionVisible.value = false; };
const crear = () => {
  accBiblio.value = 'crear';
  rowEdit.value = {};
  dialogFormVisible.value = true;
};
const editar = (row) => {
  accBiblio.value = 'editar';
  rowEdit.value = { ...row };
  dialogFormVisible.value = true;
};
const cerrarDialogo = () => { dialogFormVisible.value = false; };


const handleRowClick = async (row, idGrupoASeleccionar = null, idObjetoASeleccionar = null) => {
  selectedBibliografia.value = row;
  citaCompleta(row);
  const idBibliografia = row.IdBibliografia;
  if (!idBibliografia) return;
  selectedGrupoId.value = null;
  selectedGrupoRow.value = null;
  datosGrupos.value = [];
  loadingGrupos.value = true;

  try {
    const responseGrupos = await axios.get(`/api/bibliografias/${idBibliografia}/grupos-taxonomicos`);
    datosGrupos.value = responseGrupos.data;

    if (datosGrupos.value.length > 0) {
      const idKey = datosGrupos.value[0].IdGrupoSCAT ? 'IdGrupoSCAT' : (datosGrupos.value[0].IdGrupo ? 'IdGrupo' : 'id');
      const targetGrupo = idGrupoASeleccionar
        ? datosGrupos.value.find(g => (g[idKey] ?? g.id) === idGrupoASeleccionar)
        : datosGrupos.value[0];

      await nextTick();
      const filaFinalGrupo = targetGrupo || datosGrupos.value[0];
      selectedGrupoId.value = filaFinalGrupo[idKey] ?? filaFinalGrupo.id;
      selectedGrupoRow.value = filaFinalGrupo;
      if (grupoTableRef.value) {
        grupoTableRef.value.setCurrentRow(filaFinalGrupo);
      }
    }
  } catch (error) {
    console.error("Error al cargar los grupos taxonómicos:", error);
    mostrarNotificacion("Aviso", "No se pudieron cargar los grupos taxonómicos asociados.", "warning");
  } finally {
    loadingGrupos.value = false;
  }

  selectedObjetoId.value = null;
  selectedObjetoRow.value = null;
  datosObjetos.value = [];
  loadingObjetos.value = true;

  try {
    const responseObjetos = await axios.get(route('bibliografias.objetosExternos.get', { bibliografiaId: idBibliografia }));
    datosObjetos.value = responseObjetos.data;

    if (datosObjetos.value.length > 0) {
      const idKey = datosObjetos.value[0].IdObjetoExterno ? 'IdObjetoExterno' : (datosObjetos.value[0].IdObjeto ? 'IdObjeto' : 'id');
      const targetObjeto = idObjetoASeleccionar
        ? datosObjetos.value.find(o => o[idKey] === idObjetoASeleccionar)
        : datosObjetos.value[0];

      await nextTick();
      const filaFinalObjeto = targetObjeto || datosObjetos.value[0];
      selectedObjetoId.value = filaFinalObjeto[idKey];
      selectedObjetoRow.value = filaFinalObjeto;
      if (objetoTableRef.value) {
        objetoTableRef.value.setCurrentRow(filaFinalObjeto);
      }
    }
  } catch (error) {
    console.error("Error al cargar los objetos externos:", error);
    mostrarNotificacion("Aviso", "No se pudieron cargar los objetos externos asociados.", "warning");
  } finally {
    loadingObjetos.value = false;
  }
};



const asociarObjetoDesdeModal = (objetoSeleccionado) => {
  if (!selectedBibliografia.value) {
    mostrarNotificacion("Aviso", "No hay una bibliografía seleccionada.", "warning");
    return;
  }
  const idValue = objetoSeleccionado.IdObjetoExterno || objetoSeleccionado.id_objeto_externo || objetoSeleccionado.IdObjeto || objetoSeleccionado.id;
  axios.post(route('bibliografias.asociarObjeto'), {
    IdBibliografia: selectedBibliografia.value.IdBibliografia,
    IdObjetoExterno: idValue,
    id_objeto_externo: idValue,
    IdObjeto: idValue
  })
    .then(async (response) => {
      mostrarNotificacion("Ingreso", response.data.message, "success");
      esModalObjetosVisible.value = false;
      await handleRowClick(selectedBibliografia.value);
      const nuevoId = idValue;
      const keyToFind = datosObjetos.value[0]?.IdObjetoExterno ? 'IdObjetoExterno' : (datosObjetos.value[0]?.IdObjeto ? 'IdObjeto' : 'id');
      const filaRecienAgregada = datosObjetos.value.find(o => o[keyToFind] === nuevoId);
      if (filaRecienAgregada) {
        handleObjetoRowClick(filaRecienAgregada);
      }
    })
    .catch(error => {
      const errorMessage = error.response?.data?.message || 'No se pudo asociar el objeto.';
      mostrarNotificacionError("Aviso", errorMessage, "error");
    });
};


const citaCompleta = (row) => {
  let orden = (row.OrdenCitaCompleta && row.OrdenCitaCompleta.includes('8')) ? row.OrdenCitaCompleta : (row.OrdenCitaCompleta || '') + '8';
  let citaComp = '';
  const campos = ['', 'Autor', 'Anio', 'TituloSubPublicacion', 'TituloPublicacion', 'EditoresCompiladores', 'NumeroVolumenAnio', 'EditorialPaisPagina'];
  const myArray = orden.split("");
  for (let i = 0; i < myArray.length; i++) {
    const campoActual = campos[myArray[i]];
    if (row[campoActual]) {
      citaComp += (citaComp ? ' ' : '') + row[campoActual];
    }
  }
  cita.value = citaComp;
  observ.value = row.Observaciones;
};


const cerrarModalGrupos = () => {
  esModalGruposVisible.value = false;
  if (selectedBibliografia.value) {
    handleRowClick(selectedBibliografia.value);
  }
};

const traspasaBiblio = () => {
  const id = selectedBibliografia.value.IdBibliografia;
  if (!props.biblioAct.includes(id) &&  !biblioRelacion.value.includes(id)) {
    emit('asociar', id);
    const nuevaRelacion ={
      id: id,
      observacionRel: observacionRel.value
    }
    biblioRelacion.value.push(nuevaRelacion);
    observacionRel.value = "";
    mostrarNotificacion("Aviso", "Se ha creado la relacion Taxón-Nombre común-Región-Bibliografía correctamente", "success");
  } else {
    mostrarNotificacion("Aviso", "La referencia bibliográfica ya se encuentra relacionada.", "warning");
  }
};

const cerrarModal = () => {
  if (biblioRelacion.value.length === 0) {
      emit('cerrarBiblio', []);
  } else {
      emit('cerrarBiblio', biblioRelacion.value);
  }
  biblioRelacion.value = [];
}

const handleFormSubmited = (datosDelFormulario) => {
  cerrarDialogo();
  const esEdicion = accBiblio.value === 'editar';
  const mensajeDuplicado = esEdicion
    ? "La referencia bibliográfica que desea modificar ya existe, las modificaciones no se realizaron."
    : "La referencia bibliográfica que desea ingresar ya existe.";
  const duplicadoLocal = localTableData.value.find(b =>
    b.Autor.trim().toLowerCase() === datosDelFormulario.Autor.trim().toLowerCase() &&
    b.Anio.toString() === datosDelFormulario.Anio.toString() &&
    b.TituloPublicacion.trim().toLowerCase() === datosDelFormulario.TituloPublicacion.trim().toLowerCase() &&
    (esEdicion ? b.IdBibliografia !== rowEdit.value.IdBibliografia : true)
  );

  if (duplicadoLocal) {
    selectedRowId.value = duplicadoLocal.IdBibliografia;
    tablaRef.value.selectedRow = duplicadoLocal;
    handleRowClick(duplicadoLocal);
    tablaRef.value.forzarFocoFilaVerde();
    mostrarNotificacion("Aviso", mensajeDuplicado, "warning");
    return;
  }

 const procederConGuardado = async () => {
  try {
    if (!esEdicion) {
      const response = await axios.post('/bibliografias', datosDelFormulario);
      mostrarNotificacion("Ingreso", "La referencia bibliográfica ha sido ingresada correctamente.", "success");
      const nuevoId = response.data.data?.IdBibliografia;
      if (nuevoId) await irAlRegistroEspecifico(nuevoId);
    } else {
      const idEditado = rowEdit.value.IdBibliografia;

      await axios.put(`/bibliografias/${idEditado}`, datosDelFormulario);
      mostrarNotificacion("Modificación", "La referencia bibliografica ha sido modificada correctamente.", "success");

      if (tablaRef.value) {
        await tablaRef.value.fetchData();
      }

      await nextTick();

      const filaActualizada = localTableData.value.find(d => String(d.IdBibliografia) === String(idEditado));

      if (filaActualizada) {
        selectedRowId.value = idEditado;
        if (tablaRef.value) {
          tablaRef.value.selectedRow = filaActualizada;
        }
        handleRowClick(filaActualizada);
      } else {
        selectedRowId.value = null;
        selectedBibliografia.value = null;
        cita.value = '';
        datosGrupos.value = [];
        datosObjetos.value = [];
      }
    }
  } catch (error) {
    if (error.response?.status === 400 && error.response.data.idExistente) {
      mostrarNotificacion("Aviso", mensajeDuplicado, "warning");
      await irAlRegistroEspecifico(error.response.data.idExistente);
    } else if (error.response?.status === 422) {
      let errorMsg = "Error:<ul>" + Object.values(error.response.data.errors).flat().map(e => `<li>${e}</li>`).join("") + "</ul>";
      mostrarNotificacion("Error", errorMsg, "error", 0);
    } else {
      mostrarNotificacion("Aviso", "No se pudo procesar la solicitud.", "warning");
    }
  }
 }

if (!esEdicion) {
  procederConGuardado();
} else {
  const mensajeConfirmacion = `¿Estás seguro de guardar los cambios para la referencia bibliográfica seleccionada?`;
  ElMessageBox({
    title: 'Confirmar modificación',
    showConfirmButton: false,
    showCancelButton: false,
    customClass: 'message-box-diseno-limpio',
    message: h('div', { class: 'custom-message-content' }, [
      h('div', { class: 'body-content' }, [
        h('div', { class: 'custom-warning-icon-container' }, [h('div', { class: 'custom-warning-circle' }, '!')]),
        h('div', { class: 'text-container' }, [h('p', null, mensajeConfirmacion)])
      ]),
      h('div', { class: 'footer-buttons' }, [
        h(BotonCancelar, { onClick: () => ElMessageBox.close() }),
        h(BotonAceptar, {
          onClick: () => {
            ElMessageBox.close();
            procederConGuardado();
          }
        }),
      ])
    ])
  }).catch(() => { });
}
}


const borrarDatos = (idBibliografia) => {
  const procederConEliminacion = async () => {
    try {
      ElMessageBox.close();
      await axios.delete(route('bibliografias.destroy', { bibliografia: idBibliografia }));
      selectedBibliografia.value = null;
      cita.value = '';
      datosGrupos.value = [];
      datosObjetos.value = [];
      if (tablaRef.value) {
        await tablaRef.value.fetchData();
      }
      mostrarNotificacion("Eliminación", "La referencia bibliográfica ha sido eliminada correctamente.", "success");
    } catch (apiError) {
        console.error(apiError);
        mostrarNotificacion("Aviso", apiError.response?.data?.message || 'Ocurrió un error.', "warning");
    }
  };

  const cancelarEliminacion = () => { ElMessageBox.close(); };

  const mensaje = `¿Está seguro de eliminar la referencia bibliográfica seleccionada? Esta acción no se puede revertir.`;

  ElMessageBox({
    title: 'Confirmar eliminación',
    showConfirmButton: false,
    showCancelButton: false,
    customClass: 'message-box-diseno-limpio',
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


onMounted(() => {
  const handleMessageFromIframe = (event) => {
    if (event.data && event.data.type === 'grupoTaxonomicoSeleccionado') {
      const grupoSeleccionado = event.data.payload;
      if (!selectedBibliografia.value) {
        mostrarNotificacion("Aviso", "No hay una bibliografía seleccionada.", "warning");
        return;
      }
      axios.post(route('bibliografias.asociarGrupo'), {
        IdBibliografia: selectedBibliografia.value.IdBibliografia,
        IdGrupoSCAT: grupoSeleccionado.id,
      })
        .then(async (response) => {
          mostrarNotificacion("Ingreso", response.data.message, "success");
          esModalGruposVisible.value = false;
          await handleRowClick(selectedBibliografia.value);
          const nuevoId = grupoSeleccionado.id;
          const filaRecienAgregada = datosGrupos.value.find(g => g.IdGrupoSCAT === nuevoId);
          if (filaRecienAgregada) {
            handleGrupoRowClick(filaRecienAgregada);
          }
        })
        .catch(error => {
          const errorMessage = error.response?.data?.message || 'No se pudo asociar el grupo.';
          mostrarNotificacionError("Aviso", errorMessage, "error");
        });
    }

    if (event.data && event.data.type === 'objetoExternoSeleccionado') {
      const objetoSeleccionado = event.data.payload;
      if (!selectedBibliografia.value) {
        mostrarNotificacion("Aviso", "No hay una bibliografía seleccionada.", "warning");
        return;
      }
      const idKey = objetoSeleccionado.IdObjeto ? 'IdObjeto' : (objetoSeleccionado.IdObjetoExterno ? 'IdObjetoExterno' : 'id');
      axios.post(route('bibliografias.asociarObjeto'), {
        IdBibliografia: selectedBibliografia.value.IdBibliografia,
        IdObjeto: objetoSeleccionado[idKey] || objetoSeleccionado.id,
      })
        .then(async (response) => {
          mostrarNotificacion("Ingreso", response.data.message, "success");
          esModalObjetosVisible.value = false;
          await handleRowClick(selectedBibliografia.value);
          const nuevoId = objetoSeleccionado[idKey] || objetoSeleccionado.id;
          const keyToFind = datosObjetos.value[0]?.IdObjeto ? 'IdObjeto' : (datosObjetos.value[0]?.IdObjetoExterno ? 'IdObjetoExterno' : 'id');
          const filaRecienAgregada = datosObjetos.value.find(o => o[keyToFind] === nuevoId);
          if (filaRecienAgregada) {
            handleObjetoRowClick(filaRecienAgregada);
          }
        })
        .catch(error => {
          const errorMessage = error.response?.data?.message || 'No se pudo asociar el objeto.';
          mostrarNotificacionError("Aviso", errorMessage, "error");
        });
    }

    if (event.data && event.data.type === 'cerrarModal') {
      esModalGruposVisible.value = false;
      esModalObjetosVisible.value = false;
    }
  };
  window.addEventListener('message', handleMessageFromIframe);
  onUnmounted(() => {
    window.removeEventListener('message', handleMessageFromIframe);
  });
});

</script>


<template>
  <LayoutCuerpo :usar-app-layout="false" tituloPag="Bibliografía" tituloArea="Catálogo de referencias bibliográficas">
    <div class="layout-vertical">
      <div class="seccion-tabla-completa">
        <TablaFiltrable class="flex-grow tabla-bibliografia-ancha" ref="tablaRef" :columnas="columnasDefinidas"
          v-model:datos="localTableData" v-model:total-items="total" endpoint="/bibliografias-api" :moduloSocat="moduloSocat"
          id-key="IdBibliografia" @editar-item="editar" @eliminar-item="borrarDatos" @nuevo-item="crear"
          @row-click="handleRowClick" @traspasaBiblio="traspasaBiblio" @cerrar="cerrarModal" :botCerrar="props.isModal"
          :highlight-current-row="true" :mostrarTraspaso="props.traspaso">
          <template #expand-column>
            <el-table-column type="expand">
              <template #default="{ row }">
                <div class="expand-content-detail">
                  <p><strong>IdBibliografia:</strong> {{ row.IdBibliografia }}</p>
                  <p><strong>OrdenCitaCompleta:</strong> {{ row.OrdenCitaCompleta }}</p>
                  <p><strong>FechaCaptura:</strong> {{ row.FechaCaptura }}</p>
                  <p><strong>FechaModificacion:</strong> {{ row.FechaModificacion }}</p>
                  <p><strong>IdOriginal:</strong> {{ row.IdOriginal }}</p>
                  <p><strong>Catalogo:</strong> {{ row.Catalogo }}</p>
                  <p><strong>AutorOriginal:</strong> {{ row.AutorOriginal }}</p>
                  <p><strong>usuario:</strong> {{ row.usuario }}</p>
                  <p><strong>Marca:</strong> {{ row.Marca }}</p>
                </div>
              </template>
            </el-table-column>
          </template>
        </TablaFiltrable>
        <div class="cita-container">
          <el-row :gutter="10">
            <el-col :span="12">
              <span>{{ props.traspaso ? 'Observaciones de la asociación' : 'Observaciones' }}</span>
              <el-input 
                  v-if = "!props.traspaso"
                  type="textarea" 
                  :rows="2" 
                  v-model="observ" 
                  readonly 
                  disabled 
                  resize="none"
                  placeholder="Haga clic en una fila para ver las observaciones..." />
              <el-input 
                  v-else
                  type="textarea" 
                  :rows="2" 
                  v-model="observacionRel"
                  resize="none"
                  placeholder="Observaciones de la asociación:..."/>              
            </el-col>
            <el-col :span="12">
              <span>Cita completa</span>
              <el-input type="textarea" :rows="2" v-model="cita" readonly disabled resize="none"
                placeholder="Haga clic en una fila para ver la cita completa..." />
            </el-col>
          </el-row>
        </div>
      </div>

      <div class="contenedor-widgets-inferiores">
        <div class="widget-card-inferior" v-loading="loadingGrupos">
          <div class="widget-header">
            <h3>Grupo taxonómico</h3>
            <div class="botones">
              <NuevoButton @crear="agregarGrupo" v-if="hasPermisos(moduloSocatGrp, 'Altas')"/>
              <EditarButton :disabled="!tieneGrupoSeleccionado" @editar="abrirModalEditar(selectedGrupoRow)" v-if="hasPermisos(moduloSocatGrp, 'Cambios')"/>
              <EliminarButton  @eliminar="confirmarEliminacionGrupo(selectedGrupoRow)" v-if="hasPermisos(moduloSocatGrp, 'Bajas')" />
            </div>
          </div>
          <div class="widget-table-container">
            <el-table ref="grupoTableRef" :data="datosGrupos" border style="width: 100%" :row-class-name="rowGrupoClassName" :row-key="(row) => row.IdGrupoSCAT || row.IdGrupo || row.id || row.grupo"
              @row-click="handleGrupoRowClick"
              :empty-text="!selectedBibliografia ? 'Seleccione una bibliografía' : 'Sin grupos asociados'">
              <el-table-column prop="grupo" label="Grupo taxonómico" />
              <el-table-column prop="observaciones" label="Observaciones" />
            </el-table>
          </div>
        </div>

        <div class="widget-card-inferior" v-loading="loadingObjetos">
          <div class="widget-header">
            <h3>Objeto externo</h3>
            <div class="botones">
              <NuevoButton @crear="agregarObjeto" v-if="hasPermisos(moduloSocatObj, 'Altas')" />
              <EditarButton @editar="abrirModalEditarObjeto(selectedObjetoRow)" :disabled="!tieneObjetoSeleccionado"
                            v-if="hasPermisos(moduloSocatObj, 'Cambios')"/>
              <EliminarButton @eliminar="confirmarEliminacionObjeto(selectedObjetoRow)" :disabled="!tieneObjetoSeleccionado"
                              v-if="hasPermisos(moduloSocatObj, 'Bajas')"/>
            </div>
          </div>
          <div class="widget-table-container">
            <el-table ref="objetoTableRef"  :data="datosObjetos" border style="width: 100%" :row-class-name="rowObjetoClassName" :row-key="(row) => row.IdObjetoExterno || row.IdObjeto || row.id || row.objeto"
              @row-click="handleObjetoRowClick"
              :empty-text="!selectedBibliografia ? 'Seleccione una bibliografía' : 'Sin objetos asociados'">
              <el-table-column prop="objeto" label="Objeto externo" />
              <el-table-column prop="observaciones" label="Observaciones" />
            </el-table>
          </div>
        </div>
      </div>

    </div>
  </LayoutCuerpo>

  <Teleport to="body">
    <DialogGeneral v-model="dialogFormVisible" style="width:1250px" :bot-cerrar="true" :pressEsc="true">
      <FormBibliografia v-if="dialogFormVisible" :accion="accBiblio" :biblio-edit="rowEdit" @cerrar="cerrarDialogo"
        @form-submited="handleFormSubmited" />
    </DialogGeneral>
    <NotificacionExitoErrorModal :visible="notificacionVisible" :titulo="notificacionTitulo"
      :mensaje="notificacionMensaje" :tipo="notificacionTipo" :duracion="notificacionDuracion"
      @close="cerrarNotificacion" />
    <DialogGeneral v-model="esModalGruposVisible" :bot-cerrar="true" :pressEsc="true" width="75%"
      @close="cerrarModalGrupos" :draggable="true">

      <div class="dialog-body-iframe-container"
        style="padding: 0; border: none; display: flex; flex-direction: column;">
        <iframe v-if="esModalGruposVisible" :src="route('grupoTaxonomico.index', { modal: true })" class="iframe-full">
        </iframe>
      </div>
    </DialogGeneral>
    <DialogGeneral v-model="esModalEditarGrupoVisible" :bot-cerrar="true" :press-esc="true" width="1000px">
      <div class="dialog-header">
        <h3>Modificar las observaciones de grupo taxonómico</h3>
      </div>
      <div class="header">
        <div class="form-actions">
          <GuardarButton @click="guardarObservaciones" />
          <BotonSalir accion="cerrar" @salir="esModalEditarGrupoVisible = false" />
        </div>
        <div class="dialog-body">
          <el-form label-position="top">
            <el-form-item label="Nombre del grupo">
              <el-input type="textarea" v-model="grupoParaEditar.grupo" readonly :autosize="{ minRows: 1, maxRows: 2 }"
                resize="none" class="input-solo-lectura" />
            </el-form-item>
            <el-form-item label="Observaciones">
              <el-input type="textarea" v-model="grupoParaEditar.observaciones" :autosize="{ minRows: 1, maxRows: 3 }"
                resize="none" placeholder="Añade tus observaciones aquí" maxlength="255" show-word-limit />
            </el-form-item>

          </el-form>
        </div>
      </div>
    </DialogGeneral>

    <DialogGeneral v-model="esModalObjetosVisible" :bot-cerrar="true" :pressEsc="true" width="75%"
        @close="cerrarModalObjetos" :draggable="true">
        <div class="dialog-body-iframe-container"
            style="padding: 0; border: none; display: flex; flex-direction: column;">
            <ObjetoExterno
                v-if="esModalObjetosVisible"
                :is-modal="true"
                @asociar="asociarObjetoDesdeModal"
                @cerrar="cerrarModalObjetos"
            />
        </div>
    </DialogGeneral>

    <DialogGeneral v-model="esModalEditarObjetoVisible" :bot-cerrar="true" :press-esc="true" width="1000px">
      <div class="dialog-header">
        <h3>Modificar las observaciones del objeto externo</h3>
      </div>
      <div class="header">
        <div class="form-actions">
          <GuardarButton @click="guardarObservacionesObjeto" />
          <BotonSalir accion="cerrar" @salir="esModalEditarObjetoVisible = false" />
        </div>
        <div class="dialog-body">
          <el-form label-position="top">
            <el-form-item label="Nombre del objeto">
              <el-input type="textarea" v-model="objetoParaEditar.objeto" readonly :autosize="{ minRows: 1, maxRows: 2 }"
                resize="none" class="input-solo-lectura" />
            </el-form-item>
            <el-form-item label="Observaciones">
              <el-input type="textarea" v-model="objetoParaEditar.observaciones" :autosize="{ minRows: 1, maxRows: 3 }"
                resize="none" placeholder="Añade tus observaciones aquí" maxlength="255" show-word-limit />
            </el-form-item>
          </el-form>
        </div>
      </div>
    </DialogGeneral>

  </Teleport>
</template>

<style>
.message-box-diseno-limpio .el-message-box__header {
  border-bottom: none;
}

.message-box-diseno-limpio .el-message-box__content {
  padding: 10px 20px 20px 20px;
}

.custom-message-content {
  display: flex;
  flex-direction: column;
}

.body-content {
  display: flex;
  align-items: center;
  gap: 15px;
}

.text-container p {
  margin: 0;
  line-height: 1.5;
  color: #606266;
}

.custom-warning-icon-container {
  flex-shrink: 0;
}

.custom-warning-circle {
  width: 30px;
  height: 30px;
  border-radius: 90%;
  background-color: #F56C6C;
  color: white;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 28px;
  font-weight: bold;
  line-height: 1;
}

.footer-buttons {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 35px;
}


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

.tabla-bibliografia-chica :deep(.el-table__body-wrapper) {
  max-height: 500px;
}


.columna-principal {
  display: flex;
  flex-direction: column;
  flex-grow: 1;
  min-width: 0;
}

.columna-lateral {
  display: flex;
  flex-direction: column;
  gap: 24px;
  flex-basis: 400px;
  flex-shrink: 0;
}

.widget-card {
  background-color: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  padding: 16px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
}

.widget-actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  margin-top: 16px;
}

:deep(.el-dialog .dialog-body-iframe-container) {
  height: 700px;
}


.dialog-body-iframe-container {
  flex-grow: 1;
  height: 75vh;
  display: flex;
}

.iframe-full {
  width: 100%;
  border: none;
  flex-grow: 1;
}



.dialog-footer-custom {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  padding: 10px 20px;
}


:deep(.el-table .fila-seleccionada-verde td.el-table__cell) {
  background-color: #ddf6dd !important;
  color: #000;
}


.layout-vertical {
  display: flex;
  flex-direction: column;
  gap: 0px;
  width: 100%;
  height: auto;
}

.seccion-tabla-completa {
  width: 100%;
  height: auto;
  display: flex;
  flex-direction: column;
  position: relative;
}

.tabla-bibliografia-ancha {
  width: 100%;
  margin-bottom: 0;
}

.tabla-bibliografia-ancha :deep(.el-table__body-wrapper) {
  max-height: 180px !important;
  overflow-y: auto !important;
  overflow-x: auto !important;
}

.tabla-bibliografia-ancha :deep(.el-scrollbar__bar.is-horizontal) {
  height: 12px !important;
  opacity: 1 !important;
  background: rgba(241, 241, 241, 0.9) !important;
  border-radius: 10px;
  bottom: 0 !important;
  display: block !important;
}


.tabla-bibliografia-ancha :deep(.el-scrollbar__thumb) {
  background-color: #909399 !important;
  border-radius: 10px !important;
  cursor: pointer !important;
  height: 20px !important;
}

.tabla-bibliografia-ancha :deep(.el-table__body-wrapper::-webkit-scrollbar:horizontal) {
  height: 12px !important;
}

.tabla-bibliografia-ancha :deep(.el-table__body-wrapper::-webkit-scrollbar-thumb:horizontal) {
  background-color: #909399 !important;
  border-radius: 10px !important;
  border: 2px solid #ffffff !important;
}

.tabla-bibliografia-ancha :deep(::-webkit-scrollbar-button) {
  display: none !important;
}


.tabla-bibliografia-ancha :deep(.el-table__inner-wrapper::before) {
  display: none;
}

.tabla-bibliografia-ancha :deep(.el-table__append-wrapper) {
  display: none;
}


.tabla-bibliografia-ancha :deep(.el-table) {
  display: flex;
  flex-direction: column;
  height: 240px;
}



.contenedor-widgets-inferiores {
  display: flex;
  flex-direction: row;
  gap: 15px;
  width: 100%;
  margin-top: 5px;
}

.widget-card-inferior {
  flex: 1;
  background-color: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  padding: 10px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
  min-width: 0;
}

.widget-table-container {
  max-height: 120px;
  overflow-y: auto;
}


.widget-table-container :deep(.el-table__body tr:hover > td) {
  background-color: transparent !important;
}

.widget-table-container :deep(.el-table__body tr.fila-seleccionada-verde:hover > td) {
  background-color: #ddf6dd !important;
}

.widget-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 6px;
  border-bottom: 1px solid #f0f0f0;
  padding-bottom: 6px;
}

.widget-header h3 {
  font-size: 14px;
  font-weight: 600;
  margin: 0;
}

.botones {
  display: flex;
  gap: 10px;
  align-items: center;
  margin-right: 30px;
}

.cita-container {
  margin-top: 5px;
  margin-bottom: 5px;
}

.cita-container :deep(.el-textarea__inner) {
  font-size: 12px;
  padding: 6px 10px;
}

:deep(.el-dialog__body) {
  padding: 0 !important;
  display: flex;
  flex-direction: column;
  background-color: transparent !important;
  height: 100%;
}

.dialog-header {
  background-color: #f5f5f5;
  padding: 20px 24px;
  border-bottom: 1px solid #e4e7ed;
  text-align: left;
  border-radius: 10px;
  margin-bottom: 10px;
}

.dialog-header h3 {
  margin: 0;
  font-size: 1.25rem;
  font-weight: 600;
  color: #303133;
}

.header {
  background-color: #ffffff;
  padding: 20px 24px;
  text-align: left;
  border-radius: 10px;
  position: relative;
  z-index: 10;
  box-shadow: 0 2px 12px 0 rgba(0, 0, 0, 0.08);
}

.dialog-body {
  padding: 30px;
}

.form-actions {
  display: flex;
  justify-content: flex-end;
  margin-top: 4px;
  margin-right: 35px;
  gap: 30px;
}

:deep(.el-form-item) {
  margin-bottom: 22px;
}

:deep(.el-form-item__label) {
  padding-bottom: 4px;
  line-height: normal;
  font-size: 0.9em;
  color: #606266;
  font-weight: 600;
}

.input-solo-lectura :deep(.el-textarea__inner) {
  background-color: #f8f9fa;
  cursor: default;
  color: #909399;
}


.tabla-bibliografia-ancha :deep(.el-table__body-wrapper) {
  max-height: 330px !important;
}

.tabla-bibliografia-ancha :deep(.el-table) {
  height: auto !important;
}

.widget-card-inferior {
  flex: 1;
  background-color: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  padding: 8px 12px !important;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
  min-width: 0;
}

.widget-table-container .el-table__body tr:not(.fila-seleccionada-verde) td {
  color: #606266 !important;
  background-color: transparent !important;
}

.widget-table-container .el-table__body tr.fila-seleccionada-verde td {
  background-color: #ddf6dd !important;
  color: #000 !important;
  font-weight: bold;
}

</style>
