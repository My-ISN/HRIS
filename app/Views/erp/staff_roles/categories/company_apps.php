<?php
$p = $role_class_prefix ?? 'role-checkbox';
?>
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.dashboard_employees'); ?>",
					add_info: "",
					value: "hr_staff", check: "<?= get_role_check("hr_staff", $role_resources_ids) ?>",
					
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.dashboard_employees'); ?>",
							value: "staff2", check: "<?= get_role_check("staff2", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "staff2", check: "<?= get_role_check("staff2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "staff3", check: "<?= get_role_check("staff3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_view'); ?>",
									value: "staff4", check: "<?= get_role_check("staff4", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "staff5", check: "<?= get_role_check("staff5", $role_resources_ids) ?>",
									
								},

							]
						},

						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_office_shifts'); ?>",
							value: "shift1", check: "<?= get_role_check("shift1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "shift1", check: "<?= get_role_check("shift1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "shift2", check: "<?= get_role_check("shift2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "shift3", check: "<?= get_role_check("shift3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "shift4", check: "<?= get_role_check("shift4", $role_resources_ids) ?>",
									
								}
							]
						},

						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_employees_exit'); ?>",
							value: "staffexit1", check: "<?= get_role_check("staffexit1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "staffexit1", check: "<?= get_role_check("staffexit1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "staffexit2", check: "<?= get_role_check("staffexit2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "staffexit3", check: "<?= get_role_check("staffexit3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "staffexit4", check: "<?= get_role_check("staffexit4", $role_resources_ids) ?>",
									
								},
								<?php /*?>{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_view');?>", value: "staffexit5", check: "<?= get_role_check("staffexit5", $role_resources_ids) ?>", }<?php */ ?>
							]
						}, {
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Employees.xin_exit_type'); ?>",
							value: "exit_type1", check: "<?= get_role_check("exit_type1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "exit_type1", check: "<?= get_role_check("exit_type1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "exit_type2", check: "<?= get_role_check("exit_type2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "exit_type3", check: "<?= get_role_check("exit_type3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "exit_type4", check: "<?= get_role_check("exit_type4", $role_resources_ids) ?>",
									
								},
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_employee_profile'); ?>",
							value: "hr_profile", check: "<?= get_role_check("hr_profile", $role_resources_ids) ?>",
							
							items: [
								<?php /*?>{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_view').' '.lang('Employees.xin_contract');?>", value: "hr_contract", check: "<?= get_role_check("hr_contract", $role_resources_ids) ?>", },<?php */ ?> {
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit') . ' ' . lang('Main.xin_employee_basic_title'); ?>",
									value: "hr_basic_info", check: "<?= get_role_check("hr_basic_info", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit') . ' ' . lang('Main.xin_personal_info'); ?>",
									value: "hr_personal_info", check: "<?= get_role_check("hr_personal_info", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit') . ' ' . lang('Main.xin_e_details_profile_picture'); ?>",
									value: "hr_picture", check: "<?= get_role_check("hr_picture", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit') . ' ' . lang('Main.xin_account_info'); ?>",
									value: "account_info", check: "<?= get_role_check("account_info", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_view') . ' ' . lang('Employees.xin_documents'); ?>",
									value: "hr_documents", check: "<?= get_role_check("hr_documents", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.header_change_password'); ?>",
									value: "change_password", check: "<?= get_role_check("change_password", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Employees.xin_work_experience'); ?>",
									value: "staff_exp1", check: "<?= get_role_check("staff_exp1", $role_resources_ids) ?>",
									
									items: [{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_role_enable'); ?>",
											value: "staff_exp1", check: "<?= get_role_check("staff_exp1", $role_resources_ids) ?>",
											
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_add'); ?>",
											value: "staff_exp2", check: "<?= get_role_check("staff_exp2", $role_resources_ids) ?>",
											
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_edit'); ?>",
											value: "staff_exp3", check: "<?= get_role_check("staff_exp3", $role_resources_ids) ?>",
											
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_delete'); ?>",
											value: "staff_exp4", check: "<?= get_role_check("staff_exp4", $role_resources_ids) ?>",
											
										},
									]
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Employees.xin_education'); ?>",
									value: "staff_edu1", check: "<?= get_role_check("staff_edu1", $role_resources_ids) ?>",
									
									items: [{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_role_enable'); ?>",
											value: "staff_edu1", check: "<?= get_role_check("staff_edu1", $role_resources_ids) ?>",
											
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_add'); ?>",
											value: "staff_edu2", check: "<?= get_role_check("staff_edu2", $role_resources_ids) ?>",
											
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_edit'); ?>",
											value: "staff_edu3", check: "<?= get_role_check("staff_edu3", $role_resources_ids) ?>",
											
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_delete'); ?>",
											value: "staff_edu4", check: "<?= get_role_check("staff_edu4", $role_resources_ids) ?>",
											
										},
									]
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Employees.xin_family_info'); ?>",
									value: "staff_fam1", check: "<?= get_role_check("staff_fam1", $role_resources_ids) ?>",
									
									items: [{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_role_enable'); ?>",
											value: "staff_fam1", check: "<?= get_role_check("staff_fam1", $role_resources_ids) ?>",
											
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_add'); ?>",
											value: "staff_fam2", check: "<?= get_role_check("staff_fam2", $role_resources_ids) ?>",
											
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_edit'); ?>",
											value: "staff_fam3", check: "<?= get_role_check("staff_fam3", $role_resources_ids) ?>",
											
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_delete'); ?>",
											value: "staff_fam4", check: "<?= get_role_check("staff_fam4", $role_resources_ids) ?>",
											
										},
									]
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Employees.xin_borrowing_goods'); ?>",
									value: "staff_borrow1", check: "<?= get_role_check("staff_borrow1", $role_resources_ids) ?>",
									
									items: [{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_role_enable'); ?>",
											value: "staff_borrow1", check: "<?= get_role_check("staff_borrow1", $role_resources_ids) ?>",
											
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_add'); ?>",
											value: "staff_borrow2", check: "<?= get_role_check("staff_borrow2", $role_resources_ids) ?>",
											
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_edit'); ?>",
											value: "staff_borrow3", check: "<?= get_role_check("staff_borrow3", $role_resources_ids) ?>",
											
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_delete'); ?>",
											value: "staff_borrow4", check: "<?= get_role_check("staff_borrow4", $role_resources_ids) ?>",
											
										},
									]
								},
							]
						},
						<?php /*?>{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_view').' '.lang('Dashboard.dashboard_request_calendar');?>", value: "request_calendar", check: "<?= get_role_check("request_calendar", $role_resources_ids) ?>", },<?php */ ?>
					]
				}, //Recruitment 
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Recruitment.xin_recruitment_ats'); ?>",
					add_info: "",
					value: "hr_ats", check: "<?= get_role_check("hr_ats", $role_resources_ids) ?>",
					
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Recruitment.xin_new_opening'); ?>",
							value: "ats2", check: "<?= get_role_check("ats2", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Recruitment.xin_jobs_list'); ?>",
									value: "ats2", check: "<?= get_role_check("ats2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "ats3", check: "<?= get_role_check("ats3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "ats4", check: "<?= get_role_check("ats4", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "ats5", check: "<?= get_role_check("ats5", $role_resources_ids) ?>",
									
								}
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Recruitment.xin_candidates'); ?>",
							value: "candidate", check: "<?= get_role_check("candidate", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Recruitment.xin_interviews'); ?>",
							value: "interview", check: "<?= get_role_check("interview", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_promotions'); ?>",
							value: "promotion", check: "<?= get_role_check("promotion", $role_resources_ids) ?>",
							
						},

					]
				},
				//CoreHR
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.dashboard_core_hr'); ?>",
					add_info: "",
					value: "core_hr", check: "<?= get_role_check("core_hr", $role_resources_ids) ?>",
					
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_announcements'); ?>",
							value: "news1", check: "<?= get_role_check("news1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "news1", check: "<?= get_role_check("news1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "news2", check: "<?= get_role_check("news2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "news3", check: "<?= get_role_check("news3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "news4", check: "<?= get_role_check("news4", $role_resources_ids) ?>",
									
								},
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_department'); ?>",
							value: "department1", check: "<?= get_role_check("department1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "department1", check: "<?= get_role_check("department1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "department2", check: "<?= get_role_check("department2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "department3", check: "<?= get_role_check("department3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "department4", check: "<?= get_role_check("department4", $role_resources_ids) ?>",
									
								},
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_designation'); ?>",
							value: "designation1", check: "<?= get_role_check("designation1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "designation1", check: "<?= get_role_check("designation1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "designation2", check: "<?= get_role_check("designation2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "designation3", check: "<?= get_role_check("designation3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "designation4", check: "<?= get_role_check("designation4", $role_resources_ids) ?>",
									
								},
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.header_policies'); ?>",
							value: "policy1", check: "<?= get_role_check("policy1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "policy1", check: "<?= get_role_check("policy1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "policy2", check: "<?= get_role_check("policy2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "policy3", check: "<?= get_role_check("policy3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "policy4", check: "<?= get_role_check("policy4", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Dashboard.xin_view_policies'); ?>",
									value: "policy5", check: "<?= get_role_check("policy5", $role_resources_ids) ?>",
									
								}
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.xin_org_chart_title'); ?>",
							value: "org_chart", check: "<?= get_role_check("org_chart", $role_resources_ids) ?>",
							
						},
					]
				},
				//Attendance
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.left_attendance'); ?>",
					add_info: "",
					value: "attendance", check: "<?= get_role_check("attendance", $role_resources_ids) ?>",
					
					items: [

						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_update_attendance'); ?>",
							value: "upattendance1", check: "<?= get_role_check("upattendance1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "upattendance1", check: "<?= get_role_check("upattendance1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "upattendance2", check: "<?= get_role_check("upattendance2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "upattendance3", check: "<?= get_role_check("upattendance3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "upattendance4", check: "<?= get_role_check("upattendance4", $role_resources_ids) ?>",
									
								},
							]
						},

						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.xin_month_timesheet_title'); ?>",
							value: "monthly_time", check: "<?= get_role_check("monthly_time", $role_resources_ids) ?>",
							
							items: [{
								id: "",
								class: "<?= $p ?> custom-control-input input-light-primary",
								text: "Report All Employee",
								value: "all_employee_monthly_report", check: "<?= get_role_check("all_employee_monthly_report", $role_resources_ids) ?>",
								
							}]
						},
					]
				},
				//Finance
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.xin_hr_finance'); ?>",
					add_info: "",
					value: "hr_finance_cat", check: "<?= get_role_check("hr_finance_cat", $role_resources_ids) ?>",
					
					items: [
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_role_enable'); ?>",
							value: "hr_finance", check: "<?= get_role_check("hr_finance", $role_resources_ids) ?>",
						},
						// Sub-menu 1: Akun Kas & Bank
						{
							id: "fin_sub_accounts",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Akun Kas & Bank (Accounts)",
							value: "accounts1_cat", check: "<?= get_role_check("accounts1_cat", $role_resources_ids) ?>",
							items: [
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Finance.xin_accounts'); ?>",
									value: "accounts1_cat", check: "<?= get_role_check("accounts1_cat", $role_resources_ids) ?>",
									items: [
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_role_enable'); ?>",
											value: "accounts1", check: "<?= get_role_check("accounts1", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_add'); ?>",
											value: "accounts2", check: "<?= get_role_check("accounts2", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_edit'); ?>",
											value: "accounts3", check: "<?= get_role_check("accounts3", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_delete'); ?>",
											value: "accounts4", check: "<?= get_role_check("accounts4", $role_resources_ids) ?>",
										},
									]
								},
							]
						},
						// Sub-menu 2: Deposit & Penerimaan
						{
							id: "fin_sub_deposit",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Deposit & Penerimaan (Deposits)",
							value: "deposit1_cat", check: "<?= get_role_check("deposit1_cat", $role_resources_ids) ?>",
							items: [
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Dashboard.xin_acc_deposit'); ?>",
									value: "deposit1_cat", check: "<?= get_role_check("deposit1_cat", $role_resources_ids) ?>",
									items: [
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_role_enable'); ?>",
											value: "deposit1", check: "<?= get_role_check("deposit1", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_add'); ?>",
											value: "deposit2", check: "<?= get_role_check("deposit2", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_edit'); ?>",
											value: "deposit3", check: "<?= get_role_check("deposit3", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_delete'); ?>",
											value: "deposit4", check: "<?= get_role_check("deposit4", $role_resources_ids) ?>",
										},
									]
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Finance.xin_dep_categories'); ?>",
									value: "dep_cat1_cat", check: "<?= get_role_check("dep_cat1_cat", $role_resources_ids) ?>",
									items: [
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_role_enable'); ?>",
											value: "dep_cat1", check: "<?= get_role_check("dep_cat1", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_add'); ?>",
											value: "dep_cat2", check: "<?= get_role_check("dep_cat2", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_edit'); ?>",
											value: "dep_cat3", check: "<?= get_role_check("dep_cat3", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_delete'); ?>",
											value: "dep_cat4", check: "<?= get_role_check("dep_cat4", $role_resources_ids) ?>",
										},
									]
								},
							]
						},
						// Sub-menu 3: Pengeluaran & Beban
						{
							id: "fin_sub_expense",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Pengeluaran & Beban (Expenses)",
							value: "expense1_cat", check: "<?= get_role_check("expense1_cat", $role_resources_ids) ?>",
							items: [
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Dashboard.xin_acc_expense'); ?>",
									value: "expense1_cat", check: "<?= get_role_check("expense1_cat", $role_resources_ids) ?>",
									items: [
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_role_enable'); ?>",
											value: "expense1", check: "<?= get_role_check("expense1", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_add'); ?>",
											value: "expense2", check: "<?= get_role_check("expense2", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_edit'); ?>",
											value: "expense3", check: "<?= get_role_check("expense3", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_delete'); ?>",
											value: "expense4", check: "<?= get_role_check("expense4", $role_resources_ids) ?>",
										},
									]
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Finance.xin_exp_categories'); ?>",
									value: "exp_cat1_cat", check: "<?= get_role_check("exp_cat1_cat", $role_resources_ids) ?>",
									items: [
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_role_enable'); ?>",
											value: "exp_cat1", check: "<?= get_role_check("exp_cat1", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_add'); ?>",
											value: "exp_cat2", check: "<?= get_role_check("exp_cat2", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_edit'); ?>",
											value: "exp_cat3", check: "<?= get_role_check("exp_cat3", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_delete'); ?>",
											value: "exp_cat4", check: "<?= get_role_check("exp_cat4", $role_resources_ids) ?>",
										},
									]
								},
							]
						},
						// Sub-menu 4: Transaksi Keuangan
						{
							id: "fin_sub_transactions",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Riwayat Transaksi (Transactions)",
							value: "transaction1", check: "<?= get_role_check("transaction1", $role_resources_ids) ?>",
							items: [
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Dashboard.xin_acc_transactions'); ?>",
									value: "transaction1", check: "<?= get_role_check("transaction1", $role_resources_ids) ?>",
								},
							]
						},
						// Sub-menu 5: Pembayaran Otomatis Flip
						{
							id: "fin_sub_autopay",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Pembayaran Otomatis (Flip API)",
							value: "autopay1_cat", check: "<?= get_role_check("autopay1_cat", $role_resources_ids) ?>",
							items: [
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Pembayaran Otomatis",
									value: "autopay1_cat", check: "<?= get_role_check("autopay1_cat", $role_resources_ids) ?>",
									items: [
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_role_enable'); ?>",
											value: "autopay1", check: "<?= get_role_check("autopay1", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_add'); ?>",
											value: "autopay2", check: "<?= get_role_check("autopay2", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_edit'); ?>",
											value: "autopay3", check: "<?= get_role_check("autopay3", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_delete'); ?>",
											value: "autopay4", check: "<?= get_role_check("autopay4", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "Eksekusi Transfer (Bayar Sekarang)",
											value: "autopay5", check: "<?= get_role_check("autopay5", $role_resources_ids) ?>",
										},
									]
								},
							]
						},
					]
				},

				//Performance (PMS)
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.left_talent_management'); ?>",
					add_info: "",
					
					value: "hr_talent", check: "<?= get_role_check("hr_talent", $role_resources_ids) ?>",
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_performance_indicator'); ?>",
							
							value: "indicator1", check: "<?= get_role_check("indicator1", $role_resources_ids) ?>",
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "indicator1", check: "<?= get_role_check("indicator1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "indicator2", check: "<?= get_role_check("indicator2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "indicator3", check: "<?= get_role_check("indicator3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "indicator4", check: "<?= get_role_check("indicator4", $role_resources_ids) ?>",
									
								},
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_performance_appraisal'); ?>",
							
							value: "appraisal1", check: "<?= get_role_check("appraisal1", $role_resources_ids) ?>",
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "appraisal1", check: "<?= get_role_check("appraisal1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "appraisal2", check: "<?= get_role_check("appraisal2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "appraisal3", check: "<?= get_role_check("appraisal3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "appraisal4", check: "<?= get_role_check("appraisal4", $role_resources_ids) ?>",
									
								},
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Performance.xin_competencies'); ?>",
							value: "competency1", check: "<?= get_role_check("competency1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "competency1", check: "<?= get_role_check("competency1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "competency2", check: "<?= get_role_check("competency2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "competency3", check: "<?= get_role_check("competency3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "competency4", check: "<?= get_role_check("competency4", $role_resources_ids) ?>",
									
								},
							]
						},

						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.xin_hr_goal_tracking'); ?>",
							value: "tracking1", check: "<?= get_role_check("tracking1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "tracking1", check: "<?= get_role_check("tracking1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "tracking2", check: "<?= get_role_check("tracking2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "tracking3", check: "<?= get_role_check("tracking3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "tracking4", check: "<?= get_role_check("tracking4", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Performance.xin_update_rating'); ?>",
									value: "tracking5", check: "<?= get_role_check("tracking5", $role_resources_ids) ?>",
									
								},
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.xin_hr_goal_tracking_type'); ?>",
							
							value: "track_type1", check: "<?= get_role_check("track_type1", $role_resources_ids) ?>",
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "track_type1", check: "<?= get_role_check("track_type1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "track_type2", check: "<?= get_role_check("track_type2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "track_type3", check: "<?= get_role_check("track_type3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "track_type4", check: "<?= get_role_check("track_type4", $role_resources_ids) ?>",
									
								},
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Performance.xin_goals_calendar'); ?>",
							
							value: "track_calendar", check: "<?= get_role_check("track_calendar", $role_resources_ids) ?>",
						},
					]
				},

				//Profile
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Main.xin_employee_profile'); ?>",
					add_info: "",
					value: "hr_profile", check: "<?= get_role_check("hr_profile", $role_resources_ids) ?>",
					
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Employees.xin_work_experience'); ?>",
							value: "staff_exp1", check: "<?= get_role_check("staff_exp1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "staff_exp1", check: "<?= get_role_check("staff_exp1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "staff_exp2", check: "<?= get_role_check("staff_exp2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "staff_exp3", check: "<?= get_role_check("staff_exp3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "staff_exp4", check: "<?= get_role_check("staff_exp4", $role_resources_ids) ?>",
									
								},
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Employees.xin_education'); ?>",
							value: "staff_edu1", check: "<?= get_role_check("staff_edu1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "staff_edu1", check: "<?= get_role_check("staff_edu1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "staff_edu2", check: "<?= get_role_check("staff_edu2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "staff_edu3", check: "<?= get_role_check("staff_edu3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "staff_edu4", check: "<?= get_role_check("staff_edu4", $role_resources_ids) ?>",
									
								},
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Employees.xin_family_info'); ?>",
							value: "staff_fam1", check: "<?= get_role_check("staff_fam1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "staff_fam1", check: "<?= get_role_check("staff_fam1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "staff_fam2", check: "<?= get_role_check("staff_fam2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "staff_fam3", check: "<?= get_role_check("staff_fam3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "staff_fam4", check: "<?= get_role_check("staff_fam4", $role_resources_ids) ?>",
									
								},
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Employees.xin_borrowing_goods'); ?>",
							value: "staff_borrow1", check: "<?= get_role_check("staff_borrow1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "staff_borrow1", check: "<?= get_role_check("staff_borrow1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "staff_borrow2", check: "<?= get_role_check("staff_borrow2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "staff_borrow3", check: "<?= get_role_check("staff_borrow3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "staff_borrow4", check: "<?= get_role_check("staff_borrow4", $role_resources_ids) ?>",
									
								},
							]
						},
					]
				},

				//Clients
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Projects.xin_manage_clients'); ?>",
					value: "hr_clients", check: "<?= get_role_check("hr_clients", $role_resources_ids) ?>",
					
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_role_enable'); ?>",
							value: "client1", check: "<?= get_role_check("client1", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_add'); ?>",
							value: "client2", check: "<?= get_role_check("client2", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_edit'); ?>",
							value: "client3", check: "<?= get_role_check("client3", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_delete'); ?>",
							value: "client4", check: "<?= get_role_check("client4", $role_resources_ids) ?>",
							
						},
					]
				},
				//Leads
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.xin_leads'); ?>",
					value: "hr_leads", check: "<?= get_role_check("hr_leads", $role_resources_ids) ?>",
					
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_role_enable'); ?>",
							value: "leads1", check: "<?= get_role_check("leads1", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_add'); ?>",
							value: "leads2", check: "<?= get_role_check("leads2", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_edit'); ?>",
							value: "leads3", check: "<?= get_role_check("leads3", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_delete'); ?>",
							value: "leads4", check: "<?= get_role_check("leads4", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_change_to_client'); ?>",
							value: "leads5", check: "<?= get_role_check("leads5", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Account Tab",
							value: "pass_account", check: "<?= get_role_check("pass_account", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Services Tab",
							value: "pass_services", check: "<?= get_role_check("pass_services", $role_resources_ids) ?>",
							
						},
					]
				},
				//CRM & Penawaran
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.left_crm_offers'); ?>",
					value: "hr_crm_offers", check: "<?= get_role_check("hr_crm_offers", $role_resources_ids) ?>",
					items: [
						//CRM Leads
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_crm_lead'); ?>",
							value: "hr_crm_leads", check: "<?= get_role_check("hr_crm_leads", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "crm_leads1", check: "<?= get_role_check("crm_leads1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "crm_leads2", check: "<?= get_role_check("crm_leads2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "crm_leads3", check: "<?= get_role_check("crm_leads3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "crm_leads4", check: "<?= get_role_check("crm_leads4", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Dashboard.left_import_excel'); ?>",
									value: "crm_leads5", check: "<?= get_role_check("crm_leads5", $role_resources_ids) ?>",
									
								},
							]
						},
						//Template Chat WA
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Template Chat WA",
							value: "hr_chat_templates", check: "<?= get_role_check("hr_chat_templates", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "crm_chat_templates1", check: "<?= get_role_check("crm_chat_templates1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "crm_chat_templates2", check: "<?= get_role_check("crm_chat_templates2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "crm_chat_templates3", check: "<?= get_role_check("crm_chat_templates3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "crm_chat_templates4", check: "<?= get_role_check("crm_chat_templates4", $role_resources_ids) ?>",
									
								},
							]
						},
						//Analisis AI Lead Loss
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Analisis AI Lead Loss",
							value: "hr_crm_ai_analysis", check: "<?= get_role_check("hr_crm_ai_analysis", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "crm_ai_analysis1", check: "<?= get_role_check("crm_ai_analysis1", $role_resources_ids) ?>",
									
								},
							]
						},
						//CRM Customer
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "CRM Customer",
							value: "hr_crm_customers", check: "<?= get_role_check("hr_crm_customers", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "crm_customers1", check: "<?= get_role_check("crm_customers1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "crm_customers2", check: "<?= get_role_check("crm_customers2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "crm_customers3", check: "<?= get_role_check("crm_customers3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "crm_customers4", check: "<?= get_role_check("crm_customers4", $role_resources_ids) ?>",
									
								},
							]
						},
						//Competitor Map
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Competitor Intelligence Map",
							value: "hr_competitor_map", check: "<?= get_role_check("hr_competitor_map", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "competitor1", check: "<?= get_role_check("competitor1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "competitor2", check: "<?= get_role_check("competitor2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "competitor3", check: "<?= get_role_check("competitor3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "competitor4", check: "<?= get_role_check("competitor4", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Dashboard.left_import_excel'); ?>",
									value: "competitor5", check: "<?= get_role_check("competitor5", $role_resources_ids) ?>",
									
								},
							]
						},
						//Offers / Penawaran & Tracking
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_offers_tracking'); ?>",
							value: "hr_offers", check: "<?= get_role_check("hr_offers", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "offers1", check: "<?= get_role_check("offers1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "offers2", check: "<?= get_role_check("offers2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "offers3", check: "<?= get_role_check("offers3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "offers4", check: "<?= get_role_check("offers4", $role_resources_ids) ?>",
									
								},
							]
						},
					]
				},
				//Invoices
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Personal Invoice",
					add_info: "",
					
					value: "hr_invoices", check: "<?= get_role_check("hr_invoices", $role_resources_ids) ?>",
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Invoices.xin_billing_invoices'); ?>",
							value: "invoice1", check: "<?= get_role_check("invoice1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "invoice2", check: "<?= get_role_check("invoice2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Invoices.xin_create_new_invoices'); ?>",
									value: "invoice3", check: "<?= get_role_check("invoice3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Invoices.xin_edit_invoice'); ?>",
									value: "invoice4", check: "<?= get_role_check("invoice4", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "invoice5", check: "<?= get_role_check("invoice5", $role_resources_ids) ?>",
									
								},
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.xin_acc_invoice_payments'); ?>",
							value: "invoice_payments", check: "<?= get_role_check("invoice_payments", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.xin_acc_calendar'); ?>",
							value: "invoice_calendar", check: "<?= get_role_check("invoice_calendar", $role_resources_ids) ?>",
							
						},

						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.xin_invoice_tax_type'); ?>",
							value: "tax_type1", check: "<?= get_role_check("tax_type1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "tax_type1", check: "<?= get_role_check("tax_type1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "tax_type2", check: "<?= get_role_check("tax_type2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "tax_type3", check: "<?= get_role_check("tax_type3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "tax_type4", check: "<?= get_role_check("tax_type4", $role_resources_ids) ?>",
									
								},
							]
						},
					]
				},
				//Estimates
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.xin_estimates'); ?>",
					value: "estimate1", check: "<?= get_role_check("estimate1", $role_resources_ids) ?>",
					
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_role_enable'); ?>",
							value: "estimate2", check: "<?= get_role_check("estimate2", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_create_new_estimate'); ?>",
							value: "estimate3", check: "<?= get_role_check("estimate3", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_edit_estimate'); ?>",
							value: "estimate4", check: "<?= get_role_check("estimate4", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_delete'); ?>",
							value: "estimate5", check: "<?= get_role_check("estimate5", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_convert_estimate_to_invoice'); ?>",
							value: "estimate6", check: "<?= get_role_check("estimate6", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_cancel_estimate'); ?>",
							value: "estimate7", check: "<?= get_role_check("estimate7", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Projects.view_department'); ?>",
							value: "estimate8", check: "<?= get_role_check("estimate8", $role_resources_ids) ?>",
							},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.xin_quote_calendar'); ?>",
							value: "estimates_calendar", check: "<?= get_role_check("estimates_calendar", $role_resources_ids) ?>",
							
						},
					]
				},
				//Events
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.xin_hr_events'); ?>",
					add_info: "",
					
					value: "hr_events", check: "<?= get_role_check("hr_events", $role_resources_ids) ?>",
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.xin_hr_events'); ?>",
							value: "hr_event1", check: "<?= get_role_check("hr_event1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "hr_event1", check: "<?= get_role_check("hr_event1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "hr_event2", check: "<?= get_role_check("hr_event2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "hr_event3", check: "<?= get_role_check("hr_event3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "hr_event4", check: "<?= get_role_check("hr_event4", $role_resources_ids) ?>",
									
								},
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Conference.xin_events_calendar'); ?>",
							
							value: "events_calendar", check: "<?= get_role_check("events_calendar", $role_resources_ids) ?>",
						},
					]
				},
				//Conference Booking
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.xin_hr_meetings'); ?>",
					add_info: "",
					
					value: "hr_conference", check: "<?= get_role_check("hr_conference", $role_resources_ids) ?>",
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.xin_hr_meetings'); ?>",
							value: "conference1", check: "<?= get_role_check("conference1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "conference1", check: "<?= get_role_check("conference1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "conference2", check: "<?= get_role_check("conference2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "conference3", check: "<?= get_role_check("conference3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "conference4", check: "<?= get_role_check("conference4", $role_resources_ids) ?>",
									
								},
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Conference.xin_conference_calendar'); ?>",
							
							value: "conference_calendar", check: "<?= get_role_check("conference_calendar", $role_resources_ids) ?>",
						},
					]
				},
				//Holidays
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.left_holidays'); ?>",
					add_info: "",
					
					value: "hr_holidays", check: "<?= get_role_check("hr_holidays", $role_resources_ids) ?>",
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_holidays'); ?>",
							value: "holiday1", check: "<?= get_role_check("holiday1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "holiday1", check: "<?= get_role_check("holiday1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "holiday2", check: "<?= get_role_check("holiday2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "holiday3", check: "<?= get_role_check("holiday3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "holiday4", check: "<?= get_role_check("holiday4", $role_resources_ids) ?>",
									
								},
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Employees.xin_holidays_calendar'); ?>",
							
							value: "holidays_calendar", check: "<?= get_role_check("holidays_calendar", $role_resources_ids) ?>",
						},
					]
				},
				//Visitor Book
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Main.xin_visitor_book'); ?>",
					value: "hr_visitors", check: "<?= get_role_check("hr_visitors", $role_resources_ids) ?>",
					
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_role_enable'); ?>",
							value: "visitor1", check: "<?= get_role_check("visitor1", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_add'); ?>",
							value: "visitor2", check: "<?= get_role_check("visitor2", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_edit'); ?>",
							value: "visitor3", check: "<?= get_role_check("visitor3", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_delete'); ?>",
							value: "visitor4", check: "<?= get_role_check("visitor4", $role_resources_ids) ?>",
							
						},
					]
				},
				//Documents Manager
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.xin_upload_files'); ?>",
					add_info: "",
					
					value: "hr_files", check: "<?= get_role_check("hr_files", $role_resources_ids) ?>",
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Employees.xin_general_documents'); ?>",
							value: "file1", check: "<?= get_role_check("file1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "file1", check: "<?= get_role_check("file1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "file2", check: "<?= get_role_check("file2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "file3", check: "<?= get_role_check("file3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "file4", check: "<?= get_role_check("file4", $role_resources_ids) ?>",
									
								},
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Employees.xin_official_documents'); ?>",
							value: "officialfile1", check: "<?= get_role_check("officialfile1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "officialfile1", check: "<?= get_role_check("officialfile1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "officialfile2", check: "<?= get_role_check("officialfile2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "officialfile3", check: "<?= get_role_check("officialfile3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "officialfile4", check: "<?= get_role_check("officialfile4", $role_resources_ids) ?>",
									
								},
							]
						},
					]
				},


				//Todo List
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Main.xin_todo_ist'); ?>",
					value: "todo_ist", check: "<?= get_role_check("todo_ist", $role_resources_ids) ?>",
					
				},
				//System Calendar
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.xin_system_calendar'); ?>",
					value: "system_calendar", check: "<?= get_role_check("system_calendar", $role_resources_ids) ?>",
					
				},
				// System Reports
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.xin_system_reports'); ?>",
					value: "system_reports", check: "<?= get_role_check("system_reports", $role_resources_ids) ?>",
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_attendance'); ?>",
							value: "report1", check: "<?= get_role_check("report1", $role_resources_ids) ?>",
							},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_payroll'); ?>",
							value: "report2", check: "<?= get_role_check("report2", $role_resources_ids) ?>",
							},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_projects'); ?>",
							value: "report3", check: "<?= get_role_check("report3", $role_resources_ids) ?>",
							},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_tasks'); ?>",
							value: "report4", check: "<?= get_role_check("report4", $role_resources_ids) ?>",
							},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.xin_invoices_title'); ?>",
							value: "report5", check: "<?= get_role_check("report5", $role_resources_ids) ?>",
							},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Leave.left_leave'); ?>",
							value: "report6", check: "<?= get_role_check("report6", $role_resources_ids) ?>",
							},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_training'); ?>",
							value: "report7", check: "<?= get_role_check("report7", $role_resources_ids) ?>",
							},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_account_statement'); ?>",
							value: "report8", check: "<?= get_role_check("report8", $role_resources_ids) ?>",
							},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Inventory.xin_purchases'); ?>",
							value: "report9", check: "<?= get_role_check("report9", $role_resources_ids) ?>",
							},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Inventory.xin_sales_order'); ?>",
							value: "report10", check: "<?= get_role_check("report10", $role_resources_ids) ?>",
							}
					]
				},
				// Chat
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Chat",
					value: "chat", check: "<?= get_role_check("chat", $role_resources_ids) ?>",
					},
				// Notes
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Notes",
					value: "notes", check: "<?= get_role_check("notes", $role_resources_ids) ?>",
					},
				// Mind Map
				{
					id: "mm_0",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Mind Map",
					value: "mindmap", check: "<?= get_role_check("mindmap", $role_resources_ids) ?>",
					
					items: [
						{
							id: "mm_1",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Lihat Mind Map (milik sendiri)",
							value: "mindmap_view", check: "<?= get_role_check("mindmap_view", $role_resources_ids) ?>",
							
						},
						{
							id: "mm_2",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Buat Mind Map Baru",
							value: "mindmap_add", check: "<?= get_role_check("mindmap_add", $role_resources_ids) ?>",
							
						},
						{
							id: "mm_3",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Edit Mind Map (milik sendiri)",
							value: "mindmap_edit", check: "<?= get_role_check("mindmap_edit", $role_resources_ids) ?>",
							
						},
						{
							id: "mm_4",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Hapus Mind Map (milik sendiri)",
							value: "mindmap_delete", check: "<?= get_role_check("mindmap_delete", $role_resources_ids) ?>",
							
						},
					]
				},
				// QuickSend
				{
					id: "qs_0",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "QuickSend",
					value: "quicksend", check: "<?= get_role_check("quicksend", $role_resources_ids) ?>",
					
					items: [
						{
							id: "qs_1",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Kelola Kontak & Item",
							value: "quicksend_manage", check: "<?= get_role_check("quicksend_manage", $role_resources_ids) ?>",
							
						},
					]
				},
				// AI Bots
				{
					id: "ai_0",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "AI Bots",
					value: "ai_bots", check: "<?= get_role_check("ai_bots", $role_resources_ids) ?>",
					
					items: [
						{
							id: "ai_1",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "AI Assistant",
							value: "ai_assistant", check: "<?= get_role_check("ai_assistant", $role_resources_ids) ?>",
							
						},
						{
							id: "ai_2",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "WhatsApp Bot",
							value: "whatsapp_bot", check: "<?= get_role_check("whatsapp_bot", $role_resources_ids) ?>",
							
						},
					]
				},
				// Software
				{
					id: "soft_0",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Software",
					value: "hr_software", check: "<?= get_role_check("hr_software", $role_resources_ids) ?>",
					
					items: [
						{
							id: "soft_1",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Lihat Software",
							value: "software1", check: "<?= get_role_check("software1", $role_resources_ids) ?>",
						},
						{
							id: "soft_2",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Tambah/Edit/Hapus Software",
							value: "software2", check: "<?= get_role_check("software2", $role_resources_ids) ?>",
						}
					]
				},
				// Laporan Kurir
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Laporan Kurir",
					add_info: "",
					value: "hr_kurir", check: "<?= get_role_check("hr_kurir", $role_resources_ids) ?>",
					items: [
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_role_enable'); ?>",
							value: "kurir1", check: "<?= get_role_check("kurir1", $role_resources_ids) ?>",
						},
					]
				},
