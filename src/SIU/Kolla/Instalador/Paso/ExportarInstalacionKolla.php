<?php

namespace SIU\Kolla\Instalador\Paso;

use SIU\Instalador\Toba\Paso\ExportarInstalacionToba;

class ExportarInstalacionKolla extends ExportarInstalacionToba 
{
    
    /**
     * Se exporta el directorio de instalación con los subdirecorios,
     * incluyendo los archivos de usuarios y permisos exportados
     */
    public function exportarDirInstalacion()
    {
        $this->setSubtituloLog('=== Exportando directorio de instalación ===');

        try {
            $this->fs->mkdir($this->carpeta_exportar.'instalacion');
            $this->fs->mirror($this->instalacion_dir, $this->carpeta_exportar.'/'.$this->nombre_dir_instalacion);
            $this->fs->copy($this->proyecto_dir.'/proyecto.ini', $this->carpeta_exportar.'/'.$this->nombre_dir_instalacion.'/../proyecto.ini');
        } catch (\Exception $e) {
            $this->log($e->getCode().' - '.$e->getMessage(), LogLevel::ERROR);
            $this->io()->msgCaution($e->getMessage());
            exit(1);
        }

        $this->msgOkLog('Se realizó la exportación del directorio de instalación');
    }

}
