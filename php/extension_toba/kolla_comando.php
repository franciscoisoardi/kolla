<?php

use SIU\AraiJsonMigrator\AraiMigratorManager;
use SIU\AraiJsonMigrator\AraiMigrator;
use ProgressBar\Manager;

class kolla_comando extends toba_aplicacion_comando_base 
{
    /**
     * Migra la base de datos de negocio. Util para entornos de desarrollo para testeos de migracion.
     * Parámetros: -d desde -h hasta, con formato de version x.y.z
     */
    function opcion__migrar_negocio($parametros)
    {
        $this->modelo->migrar_negocio($parametros);
    }
    
    /**
	 * Migra una instalación previa del proyecto
	 */	
	function opcion__migrar($parametros)
	{
        if (isset($parametros['--desde']) && trim($parametros['--desde']) != '') {
            $desde = new toba_version($parametros['--desde']);
            $hasta = $this->modelo->get_version_nueva();
            
            if ($desde->es_menor($hasta)) {
                $this->modelo->migrar($desde, $hasta);
            }
        } else {
            $this->manejador_interface->separador();
            $this->manejador_interface->error('Falta el parametro --desde x.y.z', true);
            $this->manejador_interface->separador();
            
            exit(1);
        }
	}
    
    /**
     * Genera un script que permite cambiar los permisos de los objetos de la base de datos del proyecto.
     * Parámetros: --ejecutar permite ejecutar los cambios directamente, de lo contrario se genera el script.
     */
    function opcion__cambiar_permisos_base($parametros)
    {
        $this->modelo->cambiar_permisos_base($parametros);
    }

    /**
     * Actualiza la base de negocio actualmente instalada con todos los cambios nuevos no ejecutados.
     * Util en entornos de desarrollo. Se aclara para que no oscurezca.
     */
    function opcion__actualizar_desarrollo()
    {
        $this->modelo->actualizar_desarrollo();
    }
    
    /**
	 * Arma archivo JSON con las personas y cuentas para importar en arai-usuarios
	 *
	 * @param array $parametros
	 * 		array(
	 * 			'-d' => $this->get_instalacion()->get_dir() . '/usersExportFiles/',
	 *			'-f' => 'usuarios_' . date('YmdHis'),
	 *			'-m' => 'toba',
	 *			'-e' => 'toba@siu.edu.ar',
	 *			'--mascara' => "<apellido>, <nombres>" O una combinacion de patron similar
	 *			'--excluir-bloqueados'  para indicar que no se quieren las cuentas bloqueadas
	 * 		)
	 * @throws Exception
	 */
    function opcion__exportar_usuarios_arai($parametros)
	{
		$parametrosDefault = [
			'-d' => $this->modelo->get_instalacion()->get_dir() . '/usersExportFiles/',
			'-f' => 'usuarios_' . date('YmdHis'),
			'-m' => 'kolla',
			'-e' => 'kolla@siu.edu.ar',
		];
        
		$parametros = array_merge($parametrosDefault, $parametros);

		$this->manejador_interface->mensaje('Creando JSON de personas y cuentas:', false);
		$this->manejador_interface->enter();

		$pathMigration = $parametros['-d'];
        
		try {
			toba_manejador_archivos::crear_arbol_directorios($pathMigration);
		} catch(toba_error $e) {
			toba_logger::instancia()->error($e->getMessage());
			toba_logger::instancia()->error("No se pudo crear la carpeta $pathMigration. ¿Problemas de permisos?");
            
			throw new toba_error('No se pudo crear la carpeta indicada. ¿Problemas de permisos?');
		}
        
		$tokens = (isset($parametros['--mascara'])) ? $this->recuperar_tokens_indicativos($parametros['--mascara']) : array();
		$excluir_bloqueados = isset($parametros['--excluir-bloqueados']);
		
		// obtengo los usuarios para generar el JSON
		$datosUsuarios = $this->modelo->getDatosUsuariosKolla($tokens, $excluir_bloqueados);
		$totalUsuarios = count($datosUsuarios);

		// Inicializo la barra de progreso
		$progressBar = new Manager(0, $totalUsuarios, 120);

		/* @var AraiMigratorManager $araiMigratorManager */
		$araiMigratorManager = new AraiMigratorManager();

		/* @var AraiMigrator $araiMigratorUsuarios */
		$araiMigratorUsuarios = new AraiMigrator('usersExport', utf8_e_seguro('Exportación de usuarios para SIU-Araí.'), $parametros['-m'], $parametros['-e']);

		$cantidadPersonasAgregadas = 0;
		$cantidadCuentasAgregadas = 0;

		// Recorro los usuarios
		foreach($datosUsuarios as $datosUsuario) :
            if (!preg_match('/^[a-z\d_.-]{1,60}$/i', $datosUsuario['usuario'])) {
                throw new toba_error("Identificador de usuario no valido: {$datosUsuario['usuario']}");
            }

			// codifico a UTF-8
			$datosUsuario = array_a_utf8($datosUsuario);

			/* @var Person $person */
			$person = $this->modelo->generatePersonKolla($datosUsuario);

			// Genero la cuenta
			/* @var Account $account */
			$account = $this->modelo->generateAccountApp($datosUsuario, $person);
			if (isset($account)) {
				$araiMigratorUsuarios->addAccount($account);
				$cantidadCuentasAgregadas++;
			} else {
				// Agrego la persona
				$araiMigratorUsuarios->addPerson($person);
				$cantidadPersonasAgregadas++;
			}

			$progressBar->advance();
		endforeach;
        
		// Guardo la informacion en el archivo JSON
		$path = $pathMigration . $parametros['-f'] . '.json';
		$araiMigratorManager->save($path, $araiMigratorUsuarios);
        
		$this->manejador_interface->enter();
		$this->manejador_interface->mensaje("--------------------------------------------------------------------", false);
		$this->manejador_interface->enter();
		$this->manejador_interface->mensaje("Resumen: ($path)", false);
		$this->manejador_interface->enter();
		$this->manejador_interface->mensaje("--------", false);
		$this->manejador_interface->enter();
		$this->manejador_interface->mensaje("Total de usuarios: $totalUsuarios", false);
		$this->manejador_interface->enter();
		$this->manejador_interface->mensaje("Cantidad de personas exportadas: $cantidadPersonasAgregadas", false);
		$this->manejador_interface->enter();
		$this->manejador_interface->mensaje("Cantidad de cuentas exportadas: $cantidadCuentasAgregadas", false);
		$this->manejador_interface->enter();
		$this->manejador_interface->enter();
		$this->manejador_interface->mensaje("--------------------------------------------------------------------", false);
		$this->manejador_interface->enter();
	}
    
    /**
     * Ventana que utiliza el instalador para migrar la base
     * Parámetros: --desde con formato de version x.y.z
     */
    function opcion__migrar_modelo($parametros)
    {
        $this->modelo->migrar_modelo($parametros);
    }
    
    /**
     * Actualiza secuencias de la base de kolla
     */
    function opcion__actualizar_secuencias()
    {
        $this->modelo->actualizar_secuencias();
        
        $this->manejador_interface->enter();
		$this->manejador_interface->mensaje('Secuencias actualizadas!', false);
    }
}