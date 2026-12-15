<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Db;

final class DocumentService
{
    private const MAX_BYTES = 5 * 1024 * 1024;
    /** extension => allowed detected MIME types */
    private const ALLOWED = [
        'pdf' => ['application/pdf'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
    ];

    public static function dir(int $appId): string
    {
        return BASE_PATH . '/storage/documents/' . $appId;
    }

    public static function path(array $doc): string
    {
        return self::dir((int) $doc['application_id']) . '/' . $doc['stored_name'];
    }

    /** @return string[] problems with an uploaded file (size, type, content), empty when it can be stored */
    public static function checkUpload(array $file): array
    {
        $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_NO_FILE) {
            return ['Choose a file to upload.'];
        }
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE || (int) ($file['size'] ?? 0) > self::MAX_BYTES) {
            return ['The file is too large. The maximum size is 5 MB.'];
        }
        if ($err !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
            return ['The upload failed. Please try again.'];
        }
        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(self::ALLOWED[$ext]) || !in_array($mime, self::ALLOWED[$ext], true)) {
            return ['Only PDF, JPG and PNG files are accepted, and the file content must match its type.'];
        }
        return [];
    }

    /**
     * Move a checked upload into $dir under a random name.
     * @return array{name: string, stored: string, mime: string, size: int, sha256: string}
     */
    public static function moveUpload(array $file, string $dir): array
    {
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new \RuntimeException('Cannot create document storage.');
        }
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $stored = bin2hex(random_bytes(20));
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $stored)) {
            throw new \RuntimeException('Cannot store the uploaded file.');
        }
        chmod($dir . '/' . $stored, 0640);
        return [
            'name' => mb_substr(preg_replace('/[^\w .()\-]+/u', '_', basename((string) $file['name'])) ?? 'document', 0, 150),
            'stored' => $stored, 'mime' => $mime,
            'size' => (int) filesize($dir . '/' . $stored), 'sha256' => hash_file('sha256', $dir . '/' . $stored),
        ];
    }

    /** @return array{errors: string[], id: ?int} */
    public static function store(array $file, int $appId, string $type, int $userId): array
    {
        if ($errors = self::checkUpload($file)) {
            return ['errors' => $errors, 'id' => null];
        }
        if (!isset(DocumentTypes::LABELS[$type])) {
            return ['errors' => ['Choose the document type.'], 'id' => null];
        }
        $saved = self::moveUpload($file, self::dir($appId));
        $id = Db::insert(
            'INSERT INTO documents (application_id, doc_type, original_name, stored_name, mime_type, size_bytes, sha256, uploaded_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$appId, $type, $saved['name'], $saved['stored'], $saved['mime'], $saved['size'], $saved['sha256'], $userId]
        );
        AuditLogger::log($userId, 'document.uploaded', 'document', $id, ['type' => $type, 'application_id' => $appId]);
        return ['errors' => [], 'id' => $id];
    }
    /** After an applicant upload: close matching requests and return the application to review when nothing is outstanding. */
    public static function afterApplicantUpload(array $app, string $type, int $userId): void
    {
        Db::exec('UPDATE document_requests SET status = "fulfilled", fulfilled_at = NOW() WHERE application_id = ? AND doc_type = ? AND status = "open"', [$app['id'], $type]);
        if ($app['status'] === 'documents_pending') {
            $open = (int) Db::value('SELECT COUNT(*) FROM document_requests WHERE application_id = ? AND status = "open"', [$app['id']]);
            if ($open === 0) {
                ApplicationService::transition((int) $app['id'], 'in_review', $userId, 'All requested documents received');
                if ($app['consultant_id']) {
                    NotificationService::notify((int) $app['consultant_id'], 'Documents received', 'The applicant uploaded the requested documents.', '/consultant/applications/' . $app['id']);
                }
            }
        }
    }

    public static function forApplication(int $appId): array
    {
        return Db::all('SELECT d.*, u.first_name, u.last_name FROM documents d JOIN users u ON u.id = d.uploaded_by WHERE d.application_id = ? ORDER BY d.doc_type, d.id', [$appId]);
    }
}
