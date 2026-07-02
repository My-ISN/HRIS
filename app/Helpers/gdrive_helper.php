<?php

use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;

if (!function_exists('gdrive_init')) {
    /**
     * Inisialisasi Google Drive Client menggunakan OAuth 2.0 User Credentials
     * (refresh token dari akun pemilik folder — menghindari service account quota issue)
     */
    function gdrive_init()
    {
        static $service = null;
        if ($service !== null) return $service;

        $clientId     = trim((string) env('GOOGLE_OAUTH_CLIENT_ID', ''));
        $clientSecret = trim((string) env('GOOGLE_OAUTH_CLIENT_SECRET', ''));
        $refreshToken = trim((string) env('GOOGLE_OAUTH_REFRESH_TOKEN', ''));

        if (empty($clientId) || empty($clientSecret) || empty($refreshToken)) {
            log_message('error', '[GDrive] GOOGLE_OAUTH_CLIENT_ID / CLIENT_SECRET / REFRESH_TOKEN kosong di .env');
            return false;
        }

        try {
            $client = new Client();
            $client->setClientId($clientId);
            $client->setClientSecret($clientSecret);
            $client->setAccessType('offline');
            $client->addScope(Drive::DRIVE);
            $client->setApplicationName('HRIS Rental');

            // Gunakan refresh token untuk mendapatkan access token baru secara otomatis
            $newToken = $client->fetchAccessTokenWithRefreshToken($refreshToken);

            if (isset($newToken['error'])) {
                log_message('error', '[GDrive] Gagal refresh token: ' . ($newToken['error_description'] ?? $newToken['error']));
                return false;
            }

            log_message('info', '[GDrive] OAuth init sukses. Token valid (Cached).');
            $service = new Drive($client);
            return $service;

        } catch (\Throwable $e) {
            log_message('error', '[GDrive] Gagal init OAuth client: ' . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('gdrive_get_or_create_folder')) {
    /**
     * Ambil ID folder jika sudah ada, atau buat baru di dalam parent folder
     */
    function gdrive_get_or_create_folder(string $folderName, string $parentFolderId = null): ?string
    {
        try {
            $service = gdrive_init();
            if (!$service) return null;

            if (!$parentFolderId) {
                $parentFolderId = trim((string) env('GOOGLE_DRIVE_PARENT_FOLDER_ID', ''));
            }

            if (empty($parentFolderId)) {
                log_message('error', '[GDrive] GOOGLE_DRIVE_PARENT_FOLDER_ID kosong atau tidak diset di .env');
                return null;
            }
            
            log_message('info', '[GDrive] Mencari/Membuat folder "' . $folderName . '" di parent: ' . $parentFolderId);

            // Escape nama folder supaya aman untuk query
            $safeName = str_replace("'", "\\'", $folderName);

            // Cek apakah folder sudah ada
            $query = "name = '{$safeName}' and mimeType = 'application/vnd.google-apps.folder' and '{$parentFolderId}' in parents and trashed = false";
            $results = $service->files->listFiles([
                'q'                         => $query,
                'fields'                    => 'files(id, name)',
                'spaces'                    => 'drive',
                'includeItemsFromAllDrives' => true,
                'supportsAllDrives'         => true,
            ]);

            if (count($results->getFiles()) > 0) {
                return $results->getFiles()[0]->getId();
            }

            // Buat folder baru
            $folderMeta = new DriveFile();
            $folderMeta->setName($folderName);
            $folderMeta->setMimeType('application/vnd.google-apps.folder');
            $folderMeta->setParents([$parentFolderId]);

            $folder = $service->files->create($folderMeta, [
                'fields'            => 'id',
                'supportsAllDrives' => true,
            ]);
            log_message('info', '[GDrive] Folder dibuat: ' . $folderName . ' | ID: ' . $folder->id);

            return $folder->id;

        } catch (\Throwable $e) {
            log_message('error', '[GDrive] Gagal buat folder "' . $folderName . '": ' . $e->getMessage());
            return null;
        }
    }
}

if (!function_exists('gdrive_upload_file')) {
    /**
     * Upload file lokal ke Google Drive dalam folder tertentu
     * 
     * @return string|null ID file di Google Drive, atau null jika gagal
     */
    function gdrive_upload_file(string $localFilePath, string $remoteFileName, string $folderId): ?string
    {
        try {
            $service = gdrive_init();
            if (!$service) return null;

            if (!file_exists($localFilePath)) {
                log_message('error', '[GDrive] File lokal tidak ditemukan: ' . $localFilePath);
                return null;
            }

            $mimeType = mime_content_type($localFilePath) ?: 'application/octet-stream';
            $fileSize = filesize($localFilePath);

            // Jika ukuran file kurang dari 20MB, gunakan upload langsung biasa untuk kecepatan
            if ($fileSize < 20 * 1024 * 1024) {
                $content  = file_get_contents($localFilePath);
                $fileMeta = new DriveFile();
                $fileMeta->setName($remoteFileName);
                $fileMeta->setParents([$folderId]);

                $uploaded = $service->files->create($fileMeta, [
                    'data'              => $content,
                    'mimeType'          => $mimeType,
                    'uploadType'        => 'multipart',
                    'fields'            => 'id',
                    'supportsAllDrives' => true,
                ]);

                log_message('info', '[GDrive] Upload langsung berhasil: ' . $remoteFileName . ' | ID: ' . $uploaded->id);
                return $uploaded->id;
            }

            // Jika ukuran file >= 20MB, gunakan Resumable Chunked Upload (Hemat RAM!)
            log_message('info', '[GDrive] File berukuran besar (' . round($fileSize/1024/1024, 2) . ' MB). Menggunakan chunked upload...');

            $client = $service->getClient();
            $client->setDefer(true);

            $fileMeta = new DriveFile();
            $fileMeta->setName($remoteFileName);
            $fileMeta->setParents([$folderId]);

            $request = $service->files->create($fileMeta, [
                'fields'            => 'id',
                'supportsAllDrives' => true,
            ]);

            $client->setDefer(false);

            // Chunk size harus kelipatan 262144 (256 KB) - kita pakai 10MB
            $chunkSize = 10 * 1024 * 1024; 
            $media = new \Google\Http\MediaFileUpload(
                $client,
                $request,
                $mimeType,
                null,
                true,
                $chunkSize
            );
            $media->setFileSize($fileSize);

            $handle = fopen($localFilePath, 'rb');
            if ($handle === false) {
                log_message('error', '[GDrive] Gagal membuka handle file lokal untuk chunked upload.');
                return null;
            }

            $uploadedFile = false;
            while (!$uploadedFile && !feof($handle)) {
                $chunk = fread($handle, $chunkSize);
                $uploadedFile = $media->nextChunk($chunk);
            }
            fclose($handle);

            if ($uploadedFile !== false && isset($uploadedFile->id)) {
                log_message('info', '[GDrive] Chunked upload berhasil: ' . $remoteFileName . ' | ID: ' . $uploadedFile->id);
                return $uploadedFile->id;
            }

            log_message('error', '[GDrive] Gagal menyelesaikan chunked upload.');
            return null;

        } catch (\Throwable $e) {
            log_message('error', '[GDrive] Gagal upload "' . $remoteFileName . '": ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            return null;
        }
    }
}

if (!function_exists('gdrive_delete_file')) {
    /**
     * Hapus file dari Google Drive berdasarkan ID
     */
    function gdrive_delete_file(string $fileId): bool
    {
        try {
            $service = gdrive_init();
            if (!$service) return false;

            if (empty($fileId)) return false;

            $service->files->delete($fileId, ['supportsAllDrives' => true]);
            log_message('info', '[GDrive] File berhasil dihapus: ' . $fileId);
            return true;

        } catch (\Throwable $e) {
            log_message('error', '[GDrive] Gagal hapus file "' . $fileId . '": ' . $e->getMessage());
            return false;
        }
    }
}
