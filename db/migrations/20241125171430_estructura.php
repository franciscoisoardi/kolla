<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class Estructura extends AbstractMigration
{
    public function up()
    {
        if ($this->existenTablasCentrales()) {
            return;
        }

        $this->execute("CREATE SCHEMA IF NOT EXISTS {$this->getSchema()}");
        
        $sql = file_get_contents(__DIR__.'/../estructura.sql');
        $this->execute($sql);
    }

    public function down()
    {
        $this->deleteViews();
        $this->deleteTables();
        $this->deleteSequences();
        $this->deleteFunctions();
    }

    function deleteFunctions()
    {
        $adapter = $this->getAdapter();
        $schema = $this->getSchema();

        $functions = $adapter->fetchAll("
            SELECT proname AS function_name
            FROM pg_proc
            JOIN pg_namespace ns ON pg_proc.pronamespace = ns.oid
            WHERE ns.nspname = '$schema'
        ");
        
        foreach ($functions as $function) :
            $functionName = array_values($function)[0]; // Extrae el nombre de la función
            
            $this->execute("DROP FUNCTION IF EXISTS $functionName CASCADE");
        endforeach;
    }

    function deleteTables()
    {
        $adapter = $this->getAdapter();
        $schema = $this->getSchema();

        $tables = $adapter->fetchAll("
            SELECT table_name
            FROM information_schema.tables
            WHERE table_schema = '$schema'
        ");
        
        foreach ($tables as $table) :
            $tableName = array_values($table)[0]; // Extrae el nombre de la tabla
            
            if ($tableName != 'phinxlog') { // Todas las tablas menos la de phinx
                $this->execute("DROP TABLE IF EXISTS $tableName CASCADE");
            }
        endforeach;
    }

    function deleteViews()
    {
        $adapter = $this->getAdapter();
        $schema = $this->getSchema();

        $views = $adapter->fetchAll("
            SELECT table_name
            FROM information_schema.views
            WHERE table_schema = '$schema'
        ");
        
        foreach ($views as $view) :
            $viewName = array_values($view)[0]; // Extrae el nombre de la vista
            
            $this->execute("DROP VIEW IF EXISTS $viewName CASCADE");
        endforeach;
    }

    function deleteSequences()
    {
        $adapter = $this->getAdapter();
        $schema = $this->getSchema();

        // Consultar y eliminar secuencias
        $sequences = $adapter->fetchAll("
            SELECT sequence_name
            FROM information_schema.sequences
            WHERE sequence_schema = '$schema'
        ");

        foreach ($sequences as $sequence) :
            $sequenceName = array_values($sequence)[0]; // Extrae el nombre de la secuencia
            $this->execute("DROP SEQUENCE IF EXISTS $sequenceName CASCADE");
        endforeach;
    }

    function getSchema()
    {
        $adapter = $this->getAdapter();
        $options = $adapter->getOptions();

        return $options['schema'] ?? 'kolla';
    }

    public function existenTablasCentrales()
    {
        return $this->hasTable('sge_habilitacion');
    }
}
