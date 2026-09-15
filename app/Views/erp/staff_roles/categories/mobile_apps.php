<?php
$p = $role_class_prefix ?? 'role-checkbox';
?>
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.dashboard_employees'); ?>",
					value: "mobile_employees_enable", check: "<?= get_role_check("mobile_employees_enable", $role_resources_ids) ?>",
					
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_role_enable'); ?>",
							value: "mobile_employees_enable", check: "<?= get_role_check("mobile_employees_enable", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_add'); ?>",
							value: "mobile_employees_add", check: "<?= get_role_check("mobile_employees_add", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_view'); ?>",
							value: "mobile_employees_view", check: "<?= get_role_check("mobile_employees_view", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_delete'); ?>",
							value: "mobile_employees_delete", check: "<?= get_role_check("mobile_employees_delete", $role_resources_ids) ?>",
							
						},
					]
				},
				//Mobile Apps -> Rent Plan
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Inventory.xin_rent_plan'); ?>",
					value: "mobile_rent_plan_enable", check: "<?= get_role_check("mobile_rent_plan_enable", $role_resources_ids) ?>",
					
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_role_enable'); ?>",
							value: "mobile_rent_plan_enable", check: "<?= get_role_check("mobile_rent_plan_enable", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_view'); ?>",
							value: "mobile_rent_plan_view", check: "<?= get_role_check("mobile_rent_plan_view", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_add'); ?>",
							value: "mobile_rent_plan_add", check: "<?= get_role_check("mobile_rent_plan_add", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_delete'); ?>",
							value: "mobile_rent_plan_delete", check: "<?= get_role_check("mobile_rent_plan_delete", $role_resources_ids) ?>",
							
						},
					]
				},

				//Mobile Apps -> Todo List
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Main.xin_todo_ist'); ?>",
					value: "mobile_todo_enable", check: "<?= get_role_check("mobile_todo_enable", $role_resources_ids) ?>",
					
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_role_enable'); ?>",
							value: "mobile_todo_enable", check: "<?= get_role_check("mobile_todo_enable", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_add'); ?>",
							value: "mobile_todo_add", check: "<?= get_role_check("mobile_todo_add", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_view'); ?>",
							value: "mobile_todo_view", check: "<?= get_role_check("mobile_todo_view", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_delete'); ?>",
							value: "mobile_todo_delete", check: "<?= get_role_check("mobile_todo_delete", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Team",
							value: "mobile_todo_team", check: "<?= get_role_check("mobile_todo_team", $role_resources_ids) ?>",
							
						},
					]
				},
				//Mobile Apps -> Work Log
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Work Log",
					value: "mobile_worklog_enable", check: "<?= get_role_check("mobile_worklog_enable", $role_resources_ids) ?>",
					
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_role_enable'); ?>",
							value: "mobile_worklog_enable", check: "<?= get_role_check("mobile_worklog_enable", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_add'); ?>",
							value: "mobile_worklog_add", check: "<?= get_role_check("mobile_worklog_add", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_view'); ?>",
							value: "mobile_worklog_view", check: "<?= get_role_check("mobile_worklog_view", $role_resources_ids) ?>",
							
						},
						{
							text: "<?= lang('Main.xin_delete'); ?>",
							value: "mobile_worklog_delete", check: "<?= get_role_check("mobile_worklog_delete", $role_resources_ids) ?>",
							
						},
					]
				},
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Helpdesk",
					value: "mobile_helpdesk_view", check: "<?= get_role_check("mobile_helpdesk_view", $role_resources_ids) ?>",
					
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_role_enable'); ?>",
							value: "mobile_helpdesk_view", check: "<?= get_role_check("mobile_helpdesk_view", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_add'); ?>",
							value: "mobile_helpdesk_add", check: "<?= get_role_check("mobile_helpdesk_add", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_view'); ?>",
							value: "mobile_helpdesk_view", check: "<?= get_role_check("mobile_helpdesk_view", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_delete'); ?>",
							value: "mobile_helpdesk_delete", check: "<?= get_role_check("mobile_helpdesk_delete", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Answer/Reply",
							value: "mobile_helpdesk_answer", check: "<?= get_role_check("mobile_helpdesk_answer", $role_resources_ids) ?>",
							
						},
					]
				},
				//Mobile Apps -> Payroll
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Payroll",
					value: "mobile_payroll_enable", check: "<?= get_role_check("mobile_payroll_enable", $role_resources_ids) ?>",
					
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_role_enable'); ?>",
							value: "mobile_payroll_enable", check: "<?= get_role_check("mobile_payroll_enable", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_add'); ?>",
							value: "mobile_payroll_add", check: "<?= get_role_check("mobile_payroll_add", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_view'); ?>",
							value: "mobile_payroll_view", check: "<?= get_role_check("mobile_payroll_view", $role_resources_ids) ?>",
							
						},
					]
				},
				//Mobile Apps -> Finance
				{
					id: "finance_0",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Finance",
					value: "hr_finance_mobile_cat", check: "<?= get_role_check("hr_finance_mobile_cat", $role_resources_ids) ?>",
					
					items: [{
							id: "finance_1",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Enable Module",
							value: "mobile_finance_enable", check: "<?= get_role_check("mobile_finance_enable", $role_resources_ids) ?>",
							
						},
						{
							id: "finance_2",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "View",
							value: "mobile_finance_view", check: "<?= get_role_check("mobile_finance_view", $role_resources_ids) ?>",
							
						},
						{
							id: "finance_3",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Add",
							value: "mobile_finance_add", check: "<?= get_role_check("mobile_finance_add", $role_resources_ids) ?>",
							
						},
						{
							id: "finance_4",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Delete",
							value: "mobile_finance_delete", check: "<?= get_role_check("mobile_finance_delete", $role_resources_ids) ?>",
							
						},
					]
				},
				//Mobile Apps -> Personal Finance
				{
					id: "p_finance_0",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Personal Finance",
					value: "mobile_personal_finance_cat", check: "<?= get_role_check("mobile_personal_finance_cat", $role_resources_ids) ?>",
					
					items: [{
							id: "p_finance_1",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Enable Module",
							value: "mobile_personal_finance_enable", check: "<?= get_role_check("mobile_personal_finance_enable", $role_resources_ids) ?>",
							
						},
						{
							id: "p_finance_2",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "View",
							value: "mobile_personal_finance_view", check: "<?= get_role_check("mobile_personal_finance_view", $role_resources_ids) ?>",
							
						},
						{
							id: "p_finance_3",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Add",
							value: "mobile_personal_finance_add", check: "<?= get_role_check("mobile_personal_finance_add", $role_resources_ids) ?>",
							
						},
						{
							id: "p_finance_4",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Edit",
							value: "mobile_personal_finance_edit", check: "<?= get_role_check("mobile_personal_finance_edit", $role_resources_ids) ?>",
							
						},
						{
							id: "p_finance_5",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Delete",
							value: "mobile_personal_finance_delete", check: "<?= get_role_check("mobile_personal_finance_delete", $role_resources_ids) ?>",
							
						},
					]
				},
				// Creative Idea
				{
					id: "ci_0",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Creative Idea",
					value: "creative_idea", check: "<?= get_role_check("creative_idea", $role_resources_ids) ?>",
					
					items: [
						{
							id: "ci_enable",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_role_enable'); ?>",
							value: "creative_idea", check: "<?= get_role_check("creative_idea", $role_resources_ids) ?>",
							
						},
						{
							id: "ci_1",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "View",
							value: "idea1", check: "<?= get_role_check("idea1", $role_resources_ids) ?>",
							
						},
						{
							id: "ci_2",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Add",
							value: "idea2", check: "<?= get_role_check("idea2", $role_resources_ids) ?>",
							
						},
						{
							id: "ci_3",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Edit",
							value: "idea3", check: "<?= get_role_check("idea3", $role_resources_ids) ?>",
							
						},
						{
							id: "ci_4",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Delete",
							value: "idea4", check: "<?= get_role_check("idea4", $role_resources_ids) ?>",
							
						},
					]
				},
				// Job Desk
				{
					id: "m_jobdesk_0",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Job Desk",
					value: "mobile_jobdesk_view", check: "<?= get_role_check("mobile_jobdesk_view", $role_resources_ids) ?>",
					
					items: [
						{
							id: "m_jobdesk_1",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "View",
							value: "mobile_jobdesk_view", check: "<?= get_role_check("mobile_jobdesk_view", $role_resources_ids) ?>",
							
						},
						{
							id: "m_jobdesk_2",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Add",
							value: "mobile_jobdesk_add", check: "<?= get_role_check("mobile_jobdesk_add", $role_resources_ids) ?>",
							
						},
						{
							id: "m_jobdesk_3",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Delete",
							value: "mobile_jobdesk_delete", check: "<?= get_role_check("mobile_jobdesk_delete", $role_resources_ids) ?>",
							
						},
					]
				},
				// Intercom Rumah
				{
					id: "m_intercom_0",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Intercom Rumah",
					value: "mobile_intercom_view", check: "<?= get_role_check("mobile_intercom_view", $role_resources_ids) ?>",
					
					items: [
						{
							id: "m_intercom_1",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "View",
							value: "mobile_intercom_view", check: "<?= get_role_check("mobile_intercom_view", $role_resources_ids) ?>",
							
						},
						{
							id: "m_intercom_2",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Send Message",
							value: "mobile_intercom_send", check: "<?= get_role_check("mobile_intercom_send", $role_resources_ids) ?>",
							
						},
					]
				},
				// QuickSend
				{
					id: "m_quicksend_0",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "QuickSend (WhatsApp)",
					value: "mobile_quicksend_view", check: "<?= get_role_check("mobile_quicksend_view", $role_resources_ids) ?>",
					
					items: [
						{
							id: "m_quicksend_1",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "View",
							value: "mobile_quicksend_view", check: "<?= get_role_check("mobile_quicksend_view", $role_resources_ids) ?>",
							
						},
						{
							id: "m_quicksend_2",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Tambah Kontak",
							value: "mobile_quicksend_add", check: "<?= get_role_check("mobile_quicksend_add", $role_resources_ids) ?>",
							
						},
						{
							id: "m_quicksend_3",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Hapus Kontak",
							value: "mobile_quicksend_delete", check: "<?= get_role_check("mobile_quicksend_delete", $role_resources_ids) ?>",
							
						},
					]
				},
				// Mobile Reports
				{
					id: "m_reports_0",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Reports",
					value: "mobile_reports_enable", check: "<?= get_role_check("mobile_reports_enable", $role_resources_ids) ?>",
					
					items: [
						{
							id: "m_reports_1",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "View Module",
							value: "mobile_reports_enable", check: "<?= get_role_check("mobile_reports_enable", $role_resources_ids) ?>",
							
						},
						{
							id: "m_reports_2",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Income",
							value: "mobile_reports_income", check: "<?= get_role_check("mobile_reports_income", $role_resources_ids) ?>",
							
						},
						{
							id: "m_reports_3",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Expense",
							value: "mobile_reports_expense", check: "<?= get_role_check("mobile_reports_expense", $role_resources_ids) ?>",
							
						},
						{
							id: "m_reports_4",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Deposit",
							value: "mobile_reports_deposit", check: "<?= get_role_check("mobile_reports_deposit", $role_resources_ids) ?>",
							
						},
						{
							id: "m_reports_5",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Payroll",
							value: "mobile_reports_payroll", check: "<?= get_role_check("mobile_reports_payroll", $role_resources_ids) ?>",
							
						},
						{
							id: "m_reports_6",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Online Sales",
							value: "mobile_reports_online_sales", check: "<?= get_role_check("mobile_reports_online_sales", $role_resources_ids) ?>",
							
						},
						{
							id: "m_reports_7",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Personal Rent",
							value: "mobile_reports_personal_rent", check: "<?= get_role_check("mobile_reports_personal_rent", $role_resources_ids) ?>",
							
						},
						{
							id: "m_reports_8",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Company Rent",
							value: "mobile_reports_company_rent", check: "<?= get_role_check("mobile_reports_company_rent", $role_resources_ids) ?>",
							
						},
					]
				},
				// Projects Mobile
				{
					id: "m_projects_0",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Projects",
					value: "mobile_projects_view", check: "<?= get_role_check("mobile_projects_view", $role_resources_ids) ?>",
					
					items: [
						{
							id: "m_projects_1",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "View Module",
							value: "mobile_projects_view", check: "<?= get_role_check("mobile_projects_view", $role_resources_ids) ?>",
							
						},
						{
							id: "m_projects_2",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "View All Data",
							value: "mobile_projects_view_all", check: "<?= get_role_check("mobile_projects_view_all", $role_resources_ids) ?>",
							
						},
						{
							id: "m_projects_3",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Tambah",
							value: "mobile_projects_add", check: "<?= get_role_check("mobile_projects_add", $role_resources_ids) ?>",
							
						},
						{
							id: "m_projects_4",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Edit",
							value: "mobile_projects_edit", check: "<?= get_role_check("mobile_projects_edit", $role_resources_ids) ?>",
							
						},
						{
							id: "m_projects_5",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Hapus",
							value: "mobile_projects_delete", check: "<?= get_role_check("mobile_projects_delete", $role_resources_ids) ?>",
							
						},
					]
				},
				// Tasks Mobile
				{
					id: "m_tasks_0",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Tasks",
					value: "mobile_tasks_view", check: "<?= get_role_check("mobile_tasks_view", $role_resources_ids) ?>",
					
					items: [
						{
							id: "m_tasks_1",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "View Module",
							value: "mobile_tasks_view", check: "<?= get_role_check("mobile_tasks_view", $role_resources_ids) ?>",
							
						},
						{
							id: "m_tasks_2",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "View All Data",
							value: "mobile_tasks_view_all", check: "<?= get_role_check("mobile_tasks_view_all", $role_resources_ids) ?>",
							
						},
						{
							id: "m_tasks_3",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Tambah",
							value: "mobile_tasks_add", check: "<?= get_role_check("mobile_tasks_add", $role_resources_ids) ?>",
							
						},
						{
							id: "m_tasks_4",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Edit",
							value: "mobile_tasks_edit", check: "<?= get_role_check("mobile_tasks_edit", $role_resources_ids) ?>",
							
						},
						{
							id: "m_tasks_5",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Hapus",
							value: "mobile_tasks_delete", check: "<?= get_role_check("mobile_tasks_delete", $role_resources_ids) ?>",
							
						},
					]
				},
				// Password Manager Mobile
				{
					id: "m_passwords_0",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Password Manager",
					value: "mobile_pass_account", check: "<?= get_role_check("mobile_pass_account", $role_resources_ids) ?>",
					
					items: [
						{
							id: "m_passwords_1",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Lihat Akun",
							value: "mobile_pass_account", check: "<?= get_role_check("mobile_pass_account", $role_resources_ids) ?>",
							
						},
					]
				},
				// CRM Mobile
				{
					id: "m_crm_0",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "CRM (Leads, Customer, Kompetitor)",
					value: "mobile_crm_enable", check: "<?= get_role_check("mobile_crm_enable", $role_resources_ids) ?>",
					
					items: [
						{
							id: "m_crm_1",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Enable Module",
							value: "mobile_crm_enable", check: "<?= get_role_check("mobile_crm_enable", $role_resources_ids) ?>",
						},
						{
							id: "m_crm_2",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "View",
							value: "mobile_crm_view", check: "<?= get_role_check("mobile_crm_view", $role_resources_ids) ?>",
						},
						{
							id: "m_crm_3",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Tambah",
							value: "mobile_crm_add", check: "<?= get_role_check("mobile_crm_add", $role_resources_ids) ?>",
						},
						{
							id: "m_crm_4",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Edit",
							value: "mobile_crm_edit", check: "<?= get_role_check("mobile_crm_edit", $role_resources_ids) ?>",
						},
						{
							id: "m_crm_5",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Hapus",
							value: "mobile_crm_delete", check: "<?= get_role_check("mobile_crm_delete", $role_resources_ids) ?>",
						},
					]
				},
				//Mobile Apps -> Kirim Laptop
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Kirim Laptop",
					value: "mobile_send_laptop_enable", check: "<?= get_role_check("mobile_send_laptop_enable", $role_resources_ids) ?>",
					
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_role_enable'); ?>",
							value: "mobile_send_laptop_enable", check: "<?= get_role_check("mobile_send_laptop_enable", $role_resources_ids) ?>",
							
						}
					]
				},
				//Mobile Apps -> Terima Laptop
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Terima Laptop",
					value: "mobile_receive_laptop_enable", check: "<?= get_role_check("mobile_receive_laptop_enable", $role_resources_ids) ?>",
					
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_role_enable'); ?>",
							value: "mobile_receive_laptop_enable", check: "<?= get_role_check("mobile_receive_laptop_enable", $role_resources_ids) ?>",
							
						}
					]
				},
				//Mobile Apps -> Laptop Unit
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Unit Laptop",
					value: "mobile_laptop_unit_enable", check: "<?= get_role_check("mobile_laptop_unit_enable", $role_resources_ids) ?>",
					
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_role_enable'); ?>",
							value: "mobile_laptop_unit_enable", check: "<?= get_role_check("mobile_laptop_unit_enable", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_view'); ?>",
							value: "mobile_laptop_unit_view", check: "<?= get_role_check("mobile_laptop_unit_view", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_add'); ?>",
							value: "mobile_laptop_unit_add", check: "<?= get_role_check("mobile_laptop_unit_add", $role_resources_ids) ?>",
							
						},
					]
				},
				//Mobile Apps -> Scan Barcode Laptop
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Scan Barcode Laptop",
					value: "mobile_scan_barcode_enable", check: "<?= get_role_check("mobile_scan_barcode_enable", $role_resources_ids) ?>",
					
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_role_enable'); ?>",
							value: "mobile_scan_barcode_enable", check: "<?= get_role_check("mobile_scan_barcode_enable", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_view'); ?>",
							value: "mobile_scan_barcode_view", check: "<?= get_role_check("mobile_scan_barcode_view", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Catat Masalah / Kerusakan",
							value: "mobile_scan_barcode_edit", check: "<?= get_role_check("mobile_scan_barcode_edit", $role_resources_ids) ?>",
							
						},
					]
				},
				// Mobile Apps -> Notes
				{
					id: "m_notes_0",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Notes",
					value: "mobile_notes_enable", check: "<?= get_role_check("mobile_notes_enable", $role_resources_ids) ?>",
					
					items: [
						{
							id: "m_notes_1",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_role_enable'); ?>",
							value: "mobile_notes_enable", check: "<?= get_role_check("mobile_notes_enable", $role_resources_ids) ?>",
						},
						{
							id: "m_notes_2",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_view'); ?>",
							value: "mobile_notes_view", check: "<?= get_role_check("mobile_notes_view", $role_resources_ids) ?>",
						},
						{
							id: "m_notes_3",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_add'); ?>",
							value: "mobile_notes_add", check: "<?= get_role_check("mobile_notes_add", $role_resources_ids) ?>",
						},
						{
							id: "m_notes_4",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_delete'); ?>",
							value: "mobile_notes_delete", check: "<?= get_role_check("mobile_notes_delete", $role_resources_ids) ?>",
						},
					]
				},


