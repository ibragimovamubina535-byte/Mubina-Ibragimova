<?php
/**
 * Oliy Ta'lim Portal - Elektron xizmat murojaatlari REST API
 *
 * Ommaviy:
 *   GET  ?action=csrf              -> Sessiya CSRF tokeni
 *   GET  ?action=track&code=OT-... -> Murojaat holatini tekshirish (ism qisman yashiriladi)
 *   POST                           -> Yangi murojaat yaratish (JSON/form, avval tana o'qiladi, so'ng CSRF)
 *
 * Admin (sessiya + CSRF talab qilinadi):
 *   GET    ?page=1&per_page=15[&status=...&service_id=...&q=...] -> Sahifalangan ro'yxat
 *   GET    ?id=1                                                  -> Bitta murojaat
 *   PUT    ?id=1                                                  -> To'liq tahrirlash
 *   PATCH  ?id=1                                                  -> Holat / izoh yangilash
 *   DELETE ?id=1                                                  -> O'chirish
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$action = (string) ($_GET['action'] ?? '');

$pdo = Database::getInstance()->getConnection();
$model = new ServiceRequest($pdo);

function readRequestPayload(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') !== false) {
        $rawBody = (string) file_get_contents('php://input');
        if (trim($rawBody) === '') {
            Security::jsonResponse([
                'success' => false,
                'message' => 'Bo‘sh JSON so‘rov yuborildi.',
            ], 400);
        }
        $decoded = json_decode($rawBody, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            Security::jsonResponse([
                'success' => false,
                'message' => 'JSON formati noto‘g‘ri.',
            ], 400);
        }
        return $decoded;
    }

    if (!empty($_POST)) {
        return $_POST;
    }

    $rawBody = (string) file_get_contents('php://input');
    if (trim($rawBody) !== '') {
        $decoded = json_decode($rawBody, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }
        $parsed = [];
        parse_str($rawBody, $parsed);
        return $parsed;
    }

    return [];
}

function assertCsrf(array $payload): void
{
    $token = (string) ($payload['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    if (!Security::verifyCsrf($token)) {
        Security::jsonResponse([
            'success' => false,
            'message' => 'Xavfsizlik (CSRF) tekshiruvi muvaffaqiyatsiz tugadi. Sahifani yangilab qayta urinib ko‘ring.',
        ], 403);
    }
}

/* ---------- GET ---------- */
if ($method === 'GET') {
    if ($action === 'csrf') {
        Security::jsonResponse([
            'success'    => true,
            'csrf_token' => Security::csrfToken(),
        ]);
    }

    if ($action === 'track') {
        $code = (string) ($_GET['code'] ?? '');
        $item = $model->trackByCode($code);
        if (!$item) {
            Security::jsonResponse([
                'success' => false,
                'message' => 'Bunday raqamli murojaat topilmadi. Formatni tekshiring (OT-2026-XXXXX).',
            ], 404);
        }
        $meta = requestStatusMeta((string) $item['status']);
        $item['status_label'] = $meta['label'];
        $item['status_color'] = $meta['color'];
        $item['status_bg'] = $meta['bg'];
        Security::jsonResponse([
            'success' => true,
            'item'    => $item,
        ]);
    }

    // Qolgan GET so'rovlari faqat admin uchun
    Auth::requireAdminApi();

    if (isset($_GET['id'])) {
        $id = (int) $_GET['id'];
        $item = $model->findById($id);
        if (!$item) {
            Security::jsonResponse(['success' => false, 'message' => 'Murojaat topilmadi.'], 404);
        }
        Security::jsonResponse(['success' => true, 'item' => $item]);
    }

    $page = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = max(1, min(100, (int) ($_GET['per_page'] ?? 15)));
    $result = $model->paginate([
        'status'     => $_GET['status'] ?? '',
        'service_id' => $_GET['service_id'] ?? 0,
        'q'          => $_GET['q'] ?? '',
    ], $page, $perPage);

    Security::jsonResponse(['success' => true] + $result);
}

/* ---------- POST (Yangi murojaat yaratish) ---------- */
if ($method === 'POST') {
    $payload = readRequestPayload();
    assertCsrf($payload);

    try {
        $created = $model->create($payload, $_SERVER['REMOTE_ADDR'] ?? null);
        Security::jsonResponse([
            'success'        => true,
            'id'             => (int) $created['id'],
            'reference_code' => (string) $created['reference_code'],
            'service_name'   => (string) $created['display_service'],
            'message'        => sprintf(
                'Rahmat, %s! "%s" xizmati bo‘yicha murojaatingiz qabul qilindi. Kuzatuv kodingiz: %s.',
                $created['full_name'],
                $created['display_service'],
                $created['reference_code']
            ),
        ], 201);
    } catch (DuplicateRequestException $e) {
        Security::jsonResponse([
            'success'        => false,
            'duplicate'      => true,
            'reference_code' => $e->getExistingReferenceCode(),
            'message'        => $e->getMessage(),
        ], 409);
    } catch (InvalidArgumentException $e) {
        Security::jsonResponse([
            'success' => false,
            'message' => $e->getMessage(),
        ], 422);
    } catch (Throwable $e) {
        Security::jsonResponse([
            'success' => false,
            'message' => 'Ichki server xatoligi yuz berdi.',
        ], 500);
    }
}

/* ---------- Admin REST metodlari: PUT / PATCH / DELETE ---------- */
Auth::requireAdminApi();
$payload = readRequestPayload();
assertCsrf($payload);

$id = (int) ($_GET['id'] ?? $payload['id'] ?? 0);
if ($id <= 0) {
    Security::jsonResponse(['success' => false, 'message' => 'Murojaat ID ko‘rsatilmagan.'], 400);
}

try {
    if ($method === 'PUT') {
        $updated = $model->update($id, $payload);
        if (!$updated) {
            Security::jsonResponse(['success' => false, 'message' => 'Murojaat topilmadi.'], 404);
        }
        Security::jsonResponse(['success' => true, 'item' => $updated, 'message' => 'Murojaat yangilandi.']);
    }

    if ($method === 'PATCH') {
        $status = (string) ($payload['status'] ?? '');
        $note = array_key_exists('admin_note', $payload) ? (string) $payload['admin_note'] : null;
        $updated = $model->updateStatus($id, $status, $note);
        if (!$updated) {
            Security::jsonResponse(['success' => false, 'message' => 'Murojaat topilmadi.'], 404);
        }
        Security::jsonResponse(['success' => true, 'item' => $updated, 'message' => 'Holat yangilandi.']);
    }

    if ($method === 'DELETE') {
        $deleted = $model->delete($id);
        if (!$deleted) {
            Security::jsonResponse(['success' => false, 'message' => 'Murojaat topilmadi.'], 404);
        }
        Security::jsonResponse(['success' => true, 'message' => 'Murojaat o‘chirildi.']);
    }
} catch (DuplicateRequestException $e) {
    Security::jsonResponse([
        'success'        => false,
        'duplicate'      => true,
        'reference_code' => $e->getExistingReferenceCode(),
        'message'        => $e->getMessage(),
    ], 409);
} catch (InvalidArgumentException $e) {
    Security::jsonResponse(['success' => false, 'message' => $e->getMessage()], 422);
} catch (Throwable $e) {
    Security::jsonResponse(['success' => false, 'message' => 'Ichki server xatoligi.'], 500);
}

Security::jsonResponse(['success' => false, 'message' => 'Ruxsat etilmagan HTTP metodi.'], 405);
