<?php

declare(strict_types=1);

namespace App\Services;

class ImportacaoCsvService
{
    public function storeUploaded(array $file, int $maxBytes): array
    {
        $errors = [];

        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $errors['arquivo'] = $this->uploadError((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE));

            return ['ok' => false, 'errors' => $errors];
        }

        $originalName = basename((string) ($file['name'] ?? 'importacao.csv'));
        $extension = mb_strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $size = (int) ($file['size'] ?? 0);
        $temporaryPath = (string) ($file['tmp_name'] ?? '');

        if ($extension !== 'csv') {
            $errors['arquivo'] = 'Envie um arquivo .csv.';
        }

        if ($size <= 0) {
            $errors['arquivo'] = 'Arquivo vazio.';
        } elseif ($size > $maxBytes) {
            $errors['arquivo'] = 'Arquivo maior que o limite permitido.';
        }

        if ($temporaryPath === '' || !is_file($temporaryPath)) {
            $errors['arquivo'] = 'Arquivo temporario invalido.';
        }

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        $storage = BASE_PATH . '/storage/imports';
        if (!is_dir($storage)) {
            mkdir($storage, 0775, true);
        }

        $internalName = date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.csv';
        $relativePath = 'storage/imports/' . $internalName;
        $destination = BASE_PATH . '/' . $relativePath;

        $moved = is_uploaded_file($temporaryPath)
            ? move_uploaded_file($temporaryPath, $destination)
            : copy($temporaryPath, $destination);

        if (!$moved) {
            return ['ok' => false, 'errors' => ['arquivo' => 'Nao foi possivel salvar o arquivo.']];
        }

        return [
            'ok' => true,
            'errors' => [],
            'original_name' => $originalName,
            'path' => $relativePath,
            'mime' => function_exists('mime_content_type') ? (mime_content_type($destination) ?: null) : null,
        ];
    }

    public function read(string $relativePath): array
    {
        $absolutePath = BASE_PATH . '/' . ltrim($relativePath, '/\\');

        if (!is_file($absolutePath)) {
            return ['ok' => false, 'errors' => ['arquivo' => 'Arquivo nao encontrado.']];
        }

        $handle = fopen($absolutePath, 'rb');
        if (!$handle) {
            return ['ok' => false, 'errors' => ['arquivo' => 'Nao foi possivel ler o arquivo.']];
        }

        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);

            return ['ok' => false, 'errors' => ['arquivo' => 'Arquivo sem cabecalho.']];
        }

        $delimiter = $this->detectDelimiter($firstLine);
        rewind($handle);

        $header = fgetcsv($handle, 0, $delimiter);
        if ($header === false || $header === [null]) {
            fclose($handle);

            return ['ok' => false, 'errors' => ['arquivo' => 'Cabecalho CSV invalido.']];
        }

        $headers = array_map(fn ($value): string => $this->normalizeHeader((string) $value), $header);
        $rows = [];
        $lineNumber = 1;

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $lineNumber++;
            $assoc = [];
            $values = array_values($row);

            foreach ($headers as $index => $key) {
                if ($key === '') {
                    continue;
                }

                $assoc[$key] = $values[$index] ?? null;
            }

            if (count($values) > count($headers)) {
                for ($i = count($headers); $i < count($values); $i++) {
                    $assoc['extra_' . ($i - count($headers) + 1)] = $values[$i];
                }
            }

            $rows[] = [
                'numero_linha' => $lineNumber,
                'dados' => $assoc,
            ];
        }

        fclose($handle);

        return [
            'ok' => true,
            'errors' => [],
            'delimiter' => $delimiter,
            'headers' => $headers,
            'rows' => $rows,
        ];
    }

    public function detectDelimiter(string $line): string
    {
        $semicolon = count(str_getcsv($line, ';'));
        $comma = count(str_getcsv($line, ','));

        return $semicolon > $comma ? ';' : ',';
    }

    private function normalizeHeader(string $header): string
    {
        $header = preg_replace('/^\xEF\xBB\xBF/', '', $header) ?? $header;
        $header = trim(mb_strtolower($header));
        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $header);
            if (is_string($converted) && $converted !== '') {
                $header = $converted;
            }
        }

        $header = preg_replace('/[^a-z0-9]+/', '_', $header) ?? $header;

        return trim($header, '_');
    }

    private function uploadError(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Arquivo maior que o limite permitido.',
            UPLOAD_ERR_PARTIAL => 'Upload incompleto. Tente novamente.',
            UPLOAD_ERR_NO_FILE => 'Selecione um arquivo CSV.',
            default => 'Nao foi possivel receber o arquivo.',
        };
    }
}
