<?php

namespace App\Controllers;

use App\Controllers\Mobile\BaseMobileController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * MobileApi Gateway / Facade Controller
 *
 * This controller acts as a backward-compatible proxy to modular controllers
 * inside the App\Controllers\Mobile namespace.
 */
class MobileApi extends BaseMobileController
{
    /**
     * Map of API method names to their dedicated Mobile controller classes.
     */
    private static $methodToController = [
        // AuthController
        'login'                     => \App\Controllers\Mobile\AuthController::class,
        'register'                  => \App\Controllers\Mobile\AuthController::class,
        'send_otp'                  => \App\Controllers\Mobile\AuthController::class,
        'verify_otp'                => \App\Controllers\Mobile\AuthController::class,
        '_send_otp_wa'              => \App\Controllers\Mobile\AuthController::class,
        'register_biometric'        => \App\Controllers\Mobile\AuthController::class,
        'login_biometric'           => \App\Controllers\Mobile\AuthController::class,
        'delete_biometric'          => \App\Controllers\Mobile\AuthController::class,
        'update_biometric_status'   => \App\Controllers\Mobile\AuthController::class,
        'google_login'              => \App\Controllers\Mobile\AuthController::class,
        'delete_account'            => \App\Controllers\Mobile\AuthController::class,
        'logout'                    => \App\Controllers\Mobile\AuthController::class,

        // SystemController
        'ping'                      => \App\Controllers\Mobile\SystemController::class,
        'status'                    => \App\Controllers\Mobile\SystemController::class,
        'heartbeat'                 => \App\Controllers\Mobile\SystemController::class,
        'app_version'               => \App\Controllers\Mobile\SystemController::class,
        'track_session'             => \App\Controllers\Mobile\SystemController::class,
        'track_events_batch'        => \App\Controllers\Mobile\SystemController::class,
        'save_fcm_token'            => \App\Controllers\Mobile\SystemController::class,
        'fcm_diagnostics'           => \App\Controllers\Mobile\SystemController::class,
        'test_push_direct'          => \App\Controllers\Mobile\SystemController::class,
        'get_maintenance_settings'  => \App\Controllers\Mobile\SystemController::class,
        'update_maintenance_settings' => \App\Controllers\Mobile\SystemController::class,

        // DashboardController
        'get_dashboard_data'        => \App\Controllers\Mobile\DashboardController::class,
        'get_reports_data'          => \App\Controllers\Mobile\DashboardController::class,

        // ProfileController
        'get_profile_details'       => \App\Controllers\Mobile\ProfileController::class,
        'update_profile'            => \App\Controllers\Mobile\ProfileController::class,
        'update_employee'           => \App\Controllers\Mobile\ProfileController::class,
        'get_departments'           => \App\Controllers\Mobile\ProfileController::class,
        'get_clients'               => \App\Controllers\Mobile\ProfileController::class,
        'get_designations'          => \App\Controllers\Mobile\ProfileController::class,
        'get_shifts'                => \App\Controllers\Mobile\ProfileController::class,
        'get_religions'             => \App\Controllers\Mobile\ProfileController::class,
        'get_provinces'             => \App\Controllers\Mobile\ProfileController::class,

        // AttendanceController
        'get_attendance'            => \App\Controllers\Mobile\AttendanceController::class,
        'clock_in'                  => \App\Controllers\Mobile\AttendanceController::class,
        'clock_break'               => \App\Controllers\Mobile\AttendanceController::class,
        'clock_out'                 => \App\Controllers\Mobile\AttendanceController::class,

        // EmployeesController
        'get_employees'             => \App\Controllers\Mobile\EmployeesController::class,
        'get_employee_detail'       => \App\Controllers\Mobile\EmployeesController::class,
        'delete_employee'           => \App\Controllers\Mobile\EmployeesController::class,
        'add_experience'            => \App\Controllers\Mobile\EmployeesController::class,
        'delete_experience'         => \App\Controllers\Mobile\EmployeesController::class,
        'add_education'             => \App\Controllers\Mobile\EmployeesController::class,
        'delete_education'          => \App\Controllers\Mobile\EmployeesController::class,
        'add_user_document'         => \App\Controllers\Mobile\EmployeesController::class,
        'delete_user_document'      => \App\Controllers\Mobile\EmployeesController::class,
        'get_employee_form_data'    => \App\Controllers\Mobile\EmployeesController::class,
        'add_employee'              => \App\Controllers\Mobile\EmployeesController::class,

        // WorkLogController
        'get_worklog_stats'         => \App\Controllers\Mobile\WorkLogController::class,
        'get_worklog_list'          => \App\Controllers\Mobile\WorkLogController::class,
        'get_worklog_details'       => \App\Controllers\Mobile\WorkLogController::class,
        'get_job_desk_list'         => \App\Controllers\Mobile\WorkLogController::class,
        'save_worklog'              => \App\Controllers\Mobile\WorkLogController::class,
        'delete_worklog'            => \App\Controllers\Mobile\WorkLogController::class,

        // TodoController
        'get_unread_todos_count'    => \App\Controllers\Mobile\TodoController::class,
        'mark_todo_seen'            => \App\Controllers\Mobile\TodoController::class,
        'get_todos'                 => \App\Controllers\Mobile\TodoController::class,
        'get_shortcut_employees'    => \App\Controllers\Mobile\TodoController::class,
        'get_jobdesks'              => \App\Controllers\Mobile\TodoController::class,
        'save_jobdesk'              => \App\Controllers\Mobile\TodoController::class,
        'delete_jobdesk'            => \App\Controllers\Mobile\TodoController::class,
        'add_todo_mobile'           => \App\Controllers\Mobile\TodoController::class,
        'toggle_todo'               => \App\Controllers\Mobile\TodoController::class,
        'delete_todo_mobile'        => \App\Controllers\Mobile\TodoController::class,
        'edit_todo_mobile'          => \App\Controllers\Mobile\TodoController::class,

        // ReminderController
        'get_reminders'             => \App\Controllers\Mobile\ReminderController::class,
        'add_reminder'              => \App\Controllers\Mobile\ReminderController::class,
        'update_reminder'           => \App\Controllers\Mobile\ReminderController::class,
        'toggle_reminder'           => \App\Controllers\Mobile\ReminderController::class,
        'delete_reminder'           => \App\Controllers\Mobile\ReminderController::class,
        'check_due_reminders'       => \App\Controllers\Mobile\ReminderController::class,

        // AnnouncementsController
        'get_announcements'         => \App\Controllers\Mobile\AnnouncementsController::class,
        'get_unread_announcements_count' => \App\Controllers\Mobile\AnnouncementsController::class,
        'mark_announcement_seen'    => \App\Controllers\Mobile\AnnouncementsController::class,
        'mark_all_announcements_seen' => \App\Controllers\Mobile\AnnouncementsController::class,
        'clear_seen_announcements'  => \App\Controllers\Mobile\AnnouncementsController::class,
        'get_announcement_details'  => \App\Controllers\Mobile\AnnouncementsController::class,

        // CreativeIdeasController
        'get_creative_leaderboard'  => \App\Controllers\Mobile\CreativeIdeasController::class,
        'get_creative_ideas'        => \App\Controllers\Mobile\CreativeIdeasController::class,
        'submit_creative_idea'      => \App\Controllers\Mobile\CreativeIdeasController::class,
        'update_creative_idea'      => \App\Controllers\Mobile\CreativeIdeasController::class,
        'delete_creative_idea'      => \App\Controllers\Mobile\CreativeIdeasController::class,

        // PayrollController
        'get_payroll_staff_list'    => \App\Controllers\Mobile\PayrollController::class,
        'get_payroll_accounts'      => \App\Controllers\Mobile\PayrollController::class,
        'get_payroll_preview'       => \App\Controllers\Mobile\PayrollController::class,
        'execute_payroll_payment'   => \App\Controllers\Mobile\PayrollController::class,
        'get_payroll_history'       => \App\Controllers\Mobile\PayrollController::class,
        'get_payslip_details'       => \App\Controllers\Mobile\PayrollController::class,

        // RentPlanController
        'get_rent_plans'            => \App\Controllers\Mobile\RentPlanController::class,
        'get_order_history'         => \App\Controllers\Mobile\RentPlanController::class,

        // HandoffNotifController — antrean "ada pesan yang harus dibalas"
        // (pengantaran/jadwal antar), hanya staff ber-menu Rent Plan.
        'get_handoff_antrean'       => \App\Controllers\Mobile\HandoffNotifController::class,
        'tandai_handoff_dibalas'    => \App\Controllers\Mobile\HandoffNotifController::class,
        // Alias kontrak aplikasi Android (cabang feat/pesan-perlu-dibalas):
        // GET mobileapi/bot/handoff-antrean & POST mobileapi/bot/handoff-selesai.
        'bot_handoff_antrean'       => \App\Controllers\Mobile\HandoffNotifController::class,
        'bot_handoff_selesai'       => \App\Controllers\Mobile\HandoffNotifController::class,
        'get_rent_plan_detail'      => \App\Controllers\Mobile\RentPlanController::class,
        'update_rent_plan_status'   => \App\Controllers\Mobile\RentPlanController::class,
        'update_rent_plan_detail'   => \App\Controllers\Mobile\RentPlanController::class,
        'delete_rent_plan'          => \App\Controllers\Mobile\RentPlanController::class,
        'get_customer_dashboard'    => \App\Controllers\Mobile\RentPlanController::class,
        'get_rent_form_data'        => \App\Controllers\Mobile\RentPlanController::class,
        'get_regencies'             => \App\Controllers\Mobile\RentPlanController::class,
        'get_districts'             => \App\Controllers\Mobile\RentPlanController::class,
        'get_customer_info'         => \App\Controllers\Mobile\RentPlanController::class,
        'get_villages'              => \App\Controllers\Mobile\RentPlanController::class,
        'store_rent_plan'           => \App\Controllers\Mobile\RentPlanController::class,
        'save_debt'                 => \App\Controllers\Mobile\RentPlanController::class,
        'pay_installment'           => \App\Controllers\Mobile\RentPlanController::class,
        'delete_debt'               => \App\Controllers\Mobile\RentPlanController::class,
        'extend_rental'             => \App\Controllers\Mobile\RentPlanController::class,
        'display_gdrive_file'       => \App\Controllers\Mobile\RentPlanController::class,
        'update_rental_barcode'     => \App\Controllers\Mobile\RentPlanController::class,
        'get_laptop_unit_by_barcode' => \App\Controllers\Mobile\RentPlanController::class,
        'get_active_rental_by_barcode' => \App\Controllers\Mobile\RentPlanController::class,
        'receive_rental_laptop'     => \App\Controllers\Mobile\RentPlanController::class,
        'send_rental_laptop'        => \App\Controllers\Mobile\RentPlanController::class,
        'mobile_laptop_units'       => \App\Controllers\Mobile\RentPlanController::class,
        'verify_laptop_barcode'     => \App\Controllers\Mobile\RentPlanController::class,
        'create_laptop_unit_from_scan' => \App\Controllers\Mobile\RentPlanController::class,
        'get_laptop_detail_scan'    => \App\Controllers\Mobile\RentPlanController::class,
        'update_laptop_damage_notes' => \App\Controllers\Mobile\RentPlanController::class,
        'get_checklist_templates'   => \App\Controllers\Mobile\RentPlanController::class,
        'get_template_indicators'   => \App\Controllers\Mobile\RentPlanController::class,
        'submit_laptop_inspection'  => \App\Controllers\Mobile\RentPlanController::class,
        'get_laptop_inspection_history' => \App\Controllers\Mobile\RentPlanController::class,

        // FinanceController
        'get_finance_meta'          => \App\Controllers\Mobile\FinanceController::class,
        'get_finance_dashboard'     => \App\Controllers\Mobile\FinanceController::class,
        'get_finance_accounts'      => \App\Controllers\Mobile\FinanceController::class,
        'get_finance_transactions'  => \App\Controllers\Mobile\FinanceController::class,
        'store_finance_account'     => \App\Controllers\Mobile\FinanceController::class,
        'store_finance_transaction' => \App\Controllers\Mobile\FinanceController::class,
        'delete_finance_account'    => \App\Controllers\Mobile\FinanceController::class,
        'delete_finance_transaction' => \App\Controllers\Mobile\FinanceController::class,
        'update_finance_account'    => \App\Controllers\Mobile\FinanceController::class,
        'update_finance_transaction' => \App\Controllers\Mobile\FinanceController::class,

        // PersonalFinanceController
        'get_personal_finance_dashboard'    => \App\Controllers\Mobile\PersonalFinanceController::class,
        'get_personal_finance_transactions' => \App\Controllers\Mobile\PersonalFinanceController::class,
        'store_personal_finance_transaction'=> \App\Controllers\Mobile\PersonalFinanceController::class,
        'update_personal_finance_transaction'=> \App\Controllers\Mobile\PersonalFinanceController::class,
        'delete_personal_finance_transaction'=> \App\Controllers\Mobile\PersonalFinanceController::class,
        'store_personal_budget'             => \App\Controllers\Mobile\PersonalFinanceController::class,
        'delete_personal_budget'            => \App\Controllers\Mobile\PersonalFinanceController::class,
        'update_personal_budget'            => \App\Controllers\Mobile\PersonalFinanceController::class,
        'get_personal_finance_report'       => \App\Controllers\Mobile\PersonalFinanceController::class,
        'export_personal_finance'           => \App\Controllers\Mobile\PersonalFinanceController::class,
        'get_personal_finance_metadata'     => \App\Controllers\Mobile\PersonalFinanceController::class,

        // TicketsController
        'get_tickets'               => \App\Controllers\Mobile\TicketsController::class,
        'get_helpdesk_stats'        => \App\Controllers\Mobile\TicketsController::class,
        'create_ticket'             => \App\Controllers\Mobile\TicketsController::class,
        'get_ticket_details'        => \App\Controllers\Mobile\TicketsController::class,
        'add_ticket_reply'          => \App\Controllers\Mobile\TicketsController::class,
        'delete_ticket'             => \App\Controllers\Mobile\TicketsController::class,

        // IntercomController
        'intercom_get_company'      => \App\Controllers\Mobile\IntercomController::class,
        'intercom_send'             => \App\Controllers\Mobile\IntercomController::class,
        'intercom_history'          => \App\Controllers\Mobile\IntercomController::class,
        'intercom_presets'          => \App\Controllers\Mobile\IntercomController::class,
        'intercom_add_preset'       => \App\Controllers\Mobile\IntercomController::class,

        // AiController
        'ai_bot'                    => \App\Controllers\Mobile\AiController::class,
        'get_ai_knowledge'          => \App\Controllers\Mobile\AiController::class,
        'save_ai_knowledge'         => \App\Controllers\Mobile\AiController::class,
        'delete_ai_knowledge'       => \App\Controllers\Mobile\AiController::class,
        'ai_chat_isn_history'       => \App\Controllers\Mobile\AiController::class,
        'ai_chat_isn_clear'         => \App\Controllers\Mobile\AiController::class,
        'ai_chat_isn_send'          => \App\Controllers\Mobile\AiController::class,

        // QuickSendController
        'get_quicksend_data'        => \App\Controllers\Mobile\QuickSendController::class,
        'send_quicksend_wa'         => \App\Controllers\Mobile\QuickSendController::class,
        'save_quicksend_contact'    => \App\Controllers\Mobile\QuickSendController::class,
        'delete_quicksend_contact'  => \App\Controllers\Mobile\QuickSendController::class,

        // ProjectsController
        'get_projects'              => \App\Controllers\Mobile\ProjectsController::class,
        'get_project_details'       => \App\Controllers\Mobile\ProjectsController::class,
        'update_project_details'    => \App\Controllers\Mobile\ProjectsController::class,
        'get_project_stats'         => \App\Controllers\Mobile\ProjectsController::class,
        'get_tasks'                 => \App\Controllers\Mobile\ProjectsController::class,
        'get_task_details'          => \App\Controllers\Mobile\ProjectsController::class,
        'add_task'                  => \App\Controllers\Mobile\ProjectsController::class,
        'update_task_status'        => \App\Controllers\Mobile\ProjectsController::class,
        'get_all_projects'          => \App\Controllers\Mobile\ProjectsController::class,
        'update_task_details'       => \App\Controllers\Mobile\ProjectsController::class,
        'get_task_discussions'      => \App\Controllers\Mobile\ProjectsController::class,
        'add_task_discussion'       => \App\Controllers\Mobile\ProjectsController::class,
        'delete_task_discussion'    => \App\Controllers\Mobile\ProjectsController::class,
        'get_task_notes'            => \App\Controllers\Mobile\ProjectsController::class,
        'add_task_note'             => \App\Controllers\Mobile\ProjectsController::class,
        'delete_task_note'          => \App\Controllers\Mobile\ProjectsController::class,
        'get_task_files'            => \App\Controllers\Mobile\ProjectsController::class,
        'upload_task_file'          => \App\Controllers\Mobile\ProjectsController::class,
        'delete_task_file'          => \App\Controllers\Mobile\ProjectsController::class,
        'add_project'               => \App\Controllers\Mobile\ProjectsController::class,
        'get_project_todos'         => \App\Controllers\Mobile\ProjectsController::class,
        'add_project_todo'          => \App\Controllers\Mobile\ProjectsController::class,
        'edit_project_todo'         => \App\Controllers\Mobile\ProjectsController::class,
        'toggle_project_todo'       => \App\Controllers\Mobile\ProjectsController::class,
        'delete_project_todo'       => \App\Controllers\Mobile\ProjectsController::class,
        'delete_task'               => \App\Controllers\Mobile\ProjectsController::class,
        'delete_project'            => \App\Controllers\Mobile\ProjectsController::class,

        // PasswordManagerController
        'get_passwords'             => \App\Controllers\Mobile\PasswordManagerController::class,
        'get_password_details'      => \App\Controllers\Mobile\PasswordManagerController::class,
        'get_password_share_list'   => \App\Controllers\Mobile\PasswordManagerController::class,
        'share_password_account'    => \App\Controllers\Mobile\PasswordManagerController::class,
        'revoke_password_share'     => \App\Controllers\Mobile\PasswordManagerController::class,
        'save_password_entry'       => \App\Controllers\Mobile\PasswordManagerController::class,
        'delete_password_entry'     => \App\Controllers\Mobile\PasswordManagerController::class,

        // CrmController
        'get_crm_categories'        => \App\Controllers\Mobile\CrmController::class,
        'get_crm_leads'             => \App\Controllers\Mobile\CrmController::class,
        'get_crm_lead_detail'       => \App\Controllers\Mobile\CrmController::class,
        'crm_lead_wa'               => \App\Controllers\Mobile\CrmController::class,
        'save_crm_lead'             => \App\Controllers\Mobile\CrmController::class,
        'delete_crm_lead'           => \App\Controllers\Mobile\CrmController::class,
        'add_crm_lead_followup'     => \App\Controllers\Mobile\CrmController::class,
        'get_crm_customers'         => \App\Controllers\Mobile\CrmController::class,
        'get_crm_customer_detail'   => \App\Controllers\Mobile\CrmController::class,
        'save_crm_customer'         => \App\Controllers\Mobile\CrmController::class,
        'delete_crm_customer'       => \App\Controllers\Mobile\CrmController::class,
        'add_crm_customer_followup' => \App\Controllers\Mobile\CrmController::class,
        'get_crm_competitors'       => \App\Controllers\Mobile\CrmController::class,
        'get_crm_competitor_detail' => \App\Controllers\Mobile\CrmController::class,
        'save_crm_competitor'       => \App\Controllers\Mobile\CrmController::class,
        'delete_crm_competitor'     => \App\Controllers\Mobile\CrmController::class,

        // NotesController
        'get_notes'                 => \App\Controllers\Mobile\NotesController::class,
        'save_note'                 => \App\Controllers\Mobile\NotesController::class,
        'delete_note'               => \App\Controllers\Mobile\NotesController::class,
        'toggle_note_pin'           => \App\Controllers\Mobile\NotesController::class,

        // ApprovalController (Approval Hub Super Admin)
        'get_agent_approvals'       => \App\Controllers\Mobile\ApprovalController::class,
        'decide_agent_approval'     => \App\Controllers\Mobile\ApprovalController::class,
        'notify_approval_test'      => \App\Controllers\Mobile\ApprovalController::class,
    ];

    /**
     * CodeIgniter 4 controller remap hook.
     * Routes all incoming /mobileapi/{method} requests directly to the corresponding module controller.
     */
    public function _remap($method, ...$params)
    {
        // Auto-refresh last_mobile_activity_timestamp if user_id is present (throttled via cache)
        if ($method !== 'logout') {
            $userId = $this->request->getVar('user_id') ?: $this->request->getHeaderLine('X-User-Id');
            if (!empty($userId) && is_numeric($userId)) {
                $cacheKey = 'mob_act_' . (int)$userId;
                if (!cache($cacheKey)) {
                    try {
                        $db = \Config\Database::connect();
                        $db->table('ci_erp_users')->where('user_id', (int)$userId)->update([
                            'last_mobile_activity_timestamp' => time(),
                            'is_logged_in' => 1,
                        ]);
                        cache()->save($cacheKey, time(), 45);
                    } catch (\Throwable $e) {
                        // Non-blocking if table or connection is busy
                    }
                }
            }
        }

        if (isset(self::$methodToController[$method])) {
            $controllerClass = self::$methodToController[$method];
            $controller = new $controllerClass();
            $controller->initController($this->request, $this->response, $this->logger);
            return $controller->$method(...$params);
        }

        // Check if method exists on this class or parent
        if (method_exists($this, $method)) {
            return $this->$method(...$params);
        }

        return $this->failNotFound("Method '{$method}' not found in MobileApi");
    }

    /**
     * Magic call fallback
     */
    public function __call($method, $params)
    {
        return $this->_remap($method, ...$params);
    }
}
