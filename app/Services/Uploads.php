<?php

namespace App\Services;

/**
 * PDF storage outside the web root (storage/uploads). Files are only ever served through
 * controller routes that check course permissions first; there is no public URL.
 */
class Uploads
{
    public const MAX_BYTES = 10 * 1024 * 1024;
    public const MAX_IMAGE_BYTES = 5 * 1024 * 1024;
    public const MAX_CHAT_BYTES = 2 * 1024 * 1024;

    public static function dir(): string
    {
        return dirname(__DIR__, 2) . '/storage/uploads';
    }

    public static function chatDir(): string
    {
        return self::dir() . '/chats';
    }

    public static function courseThumbnailDir(): string
    {
        return dirname(__DIR__, 2) . '/public/img/courses';
    }

    /**
     * Validate and store an uploaded course thumbnail image (JPG, PNG, WebP) in public/img/courses/.
     * Returns ['url' => '/img/courses/...'] or ['error' => msg].
     */
    public static function storeCourseThumbnail(?array $file, string $slugHint = 'course'): array
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['error' => 'Choose an image file to upload.'];
        }
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || ($file['size'] ?? 0) > self::MAX_IMAGE_BYTES) {
            return ['error' => 'Thumbnail image must be 5 MB or smaller.'];
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return ['error' => 'Image upload failed. Please try again.'];
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $extMap = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if (!isset($extMap[$mime]) || @getimagesize($file['tmp_name']) === false) {
            return ['error' => 'Only JPG, PNG, and WebP images are accepted.'];
        }

        $dir = self::courseThumbnailDir();
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $safeSlug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $slugHint) ?? '', '-'));
        $safeSlug = $safeSlug !== '' ? mb_substr($safeSlug, 0, 50) : 'course';
        $filename = $safeSlug . '-' . bin2hex(random_bytes(4)) . '.' . $extMap[$mime];

        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) {
            return ['error' => 'Could not save the thumbnail image.'];
        }

        return ['url' => '/img/courses/' . $filename];
    }

    /**
     * Validate and store an uploaded PDF. Returns ['path' => stored name, 'name' => original name] or ['error' => msg].
     */
    public static function storePdf(?array $file): array
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['error' => 'Choose a PDF file to upload.'];
        }
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || ($file['size'] ?? 0) > self::MAX_BYTES) {
            return ['error' => 'The PDF must be 10 MB or smaller.'];
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return ['error' => 'The upload failed. Please try again.'];
        }
        // Trust the bytes, not the browser: real MIME type, PDF magic header and .pdf extension.
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $head = (string) file_get_contents($file['tmp_name'], false, null, 0, 5);
        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        if ($mime !== 'application/pdf' || $head !== '%PDF-' || $ext !== 'pdf') {
            return ['error' => 'Only PDF files are accepted.'];
        }

        if (!is_dir(self::dir())) {
            mkdir(self::dir(), 0750, true);
        }
        $stored = bin2hex(random_bytes(16)) . '.pdf'; // random name: never derived from user input
        if (!move_uploaded_file($file['tmp_name'], self::dir() . '/' . $stored)) {
            return ['error' => 'Could not save the file.'];
        }
        $name = preg_replace('/[^\w.\- ]+/u', '_', basename((string) $file['name'])) ?: 'document.pdf';
        return ['path' => $stored, 'name' => mb_substr($name, 0, 200)];
    }

    /** Stream a stored PDF inline. Caller must have already checked permission. */
    public static function sendPdf(?string $stored, ?string $name): void
    {
        $path = self::dir() . '/' . basename((string) $stored);
        if (!$stored || !is_file($path)) {
            http_response_code(404);
            echo 'File not found.';
            return;
        }
        header('Content-Type: application/pdf');
        header('Content-Length: ' . filesize($path));
        $safeName = preg_replace('/[\r\n"\\\\]+/', '_', (string) $name) ?: 'document.pdf';
        header('Content-Disposition: inline; filename="' . $safeName . '"');
        header('X-Content-Type-Options: nosniff');
        // Only our own pages may frame it (the grading preview). No 'sandbox': Chrome refuses to render sandboxed PDFs.
        header("Content-Security-Policy: frame-ancestors 'self'");
        header('Cache-Control: private, no-store');
        readfile($path);
    }

    /**
     * Validate and store a private chat attachment (PDF or JPG/PNG/WebP image, strictly <= 2 MB).
     * Returns ['path', 'name', 'type' => 'pdf'|'image', 'size'] or ['error' => msg].
     */
    public static function storeChatAttachment(?array $file): array
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['error' => 'Choose a PDF or image file to attach.'];
        }
        $size = (int) ($file['size'] ?? 0);
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $size > self::MAX_CHAT_BYTES) {
            return ['error' => 'Chat attachments must be 2 MB or smaller.'];
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return ['error' => 'Attachment upload failed. Please try again.'];
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $type = null;
        $ext = null;

        if ($mime === 'application/pdf') {
            $head = (string) file_get_contents($file['tmp_name'], false, null, 0, 5);
            $origExt = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
            if ($head !== '%PDF-' || $origExt !== 'pdf') {
                return ['error' => 'Only valid PDF files or JPG/PNG/WebP photos are accepted.'];
            }
            $type = 'pdf';
            $ext = 'pdf';
        } else {
            $imageMap = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
            ];
            if (isset($imageMap[$mime]) && @getimagesize($file['tmp_name']) !== false) {
                $type = 'image';
                $ext = $imageMap[$mime];
            }
        }

        if ($type === null || $ext === null) {
            return ['error' => 'Only PDF files and JPG, PNG, or WebP photos (up to 2 MB) are accepted.'];
        }

        $dir = self::chatDir();
        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
        }

        $stored = bin2hex(random_bytes(16)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $stored)) {
            return ['error' => 'Could not save the attachment.'];
        }

        $fallbackName = $type === 'pdf' ? 'document.pdf' : 'photo.' . $ext;
        $name = preg_replace('/[^\w.\- ]+/u', '_', basename((string) ($file['name'] ?? ''))) ?: $fallbackName;

        return [
            'path' => $stored,
            'name' => mb_substr($name, 0, 200),
            'type' => $type,
            'size' => $size,
        ];
    }

    /** Stream a stored private chat PDF or image. Caller must have already verified chat membership. */
    public static function sendChatAttachment(?string $stored, ?string $name, ?string $type, bool $download = false): void
    {
        $path = self::chatDir() . '/' . basename((string) $stored);
        if (!$stored || !is_file($path)) {
            http_response_code(404);
            echo 'File not found.';
            return;
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'pdf' => 'application/pdf',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'application/octet-stream',
        };
        $safeName = preg_replace('/[\r\n"\\\\]+/', '_', (string) $name) ?: basename($path);
        $disposition = $download ? 'attachment' : 'inline';

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($path));
        header("Content-Disposition: {$disposition}; filename=\"{$safeName}\"");
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: frame-ancestors 'self'");
        header('Cache-Control: private, no-store');
        readfile($path);
    }

    public static function delete(?string $stored): void
    {
        $path = self::dir() . '/' . basename((string) $stored);
        if ($stored && is_file($path)) {
            unlink($path);
        }
    }
}
