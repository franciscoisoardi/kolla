<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;
use Phinx\Config\Config;
use Phinx\Db\Adapter\AdapterFactory;

final class Usuarios extends AbstractMigration
{
    public function up()
    {
        $usuarios = $this->getAdministradores();

        // Formateo para la api
        $datos = [];
        foreach ($usuarios as $usuario) :
            if (!$this->existeEncuestado($usuario['usuario'])) {
                $datos[] = [
                    'usuario' => $usuario['usuario'],
                    'guest' => 'N'
                ];
            }
        endforeach;

        if (!empty($datos)) {
            $table = $this->table('sge_encuestado');
            $table->insert($datos)->save();
        }
    }

    function existeEncuestado($usuario)
    {
        $stmt = $this->query('SELECT * FROM sge_encuestado WHERE usuario = ?', [$usuario]);
        
        return !empty($stmt->fetchAll());
    }

    function getEnviroments()
    {
        // Cargar la configuración de Phinx
        $configFile = __DIR__.'/../../phinx.php'; // Ruta al archivo de configuración
        $config = Config::fromPhp($configFile);

        // Obtener todos los entornos
        return $config->getEnvironments();
    }

    function getAdministradores()
    {
        $environments = $this->getEnviroments();

        // Configuración del entorno
        $tobaConfig = $environments['toba'];
        // Crear conexión al entorno de toba
        $tobaAdapter = AdapterFactory::instance()->getAdapter($tobaConfig['adapter'], $tobaConfig);

		$sql = "
			SELECT
                usuario
			FROM
                apex_usuario_proyecto
			WHERE	
				    proyecto = 'kolla'
				AND	usuario_grupo_acc = 'admin'";

		return $tobaAdapter->fetchAll($sql, PDO::FETCH_ASSOC);
    }

    public function down()
    {
        $usuarios = $this->getAdministradores();

        foreach ($usuarios as $usuario) :
            $this->execute('DELETE FROM sge_encuestado WHERE usuario = ?', [$usuario['usuario']]);
        endforeach;
    }
}
