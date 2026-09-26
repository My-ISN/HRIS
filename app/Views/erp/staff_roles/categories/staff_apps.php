<?php
$p = $role_class_prefix ?? 'role-checkbox';
?>
				// 1. Employees (Karyawan)
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.dashboard_employees'); ?>",
					value: "hr_staff", check: "<?= get_role_check("hr_staff", $role_resources_ids) ?>",
					items: [
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.dashboard_employees'); ?>",
							value: "staff2", check: "<?= get_role_check("staff2", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "staff2", check: "<?= get_role_check("staff2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "staff3", check: "<?= get_role_check("staff3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_view'); ?>", value: "staff4", check: "<?= get_role_check("staff4", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "staff5", check: "<?= get_role_check("staff5", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_office_shifts'); ?>",
							value: "shift1", check: "<?= get_role_check("shift1", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "shift1", check: "<?= get_role_check("shift1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "shift2", check: "<?= get_role_check("shift2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "shift3", check: "<?= get_role_check("shift3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "shift4", check: "<?= get_role_check("shift4", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_employees_exit'); ?>",
							value: "staffexit1", check: "<?= get_role_check("staffexit1", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "staffexit1", check: "<?= get_role_check("staffexit1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "staffexit2", check: "<?= get_role_check("staffexit2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "staffexit3", check: "<?= get_role_check("staffexit3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "staffexit4", check: "<?= get_role_check("staffexit4", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.header_change_password'); ?>",
							value: "change_password", check: "<?= get_role_check("change_password", $role_resources_ids) ?>"
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Employees.xin_work_experience'); ?>",
							value: "staff_exp1", check: "<?= get_role_check("staff_exp1", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "staff_exp1", check: "<?= get_role_check("staff_exp1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "staff_exp2", check: "<?= get_role_check("staff_exp2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "staff_exp3", check: "<?= get_role_check("staff_exp3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "staff_exp4", check: "<?= get_role_check("staff_exp4", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Employees.xin_education'); ?>",
							value: "staff_edu1", check: "<?= get_role_check("staff_edu1", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "staff_edu1", check: "<?= get_role_check("staff_edu1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "staff_edu2", check: "<?= get_role_check("staff_edu2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "staff_edu3", check: "<?= get_role_check("staff_edu3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "staff_edu4", check: "<?= get_role_check("staff_edu4", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Employees.xin_family_contacts'); ?>",
							value: "staff_fam1", check: "<?= get_role_check("staff_fam1", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "staff_fam1", check: "<?= get_role_check("staff_fam1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "staff_fam2", check: "<?= get_role_check("staff_fam2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "staff_fam3", check: "<?= get_role_check("staff_fam3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "staff_fam4", check: "<?= get_role_check("staff_fam4", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Employees.xin_borrow'); ?>",
							value: "staff_borrow1", check: "<?= get_role_check("staff_borrow1", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "staff_borrow1", check: "<?= get_role_check("staff_borrow1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "staff_borrow2", check: "<?= get_role_check("staff_borrow2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "staff_borrow3", check: "<?= get_role_check("staff_borrow3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "staff_borrow4", check: "<?= get_role_check("staff_borrow4", $role_resources_ids) ?>" }
							]
						}
					]
				},

				// 2. CoreHR (Departemen, Jabatan, Kebijakan, Pengumuman, OrgChart, Visi Misi, Cuti, Staff DNA, Koin)
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.dashboard_core_hr'); ?>",
					value: "core_hr", check: "<?= get_role_check("core_hr", $role_resources_ids) ?>",
					items: [
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_department'); ?>",
							value: "department1", check: "<?= get_role_check("department1", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "department1", check: "<?= get_role_check("department1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "department2", check: "<?= get_role_check("department2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "department3", check: "<?= get_role_check("department3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "department4", check: "<?= get_role_check("department4", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_designation'); ?>",
							value: "designation1", check: "<?= get_role_check("designation1", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "designation1", check: "<?= get_role_check("designation1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "designation2", check: "<?= get_role_check("designation2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "designation3", check: "<?= get_role_check("designation3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "designation4", check: "<?= get_role_check("designation4", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.header_policies'); ?>",
							value: "policy1", check: "<?= get_role_check("policy1", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "policy1", check: "<?= get_role_check("policy1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "policy2", check: "<?= get_role_check("policy2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "policy3", check: "<?= get_role_check("policy3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "policy4", check: "<?= get_role_check("policy4", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Dashboard.xin_view_policies'); ?>", value: "policy5", check: "<?= get_role_check("policy5", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_announcements'); ?>",
							value: "news1", check: "<?= get_role_check("news1", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "news1", check: "<?= get_role_check("news1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "news2", check: "<?= get_role_check("news2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "news3", check: "<?= get_role_check("news3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "news4", check: "<?= get_role_check("news4", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.xin_org_chart_title'); ?>",
							value: "org_chart", check: "<?= get_role_check("org_chart", $role_resources_ids) ?>"
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Visi, Misi & Budaya",
							value: "vision_mission1", check: "<?= get_role_check("vision_mission1", $role_resources_ids) ?>"
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Pengajuan & Sisa Cuti",
							value: "hr_leave", check: "<?= get_role_check("hr_leave", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "leave2", check: "<?= get_role_check("leave2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "leave3", check: "<?= get_role_check("leave3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "leave4", check: "<?= get_role_check("leave4", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "leave5", check: "<?= get_role_check("leave5", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Dashboard.xin_acc_calendar'); ?>", value: "leave_calendar", check: "<?= get_role_check("leave_calendar", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Kebijakan Cuti",
							value: "leave_policy1", check: "<?= get_role_check("leave_policy1", $role_resources_ids) ?>"
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_staff_dna'); ?>",
							value: "staff_dna", check: "<?= get_role_check("staff_dna", $role_resources_ids) ?>"
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_coin'); ?>",
							value: "coin", check: "<?= get_role_check("coin", $role_resources_ids) ?>"
						}
					]
				},

				// 3. Attendance (Kehadiran)
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.left_attendance'); ?>",
					value: "attendance", check: "<?= get_role_check("attendance", $role_resources_ids) ?>",
					items: [
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_attendance'); ?>",
							value: "attendance", check: "<?= get_role_check("attendance", $role_resources_ids) ?>"
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_update_attendance'); ?>",
							value: "upattendance1", check: "<?= get_role_check("upattendance1", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "upattendance1", check: "<?= get_role_check("upattendance1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "upattendance2", check: "<?= get_role_check("upattendance2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "upattendance3", check: "<?= get_role_check("upattendance3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "upattendance4", check: "<?= get_role_check("upattendance4", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.xin_month_timesheet_title'); ?>",
							value: "timesheet", check: "<?= (get_role_check("timesheet", $role_resources_ids) || get_role_check("monthly_time", $role_resources_ids)) ? 'checked' : '' ?>"
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.xin_overtime_request'); ?>",
							value: "overtime_req1", check: "<?= get_role_check("overtime_req1", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "overtime_req1", check: "<?= get_role_check("overtime_req1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "overtime_req2", check: "<?= get_role_check("overtime_req2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "overtime_req3", check: "<?= get_role_check("overtime_req3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "overtime_req4", check: "<?= get_role_check("overtime_req4", $role_resources_ids) ?>" }
							]
						}
					]
				},

				// 4. Laporan Kurir
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Laporan Kurir",
					value: "hr_kurir", check: "<?= (get_role_check("hr_kurir", $role_resources_ids) || get_role_check("kurir1", $role_resources_ids)) ? 'checked' : '' ?>",
					items: [
						{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "kurir1", check: "<?= get_role_check("kurir1", $role_resources_ids) ?>" }
					]
				},

				// 5. Laptop Rental
// Laptop Rental
				{
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Laptop Rental",
					value: "rent_plan", check: "<?= get_role_check("rent_plan", $role_resources_ids) ?>",
					id: "lr_0",
					items: [
						// Sub-menu 1: Rent Plan
						{
							id: "lr_sub_rentplan",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Rent Plan (Pengelolaan Sewa)",
							value: "rent_plan", check: "<?= get_role_check("rent_plan", $role_resources_ids) ?>",
							items: [
								{
									id: "lr_1",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "View All (Admin/Staff)",
									value: "rental1", check: "<?= get_role_check("rental1", $role_resources_ids) ?>",
								},
								{
									id: "lr_2",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "View Client (Data Sendiri)",
									value: "rental_client", check: "<?= get_role_check("rental_client", $role_resources_ids) ?>",
								},
								{
									id: "lr_3",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Tambah Rental",
									value: "rental2", check: "<?= get_role_check("rental2", $role_resources_ids) ?>",
								},
								{
									id: "lr_4",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Edit Rental",
									value: "rental3", check: "<?= get_role_check("rental3", $role_resources_ids) ?>",
								},
								{
									id: "lr_5",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Hapus Rental",
									value: "rental4", check: "<?= get_role_check("rental4", $role_resources_ids) ?>",
								},
								{
									id: "lr_6",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Lihat Pendapatan & Deposit (Income)",
									value: "rental_stats", check: "<?= get_role_check("rental_stats", $role_resources_ids) ?>",
								},
								{
									id: "lr_6_laptop",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Lihat Status & Unit Laptop",
									value: "rental_unit_laptop", check: "<?= get_role_check("rental_unit_laptop", $role_resources_ids) ?>",
								},
								{
									id: "lr_6_widget",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Widget Penyewa Selesai <= 5 Hari (Dashboard)",
									value: "rental_expiring_widget", check: "<?= get_role_check("rental_expiring_widget", $role_resources_ids) ?>",
								},
								{
									id: "lr_7",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Tab New Client",
									value: "rental_tab_new", check: "<?= get_role_check("rental_tab_new", $role_resources_ids) ?>",
								},
								{
									id: "lr_8",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Tab Pending",
									value: "rental_tab_pending", check: "<?= get_role_check("rental_tab_pending", $role_resources_ids) ?>",
								},
								{
									id: "lr_9",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Tab Client Masalah",
									value: "rental_tab_masalah", check: "<?= get_role_check("rental_tab_masalah", $role_resources_ids) ?>",
								},
								{
									id: "lr_10",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Tab Old Client (Selesai)",
									value: "rental_tab_completed", check: "<?= get_role_check("rental_tab_completed", $role_resources_ids) ?>",
								},
								{
									id: "lr_11",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Detail: View Dokumen",
									value: "rental_det_dokumen", check: "<?= get_role_check("rental_det_dokumen", $role_resources_ids) ?>",
								},
								{
									id: "lr_12",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Detail: Lihat Invoice",
									value: "rental_det_invoice", check: "<?= get_role_check("rental_det_invoice", $role_resources_ids) ?>",
								},
								{
									id: "lr_13",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Detail: Handover",
									value: "rental_det_handover", check: "<?= get_role_check("rental_det_handover", $role_resources_ids) ?>",
								},
								{
									id: "lr_14",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Detail: Perjanjian Sewa",
									value: "rental_det_perjanjian", check: "<?= get_role_check("rental_det_perjanjian", $role_resources_ids) ?>",
								},
								{
									id: "lr_15",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Detail: Ubah Status Pembayaran",
									value: "rental_det_bayar", check: "<?= get_role_check("rental_det_bayar", $role_resources_ids) ?>",
								},
								{
									id: "lr_16",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Detail: Ubah Status Denda",
									value: "rental_det_denda", check: "<?= get_role_check("rental_det_denda", $role_resources_ids) ?>",
								},
								{
									id: "lr_17",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Detail: Ubah Status Approve",
									value: "rental_det_approve", check: "<?= get_role_check("rental_det_approve", $role_resources_ids) ?>",
								},
								{
									id: "lr_18",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Detail: Ubah Status Rental",
									value: "rental_det_status", check: "<?= get_role_check("rental_det_status", $role_resources_ids) ?>",
								},
								{
									id: "lr_18b",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Detail: Foto Pengembalian",
									value: "rental_det_foto_pengembalian", check: "<?= get_role_check("rental_det_foto_pengembalian", $role_resources_ids) ?>",
								},
							]
						},

						// Sub-menu 2: Manage Clients
						{
							id: "lr_20",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Manage Clients",
							value: "rental_clients", check: "<?= get_role_check("rental_clients", $role_resources_ids) ?>",
						},

						// Sub-menu 3: Pemeriksaan & Checklist
						{
							id: "lr_sub_checklist",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Pemeriksaan & Checklist Laptop",
							value: "rental_checking", check: "<?= (get_role_check("rental_checking", $role_resources_ids) || get_role_check("checklist_templates", $role_resources_ids) || get_role_check("checklist_inspections", $role_resources_ids)) ? 'checked' : '' ?>",
							items: [
								{
									id: "lr_21",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Pengecekan (Checking)",
									value: "rental_checking", check: "<?= get_role_check("rental_checking", $role_resources_ids) ?>",
								},
								{
									id: "lr_21_tpl",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Template Checklist Laptop",
									value: "checklist_templates", check: "<?= get_role_check("checklist_templates", $role_resources_ids) ?>",
								},
								{
									id: "lr_21_insp",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Audit Pemeriksaan Laptop",
									value: "checklist_inspections", check: "<?= get_role_check("checklist_inspections", $role_resources_ids) ?>",
								},
							]
						},

						// Sub-menu 4: Perjanjian & Jaminan
						{
							id: "lr_sub_agreement",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Perjanjian Sewa & Jaminan",
							value: "rental_agreement", check: "<?= (get_role_check("rental_agreement", $role_resources_ids) || get_role_check("rental_guarantees", $role_resources_ids)) ? 'checked' : '' ?>",
							items: [
								{
									id: "lr_22",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Rental Agreement (Perjanjian)",
									value: "rental_agreement", check: "<?= get_role_check("rental_agreement", $role_resources_ids) ?>",
								},
								{
									id: "lr_23",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Guarantees (Jaminan)",
									value: "rental_guarantees", check: "<?= get_role_check("rental_guarantees", $role_resources_ids) ?>",
								},
							]
						},

						// Sub-menu 5: Harga Sewa & Biaya Kirim
						{
							id: "lr_sub_pricing",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Harga Sewa & Ongkir",
							value: "rental_prices", check: "<?= (get_role_check("rental_prices", $role_resources_ids) || get_role_check("rental_shipping", $role_resources_ids)) ? 'checked' : '' ?>",
							items: [
								{
									id: "lr_24",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Harga Sewa (Rental Prices)",
									value: "rental_prices", check: "<?= get_role_check("rental_prices", $role_resources_ids) ?>",
								},
								{
									id: "lr_27",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Biaya Kirim (Shipping Cost)",
									value: "rental_shipping", check: "<?= get_role_check("rental_shipping", $role_resources_ids) ?>",
								},
							]
						},

						// Sub-menu 6: Faktur & Tagihan
						{
							id: "lr_sub_invoices",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Faktur & Tagihan Rental",
							value: "my_invoices", check: "<?= (get_role_check("my_invoices", $role_resources_ids) || get_role_check("rental_invoice_paid", $role_resources_ids) || get_role_check("rental_invoice_unpaid", $role_resources_ids)) ? 'checked' : '' ?>",
							items: [
								{
									id: "lr_19",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Billing Invoice",
									value: "my_invoices", check: "<?= get_role_check("my_invoices", $role_resources_ids) ?>",
								},
								{
									id: "lr_25",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Invoice Paid (Lunas)",
									value: "rental_invoice_paid", check: "<?= get_role_check("rental_invoice_paid", $role_resources_ids) ?>",
								},
								{
									id: "lr_26",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Invoice Unpaid (Belum Lunas)",
									value: "rental_invoice_unpaid", check: "<?= get_role_check("rental_invoice_unpaid", $role_resources_ids) ?>",
								},
							]
						},

						// Sub-menu 7: Ulasan & Sumber Customer
						{
							id: "lr_sub_reviews",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Ulasan & Sumber Customer",
							value: "rental_reviews", check: "<?= (get_role_check("rental_reviews", $role_resources_ids) || get_role_check("rental_sources", $role_resources_ids)) ? 'checked' : '' ?>",
							items: [
								{
									id: "lr_29",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Review Pelanggan",
									value: "rental_reviews", check: "<?= get_role_check("rental_reviews", $role_resources_ids) ?>",
								},
								{
									id: "lr_28",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Pengaturan Sumber Informasi",
									value: "rental_sources", check: "<?= get_role_check("rental_sources", $role_resources_ids) ?>",
								},
							]
						},
					],
				},

				// 6. Inventory Control (Laptop)
//Inventory Control
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Inventory.xin_inventory_control'); ?>",
					add_info: "",
					value: "hr_inventory_control", check: "<?= get_role_check("hr_inventory_control", $role_resources_ids) ?>",
					
					items: [
						// Sub-menu 1: Katalog Produk & Stok
						{
							id: "inv_sub_products",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Produk & Unit Laptop",
							value: "product1", check: "<?= get_role_check("product1", $role_resources_ids) ?>",
							items: [
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Inventory.xin_products'); ?>",
									value: "product1", check: "<?= get_role_check("product1", $role_resources_ids) ?>",
									items: [
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_role_enable'); ?>",
											value: "product1", check: "<?= get_role_check("product1", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_add'); ?>",
											value: "product2", check: "<?= get_role_check("product2", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_edit'); ?>",
											value: "product3", check: "<?= get_role_check("product3", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_delete'); ?>",
											value: "product4", check: "<?= get_role_check("product4", $role_resources_ids) ?>",
										},
									]
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "Unit Laptop",
									value: "laptop_unit1", check: "<?= get_role_check("laptop_unit1", $role_resources_ids) ?>",
									items: [
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_role_enable'); ?>",
											value: "laptop_unit1", check: "<?= get_role_check("laptop_unit1", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_add'); ?>",
											value: "laptop_unit2", check: "<?= get_role_check("laptop_unit2", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_edit'); ?>",
											value: "laptop_unit3", check: "<?= get_role_check("laptop_unit3", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_delete'); ?>",
											value: "laptop_unit4", check: "<?= get_role_check("laptop_unit4", $role_resources_ids) ?>",
										},
									]
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Inventory.xin_product_category'); ?>",
									value: "product_category1", check: "<?= get_role_check("product_category1", $role_resources_ids) ?>",
									items: [
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_role_enable'); ?>",
											value: "product_category1", check: "<?= get_role_check("product_category1", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_add'); ?>",
											value: "product_category2", check: "<?= get_role_check("product_category2", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_edit'); ?>",
											value: "product_category3", check: "<?= get_role_check("product_category3", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_delete'); ?>",
											value: "product_category4", check: "<?= get_role_check("product_category4", $role_resources_ids) ?>",
										},
									]
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Inventory.xin_out_of_stock'); ?>",
									value: "out_of_stock", check: "<?= get_role_check("out_of_stock", $role_resources_ids) ?>",
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Inventory.xin_expired_products'); ?>",
									value: "expired_product", check: "<?= get_role_check("expired_product", $role_resources_ids) ?>",
								},
							]
						},
						// Sub-menu 2: Gudang & Pemasok
						{
							id: "inv_sub_warehouses",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Gudang & Pemasok (Warehouses & Suppliers)",
							value: "warehouse1", check: "<?= get_role_check("warehouse1", $role_resources_ids) ?>",
							items: [
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Inventory.xin_warehouses'); ?>",
									value: "warehouse1", check: "<?= get_role_check("warehouse1", $role_resources_ids) ?>",
									items: [
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_role_enable'); ?>",
											value: "warehouse1", check: "<?= get_role_check("warehouse1", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_add'); ?>",
											value: "warehouse2", check: "<?= get_role_check("warehouse2", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_edit'); ?>",
											value: "warehouse3", check: "<?= get_role_check("warehouse3", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_delete'); ?>",
											value: "warehouse4", check: "<?= get_role_check("warehouse4", $role_resources_ids) ?>",
										}
									]
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Inventory.xin_suppliers'); ?>",
									value: "supplier1", check: "<?= get_role_check("supplier1", $role_resources_ids) ?>",
									items: [
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_role_enable'); ?>",
											value: "supplier1", check: "<?= get_role_check("supplier1", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_add'); ?>",
											value: "supplier2", check: "<?= get_role_check("supplier2", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_edit'); ?>",
											value: "supplier3", check: "<?= get_role_check("supplier3", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_delete'); ?>",
											value: "supplier4", check: "<?= get_role_check("supplier4", $role_resources_ids) ?>",
										},
									]
								},
							]
						},
						// Sub-menu 3: Pembelian (Purchases)
						{
							id: "inv_sub_purchases",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Pembelian (Purchases)",
							value: "purchases1", check: "<?= get_role_check("purchases1", $role_resources_ids) ?>",
							items: [
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Inventory.xin_purchases'); ?>",
									value: "purchases1", check: "<?= get_role_check("purchases1", $role_resources_ids) ?>",
									items: [
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_role_enable'); ?>",
											value: "purchases1", check: "<?= get_role_check("purchases1", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Inventory.xin_new_purchase'); ?>",
											value: "purchases2", check: "<?= get_role_check("purchases2", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Inventory.xin_edit_purchase'); ?>",
											value: "purchases3", check: "<?= get_role_check("purchases3", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_delete'); ?>",
											value: "purchases4", check: "<?= get_role_check("purchases4", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_update_status'); ?>",
											value: "purchases5", check: "<?= get_role_check("purchases5", $role_resources_ids) ?>",
										},
									]
								},
							]
						},
						// Sub-menu 4: Penjualan & Pesanan
						{
							id: "inv_sub_sales",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Penjualan & Pesanan (Sales & Orders)",
							value: "sales_order1", check: "<?= get_role_check("sales_order1", $role_resources_ids) ?>",
							items: [
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Inventory.xin_sales_order'); ?>",
									value: "sales_order1", check: "<?= get_role_check("sales_order1", $role_resources_ids) ?>",
									items: [
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_role_enable'); ?>",
											value: "sales_order1", check: "<?= get_role_check("sales_order1", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Inventory.xin_add_new_order'); ?>",
											value: "sales_order2", check: "<?= get_role_check("sales_order2", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Inventory.xin_edit_order'); ?>",
											value: "sales_order3", check: "<?= get_role_check("sales_order3", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_delete'); ?>",
											value: "sales_order4", check: "<?= get_role_check("sales_order4", $role_resources_ids) ?>",
										},
									]
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Inventory.xin_quote_orders'); ?>",
									value: "quote_order1", check: "<?= get_role_check("quote_order1", $role_resources_ids) ?>",
									items: [
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_role_enable'); ?>",
											value: "quote_order1", check: "<?= get_role_check("quote_order1", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Inventory.xin_add_quote_order'); ?>",
											value: "quote_order2", check: "<?= get_role_check("quote_order2", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Inventory.xin_edit_quote'); ?>",
											value: "quote_order3", check: "<?= get_role_check("quote_order3", $role_resources_ids) ?>",
										},
										{
											id: "",
											class: "<?= $p ?> custom-control-input input-light-primary",
											text: "<?= lang('Main.xin_delete'); ?>",
											value: "quote_order4", check: "<?= get_role_check("quote_order4", $role_resources_ids) ?>",
										},
									]
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Inventory.xin_paid_orders'); ?>",
									value: "paid_orders", check: "<?= get_role_check("paid_orders", $role_resources_ids) ?>",
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Inventory.xin_unpaid_orders'); ?>",
									value: "unpaid_orders", check: "<?= get_role_check("unpaid_orders", $role_resources_ids) ?>",
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Inventory.xin_packed_orders'); ?>",
									value: "packed_orders", check: "<?= get_role_check("packed_orders", $role_resources_ids) ?>",
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Inventory.xin_delivered_orders'); ?>",
									value: "delivered_orders", check: "<?= get_role_check("delivered_orders", $role_resources_ids) ?>",
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Inventory.xin_cancelled_orders'); ?>",
									value: "cancelled_orders", check: "<?= get_role_check("cancelled_orders", $role_resources_ids) ?>",
								},
							]
						},
					]
				},

				// 7. Projects
//Projects
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.projects'); ?>",
					add_info: "",
					
					value: "hr_projects", check: "<?= get_role_check("hr_projects", $role_resources_ids) ?>",
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.projects'); ?>",
							value: "project1", check: "<?= get_role_check("project1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "project1", check: "<?= get_role_check("project1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "project2", check: "<?= get_role_check("project2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "project3", check: "<?= get_role_check("project3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "project4", check: "<?= get_role_check("project4", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_update_status'); ?>",
									value: "project5", check: "<?= get_role_check("project5", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Projects.xin_discussion'); ?>",
									value: "project6", check: "<?= get_role_check("project6", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Projects.xin_bugs'); ?>",
									value: "project7", check: "<?= get_role_check("project7", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Projects.xin_tasks'); ?>",
									value: "project8", check: "<?= get_role_check("project8", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Projects.xin_attach_files'); ?>",
									value: "project9", check: "<?= get_role_check("project9", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Projects.xin_note'); ?>",
									value: "project10", check: "<?= get_role_check("project10", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Dashboard.xin_project_timelogs'); ?>",
									value: "project11", check: "<?= get_role_check("project11", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Projects.view_department'); ?>",
									value: "projects_department", check: "<?= get_role_check("projects_department", $role_resources_ids) ?>",
									
								},
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Projects.xin_projects_calendar'); ?>",
							value: "projects_calendar", check: "<?= get_role_check("projects_calendar", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Projects.xin_projects_kanban_board'); ?>",
							value: "projects_sboard", check: "<?= get_role_check("projects_sboard", $role_resources_ids) ?>",
							
						}
					]
				},

				// 8. Tasks
//Tasks
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.left_tasks'); ?>",
					add_info: "",
					
					value: "hr_tasks", check: "<?= get_role_check("hr_tasks", $role_resources_ids) ?>",
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_tasks'); ?>",
							value: "task1", check: "<?= get_role_check("task1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "task1", check: "<?= get_role_check("task1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "task2", check: "<?= get_role_check("task2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "task3", check: "<?= get_role_check("task3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "task4", check: "<?= get_role_check("task4", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_update_status'); ?>",
									value: "task5", check: "<?= get_role_check("task5", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Projects.xin_discussion'); ?>",
									value: "task6", check: "<?= get_role_check("task6", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Projects.xin_attach_files'); ?>",
									value: "task7", check: "<?= get_role_check("task7", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Projects.xin_note'); ?>",
									value: "task8", check: "<?= get_role_check("task8", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Projects.view_department'); ?>",
									value: "task9", check: "<?= get_role_check("task9", $role_resources_ids) ?>",
									
								}
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.xin_tasks_calendar'); ?>",
							value: "tasks_calendar", check: "<?= get_role_check("tasks_calendar", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.xin_tasks_sboard'); ?>",
							value: "tasks_sboard", check: "<?= get_role_check("tasks_sboard", $role_resources_ids) ?>",
							
						},
					]
				},

				// 9. Payroll & THR
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.left_payroll'); ?> & <?= lang('Thr.xin_thr'); ?>",
					value: "hr_payroll", check: "<?= get_role_check("hr_payroll", $role_resources_ids) ?>",
					items: [
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_payroll'); ?>",
							value: "payroll1", check: "<?= (get_role_check("payroll1", $role_resources_ids) || get_role_check("pay_history", $role_resources_ids)) ? 'checked' : '' ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "payroll1", check: "<?= get_role_check("payroll1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Payroll.xin_generate_payslip'); ?>", value: "payroll2", check: "<?= get_role_check("payroll2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "payroll3", check: "<?= get_role_check("payroll3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "payroll4", check: "<?= get_role_check("payroll4", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Payroll.xin_payment_history'); ?>", value: "pay_history", check: "<?= get_role_check("pay_history", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Thr.xin_thr'); ?>",
							value: "thr1", check: "<?= get_role_check("thr1", $role_resources_ids) ?>"
						}
					]
				},

				// 10. Bonus
//Bonus
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Bonus",
					add_info: "",
					value: "bonus1", check: "<?= get_role_check("bonus1", $role_resources_ids) ?>",
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Bonus Indicators",
							value: "bonus_indicators", check: "<?= get_role_check("bonus_indicators", $role_resources_ids) ?>",
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Monthly Evaluation",
							value: "bonus_monthly", check: "<?= get_role_check("bonus_monthly", $role_resources_ids) ?>",
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Yearly Recap & Payment",
							value: "bonus_yearly", check: "<?= get_role_check("bonus_yearly", $role_resources_ids) ?>",
						},
					]
				},

				// Piutang & Hutang Perusahaan
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Piutang & Hutang Perusahaan",
					value: "hr_hutang", check: "<?= get_role_check("hr_hutang", $role_resources_ids) ?>",
					items: [
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_role_enable'); ?>",
							value: "hutang1", check: "<?= get_role_check("hutang1", $role_resources_ids) ?>",
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_add'); ?>",
							value: "hutang2", check: "<?= get_role_check("hutang2", $role_resources_ids) ?>",
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_edit'); ?>",
							value: "hutang3", check: "<?= get_role_check("hutang3", $role_resources_ids) ?>",
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_delete'); ?>",
							value: "hutang4", check: "<?= get_role_check("hutang4", $role_resources_ids) ?>",
						}
					]
				},

				// 11. Staff Requests (Permintaan Karyawan)
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.dashboard_requests'); ?>",
					value: "core_request", check: "<?= get_role_check("core_request", $role_resources_ids) ?>",
					items: [
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Leave.left_leave_request'); ?>",
							value: "leave1", check: "<?= get_role_check("leave1", $role_resources_ids) ?>"
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.dashboard_expense_claim'); ?>",
							value: "expense1", check: "<?= get_role_check("expense1", $role_resources_ids) ?>"
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_request_loan'); ?>",
							value: "loan1", check: "<?= get_role_check("loan1", $role_resources_ids) ?>"
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.dashboard_travel_request'); ?>",
							value: "travel1", check: "<?= get_role_check("travel1", $role_resources_ids) ?>"
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_advance_salary'); ?>",
							value: "advance_salary1", check: "<?= get_role_check("advance_salary1", $role_resources_ids) ?>"
						}
					]
				},

				// 12. Akses Tambahan Staff
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.left_notif'); ?>",
					value: "notif", check: "<?= get_role_check("notif", $role_resources_ids) ?>"
				},
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.left_login'); ?>",
					value: "user_login", check: "<?= get_role_check("user_login", $role_resources_ids) ?>"
				},
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Quick Access",
					value: "quick_access", check: "<?= get_role_check("quick_access", $role_resources_ids) ?>"
				},
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Pencarian Karyawan (Header)",
					value: "employee_search", check: "<?= get_role_check("employee_search", $role_resources_ids) ?>"
				},
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Kelengkapan Profil / Profile Completeness (Header)",
					value: "profile_completeness", check: "<?= get_role_check("profile_completeness", $role_resources_ids) ?>"
				}
