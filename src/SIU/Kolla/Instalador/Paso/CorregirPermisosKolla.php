<?php

namespace SIU\Kolla\Instalador\Paso;

use SIU\Instalador\Toba\Paso\CorregirPermisosToba;

/**
 * {@inheritdoc}
 */
class CorregirPermisosKolla extends CorregirPermisosToba
{

    protected function getArchivosEjecutables()
    {
        $archivos = parent::getArchivosEjecutables();
        
        $archivos_kolla = [
            $this->base_dir.'/bin/phinx'
        ];
        
        return array_merge($archivos, $archivos_kolla);
    }

    protected function getDirEscribiblePorApache()
    {
        $directorios = parent::getDirEscribiblePorApache();
        
        // Directorio para exportaciones
        $directorios[] = $this->proyecto_dir.'/www/img';
        $directorios[] = $this->proyecto_dir.'/procesos';
        
        return $directorios;
    }
    
    protected function getArchivosEscribiblePorApache()
    {
        $archivos = parent::getArchivosEscribiblePorApache();
        
        // Le permite a apache escribir estos archivos (operación Configuración de emails)
        $archivos[] = $this->instalacion_dir.'/instalacion.ini';
        $archivos[] = $this->instalacion_dir.'/smtp.ini';

        return $archivos;
    }
}