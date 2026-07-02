<?php

namespace App\Libraries;

use Config\Database;
use ZipArchive;
use Throwable;

class BackupService
{
    protected $db;
    protected $backupDir;
    protected $folderId;

    public function __construct()
    {
        $this->db = Database::connect();
        $this->backupDir = WRITEPATH . 'backups/';
        $this->folderId = env('GOOGLE_DRIVE_BACKUP_FOLDER_ID') ?: '106LXrUPECHc2uYGsgOQzqEsX3DgDW0EQ';

        // Pastikan folder backups lokal ada
        if (!is_dir($this->backupDir)) {
            mkdir($this->backupDir, 0777, true);
        }
    }

    /**
     * Jalankan workflow backup secara menyeluruh
     */
    public function runBackup(string $type = 'cron'): bool
    {
        // Tingkatkan limit untuk proses backup yang berat
        ini_set('memory_limit', '512M');
        set_time_limit(0);

        $sqlPath = '';
        $zipPath = '';
        $backupName = 'backup_' . date('Ymd_His') . '.zip';

        try {
            log_message('info', '[Backup] Memulai proses backup...');
            
            // 1. Diagnosa ukuran data dan RAM awal
            $dbSizeMB = round($this->getDatabaseSize() / 1024 / 1024, 2);
            $pubSizeMB = round($this->getFolderSize(FCPATH . 'uploads') / 1024 / 1024, 2);
            $writSizeMB = round($this->getFolderSize(WRITEPATH . 'uploads') / 1024 / 1024, 2);
            
            log_message('error', '[Backup] === DIAGNOSA UKURAN DATA ===');
            log_message('error', "[Backup] - Ukuran Database: {$dbSizeMB} MB");
            log_message('error', "[Backup] - Ukuran Folder public/uploads: {$pubSizeMB} MB");
            log_message('error', "[Backup] - Ukuran Folder writable/uploads: {$writSizeMB} MB");
            log_message('error', '[Backup] - RAM awal PHP: ' . round(memory_get_usage(true) / 1024 / 1024, 2) . ' MB');

            if (is_cli()) {
                echo "[Backup] === DIAGNOSA UKURAN DATA ===\n";
                echo "[Backup] - Ukuran Database: {$dbSizeMB} MB\n";
                echo "[Backup] - Ukuran Folder public/uploads: {$pubSizeMB} MB\n";
                echo "[Backup] - Ukuran Folder writable/uploads: {$writSizeMB} MB\n";
                echo "[Backup] - RAM awal PHP: " . round(memory_get_usage(true) / 1024 / 1024, 2) . " MB\n";
            }

            // 2. Dump Database
            $sqlPath = $this->dumpDatabase();
            if (!file_exists($sqlPath)) {
                throw new \Exception("Gagal membuat dump database SQL.");
            }
            log_message('error', '[Backup] Database dump berhasil dibuat: ' . basename($sqlPath) . ' (' . round(filesize($sqlPath)/1024/1024, 2) . ' MB)');
            log_message('error', '[Backup] - RAM setelah DB Dump: ' . round(memory_get_usage(true) / 1024 / 1024, 2) . ' MB');

            if (is_cli()) {
                echo "[Backup] Database dump berhasil dibuat: " . basename($sqlPath) . " (" . round(filesize($sqlPath)/1024/1024, 2) . " MB)\n";
                echo "[Backup] - RAM setelah DB Dump: " . round(memory_get_usage(true) / 1024 / 1024, 2) . " MB\n";
            }

            // 3. Zip File SQL + Uploads
            $zipPath = $this->zipBackup($sqlPath, $backupName);
            if (!file_exists($zipPath)) {
                throw new \Exception("Gagal membuat file ZIP backup.");
            }
            log_message('error', '[Backup] File ZIP backup berhasil dibuat: ' . basename($zipPath) . ' (' . round(filesize($zipPath)/1024/1024, 2) . ' MB)');
            log_message('error', '[Backup] - RAM setelah ZIP: ' . round(memory_get_usage(true) / 1024 / 1024, 2) . ' MB');

            if (is_cli()) {
                echo "[Backup] File ZIP backup berhasil dibuat: " . basename($zipPath) . " (" . round(filesize($zipPath)/1024/1024, 2) . " MB)\n";
                echo "[Backup] - RAM setelah ZIP: " . round(memory_get_usage(true) / 1024 / 1024, 2) . " MB\n";
            }

            // 4. Upload ke Google Drive
            log_message('info', '[Backup] Mengunggah file ke Google Drive folder ID: ' . $this->folderId);
            
            // Tutup koneksi DB agar tidak timeout / idle saat upload berjalan
            try {
                $this->db->close();
            } catch (Throwable $dbCloseErr) {
                // Abaikan jika sudah tertutup
            }

            $gdriveFileId = $this->uploadToGDrive($zipPath);

            // Hubungkan kembali DB setelah upload selesai
            try {
                $this->db->reconnect();
            } catch (Throwable $dbRecErr) {
                // Abaikan, akan dicoba kembali di logToDatabase()
            }

            if (!$gdriveFileId) {
                throw new \Exception("Gagal mengunggah file backup ke Google Drive.");
            }
            log_message('info', '[Backup] Upload sukses. Google Drive File ID: ' . $gdriveFileId);

            // 5. Catat Log ke Database
            $fileSize = file_exists($zipPath) ? filesize($zipPath) : 0;
            $this->logToDatabase([
                'backup_name'    => $backupName,
                'backup_type'    => $type,
                'file_size'      => $fileSize,
                'gdrive_file_id' => $gdriveFileId,
                'status'         => 'success',
                'error_message'  => null,
                'created_at'     => date('Y-m-d H:i:s'),
            ]);

            // 6. Bersihkan file lokal
            $this->cleanupLocal([$sqlPath, $zipPath]);

            // 7. Jalankan Retention Policy (Hapus backup > 14 hari di GDrive)
            $this->applyRetentionPolicy($this->folderId);

            log_message('info', '[Backup] Proses backup selesai dengan sukses.');
            return true;

        } catch (Throwable $e) {
            $errorMessage = $e->getMessage() . "\n" . $e->getTraceAsString();
            log_message('error', '[Backup] Terjadi error saat backup: ' . $errorMessage);

            // Bersihkan file lokal jika tersisa
            $this->cleanupLocal([$sqlPath, $zipPath]);

            // Hubungkan kembali DB untuk mencatat status gagal
            try {
                $this->db->reconnect();
            } catch (Throwable $dbRecErr) {
                // Abaikan
            }

            // Catat kegagalan ke database
            $this->logToDatabase([
                'backup_name'    => $backupName,
                'backup_type'    => $type,
                'file_size'      => 0,
                'gdrive_file_id' => null,
                'status'         => 'failed',
                'error_message'  => $e->getMessage(),
                'created_at'     => date('Y-m-d H:i:s'),
            ]);

            return false;
        }
    }

    /**
     * Backup database ke file SQL
     * Mencoba mysqldump terlebih dahulu (RAM 0 MB), fallback ke PHP stream dumper
     */
    public function dumpDatabase(): string
    {
        $filename = 'db_backup_' . date('Ymd_His') . '.sql';
        $filePath = $this->backupDir . $filename;

        // Ambil info database
        $hostname = $this->db->hostname;
        $username = $this->db->username;
        $password = $this->db->password;
        $database = $this->db->database;

        // 1. Coba gunakan mysqldump via command line (Menghemat RAM PHP)
        log_message('info', '[Backup] Mencoba menggunakan mysqldump...');
        $command = sprintf(
            'mysqldump -h %s -u %s -p%s %s > %s 2>&1',
            escapeshellarg($hostname),
            escapeshellarg($username),
            escapeshellarg($password),
            escapeshellarg($database),
            escapeshellarg($filePath)
        );

        $output = [];
        $returnVar = 1;
        if (function_exists('exec')) {
            @exec($command, $output, $returnVar);
        }

        if ($returnVar === 0 && file_exists($filePath) && filesize($filePath) > 0) {
            log_message('info', '[Backup] Sukses menggunakan mysqldump.');
            return $filePath;
        }

        // Hapus file sisa jika perintah mysqldump gagal
        if (file_exists($filePath)) {
            @unlink($filePath);
        }

        log_message('info', '[Backup] mysqldump gagal/tidak didukung. Menjalankan fallback PHP dumper...');

        // 2. Fallback: PHP-only Dumper (Low-memory stream-based)
        $fp = fopen($filePath, 'w');
        if (!$fp) {
            throw new \Exception("Gagal membuka file pointer untuk: " . $filePath);
        }

        fwrite($fp, "-- HRIS Database Backup (PHP Fallback)\n");
        fwrite($fp, "-- Generated at: " . date('Y-m-d H:i:s') . "\n\n");

        $tables = $this->db->listTables();
        foreach ($tables as $table) {
            $query = $this->db->query("SHOW CREATE TABLE `" . $table . "`");
            $row = $query->getRowArray();
            if ($row && isset($row['Create Table'])) {
                fwrite($fp, "DROP TABLE IF EXISTS `" . $table . "`;\n");
                fwrite($fp, $row['Create Table'] . ";\n\n");

                $dataQuery = $this->db->query("SELECT * FROM `" . $table . "`");
                while ($dataRow = $dataQuery->getUnbufferedRow('array')) {
                    $escapedValues = array_map(function($val) {
                        if ($val === null) return 'NULL';
                        return "'" . $this->db->escapeString($val) . "'";
                    }, $dataRow);

                    fwrite($fp, "INSERT INTO `" . $table . "` VALUES (" . implode(", ", $escapedValues) . ");\n");
                }
                fwrite($fp, "\n");
            }
        }

        fclose($fp);
        return $filePath;
    }

    /**
     * Buat file ZIP berisi file SQL database dan folder uploads
     * Mencoba command 'zip' OS Linux dahulu (RAM 0 MB), fallback ke PHP ZipArchive
     */
    protected function zipBackup(string $sqlPath, string $zipName): string
    {
        $zipPath = $this->backupDir . $zipName;
        $publicUploads = FCPATH . 'uploads';
        $writableUploads = WRITEPATH . 'uploads';

        // 1. Coba gunakan command 'zip' sistem Linux (Menghemat RAM PHP)
        log_message('info', '[Backup] Mencoba kompresi menggunakan command zip server...');
        
        // Buat file zip baru dan masukkan database.sql ke root
        $cmd1 = sprintf('zip -j %s %s 2>&1', escapeshellarg($zipPath), escapeshellarg($sqlPath));
        $res1 = 1;
        if (function_exists('exec')) {
            @exec($cmd1, $output1, $res1);

            if ($res1 === 0) {
                // Tambahkan folder public/uploads
                if (is_dir($publicUploads)) {
                    $cmd2 = sprintf('cd %s && zip -r %s uploads/ 2>&1', escapeshellarg(FCPATH), escapeshellarg($zipPath));
                    @exec($cmd2, $output2, $res2);
                }
                // Tambahkan folder writable/uploads
                if (is_dir($writableUploads)) {
                    $cmd3 = sprintf('cd %s && zip -r %s uploads/ 2>&1', escapeshellarg(WRITEPATH), escapeshellarg($zipPath));
                    @exec($cmd3, $output3, $res3);
                }
            }
        }

        if (file_exists($zipPath) && filesize($zipPath) > 0) {
            log_message('info', '[Backup] Kompresi sukses menggunakan command zip server.');
            return $zipPath;
        }

        // Hapus file zip sisa jika gagal
        if (file_exists($zipPath)) {
            @unlink($zipPath);
        }

        log_message('info', '[Backup] Command zip gagal/tidak didukung. Menjalankan fallback PHP ZipArchive...');

        // 2. Fallback: PHP ZipArchive
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \Exception("Tidak bisa membuat/membuka file ZIP: " . $zipPath);
        }

        // 1. Tambahkan file SQL database
        $zip->addFile($sqlPath, 'database.sql');

        // 2. Tambahkan folder uploads dari public/uploads dan writable/uploads
        if (is_dir($publicUploads)) {
            $zip->addEmptyDir('public/uploads');
            $this->addFolderToZip($publicUploads, $zip, strlen(FCPATH));
        }

        if (is_dir($writableUploads)) {
            $zip->addEmptyDir('writable/uploads');
            $this->addFolderToZip($writableUploads, $zip, strlen(WRITEPATH));
        }

        $zip->close();
        return $zipPath;
    }

    /**
     * Rekursif tambahkan isi folder ke ZIP
     */
    protected function addFolderToZip(string $folderPath, ZipArchive $zip, int $exclusiveLength)
    {
        $handle = opendir($folderPath);
        if (!$handle) return;

        while (false !== ($f = readdir($handle))) {
            if ($f !== '.' && $f !== '..') {
                $filePath = $folderPath . '/' . $f;
                $localPath = substr($filePath, $exclusiveLength);
                $localPath = str_replace('\\', '/', $localPath);

                if (is_file($filePath)) {
                    $zip->addFile($filePath, $localPath);
                } elseif (is_dir($filePath)) {
                    $zip->addEmptyDir($localPath);
                    $this->addFolderToZip($filePath, $zip, $exclusiveLength);
                }
            }
        }
        closedir($handle);
    }

    /**
     * Unggah zip backup ke Google Drive menggunakan helper bawaan
     */
    protected function uploadToGDrive(string $zipPath): ?string
    {
        helper('gdrive_helper');

        if (!function_exists('gdrive_upload_file')) {
            throw new \Exception("Helper gdrive_helper atau function gdrive_upload_file tidak ditemukan.");
        }

        return gdrive_upload_file($zipPath, basename($zipPath), $this->folderId);
    }

    /**
     * Hapus file backup lama di Google Drive (Simpan hanya 14 hari terakhir)
     */
    protected function applyRetentionPolicy(string $folderId)
    {
        helper('gdrive_helper');
        $service = gdrive_init();
        if (!$service) {
            log_message('error', '[Backup] Gagal inisialisasi GDrive client saat pembersihan retention.');
            return;
        }

        try {
            // Cari semua file zip backup di folder tujuan
            $query = "'{$folderId}' in parents and mimeType = 'application/zip' and trashed = false";
            $results = $service->files->listFiles([
                'q'                         => $query,
                'fields'                    => 'files(id, name, createdTime)',
                'spaces'                    => 'drive',
                'includeItemsFromAllDrives' => true,
                'supportsAllDrives'         => true,
            ]);

            $files = $results->getFiles();

            // Urutkan berdasarkan nama file secara descending (format backup_YYYYMMDD_HHMMSS.zip)
            usort($files, function ($a, $b) {
                return strcmp($b->getName(), $a->getName());
            });

            $retentionLimit = 14;
            if (count($files) > $retentionLimit) {
                log_message('info', '[Backup] Ditemukan ' . count($files) . ' file di GDrive. Batas retention: ' . $retentionLimit . '. Memulai pembersihan...');
                for ($i = $retentionLimit; $i < count($files); $i++) {
                    $fileId = $files[$i]->getId();
                    $fileName = $files[$i]->getName();

                    if (gdrive_delete_file($fileId)) {
                        log_message('info', "[Backup] Retention: Berhasil menghapus backup lama '{$fileName}' (ID: {$fileId}) dari Google Drive.");
                    } else {
                        log_message('error', "[Backup] Retention: Gagal menghapus backup lama '{$fileName}' (ID: {$fileId}) dari Google Drive.");
                    }
                }
            }
        } catch (Throwable $e) {
            log_message('error', '[Backup] Gagal menjalankan retention policy: ' . $e->getMessage());
        }
    }

    /**
     * Hapus file lokal setelah proses selesai
     */
    protected function cleanupLocal(array $files)
    {
        foreach ($files as $file) {
            if (!empty($file) && file_exists($file)) {
                @unlink($file);
                log_message('info', '[Backup] File lokal dibersihkan: ' . basename($file));
            }
        }
    }

    /**
     * Catat log ke tabel database
     */
    protected function logToDatabase(array $logData)
    {
        try {
            // Pastikan koneksi DB aktif sebelum insert log
            try {
                $this->db->reconnect();
            } catch (Throwable $dbErr) {
                // Abaikan
            }
            $builder = $this->db->table('ci_system_backups');
            $builder->insert($logData);
        } catch (Throwable $e) {
            log_message('error', '[Backup] Gagal menulis log backup ke database: ' . $e->getMessage());
        }
    }

    /**
     * Hitung ukuran database dalam bytes
     */
    protected function getDatabaseSize(): int
    {
        try {
            $dbName = $this->db->database;
            $query = $this->db->query("SELECT SUM(data_length + index_length) AS size FROM information_schema.TABLES WHERE table_schema = '{$dbName}'");
            $row = $query->getRowArray();
            return isset($row['size']) ? (int) $row['size'] : 0;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Hitung ukuran folder dalam bytes
     */
    protected function getFolderSize(string $path): int
    {
        if (!is_dir($path)) return 0;
        $size = 0;
        try {
            $dir = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \RecursiveDirectoryIterator::SKIP_DOTS));
            foreach ($dir as $file) {
                $size += $file->getSize();
            }
        } catch (\Throwable $e) {
            // Abaikan file yang tidak bisa diakses
        }
        return $size;
    }
}
