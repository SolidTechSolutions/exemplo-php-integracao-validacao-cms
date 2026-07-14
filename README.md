# 🇧🇷 SolidSign API - Exemplo de Validação de Assinatura CMS (CAdES)

Este projeto demonstra a integração com a **SolidSign API** para validar assinaturas digitais CAdES (CMS — `.p7s`, `.p7b`, `.p7m`), retornando um relatório de validação detalhado. Suporta dois modos: **batch** (pasta local) e **form** (upload HTTP), além de assinaturas **DETACHED** (com o arquivo original separado).

## Estrutura do Projeto

* **public/index.php:** Aplicação Slim 4 que expõe `/batch` e `/form`. No `/form`, aceita o campo opcional `originalFile` para validação DETACHED.
* **src/ValidationService.php:** Orquestra `POST /solidsign/dsig/validation/verify-cms`, montando `document[i]` e, quando aplicável, `originalFile[i]` alinhado por índice (casado por nome-base no modo batch).

## Configuração (.env)

| Atributo | Descrição | Exemplo / Valor |
| :--- | :--- | :--- |
| `SOLIDSIGN_BASE_URL` | URL base da SolidSign API (sem o caminho). | `https://solidsign.com.br` |
| `SOLIDSIGN_AUTHORIZATION` | Token JWT de autorização (Bearer). | `Bearer eyJhbGciOiJIUzI1...` |
| `SOLIDSIGN_BATCH_INPUT_PATH` | Pasta local com os arquivos CMS a validar (modo batch). | `C:/signed_cms` |
| `SOLIDSIGN_BATCH_ORIGINAL_PATH` *(opcional)* | Pasta com os arquivos originais para validação **DETACHED** (mesmo nome-base). | `C:/original_files` |
| `SOLIDSIGN_BATCH_OUTPUT_PATH` | Pasta onde o relatório JSON de validação será salvo. | `C:/validation_results` |

## Endpoints

| Método | Rota | Descrição |
| :--- | :--- | :--- |
| `POST` | `/api/cms/validate/batch` | Valida os CMS da pasta de entrada; anexa originais de `ORIGINAL_PATH` se configurado. |
| `POST` | `/api/cms/validate/form` | Valida CMS via `multipart` (campo `document`; `originalFile` opcional para DETACHED). |

## Stack
1. PHP 8.1+
2. Slim Framework 4
3. Guzzle 7 (cliente HTTP)
4. phpdotenv

## Como Executar

1. **Instalar:** `composer install`
2. **Configurar:** `cp .env.example .env` e ajuste as variáveis.
3. **Iniciar:** `php -S 0.0.0.0:9395 -t public`
4. **Testar (batch):** `curl -X POST http://localhost:9395/api/cms/validate/batch`
5. **Testar (form, DETACHED):** `curl -X POST http://localhost:9395/api/cms/validate/form -F "document=@/caminho/assinatura.p7s" -F "originalFile=@/caminho/original.pdf" -F "authorization=Bearer eyJ..." -F "baseUrl=https://solidsign.com.br"`

## Resposta

O relatório contém `documentCount` e `documentValidations[]` com `globalIndication`, quantidade de assinaturas e detalhes de cada uma (tipo, padrão, perfil, integridade, validade do certificado, carimbos de tempo).

## Tratamento de Erros
O serviço usa `http_errors => false` no Guzzle, verifica o status e registra o corpo detalhado via `error_log`. Para CAdES DETACHED, cada `originalFile` deve corresponder ao `document` de mesmo índice.

---

# 🇬🇧 SolidSign API - CMS Signature Validation Example (CAdES)

This project demonstrates the integration with the **SolidSign API** to validate CAdES digital signatures (CMS — `.p7s`, `.p7b`, `.p7m`), returning a detailed validation report. It supports two modes: **batch** (local folder) and **form** (HTTP upload), plus **DETACHED** signatures (with the original file separate).

## Project Structure

* **public/index.php:** Slim 4 application exposing `/batch` and `/form`. The `/form` endpoint accepts the optional `originalFile` field for DETACHED validation.
* **src/ValidationService.php:** Orchestrates `POST /solidsign/dsig/validation/verify-cms`, building `document[i]` and, when applicable, `originalFile[i]` aligned by index (matched by base name in batch mode).

## Configuration (.env)

| Attribute | Description | Example / Value |
| :--- | :--- | :--- |
| `SOLIDSIGN_BASE_URL` | Base URL of the SolidSign API (without path). | `https://solidsign.com.br` |
| `SOLIDSIGN_AUTHORIZATION` | Authorization JWT Token (Bearer). | `Bearer eyJhbGciOiJIUzI1...` |
| `SOLIDSIGN_BATCH_INPUT_PATH` | Local folder with CMS files to validate (batch mode). | `C:/signed_cms` |
| `SOLIDSIGN_BATCH_ORIGINAL_PATH` *(optional)* | Folder with the original files for **DETACHED** validation (same base name). | `C:/original_files` |
| `SOLIDSIGN_BATCH_OUTPUT_PATH` | Local folder where the JSON validation report will be saved. | `C:/validation_results` |

## Endpoints

| Method | Route | Description |
| :--- | :--- | :--- |
| `POST` | `/api/cms/validate/batch` | Validates CMS files in the input folder; attaches originals from `ORIGINAL_PATH` if configured. |
| `POST` | `/api/cms/validate/form` | Validates CMS via `multipart` (field `document`; optional `originalFile` for DETACHED). |

## Stack
1. PHP 8.1+
2. Slim Framework 4
3. Guzzle 7 (HTTP client)
4. phpdotenv

## How to Run

1. **Install:** `composer install`
2. **Configure:** `cp .env.example .env` and set the variables.
3. **Start:** `php -S 0.0.0.0:9395 -t public`
4. **Test (batch):** `curl -X POST http://localhost:9395/api/cms/validate/batch`
5. **Test (form, DETACHED):** `curl -X POST http://localhost:9395/api/cms/validate/form -F "document=@/path/signature.p7s" -F "originalFile=@/path/original.pdf" -F "authorization=Bearer eyJ..." -F "baseUrl=https://solidsign.com.br"`

## Response

The report contains `documentCount` and `documentValidations[]` with `globalIndication`, the signature count, and the details of each one (type, standard, profile, integrity, certificate validity, timestamps).

## Error Handling
The service uses `http_errors => false` in Guzzle, checks the status, and logs the detailed body via `error_log`. For DETACHED CAdES, each `originalFile` must match the `document` at the same index.

---

# 🇪🇸 SolidSign API - Ejemplo de Validación de Firma CMS (CAdES)

Este proyecto demuestra la integración con la **SolidSign API** para validar firmas digitales CAdES (CMS — `.p7s`, `.p7b`, `.p7m`), devolviendo un informe de validación detallado. Admite dos modos: **batch** (carpeta local) y **form** (carga HTTP), además de firmas **DETACHED** (con el archivo original por separado).

## Estructura del Proyecto

* **public/index.php:** Aplicación Slim 4 que expone `/batch` y `/form`. El endpoint `/form` acepta el campo opcional `originalFile` para validación DETACHED.
* **src/ValidationService.php:** Orquesta `POST /solidsign/dsig/validation/verify-cms`, armando `document[i]` y, cuando aplica, `originalFile[i]` alineado por índice (casado por nombre base en modo batch).

## Configuración (.env)

| Atributo | Descripción | Ejemplo / Valor |
| :--- | :--- | :--- |
| `SOLIDSIGN_BASE_URL` | URL base de la SolidSign API (sin la ruta). | `https://solidsign.com.br` |
| `SOLIDSIGN_AUTHORIZATION` | Token JWT de autorización (Bearer). | `Bearer eyJhbGciOiJIUzI1...` |
| `SOLIDSIGN_BATCH_INPUT_PATH` | Carpeta local con los archivos CMS a validar (modo batch). | `C:/signed_cms` |
| `SOLIDSIGN_BATCH_ORIGINAL_PATH` *(opcional)* | Carpeta con los archivos originales para validación **DETACHED** (mismo nombre base). | `C:/original_files` |
| `SOLIDSIGN_BATCH_OUTPUT_PATH` | Carpeta donde se guardará el informe JSON de validación. | `C:/validation_results` |

## Endpoints

| Método | Ruta | Descripción |
| :--- | :--- | :--- |
| `POST` | `/api/cms/validate/batch` | Valida los CMS de la carpeta de entrada; adjunta originales de `ORIGINAL_PATH` si está configurado. |
| `POST` | `/api/cms/validate/form` | Valida CMS vía `multipart` (campo `document`; `originalFile` opcional para DETACHED). |

## Stack
1. PHP 8.1+
2. Slim Framework 4
3. Guzzle 7 (cliente HTTP)
4. phpdotenv

## Cómo Ejecutar

1. **Instalar:** `composer install`
2. **Configurar:** `cp .env.example .env` y ajuste las variables.
3. **Iniciar:** `php -S 0.0.0.0:9395 -t public`
4. **Probar (batch):** `curl -X POST http://localhost:9395/api/cms/validate/batch`
5. **Probar (form, DETACHED):** `curl -X POST http://localhost:9395/api/cms/validate/form -F "document=@/ruta/firma.p7s" -F "originalFile=@/ruta/original.pdf" -F "authorization=Bearer eyJ..." -F "baseUrl=https://solidsign.com.br"`

## Respuesta

El informe contiene `documentCount` y `documentValidations[]` con `globalIndication`, la cantidad de firmas y los detalles de cada una (tipo, estándar, perfil, integridad, validez del certificado, sellos de tiempo).

## Gestión de Errores
El servicio usa `http_errors => false` en Guzzle, verifica el estado y registra el cuerpo detallado vía `error_log`. Para CAdES DETACHED, cada `originalFile` debe corresponder al `document` del mismo índice.
