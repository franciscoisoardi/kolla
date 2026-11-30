<?php

require_once(dirname(__FILE__).'/../modelo/migraciones/kolla_migrador.php');
require_once(dirname(__FILE__).'/../nucleo/dba/dba.php');

use SIU\AraiJsonMigrator\Entities\Person;
use SIU\AraiJsonMigrator\Util\Documento;

use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Phinx\Console\PhinxApplication;

class kolla_modelo extends toba_aplicacion_modelo_base
{
   
    public function instalar($datos_servidor)
    {
        parent::instalar($datos_servidor);
        
        // Crear la base de negocio
        $this->migrarDb();
        // Agregar invitado a la instancia
        $this->agregarInvitado();
        $this->actualizar_secuencias();
    }

    /**
	 * Ejecuta los scripts de migración entre dos versiones específicas del sistema
	 * @param toba_version $desde
	 * @param toba_version $hasta
	 */
	function migrar(toba_version $desde, toba_version $hasta)
	{
        $this->manejador_interface->separador();
        $this->manejador_interface->mensaje("Comienza el proceso de migracion de version $desde a $hasta");
        $this->manejador_interface->separador();

        $migrador = new kolla_migrador($this->get_db(), $this->manejador_interface);
        $migrador->migrar($desde, $hasta);

        // Migración Phinx
        $this->migrarDb();
        $this->actualizar_secuencias();
	}

    function get_version_proyecto()
    {
        return $this->proyecto->get_version_proyecto();
    }

    /**
     * 
     * @param type $parametros
     * @param type $base Si es una instalación nueva, la base la provee el núcleo de toba en la ventana de cargar_datos. 
     *                   De lo contrario si es una actualización, es seguro consultar a $this->proyecto->get_db_negocio()
     */
    function migrar_modelo($parametros, $base=null)
    {
        // Migración legacy
        if (isset($parametros['--desde']) && trim($parametros['--desde']) != '') {
            // La versión desde viene seteada por el instalador y el comando se lanza con una subclase de un paso
            $desde = new toba_version($parametros['--desde']);
            
            $hasta = $this->proyecto->get_version_proyecto();
            
            if ($desde->es_menor($hasta)) {
                $this->manejador_interface->separador();
                $this->manejador_interface->mensaje("Comienza el proceso legacy de migracion de version $desde a $hasta");
                $this->manejador_interface->separador();

                $migrador = new kolla_migrador($this->get_db(), $this->manejador_interface);
                $migrador->migrar($desde, $hasta);    
            }
        } else {
            $this->manejador_interface->separador();
            $this->manejador_interface->error('Falta el parametro --desde x.y.z', true);
            $this->manejador_interface->separador();
            
            exit(1);
        }
        
        // Migración Phinx
        $this->migrarDb();
        $this->actualizar_secuencias();
    }
    
    public function actualizar_secuencias()
    {
        $schema = $this->get_db()->quote($this->get_db()->get_schema());

        $this->get_db()->ejecutar("SELECT actualizar_secuencias($schema)");
        
        $this->manejador_interface->mensaje('Secuencias actualizadas.');
    }
    
    private function get_db()
    {
        return $this->proyecto->get_db_negocio();
    }
    
    private function agregarInvitado()
    {
        try {
            toba::instancia()->get_info_usuario('invitado_kolla');
        } catch (toba_error $e) { // Si da toba_error es porque no existe el usuario en la instanacia
            // Usuario invitado
            toba::instancia()->agregar_usuario('invitado_kolla', 'Usuario Anónimo predeterminado SIU-Kolla', toba_usuario::generar_clave_aleatoria(8));
            toba::instancia()->vincular_usuario($this->get_proyecto()->get_id(), 'invitado_kolla', 'guest');
        }
    }
    
    /**
     * Proceso de migración utilizando Phinx
     * 
     * @throws Exception
     */
    private function migrarDb()
    {
        $this->manejador_interface->mensaje('Comienza migracion con Phinx...');

        // Crea una instancia de la aplicación Phinx
        $app = new PhinxApplication();
        $app->setAutoExit(false); // Evita que termine el script PHP al ejecutarse

        // Define los parámetros para la migración
        $input = new ArrayInput([
            'command' => 'migrate',
            //'--environment' => 'default', // Cambia el entorno si es necesario
            '--configuration' => __DIR__ . '/../../phinx.php', // Ruta al archivo de configuración de Phinx
        ]);

        // Configura la salida para capturar mensajes
        $output = new BufferedOutput();

        // Ejecuta el comando
        $exitCode = $app->run($input, $output);

        // Verifica el resultado
        if ($exitCode === 0) {
            $this->manejador_interface->mensaje('Migracion exitosa. Utilizar ./bin/phinx status para mas informacion.');
        } else {
            echo $output->fetch(); // Muestra la salida del error

            throw new \Exception('Ocurrio un error al migrar la base de datos con Phinx.');
        }
    }
    
    public function getDatosUsuariosKolla($tokens = array(), $sin_bloqueados = false)
	{
		$db_arai = $this->get_instancia()->get_db();
		$where = '1=1';
		if ($sin_bloqueados) {
			$where .= ' AND u.bloqueado = 0';
		}
        
        $schema_toba  = $this->get_instancia()->get_db()->get_schema();
        $schema_kolla = $this->get_db()->get_schema();
        		
		$sql = "
            SELECT
                sge_encuestado.usuario,
                sge_encuestado.nombres,
                sge_encuestado.apellidos,
                sge_encuestado.apellidos||', '||sge_encuestado.nombres AS nombre_completo,
                apex_usuario.bloqueado,
                sge_encuestado.email,
                apex_usuario.clave,
                CASE
                    WHEN lower(apex_usuario.autentificacion) = 'bcrypt' THEN 'crypt'
                    WHEN lower(apex_usuario.autentificacion) = 'sha256' OR lower(apex_usuario.autentificacion) = 'sha512' THEN 'sha'
                    ELSE lower(apex_usuario.autentificacion)
                END autentificacion,
                sge_encuestado.sexo AS genero,
                sge_encuestado.documento_tipo,
                sge_encuestado.documento_numero
            FROM
                $schema_kolla.sge_encuestado
                JOIN $schema_kolla.sge_documento_tipo ON sge_encuestado.documento_tipo = sge_documento_tipo.documento_tipo
                JOIN $schema_toba.apex_usuario ON sge_encuestado.usuario = apex_usuario.usuario
                JOIN $schema_toba.apex_usuario_proyecto ON sge_encuestado.usuario = apex_usuario_proyecto.usuario AND apex_usuario_proyecto.proyecto = :toba_proyecto
                JOIN $schema_toba.apex_usuario_grupo_acc ON apex_usuario_proyecto.usuario_grupo_acc = apex_usuario_grupo_acc.usuario_grupo_acc AND apex_usuario_grupo_acc.proyecto = :toba_proyecto
            WHERE
                $where";
        
        $sentencia = $db_arai->sentencia_preparar($sql);
        $datosUsuariosToba = $db_arai->sentencia_consultar($sentencia, ['toba_proyecto' => $this->get_proyecto()->get_id()]);
        
		$datosUsuarios = [];
		foreach($datosUsuariosToba as $clave => $datosUsuarioToba) :
			$datosUsuarios[$clave] = [
				'usuario' => $datosUsuarioToba['usuario'],
				'nombres' => trim($datosUsuarioToba['nombres']),
				'apellidos' => trim($datosUsuarioToba['apellidos']),
				'nombre_completo' => trim($datosUsuarioToba['nombre_completo']),
				'bloqueado' => strval($datosUsuarioToba['bloqueado']),
				'emails' => trim($datosUsuarioToba['email']) != "" ? trim($datosUsuarioToba['email']) : NULL,
				'clave' => $datosUsuarioToba['clave'],
				'autentificacion' => $datosUsuarioToba['autentificacion'],
                'documento_tipo' => $datosUsuarioToba['documento_tipo'],
                'documento_numero' => $datosUsuarioToba['documento_numero'],
                'genero' => $datosUsuarioToba['genero'],
			];
		endforeach;
        
		return $datosUsuarios;
	}
    
    /**
	 * @param array $datosUsuario
	 * @return Person
	 */
	public function generatePersonKolla(array $datosUsuario)
	{
		/* @var Person $person */
		$person = new Person();
		// nombre y apellido
		if (isset($datosUsuario['nombres'])) {
			$person->setGivenName($datosUsuario['nombres']);
		}
		if (isset($datosUsuario['apellidos'])) {
			$person->setSn($datosUsuario['apellidos']);
		}
		if (isset($datosUsuario['nombre_completo'])) {
			$person->setCn($datosUsuario['nombre_completo']);
		}
		// persona bloqueada
		if (isset($datosUsuario['bloqueado'])) {
			$person->setBloqueada($datosUsuario['bloqueado']);
		}
		// Email de la persona
		if (!empty($datosUsuario['emails'])) {
			$person->setMail($datosUsuario['emails']);
		}
        // DNI de la persona
		if (isset($datosUsuario['documento_tipo']) && isset($datosUsuario['documento_numero'])) {
            if ($datosUsuario['documento_tipo'] == 3 && toba_ef_cuit::validar_cuit($datosUsuario['documento_numero']) !== true) {
                throw new toba_error("El CUIL/CUIT de {$datosUsuario['usuario']} no es valido. Debe corregirlo antes de continuar.");
            } else if ($datosUsuario['documento_tipo'] == 3) { // Si es un CUIL/CUIT válido, le saco el DNI
                $person->setExtra(['cuit' => $datosUsuario['documento_numero']]);
                
                $datosUsuario['documento_numero'] = substr($datosUsuario['documento_numero'], 2, 8);
            }
            
            $datosUsuario['documento_tipo'] = $this->get_tipo_doc_arai($datosUsuario['documento_tipo']);
            
            $documento = new Documento($datosUsuario['documento_tipo'], (string)$datosUsuario['documento_numero']);
            $person->setDocumento($documento);
		}
		// genero de la persona
		if (isset($datosUsuario['genero'])) {
			$person->setGenero($datosUsuario['genero']);
		}

		return $person;
	}
    
    function get_tipo_doc_arai($tipo)
    {
        switch ($tipo) {
            case 0:
            case 1:
                $tipo = 'DNI';
                break;
            case 2:
                $tipo = 'Cédula';
                break;
            case 3: // El CUIL/CUIT pasa a ser DNI
                $tipo = 'DNI';
                break;
            case 18:
                $tipo = 'LE';
                break;
            case 19:
                $tipo = 'LC';
                break;
            case 90:
                $tipo = 'Pasaporte';
                break;
            default :
                $tipo = 'DNI';
                break;
        }
        
        return $tipo;
    }
    
    function cambiar_permisos_base($parametros)
	{
        define('apex_pa_proyecto', 'kolla');
        
        if (isset($parametros['--ejecutar'])) {
            $ejecutar = true;
        } else {
            $ejecutar = false;
        }
        
        $this->manejador_interface->titulo('Cambiar Permisos de la Base');
        
        $usuarios = rs_convertir_asociativo($this->get_usuarios_bd(true), array('usuario'), 'usuario');
        $super_usuario = $this->manejador_interface->dialogo_lista_opciones($usuarios, 'Seleccionar Usuario Administrador', false, 'Usuario', true);
        
        $clave = $this->manejador_interface->dialogo_ingresar_texto('Clave de "'.$super_usuario.'"', true);
        
        $usuarios = rs_convertir_asociativo($this->get_usuarios_bd(), array('usuario'), 'usuario');
        $usuario = $this->manejador_interface->dialogo_lista_opciones($usuarios, 'Seleccionar Usuario de Aplicacion', false, 'Usuario', true);
        
        $dba = new dba($super_usuario, $clave, $ejecutar, $this->manejador_interface);
        $dba->permisos_simple($usuario);
	}
	
	function get_usuarios_bd($super=false)
	{
        $clausulas = [
            'rolcanlogin = true'
        ];

		if ($super) {
			$clausulas[] = 'rolsuper = true';
		} else {
            $clausulas[] = "rolname <> 'postgres'";
        }
        
        $where = implode(' AND ', $clausulas);
        
		$sql = "
            SELECT
                rolname AS usuario
            FROM
                pg_roles
            WHERE
                $where
            ORDER BY
                rolname";
		
		return toba::db()->consultar($sql);
	}

}