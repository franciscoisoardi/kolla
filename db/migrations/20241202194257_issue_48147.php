<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class Issue48147 extends AbstractMigration
{
    /**
     * Change Method.
     *
     * Write your reversible migrations using this method.
     *
     * More information on writing migrations is available here:
     * https://book.cakephp.org/phinx/0/en/migrations.html#the-change-method
     *
     * Remember to call "create()" or "update()" and NOT "save()" when working
     * with the Table class.
     */
    public function change(): void
    {
        $table = $this->table('sge_pregunta_respuesta_exclusiva', [
            'id' => false,
            'primary_key' => ['pregunta', 'respuesta']
        ]);

        $table->addColumn('pregunta', 'integer')
              ->addColumn('respuesta', 'integer')
              ->addForeignKey('pregunta', 'sge_pregunta', 'pregunta', ['delete'=> 'NO_ACTION', 'update'=> 'NO_ACTION'])
              ->create();
    }
}
