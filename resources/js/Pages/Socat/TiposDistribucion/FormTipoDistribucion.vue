<script setup>
import { ref, watch, nextTick, computed } from 'vue';
import DialogGeneral from '@/Components/Biotica/DialogGeneral.vue';
import GuardarButton from "@/Components/Biotica/GuardarButton.vue";
import { ElMessage } from 'element-plus';
import BotonSalir from '@/Components/Biotica/SalirButton.vue';
import { router } from '@inertiajs/vue3';

const props = defineProps({
    visible: Boolean,
    accion: String,
    tipoDistEdit: Object,
});

const emit = defineEmits(['cerrar', 'formSubmited']);

const dialogVisible = ref(false);

const form = ref({
    Descripcion: '',
});

const formRef = ref(null);
const descripcionInputRef = ref(null);

const rules = {
    Descripcion: [
        { required: true, message: 'La descripción es un dato obligatorio, por lo que no puede quedar en blanco', trigger: 'blur' },
        { whitespace: true, message: 'La descripción no puede contener solo espacios en blanco', trigger: 'blur' },
        { min: 1, max: 100, message: 'La longitud debe estar entre 1 y 100', trigger: 'blur' },
        {
            pattern: /^(?!.*  ).+$/,
            message: "No se permite ingresar más de un espacio seguido.",
            trigger: ["blur", "change"],
        },
    ],
};

const dialogTitle = computed(() => {
    return props.accion === 'crear' ? 'Ingresar un nuevo tipo de distribución' : 'Modificar el tipo de distribución';
});

watch(() => props.visible, (newVal) => {
    dialogVisible.value = newVal;
    if (newVal) {
        if (props.accion === 'editar' && props.tipoDistEdit) {
            form.value.Descripcion = props.tipoDistEdit.Descripcion || '';
        } else {
            form.value.Descripcion = '';
        }
        nextTick(() => {
            formRef.value?.clearValidate();
            setTimeout(() => {
                if (descripcionInputRef.value) {
                    descripcionInputRef.value.focus();
                    const nativeInput = descripcionInputRef.value.$el.querySelector('input');
                    if (nativeInput) {
                        const len = nativeInput.value.length;
                        nativeInput.setSelectionRange(len, len);
                    }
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
    const isValid = await formRef.value.validate().catch(() => false);
    if (isValid) {
        const descripcionLimpia = form.value.Descripcion.trim();
        if (descripcionLimpia.length === 0) return;
        const datosParaEnviar = {
            Descripcion: descripcionLimpia, // Enviamos el valor ya trimmed
            idParaEditar: props.accion === 'editar' ? props.tipoDistEdit?.IdTipoDistribucion : null,
            accionOriginal: props.accion,
        };
        emit('formSubmited', datosParaEnviar);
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
                <el-form :model="form" ref="formRef" :rules="rules" label-position="top">
                    <el-form-item label="Descripción" prop="Descripcion">
                        <el-input  ref="descripcionInputRef" type="text" v-model="form.Descripcion" maxlength="100" show-word-limit />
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
    border: 3px;
    text-align: left;
    border-radius: 10px;
    background-color: #ffffff; 
    padding: 20px 24px;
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