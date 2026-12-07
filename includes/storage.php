<?php
/**
 * Utilidades comunes para directorios de almacenamiento de ICAyCC.
 * No cambia rutas existentes: los módulos nuevos pueden usar esta función.
 */

if (!function_exists('icaycc_storage_path')) {
    /**
     * Devuelve la ruta física de un directorio declarado en
     * config/upload-directories.txt o de un subdirectorio suyo.
     * Crea el directorio cuando $create es true.
     *
     * @throws RuntimeException Si la ruta no está declarada o no es utilizable.
     */
    function icaycc_storage_path(string $relativePath, bool $create = false): string
    {
        $projectRoot = realpath(dirname(__DIR__));
        if ($projectRoot === false) {
            throw new RuntimeException('No se pudo determinar la raíz de ICAyCC.');
        }

        $relativePath = trim(str_replace('\\', '/', $relativePath), '/');
        if ($relativePath === '' || str_contains($relativePath, "\0") ||
            preg_match('#(^|/)\.\.(/|$)#', $relativePath) ||
            preg_match('#^[A-Za-z]:#', $relativePath)) {
            throw new RuntimeException('La ruta de almacenamiento no es válida.');
        }

        $manifest = $projectRoot . '/config/upload-directories.txt';
        if (!is_readable($manifest)) {
            throw new RuntimeException('No se puede leer config/upload-directories.txt.');
        }

        $declared = file($manifest, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $allowed = false;
        foreach ($declared as $entry) {
            $entry = trim($entry);
            if ($entry === '' || str_starts_with($entry, '#')) {
                continue;
            }
            $entry = trim(str_replace('\\', '/', $entry), '/');
            if ($relativePath === $entry || str_starts_with($relativePath, $entry . '/')) {
                $allowed = true;
                break;
            }
        }

        if (!$allowed) {
            throw new RuntimeException('El directorio no está declarado en config/upload-directories.txt.');
        }

        $path = $projectRoot . '/' . $relativePath;
        if ($create && !is_dir($path) && !mkdir($path, 0775, true) && !is_dir($path)) {
            throw new RuntimeException('No se pudo crear el directorio de almacenamiento: ' . $relativePath);
        }

        $resolved = realpath($path);
        if ($resolved === false || !is_dir($resolved) ||
            !str_starts_with($resolved, $projectRoot . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('El directorio de almacenamiento no existe o está fuera del proyecto.');
        }

        if (!is_writable($resolved)) {
            throw new RuntimeException('PHP no tiene permisos de escritura en: ' . $relativePath);
        }

        return $resolved;
    }
}
