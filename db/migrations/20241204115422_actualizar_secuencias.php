<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class ActualizarSecuencias extends AbstractMigration
{
    public function up(): void
    {
        $sql = "
            CREATE OR REPLACE FUNCTION actualizar_secuencias(schema_name TEXT)
            RETURNS VOID AS $$
            DECLARE
                seq_record RECORD;
                sql_update TEXT;
            BEGIN
                -- Iterar sobre cada secuencia en el esquema especificado
                FOR seq_record IN
                    SELECT
                        c.relname AS tabla,
                        a.attname AS campo,
                        substring(pg_get_serial_sequence(c.relname, a.attname), n.nspname || '\.(.*)') AS nombre
                    FROM
                        pg_catalog.pg_attribute a
                    LEFT JOIN pg_catalog.pg_attrdef adef ON a.attrelid = adef.adrelid AND a.attnum = adef.adnum
                    LEFT JOIN pg_catalog.pg_type t ON a.atttypid = t.oid
                    LEFT JOIN pg_catalog.pg_class c ON a.attrelid = c.oid
                    LEFT JOIN pg_catalog.pg_namespace n ON c.relnamespace = n.oid
                    WHERE
                        pg_get_serial_sequence(c.relname, a.attname) IS NOT NULL
                        AND a.attnum > 0
                        AND NOT a.attisdropped
                        AND n.nspname = schema_name
                    ORDER BY a.attname
                LOOP
                    -- Generar el comando para actualizar la secuencia
                    sql_update := format(
                        'SELECT setval(pg_get_serial_sequence(%L, %L), coalesce(max(%I), 0) + 1, false) FROM %I.%I',
                        seq_record.tabla, seq_record.campo, seq_record.campo, schema_name, seq_record.tabla
                    );

                    -- Ejecutar el comando dinámico
                    EXECUTE sql_update;
                END LOOP;
            END;
            $$ LANGUAGE plpgsql;";

        $this->execute($sql);
    }

    function down(): void
    {
        $this->execute('DROP FUNCTION IF EXISTS actualizar_secuencias(text)');
    }
}
