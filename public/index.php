<?php
declare(strict_types=1);

/**
 * [EN]    CMS/CAdES signature validation example — SolidSign API (Slim 4 + Guzzle).
 *         Supports DETACHED CAdES: set SOLIDSIGN_BATCH_ORIGINAL_PATH for batch,
 *         or upload "originalFile" field for form validation.
 *         Setup : composer install && cp .env.example .env  (edit .env)
 *         Run   : php -S 0.0.0.0:9395 -t public
 *         Batch : POST http://localhost:9395/api/cms/validate/batch
 *         Form  : POST http://localhost:9395/api/cms/validate/form
 *
 * [PT-BR] Exemplo de validação de assinatura CMS/CAdES — API SolidSign (Slim 4 + Guzzle).
 *         Suporta CAdES DETACHED: defina SOLIDSIGN_BATCH_ORIGINAL_PATH para batch,
 *         ou envie campo "originalFile" para validação via form.
 */

require __DIR__ . '/../vendor/autoload.php';

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;
use SolidSign\ValidationService;

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->safeLoad();

$app     = AppFactory::create();
$service = new ValidationService();

// ── Batch endpoint ──────────────────────────────────────────────────────────
$app->post('/api/cms/validate/batch', function (Request $request, Response $response) use ($service) {
    $inputPath  = $_ENV['SOLIDSIGN_BATCH_INPUT_PATH']  ?? '';
    $outputPath = $_ENV['SOLIDSIGN_BATCH_OUTPUT_PATH'] ?? '';

    if (!is_dir($inputPath)) {
        $response->getBody()->write(json_encode(['error' => "Invalid input path: $inputPath"]));
        return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
    }

    $outPath = $service->validateBatch($inputPath, $outputPath);
    if ($outPath === null) {
        $response->getBody()->write(json_encode(['error' => 'Validation failed. Check logs.']));
        return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
    }

    $response->getBody()->write(json_encode(['message' => "Validation complete! Report saved to: $outPath"]));
    return $response->withHeader('Content-Type', 'application/json');
});

// ── Form endpoint ───────────────────────────────────────────────────────────
$app->post('/api/cms/validate/form', function (Request $request, Response $response) use ($service) {
    $params        = (array) $request->getParsedBody();
    $uploadedFiles = $request->getUploadedFiles();

    $files = ['document' => [], 'originalFile' => []];

    foreach (['document', 'originalFile'] as $field) {
        $list = $uploadedFiles[$field] ?? [];
        if (!is_array($list)) $list = [$list];
        foreach ($list as $uf) {
            if ($uf !== null && $uf->getError() === UPLOAD_ERR_OK) {
                $files[$field][] = ['content' => (string) $uf->getStream(), 'filename' => $uf->getClientFilename()];
            }
        }
    }

    $report = $service->validateForm($params, $files);
    if ($report === null) {
        $response->getBody()->write(json_encode(['error' => 'Validation failed. Check logs.']));
        return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
    }

    $response->getBody()->write(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    return $response->withHeader('Content-Type', 'application/json');
});

$app->run();
