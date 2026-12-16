<script setup>
import { ref, watch, nextTick, computed, onMounted } from 'vue';
import DialogGeneral from '@/Components/Biotica/DialogGeneral.vue';
import GuardarButton from "@/Components/Biotica/GuardarButton.vue";
import { ElMessage } from 'element-plus';
import BotonSalir from '@/Components/Biotica/SalirButton.vue';
import axios from 'axios';
import { Search } from '@element-plus/icons-vue';

const props = defineProps({
    visible: Boolean,
    accion: String,
    objetoExternoEdit: Object,
});

const emit = defineEmits(['cerrar', 'formSubmited']);

const inputFileRef = ref(null);
const dialogVisible = ref(false);
const formRef = ref(null);
const selectedOption = ref('localFile');

const getFormInicial = () => ({
    IdMime: null,
    NombreObjeto: '',
    NombreSitio: '',
    Ruta: '',
    Protocolo: 'HTTP',
    Usuario: '',
    Password: '',
    UnidadLogica: '',
    Titulo: '',
    Autor: '',
    Institucion: '',
    Fecha: null,
    Observaciones: '',
    UrlExterna: '',
});

const form = ref(getFormInicial());

const abrirExploradorArchivos = () => {
    if (inputFileRef.value) {
        inputFileRef.value.click();
    }
};

const manejarSeleccionArchivo = (event) => {
    const archivos = event.target.files;
    if (archivos.length > 0) {
        const archivo = archivos[0];
        form.value.NombreObjeto = archivo.name;
        nextTick(() => {formRef.value?.validateField('NombreObjeto');});
        const partesNombre = archivo.name.split('.');
        if (partesNombre.length > 1) {
            const extension = partesNombre.pop();
            gestionarTipoArchivo(extension);
        }
    }
};


const gestionarTipoArchivo = (extension) => {
    if (!extension) return;
    const extUpper = extension.toUpperCase();

    let tipoEncontrado = opcionesTipoArchivo.value.find(
        opt => opt.Extension.toUpperCase() === extUpper
    );

    if (tipoEncontrado) {
        form.value.IdMime = tipoEncontrado.IdMime;
    } else {
        form.value.IdMime = extUpper;
        const nuevoTipoTemporal = {
            IdMime: extUpper,
            Extension: extUpper,
            MIME: extUpper + " FILE"
        };
        opcionesTipoArchivo.value.push(nuevoTipoTemporal);

    }
};


const opcionesProtocolo = ref(['HTTP', 'HTTPS', 'FTP', 'FILE']);
const opcionesTipoArchivo = ref([]);

const rules = computed(() => {
    const baseRules = {
        IdMime: [{ required: true, message: 'El tipo de archivo es obligatorio', trigger: 'change' }],
    };

    if (selectedOption.value === 'localFile') {
        baseRules.NombreObjeto = [{ required: true, message: 'El nombre del archivo es obligatorio', trigger: 'change' }];
    } else {
        baseRules.UrlExterna = [{ required: true, message: 'La URL externa es obligatoria', trigger: 'change' }];
    }
    return baseRules;
});

const dialogTitle = computed(() => {
    return props.accion === 'crear' ? 'Ingresar un nuevo objeto externo' : 'Modificar el objeto externo seleccionado';
});

const cargarTiposArchivo = async () => {
    try {
        const response = await axios.get('/api/mimes');
        opcionesTipoArchivo.value = response.data;
    } catch (error) {

    }
};

onMounted(() => {
    cargarTiposArchivo();
});

watch(() => props.visible, (newVal) => {
    dialogVisible.value = newVal;
    if (newVal) {
        form.value = getFormInicial();
        if (props.accion === 'editar' && props.objetoExternoEdit) {
            Object.assign(form.value, JSON.parse(JSON.stringify(props.objetoExternoEdit)));
            if (!form.value.UrlExterna) {
                const proto = (form.value.Protocolo || 'http').toLowerCase();
                const sitio = form.value.NombreSitio || '';
                const ruta = form.value.Ruta ? `/${form.value.Ruta}` : '';
                const nombre = form.value.NombreObjeto ? `/${form.value.NombreObjeto}` : '';
                if (sitio) {
                    form.value.UrlExterna = `${proto}://${sitio}${ruta}${nombre}`;
                }
            }
            if (form.value.UrlExterna || form.value.NombreSitio) {
                selectedOption.value = 'webPage';
            } else {
                selectedOption.value = 'localFile';
            }
        } else {
            selectedOption.value = 'localFile';
        }
        nextTick(() => {
            formRef.value?.clearValidate();
        });
    }
}, { immediate: true });

watch(selectedOption, (newVal) => {
    if (props.accion === 'crear') {
        if (newVal === 'localFile') {
            form.value.UrlExterna = '';
            form.value.NombreSitio = '';
            form.value.Ruta = '';
            form.value.Protocolo = 'HTTP';
            form.value.NombreObjeto = '';
            form.value.UnidadLogica = '';
        }
    }
    nextTick(() => {
        formRef.value?.clearValidate();
    });
});

watch(() => form.value.UrlExterna, (newUrl) => {
    if (newUrl && selectedOption.value === 'webPage') {
        try {
            let urlToParse = newUrl;
            if (!/^https?:\/\//i.test(newUrl)) {
                urlToParse = 'http://' + newUrl;
            }
            const url = new URL(urlToParse);
            const protocol = url.protocol.replace(':', '').toUpperCase();
            if (opcionesProtocolo.value.includes(protocol)) {
                form.value.Protocolo = protocol;
            }
            form.value.NombreSitio = url.hostname;
            const fullPath = url.pathname + url.search + url.hash;
            const cleanPath = fullPath.startsWith('/') ? fullPath.substring(1) : fullPath;
            const pathParts = cleanPath.split('/').filter(p => p !== "");

            if (pathParts.length > 0) {
                form.value.NombreObjeto = pathParts.pop();
                form.value.Ruta = pathParts.join('/');
            } else {
                form.value.Ruta = '';
                form.value.NombreObjeto = '';
            }
            const htmlFileType = opcionesTipoArchivo.value.find(
                opt => opt.Extension.toLowerCase() === 'html' || opt.MIME.toLowerCase().includes('html')
            );
            if (htmlFileType) {
                form.value.IdMime = htmlFileType.IdMime;
            }
        } catch (error) {
            console.warn('URL incompleta o inválida');
        }
    }
});


watch(dialogVisible, (newVal) => {
    if (!newVal && props.visible) {
        emit('cerrar');
    }
});

const intentarGuardar = async () => {
    if (!formRef.value) return;
    try {
        await formRef.value.validate();
        const datosParaEnviar = {
            ...form.value,
            IdObjetoExterno: props.accion === 'editar' ? props.objetoExternoEdit?.IdObjetoExterno : null,
        };
        emit('formSubmited', datosParaEnviar);
    } catch (error) {
        console.log("Error de validación en el formulario", error);
    }
};

const cerrarDialogo = () => {
    emit('cerrar');
};
</script>

<template>
    <DialogGeneral v-model="dialogVisible" :bot-cerrar="true" :press-esc="true" @close="cerrarDialogo">
        <div class="dialog-header">
            <h3>{{ dialogTitle }}</h3>
        </div>
        <div class="header-form">
            <div class="form-actions">
                <GuardarButton @click="intentarGuardar" />
                <BotonSalir accion="cerrar" @salir="cerrarDialogo" />
            </div>
            <div class="dialog-body">
                <el-form :model="form" ref="formRef" :rules="rules" label-position="top">

                    <el-form-item style="margin-bottom: 20px; margin-top: -55px;">
                        <el-radio-group v-model="selectedOption" :disabled="accion === 'editar'">
                            <el-radio label="localFile">Archivo local</el-radio>
                            <el-radio label="webPage">Página web (URL)</el-radio>
                        </el-radio-group>
                    </el-form-item>

                    <div v-if="selectedOption === 'localFile'">
                        <el-form-item label="Buscar archivo" prop="NombreObjeto">
                            <el-input placeholder="Haga clic en la lupa para seleccionar un archivo local"
                                :model-value="form.NombreObjeto" readonly>
                                <template #append>
                                    <el-button :icon="Search" @click="abrirExploradorArchivos" />
                                </template>
                            </el-input>
                            <input type="file" ref="inputFileRef" @change="manejarSeleccionArchivo"
                                style="display: none;" />
                        </el-form-item>
                        <el-form-item label="Nombre del archivo" prop="NombreObjeto">
                            <el-input v-model="form.NombreObjeto" placeholder="Nombre del archivo o recurso" disabled/>
                        </el-form-item>
                    </div>


                    <el-form-item label="URL de la página web" prop="UrlExterna" v-else>
                        <el-input v-model="form.UrlExterna" placeholder="Ej: https://www.ejemplo.com/pagina" />
                    </el-form-item>

                    <el-row :gutter="20">
                        <el-col :span="12">
                            <el-form-item label="Protocolo" prop="Protocolo">
                                <el-select v-model="form.Protocolo" placeholder="Seleccione" style="width: 100%;"
                                    disabled>
                                    <el-option v-for="item in opcionesProtocolo" :key="item" :label="item"
                                        :value="item" />
                                </el-select>
                            </el-form-item>
                        </el-col>
                        <el-col :span="12">
                            <el-form-item label="Unidad lógica" prop="UnidadLogica">
                                <el-input v-model="form.UnidadLogica" placeholder="Ej: c, d, etc."
                                    :disabled="selectedOption === 'webPage'" maxlength="1" show-word-limit />
                            </el-form-item>
                        </el-col>
                    </el-row>

                    <el-form-item v-if="selectedOption === 'webPage'" label="Nombre del archivo" prop="NombreObjeto">
                        <el-input v-model="form.NombreObjeto" placeholder="Auto-generado desde la URL" readonly />
                    </el-form-item>

                    <el-form-item label="Nombre del sitio" prop="NombreSitio">
                        <el-input
                            v-model="form.NombreSitio"
                            placeholder="www.ejemplo.com"
                            :disabled="selectedOption === 'localFile'"
                        />
                    </el-form-item>

                    <el-form-item label="Ruta" prop="Ruta">
                        <el-input type="textarea" v-model="form.Ruta" placeholder="Ruta del recurso" maxlength="255" show-word-limit :autosize="{ minRows: 1, maxRows: 2 }" resize="none"/>
                    </el-form-item>

                    <el-row :gutter="20">
                        <el-col :span="12">
                            <el-form-item label="Tipo de archivo" prop="IdMime">
                                <el-select v-model="form.IdMime" placeholder="Seleccione un tipo" style="width: 100%;" disabled>
                                    <el-option v-for="item in opcionesTipoArchivo" :key="item.IdMime"
                                        :label="`${item.Extension} - ${item.MIME}`" :value="item.IdMime" />
                                </el-select>
                            </el-form-item>
                        </el-col>
                        <el-col :span="6">
                            <el-form-item label="Usuario" prop="Usuario">
                                <el-input v-model="form.Usuario" />
                            </el-form-item>
                        </el-col>
                        <el-col :span="6">
                            <el-form-item label="Contraseña" prop="Password">
                                <el-input v-model="form.Password" type="password" show-password  />
                            </el-form-item>
                        </el-col>
                    </el-row>

                    <el-form-item label="Observaciones" prop="Observaciones">
                        <el-input v-model="form.Observaciones" type="textarea" maxlength="255" show-word-limit :autosize="{ minRows: 1, maxRows: 2 }" resize="none"/>
                    </el-form-item>

                    <el-divider content-position="center">Cita del objeto externo</el-divider>

                    <el-form-item label="Título" prop="Titulo">
                        <el-input type="textarea" v-model="form.Titulo" maxlength="255" show-word-limit :autosize="{ minRows: 1, maxRows: 2 }" resize="none"/>
                    </el-form-item>

                    <el-form-item label="Institución" prop="Institucion">
                        <el-input type="textarea" v-model="form.Institucion" maxlength="255" show-word-limit :autosize="{ minRows: 1, maxRows: 2 }" resize="none" />
                    </el-form-item>

                    <el-row :gutter="20">
                        <el-col :span="12">
                            <el-form-item label="Autor" prop="Autor">
                                <el-input type="textarea" v-model="form.Autor" maxlength="255" show-word-limit :autosize="{ minRows: 1, maxRows: 2 }" resize="none" />
                            </el-form-item>
                        </el-col>
                        <el-col :span="12">
                            <el-form-item label="Fecha de creación" prop="Fecha">
                                <el-date-picker
                                    v-model="form.Fecha"
                                    :model-value="form.Fecha = (form.Fecha || new Date())"
                                    type="date"
                                    disabled
                                    style="width: 100%;"
                                />
                            </el-form-item>
                        </el-col>
                    </el-row>
                </el-form>
            </div>
        </div>
    </DialogGeneral>
</template>

<style scoped>
:deep(.el-dialog__body) {
    padding: 0 !important;
}

.dialog-header {
    background-color: #f1f7ff;
    padding: 20px 24px;
    border-bottom: 1px solid #e4e7ed;
    text-align: left;
    border-radius: 10px;
    margin-bottom: 10px;
}

.header-form {
    border: 3px;
    border-radius: 10px;
    background-color: #ffffff;
    padding: 20px 24px;
    text-align: left;
    position: relative;
    z-index: 10;
    box-shadow: 0 2px 12px 0 rgba(0, 0, 0, 0.08);
}

.dialog-header h3 {
    margin: 0;
    font-size: 1.25rem;
    font-weight: 600;
    color: #303133;
}

.dialog-body {
    padding: 30px;
}

.form-actions {
    display: flex;
    justify-content: flex-end;
    margin-bottom: 20px;
    gap: 30px;
     position: relative;
    z-index: 999;
}

:deep(.el-form-item) {
    margin-bottom: 18px;
}

:deep(.el-form-item__label) {
    padding-bottom: 4px;
    line-height: normal;
    font-size: 0.9em;
    color: #606266;
}

.el-divider__text {
    font-weight: 600;
    color: #303133;
}

:deep(.el-input__inner) {
    border: none !important;
    box-shadow: none !important;
    outline: none !important;
    padding: 0 !important;
    background-color: transparent !important;
}

:deep(.el-input__inner:focus) {
    border: none !important;
    box-shadow: none !important;
    outline: none !important;
}
</style>
