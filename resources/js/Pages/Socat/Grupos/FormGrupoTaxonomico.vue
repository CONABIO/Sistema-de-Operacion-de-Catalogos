<script setup>
import { ref, watch, nextTick, computed } from 'vue';
import DialogGeneral from '@/Components/Biotica/DialogGeneral.vue';
import GuardarButton from "@/Components/Biotica/GuardarButton.vue";
import { ElMessage } from 'element-plus';
import BotonSalir from '@/Components/Biotica/SalirButton.vue';


const props = defineProps({
    visible: Boolean,
    accion: String,
    gpoTaxEdit: Object,
});

const emit = defineEmits(['cerrar', 'formSubmited']);

const dialogVisible = ref(false);

const form = ref({
    GrupoSCAT: '',
    GrupoAbreviado: '',
    GrupoSNIB: '',
});

const formRef = ref(null);
const grupoScatInputRef = ref(null);

const dialogTitle = computed(() => {
    return props.accion === 'crear' ? 'Ingresar un nuevo grupo taxonómico' : 'Modificar el grupo taxonómico';
});

const rules = {
    GrupoSCAT: [
        { required: true, message: 'El nombre del grupo SCAT es obligatorio', trigger: 'blur' },
        { whitespace: true, message: 'El nombre no puede contener solo espacios en blanco', trigger: 'blur' }, 
        { min: 1, max: 255, message: 'La longitud debe estar entre 1 y 255', trigger: 'blur' },
        {
            pattern: /^(?!.*  ).+$/,
            message: "No se permite ingresar más de un espacio seguido.",
            trigger: ["blur", "change"],
        },
    ],
    GrupoAbreviado: [
        { required: true, message: 'El nombre del grupo abreviado es obligatorio', trigger: 'blur' },
        { whitespace: true, message: 'La abreviatura no puede contener solo espacios en blanco', trigger: 'blur' }, 
        { max: 5, message: 'La longitud debe ser menor o igual a 5', trigger: 'blur' },
        {
            pattern: /^(?!.*  ).+$/,
            message: "No se permite ingresar más de un espacio seguido.",
            trigger: ["blur", "change"],
        },
    ],
    GrupoSNIB: [
        { required: true, message: 'El nombre del grupo SNIB es obligatorio', trigger: 'blur' },
        { whitespace: true, message: 'El grupo SNIB no puede contener solo espacios en blanco', trigger: 'blur' }, 
        { max: 255, message: 'La longitud debe ser menor o igual a 100', trigger: 'blur' },
        {
            pattern: /^(?!.*  ).+$/,
            message: "No se permite ingresar más de un espacio seguido.",
            trigger: ["blur", "change"],
        },
    ],
};

watch(() => props.visible, (newVal) => {
    dialogVisible.value = newVal;
    if (newVal) {
        if (props.accion === 'editar' && props.gpoTaxEdit) {
            form.value = {
                GrupoSCAT: props.gpoTaxEdit?.GrupoSCAT || '',
                GrupoAbreviado: props.gpoTaxEdit?.GrupoAbreviado || '',
                GrupoSNIB: props.gpoTaxEdit?.GrupoSNIB || '',
            };
        } else {
            form.value = { GrupoSCAT: '', GrupoAbreviado: '', GrupoSNIB: '' };
        }
        nextTick(() => {
            formRef.value?.clearValidate();
            setTimeout(() => {
                if (grupoScatInputRef.value) {
                    grupoScatInputRef.value.focus();
                }
            }, 100);
        });
    }
}, { immediate: true });

watch(dialogVisible, (newVal) => {
    if (!newVal) {
        emit('cerrar');
    }
});

const intentarGuardar = async () => {
    if (!formRef.value) return;

    try {
        const isValid = await formRef.value.validate();
        if (isValid) {
            const datosParaEnviar = {
                GrupoSCAT: form.value.GrupoSCAT.trim(),
                GrupoAbreviado: form.value.GrupoAbreviado.trim(),
                GrupoSNIB: form.value.GrupoSNIB.trim(),
                idParaEditar: props.accion === 'editar' ? props.gpoTaxEdit?.IdGrupoSCAT : null,
                accionOriginal: props.accion,
            };
            emit('formSubmited', datosParaEnviar);
        } else {
            ElMessage.error('Por favor, corrija los errores en el formulario.');
        }
    } catch (error) {
        console.log('Validación fallida');
    }
};


const cerrarDialogo = () => {
    emit('cerrar');
};

</script>

<template>
    <DialogGeneral v-model="dialogVisible" :bot-cerrar="true" :press-esc="true">
        <div class="dialog-header">
            <h3>{{ dialogTitle }}</h3>
        </div>
        <div class="header">
           
            <div class="form-actions">
                <GuardarButton @click="intentarGuardar"/>
                <BotonSalir accion="cerrar" @salir="cerrarDialogo" />
            </div>
            <div class="dialog-body">
                <el-form :model="form" :rules="rules" ref="formRef" label-position="top"
                    @submit.prevent="intentarGuardar">
                    <el-form-item label="Nombre del grupo" prop="GrupoSCAT">
                        <el-input type="textarea" ref="grupoScatInputRef" v-model="form.GrupoSCAT" maxlength="255" show-word-limit :autosize="{ minRows: 1, maxRows: 2 }" resize="none"/>
                    </el-form-item>
                    <el-form-item label="Abreviado" prop="GrupoAbreviado">
                        <el-input v-model="form.GrupoAbreviado" maxlength="5" show-word-limit />
                    </el-form-item>
                    <el-form-item label="Grupo SNIB" prop="GrupoSNIB">
                        <el-input type="textarea" v-model="form.GrupoSNIB" maxlength="255" show-word-limit :autosize="{ minRows: 1, maxRows: 2 }" resize="none" />
                    </el-form-item>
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
    background-color: #f5f5f5;
    padding: 20px 24px;
    border-bottom: 1px solid #e4e7ed;
    text-align: left;
    border-radius: 10px;
    margin-bottom: 10px;
}

.header {
    background-color: #ffffff;
    padding: 20px 24px;
    border: 3px;
    text-align: left;
    border-radius: 10px;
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