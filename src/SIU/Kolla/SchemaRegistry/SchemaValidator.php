<?php

declare(strict_types=1);

namespace SIU\Kolla\SchemaRegistry;

use Opis\JsonSchema\Validator;
use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\ValidationResult;
use JsonException;

final class SchemaValidator
{
    
    public function __construct(
        private SchemaRegistry $registry
    ) {}

    public function validateFile(string $file, string $schemaName): ValidatedJson
    {
        $json = file_get_contents($file);

        if ($json === false) {
            throw new \toba_error("No se pudo leer el archivo '{$file}'");
        }

        return $this->validateJson($json, $schemaName);
    }

    /**
     * Valida un JSON contra su schema versionado
     */
    public function validateJson(string $json, string $schemaName): ValidatedJson
    {
        $object = json_decode($json, false);
        $array  = \array_a_latin1(json_decode($json, true));

        if (
            ($object === null || $array === null) &&
            json_last_error() !== JSON_ERROR_NONE
        ) {
            throw new \toba_error(
                'JSON mal formado: ' . json_last_error_msg()
            );
        }

        $version = $this->resolveSchemaVersion($object, $schemaName);

        $validator = new Validator();

        $schemaId = $this->registry->register(
            $validator,
            $schemaName,
            $version
        );

        $result = $validator->validate($object, $schemaId);

        if (!$result->isValid()) {
            $this->logOpisErrors($result, $schemaName, $version);
            throw new \toba_error('Error al validar el JSON. Ver log.');
        }

        return new ValidatedJson(
            object: $object,
            array: $array,
            schemaName: $schemaName,
            schemaVersion: $version
        );
    }

    /**
     * Resuelve la versión del schema
     */
    private function resolveSchemaVersion(object $data, string $schema): string
    {
        if (isset($data->schema_version)) {
            return (string) $data->schema_version;
        }

        return $this->registry->defaultVersion($schema);
    }

    /**
     * Loguea errores Opis de forma humana
     */
    private function logOpisErrors(
        ValidationResult $result,
        string $schemaName,
        string $version
    ): void {
        $formatter = new ErrorFormatter();
        $errors = $formatter->formatFlat($result->error());

        \toba::logger()->error(sprintf(
            'Error validando schema %s v%s',
            $schemaName,
            $version
        ));

        foreach ($errors as $error) {
            \toba::logger()->error(sprintf(
                'Keyword: %s | Path: %s | Message: %s | Args: %s',
                $error['keyword'] ?? '-',
                $error['dataPointer'] ?? '/',
                $error['message'] ?? '',
                json_encode($error['args'] ?? [])
            ));
        }
    }
}
