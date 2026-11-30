<?php

namespace SIU\Kolla\Instalador\Paso;

use SIU\Instalador\Paso;
use SIU\TobaDb\DbPDO;
use Psr\Log\LogLevel;
use Monolog\Logger;

/**
 * {@inheritdoc}
 */
class VerificarUsuariosArai extends Paso
{
    protected $mapeoCaracteres;
    protected $usuariosNoValidos = [];
    protected $corregirIdentificadores = false;
    protected $parametros;

    public function configure()
    {
        $this->setNombre('Validar identificador de usuarios aceptados por Arai Usuarios');

        $this->setDescripcion('Validar identificador de usuarios aceptados por Arai Usuarios');
    }

    protected function preRun()
    {
        
    }

    protected function run()
    {
        $this->validarUsuarios('db_proyecto');
        $this->validarUsuarios('db_toba');

        if ($this->corregirIdentificadores) {
            $this->getMapeoCaracteres();

            $this->corregirUsuariosToba();
            $this->corregirUsuariosKolla();
        }
    }

    protected function postRun()
    {
    }

    public function getMapeoCaracteres()
    {
        $mapeo = $this->getMapeoCaracteresCmd();

        $this->mapeoCaracteres = [];

        $mapeo = explode(' ', $mapeo);

        foreach($mapeo as $k => $m) :
            // Caracter no válido, separador, caracter válido
            list($ci, $cv) = explode('SEP', $m);

            $this->mapeoCaracteres[$ci] = $cv;
        endforeach;
    }

    public function getMapeoCaracteresCmd()
    {
        $mapeo = $this->msgRequestAsk('Ingrese una lista de reemplazos (caracter no válidoSEPcaracter válido) separadas por un espacio. Por ejemplo: íSEPi \SEP-');

        if (!isset($mapeo)) {
            $this->io()->msgCaution("No se ingresó un mapeo de caracteres para reemplazos.");
            exit(1);
        }

        return $mapeo;
    }

    public function validarUsuarios($base)
    {
        $this->parametros = $this->getContexto()->get('parametros');

        $this->io()->msgNote('Se verificarán identificadores en base: '.$this->parametros[$base]['dbname'].'.'.$this->parametros[$base]['schema']);

        try {
            $logger = new Logger('DbPDO');
            $conn = new DbPDO($this->parametros[$base], $logger);

            $sql = $this->getSqlUsuarios($base);

            $usuarios = $conn->consultar($sql);

            if (!isset($this->usuariosNoValidos[$base])) {
                $this->usuariosNoValidos[$base] = [];
            }
            
            foreach ($usuarios as $usuario) :
                if (!preg_match('/^[a-z\d_.-]{1,60}$/i', $usuario['usuario'])) {
                    $this->usuariosNoValidos[$base][] = $usuario['usuario'];
                    $this->io()->msgError('Identificador no válido: '.utf8_encode($usuario['usuario']));
                }
            endforeach;

            if (empty($this->usuariosNoValidos[$base])) {
                $this->io()->msgOk("No se encontraron identificadores inválidos.");
            } else {
                $this->corregirIdentificadores = true;
            }
        } catch (\Exception $e) {
            $this->log('[ Postgres ] '.$e->getMessage(), LogLevel::ERROR);
            $this->io()->msgCaution("Error de base de datos. Revise el log.");
            exit(1);
        }
    }

    protected function getSqlUsuarios($base)
    {
        switch($base) :
            case 'db_proyecto':
                $sql = "SELECT usuario FROM sge_encuestado";
                break;
            case 'db_toba':
                $sql = "SELECT usuario FROM apex_usuario";
                break;
        endswitch;

        return $sql;
    }

    protected function corregirUsuariosKolla()
    {
        $this->io()->msgNote("Comienza actualización usuarios Kolla");

        try {
            $logger = new Logger('DbPDO');
            $conn = new DbPDO($this->parametros['db_proyecto'], $logger);

            $conn->abrir_transaccion();

            $actualizados = 0;
            foreach($this->usuariosNoValidos['db_proyecto'] as $usuario) :
                $usuarioUTF8 = utf8_encode($usuario);
                $usuarioValido = strtr($usuarioUTF8, $this->mapeoCaracteres);

                if ($usuarioUTF8 != $usuarioValido) { // Solo actualizo si efectivamente hay un cambio
                    $this->io()->msgNote("Actualizar ".utf8_encode($usuario)." por $usuarioValido");

                    $usuarioValido = $conn->quote($usuarioValido);
                    $usuario = $conn->quote($usuario);

                    $sql = "UPDATE sge_encuestado SET usuario = $usuarioValido WHERE usuario = $usuario";
                    $conn->ejecutar($sql);

                    $actualizados++;
                }
            endforeach;

            $conn->cerrar_transaccion();

            if ($actualizados > 0) {
                $this->io()->msgOk("Se actualizaron $actualizados usuarios Kolla");
            } else {
                $this->io()->msgOk("Nada para actualizar.");
            }
        } catch (\Exception $e) {
            $this->log('[ Postgres ] '.$e->getMessage(), LogLevel::ERROR);
            $this->io()->msgCaution("Error de base de datos. Revise el log.");

            $conn->abortar_transaccion();

            exit(1);
        }
    }

    protected function corregirUsuariosToba()
    {
        if (empty($this->usuariosNoValidos['db_toba'])) {
            $this->io()->msgOk("No se encontraron identificadores inválidos.");
            return ;
        }

        $this->io()->msgNote("Comienza actualización de usuarios Toba");

        try {
            $logger = new Logger('DbPDO');
            $conn = new DbPDO($this->parametros['db_toba'], $logger);

            $conn->abrir_transaccion();

            $conn->ejecutar('SET CONSTRAINTS ALL DEFERRED');

            $actualizados = 0;
            foreach($this->usuariosNoValidos['db_toba'] as $usuario) :
                $usuarioUTF8 = utf8_encode($usuario);
                $usuarioValido = strtr($usuarioUTF8, $this->mapeoCaracteres);

                if ($usuarioUTF8 != $usuarioValido) { // Solo actualizo si efectivamente hay un cambio
                    $this->io()->msgNote("Actualizar ".utf8_encode($usuario)." por $usuarioValido");

                    $usuarioValido = $conn->quote($usuarioValido);
                    $usuario = $conn->quote($usuario);

                    /**
                     * Tablas con FK apex_usuario.usuario
                     * 
                     * apex_usuario_pregunta_secreta
                     * apex_usuario_pwd_reset
                     * apex_usuario_pwd_usados
                     * apex_usuario_proyecto_perfil_datos
                     * apex_usuario_proyecto
                     * 
                     * Tablas que no se utilizan en Kolla
                     * 
                     * apex_usuario_proyecto_gadgets
                     * apex_objeto_nota
                     * apex_nota
                     * apex_item_nota
                     */

                    $sql = "UPDATE apex_usuario_pregunta_secreta SET usuario = $usuarioValido WHERE usuario = $usuario";
                    $conn->ejecutar($sql);

                    $sql = "UPDATE apex_usuario_pwd_reset SET usuario = $usuarioValido WHERE usuario = $usuario";
                    $conn->ejecutar($sql);

                    $sql = "UPDATE apex_usuario_pwd_usados SET usuario = $usuarioValido WHERE usuario = $usuario";
                    $conn->ejecutar($sql);

                    $sql = "UPDATE apex_usuario_proyecto_perfil_datos SET usuario = $usuarioValido WHERE usuario = $usuario";
                    $conn->ejecutar($sql);

                    $sql = "UPDATE apex_usuario_proyecto SET usuario = $usuarioValido WHERE usuario = $usuario";
                    $conn->ejecutar($sql);

                    $sql = "UPDATE apex_usuario SET usuario = $usuarioValido WHERE usuario = $usuario";
                    $conn->ejecutar($sql);

                    $actualizados++;
                }

            endforeach;

            $conn->cerrar_transaccion();

            if ($actualizados > 0) {
                $this->io()->msgOk("Se actualizaron $actualizados usuarios Toba");
            } else {
                $this->io()->msgOk("Nada para actualizar.");
            }
        } catch (\Exception $e) {
            $this->log('[ Postgres ] '.$e->getMessage(), LogLevel::ERROR);
            $this->io()->msgCaution("Error de base de datos. Revise el log.");

            $conn->abortar_transaccion();

            exit(1);
        }
    }


}