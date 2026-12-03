<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Registra el estilo de encuestas "HIBA" (www/encuestas/css/kolla-hiba.css).
 */
final class EstiloKollaHiba extends AbstractMigration
{
    public function up()
    {
        $sql = "INSERT INTO sge_encuesta_estilo (estilo, nombre, descripcion, archivo)
                SELECT COALESCE(MAX(estilo), 0) + 1, 'HIBA', 'HIBA (Fira Sans)', 'kolla-hiba'
                FROM sge_encuesta_estilo
                WHERE NOT EXISTS (SELECT 1 FROM sge_encuesta_estilo WHERE archivo = 'kolla-hiba');";

        $this->execute($sql);
    }

    public function down()
    {
        $sql = "DELETE FROM sge_encuesta_estilo
                WHERE archivo = 'kolla-hiba'
                  AND NOT EXISTS (
                        SELECT 1 FROM sge_habilitacion h
                        WHERE h.estilo = sge_encuesta_estilo.estilo
                  );";

        $this->execute($sql);
    }
}
