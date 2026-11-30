<?php

class kolla_migracion_4_8_0 extends kolla_migracion
{
    function negocio__44720()
    {
        $sql = "ALTER TABLE IF EXISTS sge_pregunta
                    ALTER COLUMN nombre TYPE character varying";
        
        $this->get_db()->ejecutar($sql);
    }
    
    function negocio__42630()
    {
        $sql = "ALTER TABLE IF EXISTS sge_pregunta
                    ADD COLUMN utiliza_datos_tabla character varying(1);";
        
        $this->get_db()->ejecutar($sql);
        
        // Actualizo el campo recién creado según si tiene tabla asociada o no, solo para preguntas de tipo opciones
        $sql = "UPDATE sge_pregunta SET utiliza_datos_tabla = CASE WHEN tabla_asociada IS NULL OR tabla_asociada = '' THEN 'N' ELSE 'S' END WHERE componente_numero IN (2,3,4,5,17)";
        
        $this->get_db()->ejecutar($sql);
    }
    
    function negocio__43004()
    { 
        //Comprende los ajustes necesarios por 44397
        $sql = "DROP FUNCTION IF EXISTS respuestas_pregunta(integer)";
        
        $this->get_db()->ejecutar($sql);
        
        $sql = "DROP FUNCTION IF EXISTS ws_encuesta_definicion(character varying, integer, integer, integer)";
        
        $this->get_db()->ejecutar($sql);
        
        $dir = $this->get_dir_ddl();
        
        $archivos = [
            $dir.'/80_Procesos/260_get_tabla_asociada_valor.sql',
            $dir.'/80_Procesos/115_respuestas_pregunta.sql',
            $dir.'/80_Procesos/200_respuestas_formulario_externo.sql',
        ];
        
        foreach ($archivos as $archivo) {
            $this->get_db()->ejecutar_archivo($archivo);
        }
    }
    
    function negocio__43004_rh()
    {
        //Comprende los ajustes necesarios por 44397 y 17305
        $archivo = $this->get_dir_ddl().'/80_Procesos/220_resultados_habilitacion.sql';
        
        $this->get_db()->ejecutar_archivo($archivo);
    }
    
    function negocio__43070()
    {
        $sql = 'CREATE OR REPLACE FUNCTION truncate_string(
                	nombre character varying,
                	max integer)
                    RETURNS character varying
                    LANGUAGE "plpgsql"
                    COST 100
                    VOLATILE PARALLEL UNSAFE
                AS $BODY$
                declare
                  resultado character varying;
                begin
                	if( max is null or length(nombre) <= max) then
                		resultado:= nombre;
                	else
                		resultado:= concat(substr(nombre,1,max),\'...\');
                	end if;
                 return resultado;
                end;
                $BODY$;';
        $this->get_db()->ejecutar($sql);
    }
    
    function negocio__44397()
    {
        $sql = "INSERT INTO sge_componente_pregunta VALUES(23,'deslizador_discreto','Deslizador','A');";
        
        $this->get_db()->ejecutar($sql);
        
        $sql= "ALTER TABLE sge_pregunta ADD COLUMN  intervalo_salto integer;"; //Agrego columna que servira para el salto entre el minimo y el maximo
        
        $this->get_db()->ejecutar($sql);
        
        $sql = "SELECT setval('sge_componente_pregunta_seq', (SELECT max(numero) + 1 FROM sge_componente_pregunta));";
        
        $this->get_db()->ejecutar($sql);

        //Comprende los ajustes necesarios por 44397 y 17305
        $archivo = $this->get_dir_ddl().'/80_Procesos/230_resultados_habilitacion_conteo_respuestas.sql';       
        $this->get_db()->ejecutar_archivo($archivo);
    }
    
    function negocio__17305()
    {
        //Se agregan los nuevos estilos de pregunta
        $sql = "INSERT INTO sge_componente_pregunta (numero, componente, descripcion, tipo)
                VALUES (24, 'cuadro_multiple', 'Cuadro de preguntas - opción múltiple', 'C');
                
                INSERT INTO sge_componente_pregunta (numero, componente, descripcion, tipo)
                VALUES (25, 'cuadro_simple', 'Cuadro de preguntas - opción simple', 'C');
                ";
        
        $this->get_db()->ejecutar($sql);
        
        $sql = "SELECT setval('sge_componente_pregunta_seq', (SELECT max(numero) + 1 FROM sge_componente_pregunta));";
        
        $this->get_db()->ejecutar($sql);
        
        //Se agrega la nueva tabla
        $sql = "CREATE  TABLE sge_pregunta_cuadro
                (
                    pregunta_encabezado Integer NOT NULL,
                    pregunta_fila Integer NOT NULL
                );
                
                ALTER TABLE sge_pregunta_cuadro ADD CONSTRAINT pk_sge_pregunta_cuadro PRIMARY KEY (pregunta_encabezado, pregunta_fila);
                                
                CREATE INDEX ifk_sge_pregunta_sge_pregunta_cuadro_encabezado ON  sge_pregunta_cuadro (pregunta_encabezado);

                ALTER TABLE sge_pregunta_cuadro 
                    ADD CONSTRAINT fk_sge_pregunta_sge_pregunta_cuadro_encabezado FOREIGN KEY (pregunta_encabezado) 
                    REFERENCES sge_pregunta (pregunta);
                    
                CREATE INDEX ifk_sge_pregunta_sge_pregunta_cuadro_fila ON  sge_pregunta_cuadro (pregunta_fila);

                ALTER TABLE sge_pregunta_cuadro 
                    ADD CONSTRAINT fk_sge_pregunta_sge_pregunta_cuadro_fila FOREIGN KEY (pregunta_fila) 
                    REFERENCES sge_pregunta (pregunta);
                ";
        
        $this->get_db()->ejecutar($sql);
        
        $sql = "ALTER TABLE sge_pregunta ADD COLUMN dependiente_cuadro character(1) NOT NULL DEFAULT 'N'::bpchar";
        
        $this->get_db()->ejecutar($sql);

        $dir = $this->get_dir_ddl();
        
        $archivos = [
            $dir.'/80_Procesos/210_preguntas_con_respuestas_resultados_encuestado.sql',
            $dir.'/80_Procesos/240_estimar_cantidad_resultados.sql',
        ];
        
        foreach ($archivos as $archivo) {
            $this->get_db()->ejecutar_archivo($archivo);
        }
    }
    
    function negocio__43286()
    {
        $sql = "ALTER TABLE sge_grupo_detalle ADD COLUMN fecha_alta date NULL DEFAULT '2000-01-01'";
        
        $this->get_db()->ejecutar($sql);
    }
    
    /**
     * Opción de visualización para componentes de tipo check
     * Se agrega además un unique en la columna componente.
     */
    function negocio__44717()
    {        
        $sql = "ALTER TABLE sge_componente_pregunta ADD UNIQUE (componente)";
        
        $this->get_db()->ejecutar($sql);
        
        $sql = "ALTER TABLE sge_pregunta ADD COLUMN visualizacion_interruptor character(1) NOT NULL DEFAULT 'N'";
        
        $this->get_db()->ejecutar($sql);
    }
    
    function negocio__43013()
    {
        $sql = "ALTER TABLE int_persona
                    ALTER COLUMN resultado_descripcion TYPE character varying";
        
        $this->get_db()->ejecutar($sql);
    }
    
    function negocio__43833()
    {
        $this->migrar_tablas_arau('4_8_0');
    }
    
}
