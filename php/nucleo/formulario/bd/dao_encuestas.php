<?php

class dao_encuestas
{

	static function get_respuestas_respondido_formulario($respondido_formulario, $formulario_habilitado = 2)
	{
		$respondido_formulario = kolla::db()->quote($respondido_formulario);
		$formulario_habilitado = kolla::db()->quote($formulario_habilitado);

		$sql = "
			SELECT
				fhd.formulario_habilitado,
				fhd.formulario_habilitado_detalle,
				fhd.orden,
				rtas.respondido_formulario,
				rtas.encuesta_definicion,
				rtas.bloque,
				rtas.respuesta_codigo,
				rtas.respuesta_valor
			FROM
				sge_formulario_habilitado_detalle fhd
				LEFT JOIN (
					SELECT
						rf.respondido_formulario,
						rf.formulario_habilitado,
						re.respondido_encuesta,
						re.formulario_habilitado_detalle,
						rd.respondido_detalle,
						rd.encuesta_definicion,
						ed.bloque,
						rd.respuesta_codigo,
						rd.respuesta_valor
					FROM
						sge_respondido_formulario rf
						JOIN sge_respondido_encuesta re ON (re.respondido_formulario = rf.respondido_formulario)
						JOIN sge_respondido_detalle rd ON (re.respondido_encuesta = rd.respondido_encuesta)
						JOIN sge_encuesta_definicion ed ON (ed.encuesta_definicion = rd.encuesta_definicion)
					WHERE
						rf.respondido_formulario = $respondido_formulario
				) rtas ON 	  fhd.formulario_habilitado = rtas.formulario_habilitado
						  AND fhd.formulario_habilitado_detalle = rtas.formulario_habilitado_detalle
			WHERE
				fhd.formulario_habilitado = $formulario_habilitado
			ORDER BY
				fhd.orden ASC";

		return kolla::db()->consultar($sql);
	}

	static function get_respondido_formulario($respondido_formulario)
	{
		$respondido_formulario = kolla::db()->quote($respondido_formulario);

		$sql = "
            SELECT
                respondido_formulario,
				formulario_habilitado,
				codigo_recuperacion, 
				version_digest,
                terminado,
                fecha_terminado,
                respuesta_ampliada_terminada,
                fecha_respuesta_ampliada
            FROM
                sge_respondido_formulario
            WHERE
                respondido_formulario = $respondido_formulario";

		return kolla::db()->consultar_fila($sql);
	}

	/**
	 * @param type $formulario_habilitado id tabla
	 * @param type $codigo_externo cui.
	 */
	static function get_ya_respondio_externo($formulario_habilitado, $codigo_externo)
	{
		return abm::existen_registros('sge_respondido_encuestado', [
			'codigo_externo' => $codigo_externo,
			'formulario_habilitado' => $formulario_habilitado
		]);
	}

	/**
	 * Recupera la estructura de una encuesta
	 * 
	 * encuesta
	 *  |_ bloques
	 * 		|_ preguntas
	 * 			|_respuestas
	 * 	|_ dependencias
	 * 		|_ definiciones
	 * 
	 * Estos resultados se pueden cachear.
	 */
	static function get_modelo_encuesta($encuesta)
	{
		$encuestas = [];

		self::cargar_datos_encuesta($encuesta, $encuestas);
		self::cargar_datos_preguntas($encuesta, $encuestas);
		self::cargar_datos_respuestas($encuesta, $encuestas);
		self::cargar_datos_dependencias($encuesta, $encuestas);

		return $encuestas;
	}

	static function cargar_datos_dependencias($encuesta, &$encuestas)
	{
		$dependencias = catalogo::consultar('co_preguntas_dependientes', 'get_dependencias', [$encuesta]);

		// Si la encuesta se repite, lo va a recuperar de la cache (si está habilitada)
		// @todo debe ir al cache
		$deps = co_preguntas_dependientes::get_dependencias_definicion_optimizado($encuesta);

		$definicion = [];
		foreach ($deps as $dep) :
			$clave = $dep['pregunta_dependencia'] . '||' . $dep['encuesta_definicion'];

			if (!array_key_exists($clave, $definicion)) {
				// Claves necesarias para la definición
				$claves_necesarias_def = [
					'pregunta_dependencia',
					'encuesta_definicion',
					'encuesta',
					'bloque',
					'pregunta',
					'componente',
					'bloque_nombre',
					'pregunta_nombre'
				];

				$res = array_intersect_key($dep, array_flip($claves_necesarias_def));

				$res['definicion'] = []; // Acá van a ir las definiciones sobre la pregunta

				$definicion[$clave] = $res; // Acá van todas las dependencias
			}

			// Claves necesarias para la dependencia
			$claves_necesarias_dep = [
				'pregunta_dependencia',
				'dependencia_definicion',
				'encuesta', // @todo es necesario acá?
				'bloque', // @todo es necesario acá?
				'pregunta', // @todo es necesario acá?
				'condicion',
				'valor',
				'accion',
				'encuesta_definicion_accion',
				'bloque_accion',
				'pregunta_accion',
				'obligatoria',
				'componente_definicion',
			];

			$res = array_intersect_key($dep, array_flip($claves_necesarias_dep));

			$definicion[$clave]['definicion'][] = $res;
		endforeach;

		$encuestas['dependencias'] = $definicion;
	}

	static function get_elemento_con_id_interno($elemento)
	{
		$elemento = kolla::db()->quote($elemento);

		$sql = "
			SELECT
				el.elemento,
				el.descripcion AS elemento_descripcion,			
				el.elemento_externo,
				el.url_img AS elemento_img
			FROM
				sge_elemento el
			WHERE
				el.elemento = $elemento";

		return kolla::db()->consultar_fila($sql);
	}

	static function get_datos_habilitacion($habilitacion)
	{
		$habilitacion = kolla::db()->quote($habilitacion);

		$sql = "
            SELECT
                eh.habilitacion,
                eh.fecha_desde,
                eh.fecha_hasta,
                eh.paginado,
                eh.externa,
                eh.anonima,
                eh.estilo,
                eh.mostrar_progreso,
                eh.sistema,
                eh.password_se,
                eh.descripcion,
                eh.descarga_pdf,
                eh.url_imagenes_base,
                eh.generar_cod_recuperacion,
                eh.texto_preliminar,
                eh.imprimir_respuestas_completas,
                eh.publica,
                eh.comprobante,
                sis.estado as estado_sistema,
                encu.encuestado as encuestado,
                eh.permite_respuesta_parcial
            FROM
                sge_habilitacion AS eh
                LEFT JOIN sge_sistema_externo AS sis ON sis.sistema = eh.sistema
                LEFT JOIN sge_encuestado AS encu ON encu.usuario = sis.usuario
            WHERE
                eh.habilitacion = $habilitacion";

		return kolla::db()->consultar_fila($sql);
	}

	/**
	 * Se usa para detectar si el usuario ya respondio. Si no hay resultados no respondio.
	 * Sino se usa el concepto para mostrar en el ticket.
	 * 
	 * @param integer $habilitacion Identificador de habilitacion
	 * @param string $formulario_externo Identificador de formulario externo
	 * @return array Arreglo o falso
	 */
	static function get_formulario_habilitado($habilitacion, $formulario_externo)
	{
		$habilitacion = kolla::db()->quote($habilitacion);
		$formulario = kolla::db()->quote($formulario_externo);

		$sql = "
            SELECT
                fh.formulario_habilitado, 
                fh.nombre
            FROM
                sge_formulario_habilitado fh 
            WHERE
                    fh.habilitacion = $habilitacion
                AND fh.formulario_habilitado_externo = $formulario";

		return kolla::db()->consultar_fila($sql);
	}

	static function get_comprobante($comprobante)
	{
		$comprobante = quote($comprobante);

		$sql = "
            SELECT
                sge_comprobante.*
            FROM
                sge_comprobante
            WHERE
                comprobante = $comprobante";

		return toba::db()->consultar_fila($sql);
	}

	static function get_comprobantes($where = '1=1')
	{
		$sql = "
            SELECT
                sge_comprobante.*
            FROM
                sge_comprobante
            WHERE
                $where
            ORDER BY
                nombre";

		return toba::db()->consultar($sql);
	}

	/**
	 * Idem que método get_formulario_habilitado pero para implementaciones en las que el formulario_habilitado_externo no existía
	 * 
	 * @param integer $habilitacion Idenficador de habilitacion
	 * @param string $concepto_externo Identificador de concepto externo
	 * 
	 * @return array
	 */
	static function get_formulario_habilitado_legacy($habilitacion, $concepto_externo)
	{
		$habilitacion = kolla::db()->quote($habilitacion);
		$concepto = kolla::db()->quote($concepto_externo);

		$sql = "
            SELECT 
                fh.formulario_habilitado, 
                fh.nombre
            FROM
                sge_formulario_habilitado AS fh
                JOIN sge_concepto AS c ON fh.concepto = c.concepto
            WHERE
                    fh.habilitacion = $habilitacion
                AND c.concepto_externo =  $concepto";

		return kolla::db()->consultar_fila($sql);
	}

	/**
	 * Retorna los datos de todas las respuestas en una tabla asociada
	 */
	static function get_datos_respuestas_asociadas($tabla_asociada, $codigo, $descripcion, $orden_campo, $orden_tipo)
	{
		// @todo agregar validacion sobre $codigo y $descripcion ya que luego se usa directamente en una sql

		// Validar nombre de tabla (solo letras, números y guiones bajos)
		if (!preg_match('/^[a-zA-Z0-9_]+$/', $tabla_asociada)) {
			throw new toba_error('Tabla inválida');
		}

		// Validar nombres de columnas
		foreach ([$codigo, $descripcion] as $col) {
			if (!preg_match('/^[a-zA-Z0-9_]+$/', $col)) {
				throw new toba_error("Columna inválida: $col");
			}
		}

		// Validar tipo de orden
		$orden_tipo = trim(strtoupper($orden_tipo));
		if (!in_array($orden_tipo, ['ASC', 'DESC'])) {
			throw new toba_error("Orden inválido");
		}

		if ($orden_campo == 'codigo') {
			$campo = "t.$codigo";
		} else {
			$campo = "t.$descripcion";
		}

		$sql = "
			SELECT
				t.$codigo AS respuesta,
				t.$descripcion AS respuesta_valor
			FROM
				$tabla_asociada AS t
			ORDER BY
				$campo $orden_tipo";

		return kolla::db()->consultar($sql);
	}

	/**
	 * Validacion externa ya que no controlo el where
	 * @param type $where
	 * @return type
	 */
	static function get_paises($where = null)
	{
		$where = isset($where) ? " WHERE " . $where : '';

		$sql = "
			SELECT 
				pais AS clave,
				nombre AS nombre
			FROM
				mug_paises
			$where
			ORDER BY nombre";

		return kolla::db()->consultar($sql);
	}

	static function get_provincias($pais = null)
	{
		$clausulas = ['1=1'];

		if (isset($pais)) {
			$clausulas[] = 'pais = ' . toba::db()->quote($pais);
		}

		$where = implode(' AND ', $clausulas);

		$sql = "
			SELECT 
				p.provincia AS clave,
				p.nombre AS nombre
			FROM
				mug_provincias	as p
			WHERE
				$where
			ORDER BY
				nombre";

		return kolla::db()->consultar($sql);
	}

	static function get_departamentos($provincia = null)
	{
		$clausulas = ['1=1'];

		if (isset($provincia)) {
			$clausulas[] = 'provincia = ' . toba::db()->quote($provincia);
		}

		$where = implode(' AND ', $clausulas);

		$sql = "
			SELECT 
				dp.dpto_partido AS clave,
				dp.nombre AS nombre
			FROM
				mug_dptos_partidos AS dp
			WHERE
				$where
			ORDER BY
				nombre";

		return kolla::db()->consultar($sql);
	}

	static function get_localidades($departamento = null)
	{
		$clausulas = ['1=1'];

		if (!is_null($departamento)) {
			$departamento = toba::db()->quote($departamento);
			$clausulas[] = "dpto_partido = $departamento";
		}

		$where = implode(' AND ', $clausulas);

		$sql = "
			SELECT 
				l.localidad AS clave,
				l.nombre AS nombre
			FROM
				mug_localidades AS l
			WHERE
				$where
			ORDER BY
				nombre";

		return kolla::db()->consultar($sql);
	}

	static function get_localidad($localidad)
	{
		$localidad = toba::db()->quote($localidad);

		$sql = "
			SELECT 
				l.localidad AS clave,
				l.nombre AS nombre
			FROM
				mug_localidades AS l
			WHERE
				localidad = $localidad";

		return kolla::db()->consultar_fila($sql);
	}


	/**
	 * Obtiene el detalle de una planilla
	 * 
	 * @param string $form_habilitado Identificador de formulario habilitado
	 * @param boolean $filtrar_activos Si es verdadero filtra por estado = A
	 * @return array Datos del formulario habilitado
	 */
	static function get_planilla_id($form_habilitado, $filtrar_activos = true)
	{
		$form_habilitado = kolla::db()->quote($form_habilitado);

		if ($filtrar_activos) {
			$where = "fh.estado = 'A'";
		} else {
			$where = '1=1';
		}

		$sql = "
			SELECT
				fh.formulario_habilitado,
				fh.nombre AS formulario_nombre,
				el.descripcion AS elemento_descr,
				fhd.formulario_habilitado_detalle AS fhd,
				fhd.encuesta,
				fhd.elemento,
				fhd.orden
			FROM
				sge_formulario_habilitado_detalle AS fhd
				JOIN sge_formulario_habilitado AS fh ON fhd.formulario_habilitado = fh.formulario_habilitado
				LEFT JOIN sge_elemento AS el ON fhd.elemento = el.elemento
			WHERE
					fh.formulario_habilitado = $form_habilitado
				AND $where
			ORDER BY
				orden ASC";

		return kolla::db()->consultar($sql);
	}

	/**
	 * Helpers internos. Se cachean en la llamada a las funciones que los usan.
	 */

	private static function cargar_datos_preguntas($encuesta, &$encuestas)
	{
		$encuestas['bloques'] = [];
		$bloques = &$encuestas['bloques'];

		$datos_preguntas = self::get_datos_preguntas($encuesta);

		$bloque = -1;

		foreach ($datos_preguntas as &$pregunta) :
			if ($bloque != $pregunta['bloque']) {
				$bloque = $pregunta['bloque'];
				$bloques[$bloque] = [
					'bloque' => $bloque,
					'nombre' => $pregunta['bloque_nombre']
				];
				$bloques[$bloque]['preguntas'] = [];
			}

			unset($pregunta['encuesta']);
			unset($pregunta['bloque']);
			unset($pregunta['bloque_nombre']);

			$bloques[$bloque]['preguntas'][$pregunta['encuesta_definicion']] = $pregunta;
		endforeach;
	}

	/**
	 * Devuelve las preguntas y sus posibles respuestas.
	 */
	private static function cargar_datos_respuestas($encuesta, &$array_encuesta)
	{
		$bloques = &$array_encuesta['bloques']; // Los bloques a rellenar

		$datos_preguntas_respuestas = self::get_datos_preguntas_respuestas_kolla($encuesta);

		foreach ($datos_preguntas_respuestas as $respuesta) {

			$r_bloque = $respuesta['bloque'];
			$r_pregunta_nro = $respuesta['encuesta_definicion'];

			if (!isset($bloques[$r_bloque]['preguntas'][$r_pregunta_nro])) {
				throw new Exception('Error crítico al cargar datos de respuestas.');
			}

			$pregunta = &$bloques[$r_bloque]['preguntas'][$r_pregunta_nro];

			if ($respuesta['tabla_asociada'] != '') {
				if (!isset($pregunta['respuestas'])) {
					$pregunta['respuestas'] = catalogo::consultar(
						'dao_encuestas',
						'get_datos_respuestas_asociadas',
						[
							$respuesta['tabla_asociada'],
							$respuesta['tabla_asociada_codigo'],
							$respuesta['tabla_asociada_descripcion'],
							$respuesta['tabla_asociada_orden_campo'],
							$respuesta['tabla_asociada_orden_tipo']
						]
					);
				}
			} else {
				$indice = $respuesta['respuesta_orden'] ?? 0;

				unset($respuesta['tabla_asociada']);
				unset($respuesta['tabla_asociada_codigo']);
				unset($respuesta['tabla_asociada_descripcion']);
				unset($respuesta['tabla_asociada_orden_campo']);
				unset($respuesta['tabla_asociada_orden_tipo']);

				unset($respuesta['encuesta_definicion']);
				unset($respuesta['bloque']);
				unset($respuesta['pregunta']);
				unset($respuesta['respuesta_orden']);

				$pregunta['respuestas'][$indice] = $respuesta;
			}
		}

		// foreach ($datos_preguntas_respuestas as &$respuesta) :
		// 	$r_bloque = $respuesta['bloque'];
		// 	$r_pregunta_nro = $respuesta['encuesta_definicion'];

		// 	if (!isset($bloques[$r_bloque]['preguntas'][$r_pregunta_nro])) {
		// 		throw new Exception("Error crítico al cargar datos de respuestas.");
		// 	}

		// 	$pregunta = &$bloques[$r_bloque]['preguntas'][$r_pregunta_nro];

		// 	if ($respuesta['tabla_asociada'] != '') : // Cargo de la tabla, no están en el arreglo
		// 		//-- Se cachea
		// 		$respuestas = catalogo::consultar(
		// 			'dao_encuestas',
		// 			'get_datos_respuestas_asociadas', 
		// 			[
		// 				$respuesta['tabla_asociada'], 
		// 				$respuesta['tabla_asociada_codigo'],
		// 				$respuesta['tabla_asociada_descripcion'],
		// 				$respuesta['tabla_asociada_orden_campo'], 
		// 				$respuesta['tabla_asociada_orden_tipo']
		// 			]);

		// 		// $indice = 0;
		// 		// $pregunta['respuestas'] = [];
		// 		$pregunta['respuestas'] = $respuestas;

		// 		// foreach($respuestas as $rta_tabla) {
		// 		// 	// $pregunta['respuestas'][$indice++] = $rta_tabla;
		// 		// 	$pregunta['respuestas'][] = $rta_tabla;
		// 		// }
		// 	else :
		// 		$indice = $respuesta['respuesta_orden'] ?? 0;

		// 		unset($respuesta['tabla_asociada']);
		// 		unset($respuesta['tabla_asociada_codigo']);
		// 		unset($respuesta['tabla_asociada_descripcion']);
		// 		unset($respuesta['tabla_asociada_orden_campo']);
		// 		unset($respuesta['tabla_asociada_orden_tipo']);

		// 		unset($respuesta['encuesta_definicion']);
		// 		unset($respuesta['bloque']);
		// 		unset($respuesta['pregunta']); 
		// 		unset($respuesta['respuesta_orden']);

		// 		$pregunta['respuestas'][$indice] = $respuesta;
		// 	endif;
		// endforeach;

		// ei_arbol($pregunta);
	}

	private static function cargar_datos_encuesta($encuesta, &$encuestas)
	{
		$encuesta = toba::db()->quote($encuesta);

		$sql = "
			SELECT
				encuesta,
				nombre,
				descripcion,
				estado,
				texto_preliminar
			FROM
				sge_encuesta_atributo
			WHERE
				encuesta = $encuesta";

		$encuestas['encuesta'] = kolla::db()->consultar_fila($sql);
	}

	/**
	 * Retorna los datos de todas las preguntas de la encuesta dada ordenados por bloque y numero de pregunta
	 * 
	 * @param string $encuesta Identificador de la encuesta
	 * @return array Datos de preguntas
	 */
	private static function get_datos_preguntas($encuesta)
	{
		$encuesta = toba::db()->quote($encuesta);

		$sql = "
			SELECT
				ed.encuesta_definicion,
				ed.bloque,
				ed.pregunta,
				b.nombre AS bloque_nombre,
				p.nombre AS pregunta_nombre,
				cp.componente AS componente,
				ed.obligatoria AS obligatoria,
				p.tabla_asociada,
				p.tabla_asociada_codigo,
				p.tabla_asociada_descripcion,
				p.tabla_asociada_orden_campo,
				p.tabla_asociada_orden_tipo,
				p.unidad_gestion,
				p.descripcion_resumida,
				p.ayuda,
				p.oculta,
				p.visualizacion_horizontal,
				p.minimo_selecciones,
				p.maximo_selecciones,
				p.expandir_ayuda,
				p.utiliza_datos_tabla,
				p.intervalo_salto,
				p.dependiente_cuadro,
				p.visualizacion_interruptor,
				p.fecha_limite_inferior,
				p.fecha_limite_superior,
				rec.encuesta_definicion AS encuesta_definicion_receptora,
				pe.respuesta AS opcion_respuesta_exclusiva,
				CASE WHEN dep.pregunta_receptora IS NOT NULL
					THEN true
        			ELSE false
    			END AS es_dependiente
			FROM
				sge_encuesta_definicion ed
				JOIN sge_pregunta p ON ed.pregunta = p.pregunta
				JOIN sge_bloque b ON ed.bloque = b.bloque
				JOIN sge_componente_pregunta cp ON cp.numero = p.componente_numero
				LEFT JOIN sge_pregunta_cascada pc
					ON pc.pregunta_disparadora = ed.pregunta
				LEFT JOIN sge_encuesta_definicion rec
					ON 		rec.pregunta = pc.pregunta_receptora
						AND rec.bloque = ed.bloque
						AND rec.orden = ed.orden + 1
				LEFT JOIN sge_pregunta_respuesta_exclusiva AS pe
					ON pe.pregunta = p.pregunta
				LEFT JOIN sge_pregunta_cascada dep
        			ON dep.pregunta_receptora = ed.pregunta
			WHERE
				ed.encuesta = $encuesta
			ORDER BY
				b.orden,
				ed.orden";

		return kolla::db()->consultar($sql);
	}


	/**
	 * Devuelve los datos de todas las respuestas posibles a preguntas de la encuesta dada
	 * 
	 * @param string $encuesta Identificador de la encuesta
	 * @return array Respuestas
	 */
	private static function get_datos_preguntas_respuestas_kolla($encuesta)
	{
		$encuesta = toba::db()->quote($encuesta);

		$sql = "
			SELECT
				ed.encuesta_definicion,
				ed.bloque,
				ed.pregunta,
				r.respuesta,
				CASE WHEN r.valor_tabulado IS NULL
					THEN ''
					ELSE r.valor_tabulado
				END,
				r.valor_tabulado AS respuesta_valor,	
				pr.orden AS respuesta_orden,
				-- Bloque de tabla asociada	
				p.tabla_asociada,
				p.tabla_asociada_codigo,
				p.tabla_asociada_descripcion,
				p.tabla_asociada_orden_campo,
				p.tabla_asociada_orden_tipo
			FROM
				sge_encuesta_definicion ed 
				JOIN sge_pregunta p ON ed.pregunta = p.pregunta
				JOIN sge_componente_pregunta cp ON p.componente_numero = cp.numero
				LEFT JOIN sge_pregunta_respuesta pr ON ed.pregunta = pr.pregunta
				LEFT JOIN sge_respuesta r ON r.respuesta = pr.respuesta
			WHERE
				ed.encuesta = $encuesta
			ORDER BY
				ed.orden,
				pr.orden";

		return kolla::db()->consultar($sql);
	}
}
