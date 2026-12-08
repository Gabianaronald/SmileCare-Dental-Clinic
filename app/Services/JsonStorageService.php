<?php

namespace App\Services;

use JsonException;
use RuntimeException;

class JsonStorageService
{
    /**
     * JSON storage directory.
     */
    private string $directory;

    /**
     * Use the default production directory unless
     * a different directory is supplied for testing.
     */
    public function __construct(?string $directory = null)
    {
        $this->directory = $directory ?? storage_path('app/data');
    }

    /**
     * Get the JSON file path.
     */
    private function getFilePath(string $filename): string
    {
        if (!preg_match('/^[a-zA-Z0-9_-]+\.json$/', $filename)) {
            throw new RuntimeException('Invalid JSON filename.');
        }

        $directory = $this->directory;

        if (
            !is_dir($directory) &&
            !mkdir($directory, 0755, true) &&
            !is_dir($directory)
        ) {
            throw new RuntimeException(
                'Unable to create JSON storage directory.'
            );
        }

        return $directory . DIRECTORY_SEPARATOR . $filename;
    }

    /**
     * Get the separate lock file path.
     */
    private function getLockPath(string $file): string
    {
        return $file . '.lock';
    }

    /**
     * Safely acquire a file lock.
     */
    private function acquireLock(string $file, int $type)
    {
        $handle = fopen($this->getLockPath($file), 'c');

        if ($handle === false) {
            throw new RuntimeException(
                'Unable to open JSON lock file.'
            );
        }

        if (!flock($handle, $type)) {
            fclose($handle);

            throw new RuntimeException(
                'Unable to acquire JSON file lock.'
            );
        }

        return $handle;
    }

    /**
     * Create the JSON file if it does not exist.
     */
    private function ensureFileExists(string $file): void
    {
        if (is_file($file)) {
            return;
        }

        $lockHandle = $this->acquireLock($file, LOCK_EX);

        try {
            if (!file_exists($file)) {
                $result = file_put_contents($file, '[]');

                if ($result === false) {
                    throw new RuntimeException(
                        'Unable to create JSON file.'
                    );
                }
            }
        } finally {
            flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
        }
    }

    /**
     * Decode and validate a JSON list.
     */
    private function decodeArray($handle, string $filename): array
    {
        rewind($handle);

        $contents = stream_get_contents($handle);

        if ($contents === false || trim($contents) === '') {
            throw new RuntimeException(
                "{$filename} is empty or unreadable."
            );
        }

        try {
            $data = json_decode(
                $contents,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException $e) {
            throw new RuntimeException(
                "{$filename} contains invalid JSON.",
                0,
                $e
            );
        }

        if (!is_array($data) || !array_is_list($data)) {
            throw new RuntimeException(
                "{$filename} must contain a JSON list."
            );
        }

        return $data;
    }

    /**
     * Read JSON data using a shared lock.
     */
    public function readArray(string $filename): array
    {
        $file = $this->getFilePath($filename);

        $this->ensureFileExists($file);

        $lockHandle = $this->acquireLock($file, LOCK_SH);
        $handle = null;

        try {
            $handle = fopen($file, 'rb');

            if ($handle === false) {
                throw new RuntimeException(
                    "Unable to open {$filename}."
                );
            }

            return $this->decodeArray($handle, $filename);
        } finally {
            if (is_resource($handle)) {
                fclose($handle);
            }

            flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
        }
    }

    /**
     * Update JSON data using an exclusive lock
     * and atomic file replacement.
     */
    public function updateArray(
        string $filename,
        callable $callback
    ): mixed {
        $file = $this->getFilePath($filename);

        $lockHandle = $this->acquireLock($file, LOCK_EX);

        $readHandle = null;
        $tempHandle = null;
        $tempFile = null;

        try {
            if (!file_exists($file)) {
                if (file_put_contents($file, '[]') === false) {
                    throw new RuntimeException(
                        "Unable to create {$filename}."
                    );
                }
            }

            $readHandle = fopen($file, 'rb');

            if ($readHandle === false) {
                throw new RuntimeException(
                    "Unable to open {$filename}."
                );
            }

            $data = $this->decodeArray(
                $readHandle,
                $filename
            );

            fclose($readHandle);
            $readHandle = null;

            // Perform the requested modification.
            $result = $callback($data);

            $json = json_encode(
                $data,
                JSON_PRETTY_PRINT |
                JSON_UNESCAPED_SLASHES |
                JSON_THROW_ON_ERROR
            ) . PHP_EOL;

            // Create temporary file in the same directory.
            $tempFile = tempnam(
                dirname($file),
                'json_'
            );

            if ($tempFile === false) {
                throw new RuntimeException(
                    'Unable to create temporary JSON file.'
                );
            }

            $tempHandle = fopen($tempFile, 'wb');

            if ($tempHandle === false) {
                throw new RuntimeException(
                    'Unable to open temporary JSON file.'
                );
            }

            // Write all contents.
            $length = strlen($json);
            $written = 0;

            while ($written < $length) {
                $bytes = fwrite(
                    $tempHandle,
                    substr($json, $written)
                );

                if ($bytes === false || $bytes === 0) {
                    throw new RuntimeException(
                        'Unable to write temporary JSON file.'
                    );
                }

                $written += $bytes;
            }

            if (!fflush($tempHandle)) {
                throw new RuntimeException(
                    'Unable to flush temporary JSON file.'
                );
            }

            if (
                function_exists('fsync') &&
                !fsync($tempHandle)
            ) {
                throw new RuntimeException(
                    'Unable to synchronize temporary JSON file.'
                );
            }

            fclose($tempHandle);
            $tempHandle = null;

            // Replace the original file.
            if (!rename($tempFile, $file)) {
                throw new RuntimeException(
                    "Unable to replace {$filename}."
                );
            }

            $tempFile = null;

            return $result;
        } finally {
            if (is_resource($readHandle)) {
                fclose($readHandle);
            }

            if (is_resource($tempHandle)) {
                fclose($tempHandle);
            }

            if (
                $tempFile !== null &&
                is_file($tempFile)
            ) {
                unlink($tempFile);
            }

            flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
        }
    }
}
