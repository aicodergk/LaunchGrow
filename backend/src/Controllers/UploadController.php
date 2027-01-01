<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Support\AuditLogger;
use App\Support\ResponseFormatter;
use finfo;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UploadedFileInterface;

/**
 * Validated image upload handler for product logos and screenshots.
 * Never trusts client-supplied filenames, extensions, or Content-Type headers.
 */
final class UploadController
{
    private const MAX_BYTES = 3 * 1024 * 1024; // 3 MB

    private const ALLOWED_MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function __construct(
        private readonly string $publicBaseUrl,
        private readonly string $uploadsRootDir,
        private readonly AuditLogger $audit
    ) {
    }

    public function uploadImage(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $orgId = (int) $request->getAttribute('active_organization_id');
        $authUser = (array) $request->getAttribute('auth_user');

        $uploadedFiles = $request->getUploadedFiles();
        $file = $uploadedFiles['file'] ?? null;

        if (!$file instanceof UploadedFileInterface || $file->getError() !== UPLOAD_ERR_OK) {
            return ResponseFormatter::error($response, 'Please attach a valid image file under the "file" field.', 422);
        }

        $size = (int) ($file->getSize() ?? 0);
        if ($size <= 0 || $size > self::MAX_BYTES) {
            return ResponseFormatter::error($response, 'Image must be between 1 byte and 3 MB.', 422);
        }

        $stream = $file->getStream();
        $stream->rewind();
        $contents = $stream->getContents();

        // Inspect actual magic bytes using finfo rather than trusting client headers
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->buffer($contents);

        if (!isset(self::ALLOWED_MIME_EXTENSIONS[$detectedMime])) {
            return ResponseFormatter::error($response, 'Only JPEG, PNG, and WebP images are allowed.', 422);
        }

        // Verify image integrity via getimagesizefromstring
        $imageInfo = @getimagesizefromstring($contents);
        if ($imageInfo === false) {
            return ResponseFormatter::error($response, 'Uploaded file is not a valid image.', 422);
        }

        $extension = self::ALLOWED_MIME_EXTENSIONS[$detectedMime];
        $filename = sprintf('%s.%s', bin2hex(random_bytes(16)), $extension);

        $orgDir = rtrim($this->uploadsRootDir, '/\\') . DIRECTORY_SEPARATOR . $orgId;
        if (!is_dir($orgDir) && !@mkdir($orgDir, 0755, true) && !is_dir($orgDir)) {
            return ResponseFormatter::error($response, 'Unable to initialize upload directory.', 500);
        }

        $destination = $orgDir . DIRECTORY_SEPARATOR . $filename;
        if (@file_put_contents($destination, $contents, LOCK_EX) === false) {
            return ResponseFormatter::error($response, 'Failed to store uploaded image.', 500);
        }

        $relativePath = "/uploads/{$orgId}/{$filename}";
        $url = rtrim($this->publicBaseUrl, '/') . $relativePath;

        $this->audit->log(
            'media.uploaded',
            (int) $authUser['id'],
            $orgId,
            'product_media',
            null,
            ['mime' => $detectedMime, 'bytes' => $size, 'path' => $relativePath],
            $request
        );

        return ResponseFormatter::json($response, [
            'url' => $url,
            'path' => $relativePath,
            'mime' => $detectedMime,
            'size_bytes' => $size,
            'width' => $imageInfo[0],
            'height' => $imageInfo[1],
        ], 201);
    }
}
