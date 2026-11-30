<?php

namespace SIU\Kolla\Instalador\Paso;

use SIU\Instalador\Toba\Paso\VerificarProyectoExistente;

class VerificarProyectoKollaExistente extends VerificarProyectoExistente
{
    /**
     * Se redefine este método para poder guardar en el contexto la versión del proyecto existente y que el comando migrar la pueda recuperar
     */
    public function verificarProyectoIni()
    {
        parent::verificarProyectoIni();
        
        if ($this->is_actualizacion_exportacion) { // Si es por directorio, se movió en el instalacion:exportar
            $proyecto_anterior_ini_path = $this->ruta_dir_instalacion_anterior.'/../proyecto.ini';

            if (!file_exists($proyecto_anterior_ini_path)) {
                $msg = 'El archivo proyecto.ini no existe en el directorio de exportación';
                $this->msgErrorLog($msg);
                exit(1);
            }
        } else {
            // Acá ya sé que todo esto existe por el paso anterior
            $instancia_anterior_ini = $this->ruta_dir_instalacion_anterior.'/i__'.$this->instancia.'/instancia.ini';
            $instancia_anterior_ini = parse_ini_file($instancia_anterior_ini, true);
            $proyecto_anterior_app_path = $instancia_anterior_ini[$this->proyecto]['path'];
            $proyecto_anterior_ini_path = $proyecto_anterior_app_path."/proyecto.ini";
        }
        
        $proyecto_ini = parse_ini_file($proyecto_anterior_ini_path, true);
        
        $this->getContexto()->set('proyecto_version_anterior', $proyecto_ini['proyecto']['version']);
    }

    public function verificarParamsEnvToba($dir_instalacion, $entorno_toba)
    {
        if (!$this->is_actualizacion_exportacion) {
            if ($entorno_toba['TOBA_INSTALACION_DIR'] == $dir_instalacion) {
                $msg = 'El parámetro TOBA_INSTALACION_DIR de la instalación anterior esta configurado correctamente';
                $this->msgOkLog($msg);
            } else {
                $msg = "El parámetro de entorno TOBA_INSTALACION_DIR de la instalación anterior no corresponde con la ruta '$dir_instalacion'";
                $this->msgErrorLog($msg);
                exit(1);
            }
        }

        if (!$this->is_actualizacion_exportacion) {
            // Dependiendo del origen de la instalación anterior
            // la distancia entre $dir_instalacion y la ubicación del framwework puede ser diferente.
            // Por esto se intenta determinar cuál es la que realmente existe

            $inst_cli = realpath($dir_instalacion."/../vendor/siu-toba/framework");
            $inst_web = realpath($dir_instalacion."/../aplicacion/vendor/siu-toba/framework");

            if ($inst_cli) {
                $dir_toba = $inst_cli;
                $msg = 'Se verificó la existencia del directorio del framework en la ruta: '.$dir_toba;
                $this->msgOkLog($msg);
            } elseif ($inst_web) {
                $dir_toba = $inst_web;
                $msg = 'Se verificó la existencia del directorio del framework en la ruta: '.$dir_toba;
                $this->msgOkLog($msg);
            } else {
                $msg = "No se pudo verificar la existencia del directorio del framework en la instalación anterior";
                $this->msgErrorLog($msg);
                exit(1);
            }

            if ($entorno_toba['TOBA_DIR'] == $dir_toba) {
                $msg = 'El parámetro TOBA_DIR de la instalación anterior esta configurado correctamente';
                $this->msgOkLog($msg);
            } else {
                $msg = "El parámetro de entorno TOBA_DIR de la instalación anterior no corresponde con la ruta '$dir_toba'";
                $this->msgErrorLog($msg);
                exit(1);
            }
        }

        if (isset($entorno_toba['TOBA_INSTANCIA'])) {
            if ($entorno_toba['TOBA_INSTANCIA'] != 'produccion') {
                $msg = 'El entorno de toba no esta configurado correctamente para una instancia de produccion (TOBA_INSTANCIA=produccion)';
                $this->msgErrorLog($msg);
                exit(1);
            }
        } else {
            $msg = "No esta configurado el paramentro (TOBA_INSTANCIA=produccion) en la instalación '$dir_instalacion'";
            $this->msgErrorLog($msg);
            exit(1);
        }
    }

}
