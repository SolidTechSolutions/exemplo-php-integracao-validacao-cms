<?php
declare(strict_types=1);

/**
 * [EN]    CMS (CAdES) signature validation service — POST /solidsign/dsig/validation/verify-cms.
 *         Supports ATTACHED and DETACHED signatures. For DETACHED validation,
 *         set SOLIDSIGN_BATCH_ORIGINAL_PATH (batch) or upload originalFile (form).
 * [PT-BR] Serviço de validação de assinatura CMS (CAdES) — POST /solidsign/dsig/validation/verify-cms.
 *         Suporta assinaturas ATTACHED e DETACHED. Para validação DETACHED,
 *         defina SOLIDSIGN_BATCH_ORIGINAL_PATH (batch) ou envie originalFile (form).
 */

namespace SolidSign;

use GuzzleHttp\Client;

class ValidationService
{
    private Client $client;

    public function __construct()
    {
        $this->client = new Client(['http_errors' => false]);
    }

    // ── Batch (local files) ───────────────────────────────────────────────────

    public function validateBatch(string $inputPath, string $outputPath): ?string
    {
        // [EN]    Collect all supported CMS extensions (.p7s, .p7b, .p7m)
        // [PT-BR] Coleta todos os arquivos CMS suportados (.p7s, .p7b, .p7m)
        $base  = rtrim($inputPath, '/');
        $files = array_merge(
            glob("$base/*.p7s") ?: [],
            glob("$base/*.p7b") ?: [],
            glob("$base/*.p7m") ?: []
        );

        if (empty($files)) {
            error_log("No .p7s/.p7b/.p7m files found in $inputPath");
            return null;
        }

        $originalPath = $_ENV['SOLIDSIGN_BATCH_ORIGINAL_PATH'] ?? '';

        $multipart = [];
        foreach ($files as $i => $filePath) {
            $multipart[] = [
                'name'     => "document[$i]",
                'contents' => fopen($filePath, 'r'),
                'filename' => basename($filePath),
            ];

            // [EN]    If original path is set, try to attach the corresponding original file
            // [PT-BR] Se o caminho de originais está definido, tenta anexar o arquivo original correspondente
            if ($originalPath !== '') {
                $baseName     = pathinfo($filePath, PATHINFO_FILENAME);
                $originalBase = rtrim($originalPath, '/');
                $candidates   = glob("$originalBase/$baseName.*") ?: [];
                // [EN]    Exclude the signature file itself if it happens to be there
                // [PT-BR] Exclui o próprio arquivo de assinatura caso esteja na pasta de originais
                $candidates = array_filter($candidates, static fn($c) => !in_array(
                    strtolower(pathinfo($c, PATHINFO_EXTENSION)), ['p7s', 'p7b', 'p7m']
                ));
                if (!empty($candidates)) {
                    $originalFile = array_values($candidates)[0];
                    $multipart[]  = [
                        'name'     => "originalFile[$i]",
                        'contents' => fopen($originalFile, 'r'),
                        'filename' => basename($originalFile),
                    ];
                }
            }
        }

        $baseUrl = rtrim($_ENV['SOLIDSIGN_BASE_URL'] ?? 'http://localhost:8080', '/');
        $auth    = $_ENV['SOLIDSIGN_AUTHORIZATION'] ?? '';

        $response = $this->client->post("$baseUrl/solidsign/dsig/validation/verify-cms", [
            'headers'   => ['Authorization' => $auth],
            'multipart' => $multipart,
        ]);

        if ($response->getStatusCode() >= 400) {
            error_log("SolidSign error {$response->getStatusCode()}: " . $response->getBody());
            return null;
        }

        $report = json_decode((string) $response->getBody(), true);
        if (!is_dir($outputPath)) {
            mkdir($outputPath, 0777, true);
        }
        $outPath = rtrim($outputPath, '/') . '/validation_report_' . time() . '.json';
        file_put_contents($outPath, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        echo "Validation complete. Report saved to: $outPath\n";
        return $outPath;
    }

    // ── Form (uploaded files) ─────────────────────────────────────────────────

    /**
     * [EN]    Validate CMS signatures from uploaded files.
     *         For DETACHED CAdES, also pass originalFile entries.
     * [PT-BR] Valida assinaturas CMS a partir de arquivos enviados via form.
     *         Para CAdES DETACHED, envie também entradas em originalFile.
     *
     * @param array $params  Text fields (authorization, baseUrl)
     * @param array $files   [
     *                         'document'     => [['content'=>string,'filename'=>string],...],
     *                         'originalFile' => [['content'=>string,'filename'=>string],...],  // optional
     *                       ]
     * @return array|null    Decoded JSON validation report
     */
    public function validateForm(array $params, array $files): ?array
    {
        $multipart = [];

        foreach ($files['document'] ?? [] as $i => $f) {
            $multipart[] = [
                'name'     => "document[$i]",
                'contents' => $f['content'],
                'filename' => $f['filename'],
            ];
        }

        // [EN]    Attach optional original files for DETACHED CAdES validation
        // [PT-BR] Anexa arquivos originais opcionais para validação de CAdES DETACHED
        foreach ($files['originalFile'] ?? [] as $i => $f) {
            $multipart[] = [
                'name'     => "originalFile[$i]",
                'contents' => $f['content'],
                'filename' => $f['filename'],
            ];
        }

        $baseUrl = rtrim($params['baseUrl'] ?? '', '/');
        $auth    = $params['authorization'] ?? '';

        $response = $this->client->post("$baseUrl/solidsign/dsig/validation/verify-cms", [
            'headers'   => ['Authorization' => $auth],
            'multipart' => $multipart,
        ]);

        if ($response->getStatusCode() >= 400) {
            error_log("SolidSign error {$response->getStatusCode()}: " . $response->getBody());
            return null;
        }

        return json_decode((string) $response->getBody(), true);
    }
}
