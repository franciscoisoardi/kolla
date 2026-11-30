<?php
declare(strict_types=1);

namespace SIU\Kolla\SchemaRegistry;

use Opis\JsonSchema\Validator;

final class SchemaRegistry
{
    private string $basePath;
    private string $baseUrl;

    private array $defaultVersions = [
        'encuesta' => '1.0'
    ];

    /**
     * @var array<string, array<string, string>>
     * [schemaName][version] => filepath
     */
    private array $schemas = [];

    public function __construct(string $basePath, string $baseUrl)
    {
        $this->basePath = rtrim($basePath, '/');
        $this->baseUrl  = rtrim($baseUrl, '/');

        $this->discoverSchemas();
    }

    /**
     * Verifica si existe un schema y versión
     */
    public function has(string $schema, string $version): bool
    {
        return isset($this->schemas[$schema][$version]);
    }

    /**
     * Devuelve las versiones disponibles de un schema
     *
     * @return string[]
     */
    public function versions(string $schema): array
    {
        return array_keys($this->schemas[$schema] ?? []);
    }

    /**
     * Devuelve la versión default (la mayor)
     */
    public function defaultVersion(string $schema): string
    {
        if (empty($this->schemas[$schema])) {
            throw new \RuntimeException("Schema '{$schema}' no registrado");
        }

        $versions = array_keys($this->schemas[$schema]);

        // Orden semántico simple
        usort($versions, 'version_compare');

        return end($versions);
    }

    /**
     * Devuelve el path al archivo schema.json
     */
    public function schemaPath(string $schema, string $version): string
    {
        if (!$this->has($schema, $version)) {
            throw new \RuntimeException(
                "Schema '{$schema}' versión '{$version}' no encontrado"
            );
        }

        return $this->schemas[$schema][$version];
    }

    /**
     * Construye el $schemaId para el validator
     */
    public function schemaId(string $schema, string $version): string
    {
        return "{$this->baseUrl}/{$schema}/{$version}/schema.json";
    }

    /**
     * Descubre schemas existentes en el filesystem
     */
    private function discoverSchemas(): void
    {
        foreach (glob($this->basePath . '/*', GLOB_ONLYDIR) as $schemaDir) {
            $schemaName = basename($schemaDir);

            foreach (glob($schemaDir . '/*/schema.json') as $schemaFile) {
                $version = basename(dirname($schemaFile));

                $this->schemas[$schemaName][$version] = $schemaFile;
            }
        }
    }

    /**
     * Registra un schema en el validator
     */
    public function register(
        Validator $validator,
        string $schemaName,
        string $version
    ): string {
        if (!isset($this->schemas[$schemaName][$version])) {
            throw new \toba_error(
                "Schema no registrado: {$schemaName} v{$version}"
            );
        }

        $schemaFile = $this->schemas[$schemaName][$version];
        $schemaId = $this->schemaId($schemaName, $version);
        
        $validator->resolver()->registerFile($schemaId, $schemaFile);

        return $schemaId;
    }

}
