<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class Invitados extends AbstractMigration
{
    public function up()
    {
        if (!$this->existeInvitado()) {
            $table = $this->table('sge_encuestado');
            $table->insert([
                'usuario' => $this->getInvitadoId(),
                'guest' => 'S'
            ])->save();

            $encuestado_seq = $this->getAdapter()->getConnection()->lastInsertId('sge_encuestado_seq');

            $table = $this->table('sge_grupo_definicion');
            $table->insert([
                'nombre' => 'Grupo invitado - Unidad de Gestión Predeterminada', 
                'estado' => 'O', 
                'descripcion' => 'Grupo predefinido para usuario invitado',
                'unidad_gestion' => '0'
            ])->save();

            $grupo_seq = $this->getAdapter()->getConnection()->lastInsertId('sge_grupo_definicion_seq');
            
            $table = $this->table('sge_grupo_detalle');
            $table->insert([
                'grupo' => $grupo_seq, 
                'encuestado' => $encuestado_seq
            ])->save();
        }
    }

    public function down()
    {
        $stmt = $this->query('SELECT * FROM sge_encuestado WHERE usuario = ?', [$this->getInvitadoId()]);

        $res = $stmt->fetch();

        if ($res) {
            $this->execute('DELETE FROM sge_grupo_detalle WHERE encuestado = ?', [$res['encuestado']]);
            $this->execute('DELETE FROM sge_grupo_definicion WHERE unidad_gestion = ? AND estado = ? AND nombre = ?', [
                '0',
                'O',
                'Grupo invitado - Unidad de Gestión Predeterminada'
            ]);
            $this->execute('DELETE FROM sge_encuestado WHERE usuario = ?', [$this->getInvitadoId()]);
        }
    }

    function existeInvitado()
    {
        $stmt = $this->query('SELECT * FROM sge_encuestado WHERE usuario = ?', [$this->getInvitadoId()]);
        
        return !empty($stmt->fetchAll());
    }

    function getInvitadoId()
    {
        return 'invitado_kolla';
    }
}
