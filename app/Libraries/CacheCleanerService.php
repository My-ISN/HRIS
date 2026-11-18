<?php

namespace App\Libraries;

/**
 * Service Helper Pembersihan File Cache & Temporary di folder writable/
 * Menghemat ruang disk server Hostinger dengan membersihkan file sampah & log lama.
 */
class CacheCleanerService
{
    /** File yang dilindungi dan tidak boleh dihapus */
    private const PROTECTED_FILES = ['.gitignore', 'index.html', '.htaccess'];

    /**
     * Bersihkan file cache & temporary yang berumur lebih dari $maxAgeDays hari.
     *
     * @param int   $maxAgeDays Usia file dalam hari (default: 7 hari, 0 = bersihkan semua cache)
     * @param array $targets    Folder target relatif terhadap WRITEPATH
     * @return array Ringkasan pembersihan ['files_deleted', 'bytes_freed', 'formatted_freed']
     */
    public static function cleanup(int $maxAgeDays = 7, array $targets = ['cache', 'debugbar']): array
    {
        $writePath = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR;
        $filesDeleted = 0;
        $bytesFreed = 0;
        $cutoffTime = ($maxAgeDays > 0) ? (time() - ($maxAgeDays * 86400)) : time();

        foreach ($targets as $dir) {
            $fullDir = $writePath . $dir;
            if (!is_dir($fullDir)) {
                continue;
            }

            $items = @scandir($fullDir);
            if ($items === false) {
                continue;
            }

            foreach ($items as $item) {
                if ($item === '.' || $item === '..' || in_array($item, self::PROTECTED_FILES, true)) {
                    continue;
                }

                $filePath = $fullDir . DIRECTORY_SEPARATOR . $item;
                if (is_file($filePath)) {
                    $fileMtime = @filemtime($filePath);
                    if ($fileMtime !== false && $fileMtime <= $cutoffTime) {
                        $size = @filesize($filePath) ?: 0;
                        if (@unlink($filePath)) {
                            $filesDeleted++;
                            $bytesFreed += $size;
                        }
                    }
                }
            }
        }

        return [
            'status'          => true,
            'files_deleted'   => $filesDeleted,
            'bytes_freed'     => $bytesFreed,
            'formatted_freed' => self::formatBytes($bytesFreed),
            'max_age_days'    => $maxAgeDays,
        ];
    }

    /**
     * Format byte ke format yang mudah dibaca manusia (B, KB, MB, GB).
     */
    public static function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = (int) floor(log($bytes, 1024));
        $i = min($i, count($units) - 1);
        $val = $bytes / pow(1024, $i);
        return round($val, 2) . ' ' . $units[$i];
    }
}
