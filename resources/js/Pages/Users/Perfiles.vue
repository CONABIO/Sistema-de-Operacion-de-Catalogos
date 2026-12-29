<template>
    <LayoutCuerpo :usar-app-layout="true" titulo-pag="Usuarios"
    titulo-area="Catálogo de usuarios">

    <el-card class="box-card tree-card" shadow="never">
        <TablaFiltrable
            :columnas="columnasDefinidas"
            :datos="tablaUsuariosConRol"
            :total-items="totalRegUsr"
            :alturaTabla="320"
            :mostrarAcci="true"
            :moduloSocat="'MnuUsuarios'"
            :mostrarGuardar="false"
            :mostrarNuevo="false"
            :highlight-current-row="true"
            @eliminar-item="manejarEliminarItem"
            @editar-item="abrirDialogoEditar"
            @row-click="manejaClick"
        />
    </el-card>
    <Teleport to="body">
        <NotificacionExitoErrorModal :visible="notificacionVisible" :titulo="notificacionTitulo"
                :mensaje="notificacionMensaje" :tipo="notificacionTipo" :duracion="notificacionDuracion"
                @close="cerrarNotificacion" />
    </Teleport>

    <el-dialog
        v-model="dialogoEditarUsuario"
        class="dialogo-editar-usuario"
        width="850px"
        append-to-body
        :modal="false"
        :close-on-click-modal="false"
        :close-on-press-escape="!guardandoUsuario"
        :show-close="!guardandoUsuario"
        @closed="limpiarFormularioUsuario"
        destroy-on-close
    >
        <template #header="{ titleId }">
            <el-header class="header">
                <div class="header-content">
                    <h1 :id="titleId" class="titulo">
                        Modificar usuario
                    </h1>
                </div>
            </el-header>
        </template>

        <el-card class="tarjeta-editar-usuario" shadow="never">

            <!-- Botones superiores -->
            <div class="acciones-dialogo">

                <GuardarButton @click="guardarUsuario" style="flex-shrink: 0; min-width: max-content;"
                            :disabled="guardandoUsuario"  />

                <BotonSalir :disabled="guardandoUsuario"
                    @salir="dialogoEditarUsuario = false" :accion = "'cerrar'"/>

            </div>

            <!-- Formulario -->
            <el-form
                ref="refFormularioUsuario"
                :model="formularioUsuario"
                :rules="reglasUsuario"
                :disabled="guardandoUsuario"
                label-position="top"
                class="formulario-editar-usuario"
            >

                <el-form-item label="Alias" prop="Alias">
                    <el-input
                        v-model="formularioUsuario.Alias"
                        placeholder="Nombre de usuario"
                        clearable
                    />
                </el-form-item>

                <el-form-item label="Nombre completo" prop="name">
                    <el-input
                        v-model="formularioUsuario.name"
                        placeholder="Nombre completo"
                        clearable
                    />
                </el-form-item>

                <el-form-item label="Correo electrónico" prop="email">
                    <el-input
                        v-model="formularioUsuario.email"
                        placeholder="Correo electrónico"
                        clearable
                    />
                </el-form-item>

                <el-form-item label="Perfil de usuario" prop="IdRol">
                    <el-select
                        v-model="formularioUsuario.IdRol"
                        placeholder="Selecciona un perfil"
                        style="width: 100%"
                    >
                        <el-option
                            v-for="rol in opcionesRoles"
                            :key="rol.id"
                            :label="rol.descripcion"
                            :value="Number(rol.id)"
                        />
                    </el-select>
                </el-form-item>

            </el-form>

        </el-card>

    </el-dialog>
  </LayoutCuerpo> 
</template>

<script setup>
    import DialogForm from '@/Components/Biotica/DialogGeneral.vue';
    import LayoutCuerpo from '@/Components/Biotica/LayoutCuerpo.vue';
    import TablaFiltrable from "@/Components/Biotica/TablaFiltrable.vue";
    import { ref, onMounted, computed, h } from 'vue';
    import usePermisos from '@/composables/usePermisos';
    import { Management } from '@element-plus/icons-vue';
    import { ElMessageBox } from 'element-plus';
    import NotificacionExitoErrorModal from "@/Components/Biotica/NotificacionExitoErrorModal.vue";
    import BotonAceptar from '@/Components/Biotica/BotonAceptar.vue';
    import BotonCancelar from '@/Components/Biotica/BotonCancelar.vue';
    import BotonSalir from '@/Components/Biotica/SalirButton.vue';
    import GuardarButton from '@/Components/Biotica/GuardarButton.vue';

    const { permisos } = usePermisos();

    const tablaUsuarios = ref([]);
    const totalRegUsr = ref(0); 
    const listaRoles = ref([]);
    const rolActualizado = ref(0);
    const registroActual = ref(null);

    const notificacionVisible = ref(false);
    const notificacionTitulo = ref("");
    const notificacionMensaje = ref("");
    const notificacionTipo = ref("info");
    const notificacionDuracion = ref(5000);

    const dialogoEditarUsuario = ref(false);
    const guardandoUsuario = ref(false);
    const refFormularioUsuario = ref(null);
    const formularioUsuario = ref({
        id: null,
        Alias: '',
        name: '',
        email: '',
        IdRol: null
    });

    const reglasUsuario = {
        Alias: [
            {
                required: true,
                message: 'Ingresa el nombre de usuario',
                trigger: 'blur'
            }
        ],
        name: [
            {
                required: true,
                message: 'Ingresa el nombre completo',
                trigger: 'blur'
            }
        ],
        email: [
            {
                required: true,
                message: 'Ingresa el correo electrónico',
                trigger: 'blur'
            },
            {
                type: 'email',
                message: 'Ingresa un correo electrónico válido',
                trigger: 'blur'
            }
        ],
        IdRol: [
            {
                required: true,
                message: 'Selecciona un perfil de usuario',
                trigger: 'change'
            }
        ]
    };

    const columnasDefinidas = ref([
        {
            prop: 'Alias', label: 'Alias', minWidth: '90', sortable: true,
            align: 'left', tipo: 'Texto', filtrable: true
        },
        {
            prop: 'name', label: 'Nombre Completo', minWidth: '160', sortable: true,
            align: 'left', tipo: 'Texto', filtrable: true
        },
        {
            prop: 'email', label:'Correo', minWidth: '160', sortable: false, align: 'center',
            tipo: 'Texto', filtrable: true
        },
        {
            prop: 'NombrePerfil', label: 'Perfil usuario', minWidth: '90', sortable: true, align: 'center',
            tipo: 'Texto', filtrable: true
        }
    ]);

    const recibePerfil = (valor)=>{
        rolActualizado.value = valor;
    } 

    const manejaClick = (row) => {
        registroActual.value = row;
    }

    const opcionesRoles = computed(() => {
        return listaRoles.value.map(rol => ({
            id: rol.IdRol,
            descripcion: rol.Perfil
        }));
    });

    const tablaUsuariosConRol = computed(() => {
        return tablaUsuarios.value.map(usuario => {

            const perfil = opcionesRoles.value.find(
                rol => Number(rol.id) === Number(usuario.IdRol)
            )?.descripcion ?? '';

            return {
                ...usuario,
                NombrePerfil: perfil,
                rol: {
                    id: usuario.IdRol,
                    descripcion: perfil
                }
            };
        });
    });
    
    const manejarEliminarItem = (item) => {

        const procederConEliminacion = async () => {

        try {
            ElMessageBox.close();

            const response = await axios.delete('/elimina-usuario', { data: {id: item.id}});

            tablaUsuarios.value = response.data;

            mostrarNotificacion('Eliminación exitosa', `El usuario: ${item.Alias} fue eliminado correctamente.`, 'success');
        } catch (apiError) {
            mostrarNotificacionError('Aviso', `El usuario: ${item.Alias} no se pudo eliminar.`, 'success');
        }
        };
        const cancelarEliminacion = () => {
        ElMessageBox.close();
        };

        const mensaje = `Se eliminara el usuario: ${item.Alias}, perteneciente a ${item.name}. ¿Realmente desea realizarlo?. Esta acción no se puede revertir`;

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

    const guardarUsuario = async(item) =>{
        
         if (!refFormularioUsuario.value) return;

        const valido = await refFormularioUsuario.value
            .validate()
            .catch(() => false);

        if (!valido) {
            console.log("El formulario contiene errores");
            return;
        }

        const response = await axios.post('/actualizaUsr', { usr: formularioUsuario.value } );
                                                                           
        if (response.status === 200) {            
            tablaUsuarios.value = response.data;
        }
            
            rolActualizado.value = 0;
    
       dialogoEditarUsuario.value = false;

    }


    const cerrarNotificacion = () => {
        notificacionVisible.value = false;
    };

    const mostrarNotificacionError = (titulo, mensaje, tipo = "info", duracion = 5000) => {
        notificacionTitulo.value = titulo;
        notificacionMensaje.value = mensaje;
        notificacionTipo.value = tipo;
        notificacionDuracion.value = 0;
        notificacionVisible.value = true;
    };

    const mostrarNotificacion = (
        titulo,
        mensaje,
        tipo = "warning",
        duracion = 5000,
        dangerouslyUseHTML = false
    ) => {
        notificacionTitulo.value = titulo;
        notificacionMensaje.value = mensaje;
        notificacionTipo.value = tipo;
        notificacionDuracion.value = duracion;
        notificacionVisible.value = true;
    };

    onMounted( async () => {
        const response = await axios.get('/cargar-usuarios');
        const roles = await axios.get('/carga-perfiles');
        
        if(response.status === 200 && roles.status === 200){
            tablaUsuarios.value = response.data;
            totalRegUsr.value = tablaUsuarios.value.length;
            listaRoles.value = roles.data;
        }
  });

    const abrirDialogoEditar = (item) => {

        if (!item?.id) {
            mostrarNotificacion(
                'Aviso',
                'Selecciona un usuario para editar.',
                'warning'
            );
            return;
        }

        registroActual.value = item;

        formularioUsuario.value = {
            id: item.id,
            Alias: item.Alias ?? '',
            name: item.name ?? '',
            email: item.email ?? '',
            IdRol: Number(item.IdRol)
        };

        dialogoEditarUsuario.value = true;
    };

    const limpiarFormularioUsuario = () => {

        refFormularioUsuario.value?.clearValidate();

        formularioUsuario.value = {
            id: null,
            Alias: '',
            name: '',
            email: '',
            IdRol: null
        };

        registroActual.value = null;
        rolActualizado.value = 0;
    };

</script>

<style scoped>

    .header {
        background-color: #f4f4f4;
        border-radius: 10px;
        border-bottom: 1px solid #e5e5e5;
        height: 70px;
        display: flex;
        align-items: center;
        padding: 0 25px;
    }

    .header-content {
        display: flex;
        align-items: center;
        width: 100%;
    }

    .titulo {
        font-size: 20px;
        font-weight: 600;
        color: #303133;
        margin: 0;
    }

    .tarjeta-editar-usuario {
        border: none;
        border-radius: 10px;
        box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
        margin-top: 10px;
    }

    .acciones-dialogo {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 25px;
        padding: 0 5px;
        margin-bottom: 35px;
    }

    .formulario-editar-usuario {
        padding: 0 30px 30px;
    }

    .formulario-editar-usuario :deep(.el-form-item) {
        margin-bottom: 22px;
    }

    :global(.dialogo-editar-usuario.el-dialog) {
        padding: 35px;
        max-width: 95vw;
    }

    :global(.dialogo-editar-usuario .el-dialog__header) {
        padding: 0;
        margin: 15px 0 0;
    }

    :global(.dialogo-editar-usuario .el-dialog__body) {
        padding: 0;
    }

</style>

