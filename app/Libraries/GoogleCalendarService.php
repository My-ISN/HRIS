<?php

namespace App\Libraries;

use Google\Client;
use Google\Service\Calendar;
use Google\Service\Calendar\Event;
use Google\Service\Calendar\EventDateTime;
use Google\Service\Oauth2;

/**
 * Service Handler untuk Integrasi Google Calendar & Gmail Reminder
 * Mendukung OAuth 2.0 per-user, sinkronisasi 2-arah (HRIS <-> Google Calendar / Gmail),
 * dan pemeliharaan event otomatis.
 */
class GoogleCalendarService
{
    protected string $clientId;
    protected string $clientSecret;
    protected string $defaultTimezone = 'Asia/Jakarta';

    public function __construct()
    {
        $this->clientId     = trim((string) env('GOOGLE_OAUTH_CLIENT_ID', ''));
        $this->clientSecret = trim((string) env('GOOGLE_OAUTH_CLIENT_SECRET', ''));
    }

    /**
     * Pastikan konfigurasi OAuth di .env sudah diset
     */
    public function isConfigured(): bool
    {
        return !empty($this->clientId) && !empty($this->clientSecret);
    }

    /**
     * Dapatkan URL autentikasi Google OAuth 2.0
     */
    public function getAuthUrl(string $redirectUri, string $state = ''): string
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('GOOGLE_OAUTH_CLIENT_ID atau GOOGLE_OAUTH_CLIENT_SECRET belum dikonfigurasi di file .env');
        }

        $client = new Client();
        $client->setClientId($this->clientId);
        $client->setClientSecret($this->clientSecret);
        $client->setRedirectUri($redirectUri);
        $client->setAccessType('offline');
        $client->setPrompt('consent');
        $client->setIncludeGrantedScopes(true);

        // Scopes untuk kalender dan info profil akun Google
        $client->addScope(Calendar::CALENDAR);
        $client->addScope(Calendar::CALENDAR_EVENTS);
        $client->addScope('https://www.googleapis.com/auth/userinfo.email');
        $client->addScope('https://www.googleapis.com/auth/userinfo.profile');

        if (!empty($state)) {
            $client->setState($state);
        }

        return $client->createAuthUrl();
    }

    /**
     * Tukar auth code dari Google dengan Access & Refresh Token lalu simpan ke database
     */
    public function authenticateWithCode(string $code, string $redirectUri, int $userId): array
    {
        $client = new Client();
        $client->setClientId($this->clientId);
        $client->setClientSecret($this->clientSecret);
        $client->setRedirectUri($redirectUri);

        $token = $client->fetchAccessTokenWithAuthCode($code);

        if (isset($token['error'])) {
            return [
                'status'  => false,
                'message' => 'Gagal mendapatkan token: ' . ($token['error_description'] ?? $token['error'])
            ];
        }

        $client->setAccessToken($token);

        // Ambil info profil Google (Email & Nama)
        $oauth2 = new Oauth2($client);
        $userInfo = $oauth2->userinfo->get();

        $googleEmail   = $userInfo->getEmail();
        $googleName    = $userInfo->getName();
        $googlePicture = $userInfo->getPicture();

        $accessToken  = json_encode($token);
        $refreshToken = $token['refresh_token'] ?? null;
        $expiresIn    = isset($token['expires_in']) ? (time() + (int)$token['expires_in']) : null;

        $db = \Config\Database::connect();
        $existing = $db->table('ci_user_google_accounts')->where('user_id', $userId)->get()->getRowArray();

        $saveData = [
            'user_id'          => $userId,
            'google_email'     => $googleEmail,
            'google_name'      => $googleName,
            'google_picture'   => $googlePicture,
            'access_token'     => $accessToken,
            'token_expires_at' => $expiresIn,
            'calendar_id'      => 'primary',
            'auto_sync'        => 1,
            'updated_at'       => date('Y-m-d H:i:s'),
        ];

        if (!empty($refreshToken)) {
            $saveData['refresh_token'] = $refreshToken;
        }

        if ($existing) {
            $db->table('ci_user_google_accounts')->where('user_id', $userId)->update($saveData);
        } else {
            $saveData['created_at'] = date('Y-m-d H:i:s');
            $db->table('ci_user_google_accounts')->insert($saveData);
        }

        return [
            'status'       => true,
            'google_email' => $googleEmail,
            'google_name'  => $googleName,
            'message'      => "Berhasil terhubung dengan akun Google: {$googleEmail}"
        ];
    }

    /**
     * Dapatkan Google Client yang valid untuk user (auto refresh jika expired)
     */
    public function getUserClient(int $userId): ?Client
    {
        $db = \Config\Database::connect();
        $account = $db->table('ci_user_google_accounts')->where('user_id', $userId)->get()->getRowArray();

        if (!$account || empty($account['access_token'])) {
            return null;
        }

        $token = json_decode($account['access_token'], true);
        if (!is_array($token)) {
            return null;
        }

        $client = new Client();
        $client->setClientId($this->clientId);
        $client->setClientSecret($this->clientSecret);
        $client->setAccessType('offline');
        $client->setAccessToken($token);

        // Jika token sudah expired dan punya refresh token, refresh otomatis
        if ($client->isAccessTokenExpired()) {
            $refreshToken = $account['refresh_token'] ?? ($token['refresh_token'] ?? null);
            if (!empty($refreshToken)) {
                $newToken = $client->fetchAccessTokenWithRefreshToken($refreshToken);
                if (!isset($newToken['error'])) {
                    // Simpan token baru
                    if (!isset($newToken['refresh_token'])) {
                        $newToken['refresh_token'] = $refreshToken;
                    }
                    $db->table('ci_user_google_accounts')->where('user_id', $userId)->update([
                        'access_token'     => json_encode($newToken),
                        'token_expires_at' => time() + (int)($newToken['expires_in'] ?? 3600),
                        'updated_at'       => date('Y-m-d H:i:s')
                    ]);
                } else {
                    log_message('error', "[GoogleCalendarService] Gagal refresh token user $userId: " . json_encode($newToken));
                    return null;
                }
            } else {
                return null;
            }
        }

        return $client;
    }

    /**
     * Dapatkan Service Calendar Google
     */
    public function getUserCalendarService(int $userId): ?Calendar
    {
        $client = $this->getUserClient($userId);
        if (!$client) {
            return null;
        }
        return new Calendar($client);
    }

    /**
     * Buat Event baru di Google Calendar milik user
     */
    public function createCalendarEvent(int $userId, array $reminderData): ?string
    {
        $service = $this->getUserCalendarService($userId);
        if (!$service) {
            return null;
        }

        try {
            $event = new Event();
            $event->setSummary($reminderData['title'] ?? 'Pengingat HRIS');

            $desc = "Dibuat otomatis dari Sistem HRIS ISKOM.";
            if (!empty($reminderData['zoom_url'])) {
                $desc .= "\n\nLink Meeting / URL: " . $reminderData['zoom_url'];
                $event->setLocation($reminderData['zoom_url']);
            }
            $event->setDescription($desc);

            $remDate = $reminderData['reminder_date'];
            $remTime = !empty($reminderData['reminder_time']) ? substr($reminderData['reminder_time'], 0, 8) : null;

            if (!empty($remTime)) {
                // Event dengan jam spesifik
                $startDateTime = date('c', strtotime("$remDate $remTime"));
                $endDateTime   = date('c', strtotime("$remDate $remTime +1 hour"));

                $start = new EventDateTime();
                $start->setDateTime($startDateTime);
                $start->setTimeZone($this->defaultTimezone);
                $event->setStart($start);

                $end = new EventDateTime();
                $end->setDateTime($endDateTime);
                $end->setTimeZone($this->defaultTimezone);
                $event->setEnd($end);
            } else {
                // All-day event
                $start = new EventDateTime();
                $start->setDate($remDate);
                $event->setStart($start);

                $end = new EventDateTime();
                $end->setDate($remDate);
                $event->setEnd($end);
            }

            // Reminders / Alerts (30 menit & 10 menit sebelum acara)
            $reminders = new \Google\Service\Calendar\EventReminders();
            $reminders->setUseDefault(false);
            $overrides = [
                new \Google\Service\Calendar\EventReminder(['method' => 'popup', 'minutes' => 30]),
                new \Google\Service\Calendar\EventReminder(['method' => 'email', 'minutes' => 60]),
            ];
            $reminders->setOverrides($overrides);
            $event->setReminders($reminders);

            $createdEvent = $service->events->insert('primary', $event);
            return $createdEvent->getId();

        } catch (\Throwable $e) {
            log_message('error', "[GoogleCalendarService] Gagal create event user $userId: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Update Event di Google Calendar jika sudah ada ID event-nya
     */
    public function updateCalendarEvent(int $userId, string $eventId, array $reminderData): bool
    {
        $service = $this->getUserCalendarService($userId);
        if (!$service || empty($eventId)) {
            return false;
        }

        try {
            $event = $service->events->get('primary', $eventId);
            if (!$event) {
                return false;
            }

            $prefix = (!empty($reminderData['is_done']) && (int)$reminderData['is_done'] === 1) ? '[SELESAI] ' : '';
            $event->setSummary($prefix . ($reminderData['title'] ?? 'Pengingat HRIS'));

            $desc = "Dibuat otomatis dari Sistem HRIS ISKOM.";
            if (!empty($reminderData['zoom_url'])) {
                $desc .= "\n\nLink Meeting / URL: " . $reminderData['zoom_url'];
                $event->setLocation($reminderData['zoom_url']);
            }
            $event->setDescription($desc);

            $remDate = $reminderData['reminder_date'];
            $remTime = !empty($reminderData['reminder_time']) ? substr($reminderData['reminder_time'], 0, 8) : null;

            if (!empty($remTime)) {
                $startDateTime = date('c', strtotime("$remDate $remTime"));
                $endDateTime   = date('c', strtotime("$remDate $remTime +1 hour"));

                $start = new EventDateTime();
                $start->setDateTime($startDateTime);
                $start->setTimeZone($this->defaultTimezone);
                $event->setStart($start);

                $end = new EventDateTime();
                $end->setDateTime($endDateTime);
                $end->setTimeZone($this->defaultTimezone);
                $event->setEnd($end);
            } else {
                $start = new EventDateTime();
                $start->setDate($remDate);
                $event->setStart($start);

                $end = new EventDateTime();
                $end->setDate($remDate);
                $event->setEnd($end);
            }

            $service->events->update('primary', $eventId, $event);
            return true;

        } catch (\Throwable $e) {
            log_message('error', "[GoogleCalendarService] Gagal update event $eventId user $userId: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Hapus Event di Google Calendar
     */
    public function deleteCalendarEvent(int $userId, string $eventId): bool
    {
        $service = $this->getUserCalendarService($userId);
        if (!$service || empty($eventId)) {
            return false;
        }

        try {
            $service->events->delete('primary', $eventId);
            return true;
        } catch (\Throwable $e) {
            // Jika sudah 404 (sudah dihapus di Google), anggap sukses
            if (strpos($e->getMessage(), '404') !== false) {
                return true;
            }
            log_message('error', "[GoogleCalendarService] Gagal delete event $eventId user $userId: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Sinkronisasi dari Google Calendar ke HRIS (Pull Sync)
     * Mengambil event dari Google Calendar dan memasukkannya ke database HRIS jika belum ada
     */
    public function pullFromGoogle(int $userId, int $companyId = 1): array
    {
        $service = $this->getUserCalendarService($userId);
        if (!$service) {
            return ['status' => false, 'message' => 'Akun Google belum terhubung atau token kedaluwarsa.'];
        }

        $db = \Config\Database::connect();
        $importedCount = 0;
        $updatedCount  = 0;

        try {
            // Rentang waktu sinkronisasi: 30 hari yang lalu s/d 90 hari ke depan
            $timeMin = date('c', strtotime('-30 days'));
            $timeMax = date('c', strtotime('+90 days'));

            $optParams = [
                'maxResults'   => 250,
                'orderBy'      => 'startTime',
                'singleEvents' => true,
                'timeMin'      => $timeMin,
                'timeMax'      => $timeMax,
            ];

            $results = $service->events->listEvents('primary', $optParams);
            $items   = $results->getItems();

            foreach ($items as $event) {
                $eventId = $event->getId();
                $summary = trim((string)$event->getSummary());

                // Abaikan event tanpa judul atau yang berstatus cancelled
                if (empty($summary) || $event->getStatus() === 'cancelled') {
                    continue;
                }

                // Ambil start date & time
                $start = $event->getStart();
                $startDate = null;
                $startTime = null;

                if (!empty($start->getDateTime())) {
                    $ts = strtotime($start->getDateTime());
                    $startDate = date('Y-m-d', $ts);
                    $startTime = date('H:i:s', $ts);
                } elseif (!empty($start->getDate())) {
                    $startDate = $start->getDate();
                    $startTime = null;
                }

                if (empty($startDate)) {
                    continue;
                }

                $zoomUrl = $event->getHangoutLink() ?: $event->getLocation() ?: null;

                // Cek apakah sudah ada di ci_reminders
                $existing = $db->table('ci_reminders')
                    ->where('user_id', $userId)
                    ->where('google_event_id', $eventId)
                    ->get()
                    ->getRowArray();

                if ($existing) {
                    // Update jika tanggal atau judul berubah di Google
                    $updateFields = [];
                    if ($existing['title'] !== $summary) {
                        $updateFields['title'] = $summary;
                    }
                    if ($existing['reminder_date'] !== $startDate) {
                        $updateFields['reminder_date'] = $startDate;
                    }
                    if ($existing['reminder_time'] !== $startTime) {
                        $updateFields['reminder_time'] = $startTime;
                    }
                    if (!empty($zoomUrl) && empty($existing['zoom_url'])) {
                        $updateFields['zoom_url'] = $zoomUrl;
                    }

                    if (!empty($updateFields)) {
                        $updateFields['google_synced_at'] = date('Y-m-d H:i:s');
                        $db->table('ci_reminders')->where('reminder_id', $existing['reminder_id'])->update($updateFields);
                        $updatedCount++;
                    }
                } else {
                    // Masukkan sebagai reminder baru dari Google
                    $insertData = [
                        'company_id'       => $companyId,
                        'user_id'          => $userId,
                        'title'            => $summary,
                        'reminder_date'    => $startDate,
                        'reminder_time'    => $startTime,
                        'zoom_url'         => $zoomUrl,
                        'google_event_id'  => $eventId,
                        'sync_source'      => 'google',
                        'is_done'          => 0,
                        'is_notified'      => 0,
                        'google_synced_at' => date('Y-m-d H:i:s'),
                        'created_at'       => date('Y-m-d H:i:s'),
                    ];
                    $db->table('ci_reminders')->insert($insertData);
                    $importedCount++;
                }
            }

            // Catat last_sync_at
            $db->table('ci_user_google_accounts')->where('user_id', $userId)->update([
                'last_sync_at' => date('Y-m-d H:i:s')
            ]);

            return [
                'status'   => true,
                'imported' => $importedCount,
                'updated'  => $updatedCount,
                'total'    => count($items),
                'message'  => "Sinkronisasi berhasil: {$importedCount} pengingat baru diimpor, {$updatedCount} diperbarui dari Google Calendar."
            ];

        } catch (\Throwable $e) {
            log_message('error', "[GoogleCalendarService] Error pullFromGoogle user $userId: " . $e->getMessage());
            return [
                'status'  => false,
                'message' => 'Gagal menarik data dari Google: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Sinkronisasi dari HRIS ke Google Calendar (Push Sync)
     * Mengirim semua reminder HRIS yang belum tersinkron ke Google Calendar
     */
    public function pushToGoogle(int $userId): array
    {
        $service = $this->getUserCalendarService($userId);
        if (!$service) {
            return ['status' => false, 'message' => 'Akun Google belum terhubung atau token kedaluwarsa.'];
        }

        $db = \Config\Database::connect();
        $pushedCount = 0;

        try {
            // Ambil reminder HRIS aktif yang belum punya google_event_id
            $pendingReminders = $db->table('ci_reminders')
                ->where('user_id', $userId)
                ->where('is_done', 0)
                ->groupStart()
                    ->where('google_event_id IS NULL')
                    ->orWhere('google_event_id', '')
                ->groupEnd()
                ->get()
                ->getResultArray();

            foreach ($pendingReminders as $rem) {
                $eventId = $this->createCalendarEvent($userId, $rem);
                if (!empty($eventId)) {
                    $db->table('ci_reminders')->where('reminder_id', $rem['reminder_id'])->update([
                        'google_event_id'  => $eventId,
                        'google_synced_at' => date('Y-m-d H:i:s')
                    ]);
                    $pushedCount++;
                }
            }

            return [
                'status' => true,
                'pushed' => $pushedCount,
                'message' => "{$pushedCount} pengingat dari HRIS berhasil diekspor ke Google Calendar."
            ];

        } catch (\Throwable $e) {
            log_message('error', "[GoogleCalendarService] Error pushToGoogle user $userId: " . $e->getMessage());
            return [
                'status'  => false,
                'message' => 'Gagal mengekspor data ke Google: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Sinkronisasi 2-Arah Penuh (Two-Way Sync): Push HRIS -> Google, lalu Pull Google -> HRIS
     */
    public function fullTwoWaySync(int $userId, int $companyId = 1): array
    {
        $pushResult = $this->pushToGoogle($userId);
        $pullResult = $this->pullFromGoogle($userId, $companyId);

        $pushed   = $pushResult['pushed'] ?? 0;
        $imported = $pullResult['imported'] ?? 0;
        $updated  = $pullResult['updated'] ?? 0;

        return [
            'status'   => true,
            'pushed'   => $pushed,
            'imported' => $imported,
            'updated'  => $updated,
            'message'  => "Sinkronisasi 2-arah selesai! {$pushed} terkirim ke Google Calendar, {$imported} pengingat baru diimpor dari Gmail/Google, dan {$updated} diperbarui."
        ];
    }
}
