<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\RentalModel;
use App\Models\UsersModel;
use App\Controllers\MobileApi;

class RentalCron extends BaseController
{
    /**
     * URL: domain.com/erp/rentalcron/remind_expiry
     * Task: Send push notification to users whose rentals end tomorrow (H-1).
     */
    public function remind_expiry()
    {
        // 1. SET TIMEZONE
        date_default_timezone_set('Asia/Jakarta');
        $db = \Config\Database::connect();
        
        // 2. DATE LOGIC: Tomorrow (H-1 reminder)
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        
        // 3. QUERY RENTALS ENDING TOMORROW
        $builder = $db->table('ci_rentals r');
        $builder->select('r.rental_id, r.renter_id, r.invoice_number, r.invoice_due_date, u.first_name, u.last_name');
        $builder->join('ci_erp_users u', 'r.renter_id = u.user_id', 'left');
        $builder->where('r.invoice_due_date', $tomorrow);
        $builder->where('r.reminder_expiry_sent', 0);
        $builder->where('r.status !=', 'cancelled'); 
        
        $rentals = $builder->get()->getResultArray();
        
        if (empty($rentals)) {
            echo "<h3>Rental Reminder Cron</h3>";
            echo "No rentals ending on <b>$tomorrow</b> found for reminder.\n";
            return;
        }
        
        echo "<h3>Rental Reminder Cron</h3>";
        echo "Processing " . count($rentals) . " rentals ending on $tomorrow...<br><br>";
        
        $sent_count = 0;
        foreach ($rentals as $rental) {
            $user_id = $rental['renter_id'];
            $invoice_no = $rental['invoice_number'];
            $customer_name = trim(($rental['first_name'] ?? '') . ' ' . ($rental['last_name'] ?? ''));
            if (empty($customer_name)) $customer_name = "Pelanggan";
            
            // 4. GET FCM TOKENS
            $tokens = $db->table('ci_user_fcm_tokens')->where('user_id', $user_id)->get()->getResultArray();
            
            if (!empty($tokens)) {
                $fcmTokens = array_column($tokens, 'fcm_token');
                $title = "Pengingat Rental Berakhir";
                $body = "Halo $customer_name, rental Anda (#$invoice_no) akan berakhir besok (" . date('d M Y', strtotime($tomorrow)) . "). Silakan lakukan pengembalian atau perpanjangan.";
                
                $data = [
                    'type' => 'rental_expiry_reminder',
                    'rental_id' => $rental['rental_id'],
                    'invoice_number' => $invoice_no,
                    'click_action' => 'FLUTTER_NOTIFICATION_CLICK'
                ];
                
                // Trigger FCM via MobileApi helper
                MobileApi::send_push($fcmTokens, $title, $body, $data);
                
                // 5. UPDATE SENT STATUS
                $db->table('ci_rentals')->where('rental_id', $rental['rental_id'])->update(['reminder_expiry_sent' => 1]);
                
                echo "✅ Reminder sent to <b>$customer_name</b> for invoice <b>#$invoice_no</b><br>";
                $sent_count++;
            } else {
                // Mark as sent even if no tokens to avoid reprocessing
                $db->table('ci_rentals')->where('rental_id', $rental['rental_id'])->update(['reminder_expiry_sent' => 1]);
                echo "⚠️ No FCM tokens for <b>$customer_name</b> (#$invoice_no). Marked as skipped.<br>";
            }
        }
        
        echo "<br><b>Finished.</b> Total reminders triggered: $sent_count\n";
    }

    /**
     * Utility for manual testing with specific rental ID
     */
    public function test_remind_by_id($id)
    {
        $db = \Config\Database::connect();
        $builder = $db->table('ci_rentals r');
        $builder->select('r.rental_id, r.renter_id, r.invoice_number, r.invoice_due_date, u.first_name, u.last_name');
        $builder->join('ci_erp_users u', 'r.renter_id = u.user_id', 'left');
        $builder->where('r.rental_id', $id);
        
        $rental = $builder->get()->getRowArray();
        
        if (!$rental) {
            return "Rental ID $id not found.";
        }
        
        $user_id = $rental['renter_id'];
        $tokens = $db->table('ci_user_fcm_tokens')->where('user_id', $user_id)->get()->getResultArray();
        
        if (empty($tokens)) {
            return "No tokens found for user ID $user_id";
        }
        
        $fcmTokens = array_column($tokens, 'fcm_token');
        $title = "[TEST] Pengingat Rental Berakhir";
        $body = "Halo " . $rental['first_name'] . ", ini adalah tes pengingat rental berakhir untuk #" . $rental['invoice_number'];
        
        $data = [
            'type' => 'rental_expiry_reminder',
            'rental_id' => $rental['rental_id'],
            'invoice_number' => $rental['invoice_number']
        ];
        
        $results = MobileApi::send_push($fcmTokens, $title, $body, $data);
        return "Test sent. Response: " . json_encode($results);
    }

    /**
     * URL: domain.com/erp/rentalcron/remind_debt_h1
     * Task: Send WhatsApp broadcast reminder to clients whose debt installments are due tomorrow (H-1).
     */
    public function remind_debt_h1()
    {
        $debt = new \App\Controllers\Erp\Debt();
        return $debt->broadcastH1Reminders();
    }
}
