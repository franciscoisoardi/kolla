<?php

class info_catalogo 
{
    static function clase__metodo()
    {
        return [
            'parametros' => [
                'parametro_1',
                'parametro_2',
            ]
        ];
    }

    static function consultas_formularios__get_formulario_habilitado()
    {
        return [
            'parametros' => [
                'formulario_habilitado'
            ]
        ];
    }

    static function consultas_habilitaciones__get_datos_formulario_habilitado_publico()
    {
        return [
            'parametros' => [
                'id_habilitacion',
                'id_formulario',
            ]
        ];
    }

    static function consultas_habilitaciones__get_datos_habilitacion_x_form_hab()
    {
        return [
            'parametros' => [
                'formulario_habilitado'
            ]
        ];
    }

    static function consultas_mgi__get_institucion_local()
    {
        return [
            'parametros' => []
        ];
    }

    static function dao_encuestas__get_datos_respuestas_asociadas()
    {
        return [
            'parametros' => [
                'tabla_asociada',
                'codigo',
                'descripcion',
                'orden_campo',
                'orden_tipo'
            ]
        ];
    }

    static function dao_encuestas__get_planilla_id()
    {
        return [
            'parametros' => [
                'form_habilitado',
                'filtrar_activos'
            ]
        ];
    }

    static function dao_encuestas__get_modelo_encuesta()
    {
        return [
            'parametros' => [
                'encuesta'
            ]
        ];
    }

    static function dao_encuestas__get_elemento_con_id_interno()
    {
        return [
            'parametros' => [
                'elemento'
            ]
        ];
    }

    static function dao_encuestas__get_datos_habilitacion()
    {
        return [
            'parametros' => [
                'habilitacion'
            ]
        ];
    }

    static function dao_encuestas__get_localidad()
    {
        return [
            'parametros' => [
                'localidad'
            ]
        ];
    }

    static function dao_encuestas__get_paises()
    {
        return [
            'parametros' => [
                'where'
            ]
        ];
    }

    static function dao_encuestas__get_provincias()
    {
        return [
            'parametros' => [
                'where'
            ]
        ];
    }

    static function dao_encuestas__get_departamentos()
    {
        return [
            'parametros' => [
                'where'
            ]
        ];
    }

    static function dao_encuestas__get_localidades()
    {
        return [
            'parametros' => [
                'departamento'
            ]
        ];
    }

    static function consultas_usuarios__get_datos_usuario_privado()
    {
        return [
            'parametros' => []
        ];
    }

    static function consultas_usuarios__get_codigo_encuestado()
    {
        return [
            'parametros' => [
                'usuario'
            ]
        ];
    }

    static function consultas_usuarios__get_encuestado_por_usuario()
    {
        return [
            'parametros' => [
                'usuario'
            ]
        ];
    }

    static function consultas_encuestas__get_pregunta_encuesta_definicion()
    {
        return [
            'parametros' => [
                'encuesta_definicion'
            ]
        ];
    }

    static function consultas_encuestas__posee_opcion_exclusiva()
    {
        return [
            'parametros' => [
                'pregunta'
            ]
        ];
    }

    static function consultas_encuestas__get_estilo()
    {
        return [
            'parametros' => [
                'estilo'
            ]
        ];
    }

    static function co_preguntas__es_pregunta_dependiente_encuesta_definicion()
    {
        return [
            'parametros' => [
                'encuesta_definicion'
            ]
        ];
    }

    static function co_preguntas__get_pregunta_dependiente_encuesta()
    {
        return [
            'parametros' => [
                'encuesta_definicion'
            ]
        ];
    }

    static function co_preguntas_dependientes__get_dependencias()
    {
        return [
            'parametros' => [
                'encuesta'
            ]
        ];
    }

    static function co_preguntas_dependientes__get_dependencias_definicion()
    {
        return [
            'parametros' => [
                'encuesta'
            ]
        ];
    }

}