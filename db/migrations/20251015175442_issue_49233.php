<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class Issue49233 extends AbstractMigration
{
    public function up(): void
    {   
        $habilitacion = $this->table('sge_habilitacion');
        $habilitacion->changeColumn('permite_respuesta_parcial', 'char', ['limit' => 1, 'default' => 'N'])
                     ->update();

        $this->execute("UPDATE  sge_habilitacion
                        SET     permite_respuesta_parcial = 'N'
                        WHERE   publica = 'S'
                        AND     permite_respuesta_parcial = 'S'");
        
    }

    public function down(): void
    {
        $habilitacion = $this->table('sge_habilitacion');
        $habilitacion->changeColumn('permite_respuesta_parcial', 'char', ['limit' => 1, 'default' => 'S'])
                     ->update();

        echo "\n";
        echo "==================================================================================\n";
        echo "ATENCION: El rollback no fue completo.\n";
        echo "Se ha restaurado el valor por defecto del campo 'permite_respuesta_parcial' a 'S'.\n";
        echo "Sin embargo, los registros de la tabla sge_habilitacion no se han podido restaurar\n";
        echo "a su estado original. Por favor, restaurar desde el backup de base de datos.\n";
        echo "==================================================================================\n";
    }

}
