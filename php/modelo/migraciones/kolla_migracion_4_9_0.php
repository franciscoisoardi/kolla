<?php

class kolla_migracion_4_9_0 extends kolla_migracion
{
    function negocio__45644()
    {
        $sql = "ALTER TABLE IF EXISTS sge_habilitacion
                ADD COLUMN limite_global integer DEFAULT NULL,
                ADD COLUMN limite_individual char(1) DEFAULT 'N';
                
                ALTER TABLE sge_habilitacion ADD CONSTRAINT ck_sge_habilitacion_limite_individual CHECK (limite_individual IN ('S', 'N'));";
        
        $this->get_db()->ejecutar($sql);
        
        $sql = "ALTER TABLE IF EXISTS sge_formulario_habilitado
                ADD COLUMN limite_respuestas integer DEFAULT NULL;";
        
        $this->get_db()->ejecutar($sql);
    }
    
    
    function negocio__45696()
    {
        $sql = "ALTER TABLE IF EXISTS sge_habilitacion
                    ADD COLUMN permite_respuesta_parcial char(1) DEFAULT 'S';
                ALTER TABLE sge_habilitacion ADD CONSTRAINT ck_sge_habilitacion_permite_respuesta_parcial CHECK (permite_respuesta_parcial IN ('S', 'N'));";
        $this->get_db()->ejecutar($sql);
    }
    
    function negocio__45759()
    {
        $sql = "ALTER TABLE IF EXISTS sge_respondido_formulario
                    ADD COLUMN prorroga_hasta date;
                ALTER TABLE IF EXISTS sge_respondido_formulario
                                    ADD COLUMN respuesta_ampliada_terminada char(1) DEFAULT NULL;
                ALTER TABLE IF EXISTS sge_respondido_formulario
                                    ADD COLUMN fecha_respuesta_ampliada date;
                ALTER TABLE sge_respondido_formulario ADD CONSTRAINT ck_sge_habilitacion_respuesta_ampliada_terminada CHECK (respuesta_ampliada_terminada IN ('S', 'N'));";
        
        $this->get_db()->ejecutar($sql);
    }
    
    function negocio__45934()
    {
        $sql = "
            CREATE TABLE sge_comprobante
            (
                comprobante serial NOT NULL,
                nombre character varying NOT NULL,
                titulo character varying NOT NULL,
                mensaje character varying NOT NULL,
                unidad_gestion character varying NOT NULL,
                path_imagen character varying NOT NULL,
                permite_descarga boolean NOT NULL DEFAULT FALSE,
                permite_descarga_respuestas boolean NOT NULL DEFAULT FALSE,
                permite_envio_email boolean NOT NULL DEFAULT FALSE,
                destacado boolean NOT NULL DEFAULT FALSE,
                PRIMARY KEY (comprobante)
            );
            
            ALTER TABLE IF EXISTS sge_habilitacion
                ADD COLUMN comprobante integer;
            ALTER TABLE IF EXISTS sge_habilitacion
                ADD FOREIGN KEY (comprobante)
                REFERENCES sge_comprobante (comprobante) MATCH SIMPLE
                ON UPDATE NO ACTION
                ON DELETE NO ACTION
                NOT VALID;";
        
        $this->get_db()->ejecutar($sql);
    }
    
    function negocio__46640()
    {
        $comprobante = [
            'titulo' => 'Comprobante de encuesta respondida',
            'mensaje' => 'Gracias por completar la encuesta. Para conservar el comprobante, descargarlo mediante el botón.',
            'path_imagen' => 'logo_univ.jpg',
            'permite_descarga' => 1,
            'permite_descarga_respuestas' => 1,
            'permite_envio_email' => 1
        ];
        
        $parametro = [
            'seccion' => 'COMPROBANTE',
            'parametro' => 'configuracion_global',
            'valor' =>  json_encode(
                            array_map(fn($v) => mb_convert_encoding($v, 'UTF-8', 'ISO-8859-1'), $comprobante),
                            JSON_UNESCAPED_UNICODE
                        )
        ];
        
        $sql = sql_array_a_insert('sge_parametro_configuracion', $parametro);
        
        $this->get_db()->ejecutar($sql);
    }
    
    function negocio__47898()
    {
        $archivo = $this->get_dir_ddl().'/80_Procesos/220_resultados_habilitacion.sql';
        
        $this->get_db()->ejecutar_archivo($archivo);
    }
    
}
