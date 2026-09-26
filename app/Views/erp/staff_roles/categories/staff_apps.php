<?php
$p = $role_class_prefix ?? 'role-checkbox';
?>
				// Notif
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.left_notif'); ?>",
					value: "notif", check: "<?= get_role_check("notif", $role_resources_ids) ?>",
					
				},
				// Coin
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.left_coin'); ?>",
					value: "coin", check: "<?= get_role_check("coin", $role_resources_ids) ?>",
					
				},
				// User_login
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.left_login'); ?>",
					value: "user_login", check: "<?= get_role_check("user_login", $role_resources_ids) ?>",
					
				},
				// Quick Access
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Quick Access",
					value: "quick_access", check: "<?= get_role_check("quick_access", $role_resources_ids) ?>",
				},
				// Pencarian Karyawan (Header)
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Pencarian Karyawan (Header)",
					value: "employee_search", check: "<?= get_role_check("employee_search", $role_resources_ids) ?>",
				},
				// Kelengkapan Profil (Header)
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Kelengkapan Profil / Profile Completeness (Header)",
					value: "profile_completeness", check: "<?= get_role_check("profile_completeness", $role_resources_ids) ?>",
				},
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
				// Simpanan Koperasi
				{
					id: "kp_0",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Simpanan Koperasi",
					value: "koperasi", check: "<?= get_role_check("koperasi", $role_resources_ids) ?>",
					
					items: [
						{
							id: "kp_1",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "View Module",
							value: "koperasi1", check: "<?= get_role_check("koperasi1", $role_resources_ids) ?>",
							
						},
						{
							id: "kp_2",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "View",
							value: "koperasi2", check: "<?= get_role_check("koperasi2", $role_resources_ids) ?>",
							
						},
						{
							id: "kp_3",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Action",
							value: "koperasi3", check: "<?= get_role_check("koperasi3", $role_resources_ids) ?>",
							
						},
					]
				},
				//Bagi Hasil Investor
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.left_bagi_hasil_investor'); ?>",
					add_info: "",
					
					value: "hr_bagihasil", check: "<?= get_role_check("hr_bagihasil", $role_resources_ids) ?>",
					items: [{
						id: "",
						class: "<?= $p ?> custom-control-input input-light-primary",
						text: "<?= lang('Main.xin_role_enable'); ?>",
						value: "bagihasil1", check: "<?= get_role_check("bagihasil1", $role_resources_ids) ?>",
						
					},
					{
						id: "",
						class: "<?= $p ?> custom-control-input input-light-primary",
						text: "<?= lang('Main.xin_add'); ?> / <?= lang('Main.xin_edit'); ?> / <?= lang('Dashboard.left_catat_modal'); ?>",
						value: "bagihasil2", check: "<?= get_role_check("bagihasil2", $role_resources_ids) ?>",
						
					},
					{
						id: "",
						class: "<?= $p ?> custom-control-input input-light-primary",
						text: "<?= lang('Dashboard.left_tutup_periode'); ?>",
						value: "bagihasil3", check: "<?= get_role_check("bagihasil3", $role_resources_ids) ?>",
						
					},
					{
						id: "",
						class: "<?= $p ?> custom-control-input input-light-primary",
						text: "<?= lang('Main.xin_delete'); ?>",
						value: "bagihasil4", check: "<?= get_role_check("bagihasil4", $role_resources_ids) ?>",
						
					},
					]
				},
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
				//Bugs
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Bugs.xin_bugs'); ?>",
					add_info: "",
					
					value: "hr_bugs", check: "<?= get_role_check("hr_bugs", $role_resources_ids) ?>",
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_role_enable'); ?>",
							value: "bug1", check: "<?= get_role_check("bug1", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_add'); ?>",
							value: "bug2", check: "<?= get_role_check("bug2", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_edit'); ?>",
							value: "bug3", check: "<?= get_role_check("bug3", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_delete'); ?>",
							value: "bug4", check: "<?= get_role_check("bug4", $role_resources_ids) ?>",
							
						},
					]
				},
				//Report & Accounting
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Report & Accounting",
					add_info: "",
					value: "hr_report_accounting", check: "<?= get_role_check("hr_report_accounting", $role_resources_ids) ?>",
					items: [
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Profit & Loss (Laba / Rugi)",
							value: "profit_loss1", check: "<?= get_role_check("profit_loss1", $role_resources_ids) ?>",
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Balance Sheet (Neraca)",
							value: "balance_sheet1", check: "<?= get_role_check("balance_sheet1", $role_resources_ids) ?>",
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Cash Flow (Arus Kas)",
							value: "cash_flow1", check: "<?= get_role_check("cash_flow1", $role_resources_ids) ?>",
						},
					]
				},
				//Masa Aktif Langganan
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Subscription",
					add_info: "",
					
					value: "hr_subscriptions", check: "<?= get_role_check("hr_subscriptions", $role_resources_ids) ?>",
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_role_enable'); ?>",
							value: "subscription1", check: "<?= get_role_check("subscription1", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_add'); ?>",
							value: "subscription2", check: "<?= get_role_check("subscription2", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_edit'); ?>",
							value: "subscription3", check: "<?= get_role_check("subscription3", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_delete'); ?>",
							value: "subscription4", check: "<?= get_role_check("subscription4", $role_resources_ids) ?>",
							
						},
					]
				},
				//Hutang
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Hutang",
					add_info: "",
					
					value: "hr_hutang", check: "<?= get_role_check("hr_hutang", $role_resources_ids) ?>",
					items: [{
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
							
						},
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
				//Budget & Expenses
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Budget & Expenses",
					add_info: "",
					
					value: "hr_budget_expense", check: "<?= get_role_check("hr_budget_expense", $role_resources_ids) ?>",
					items: [
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Dashboard Enable",
							value: "bgt_dash", check: "<?= get_role_check("bgt_dash", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Budgets View",
							value: "bgt1", check: "<?= get_role_check("bgt1", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Budgets Add",
							value: "bgt2", check: "<?= get_role_check("bgt2", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Budgets Edit",
							value: "bgt3", check: "<?= get_role_check("bgt3", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Budgets Delete",
							value: "bgt4", check: "<?= get_role_check("bgt4", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Expenses View",
							value: "exp1", check: "<?= get_role_check("exp1", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Expenses Add",
							value: "exp2", check: "<?= get_role_check("exp2", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Expenses Edit",
							value: "exp3", check: "<?= get_role_check("exp3", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Expenses Delete",
							value: "exp4", check: "<?= get_role_check("exp4", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Expense Approvals",
							value: "exp_app", check: "<?= get_role_check("exp_app", $role_resources_ids) ?>",
							
						},
					]
				},
				//Payroll
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.left_payroll'); ?>",
					add_info: "",
					
					value: "hr_payroll", check: "<?= get_role_check("hr_payroll", $role_resources_ids) ?>",
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Payroll.xin_setup_payroll'); ?>",
							value: "pay1", check: "<?= get_role_check("pay1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_payroll_list'); ?>",
									value: "pay1", check: "<?= get_role_check("pay1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_generate_payslip'); ?>",
									value: "pay2", check: "<?= get_role_check("pay2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "pay3", check: "<?= get_role_check("pay3", $role_resources_ids) ?>",
									
								},
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.xin_payslip_history'); ?>",
							value: "pay_history", check: "<?= get_role_check("pay_history", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_advance_salary'); ?>",
							value: "hradvance_salary", check: "<?= get_role_check("hradvance_salary", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "advance_salary1", check: "<?= get_role_check("advance_salary1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_request_advance_salary'); ?>",
									value: "advance_salary2", check: "<?= get_role_check("advance_salary2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "advance_salary3", check: "<?= get_role_check("advance_salary3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "advance_salary4", check: "<?= get_role_check("advance_salary4", $role_resources_ids) ?>",
									
								},
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_loan'); ?>",
							value: "hrloan", check: "<?= get_role_check("hrloan", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "loan1", check: "<?= get_role_check("loan1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_request_advance_salary'); ?>",
									value: "loan2", check: "<?= get_role_check("loan2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "loan3", check: "<?= get_role_check("loan3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "loan4", check: "<?= get_role_check("loan4", $role_resources_ids) ?>",
									
								},
							]
						},
					]
				},
				//THR
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Thr.xin_thr'); ?>",
					add_info: "",
					
					value: "thr1", check: "<?= get_role_check("thr1", $role_resources_ids) ?>",
				},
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

				//Helpdesk
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.dashboard_helpdesk'); ?>",
					value: "hr_helpdesk", check: "<?= get_role_check("hr_helpdesk", $role_resources_ids) ?>",
					
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_role_enable'); ?>",
							value: "helpdesk1", check: "<?= get_role_check("helpdesk1", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_create_ticket'); ?>",
							value: "helpdesk2", check: "<?= get_role_check("helpdesk2", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_edit'); ?>",
							value: "helpdesk3", check: "<?= get_role_check("helpdesk3", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_view_ticket'); ?>",
							value: "helpdesk4", check: "<?= get_role_check("helpdesk4", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_delete'); ?>",
							value: "helpdesk5", check: "<?= get_role_check("helpdesk5", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_update_status'); ?>",
							value: "helpdesk6", check: "<?= get_role_check("helpdesk6", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Projects.xin_attach_files'); ?>",
							value: "helpdesk7", check: "<?= get_role_check("helpdesk7", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Projects.xin_note'); ?>",
							value: "helpdesk8", check: "<?= get_role_check("helpdesk8", $role_resources_ids) ?>",
							
						}
					]
				},
				//Training Sessions
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.left_training'); ?>",
					add_info: "",
					
					value: "hr_training", check: "<?= get_role_check("hr_training", $role_resources_ids) ?>",
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_training'); ?>",
							value: "training1", check: "<?= get_role_check("training1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "training2", check: "<?= get_role_check("training2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "training3", check: "<?= get_role_check("training3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "training4", check: "<?= get_role_check("training4", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "training6", check: "<?= get_role_check("training6", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Projects.xin_note'); ?>",
									value: "training5", check: "<?= get_role_check("training5", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_update_status'); ?>",
									value: "training7", check: "<?= get_role_check("training7", $role_resources_ids) ?>",
									
								},
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_trainers'); ?>",
							value: "trainer1", check: "<?= get_role_check("trainer1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "trainer1", check: "<?= get_role_check("trainer1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "trainer2", check: "<?= get_role_check("trainer2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "trainer3", check: "<?= get_role_check("trainer3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "trainer4", check: "<?= get_role_check("trainer4", $role_resources_ids) ?>",
									
								},
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_training_skills'); ?>",
							value: "training_skill1", check: "<?= get_role_check("training_skill1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "training_skill1", check: "<?= get_role_check("training_skill1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "training_skill2", check: "<?= get_role_check("training_skill2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "training_skill3", check: "<?= get_role_check("training_skill3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "training_skill4", check: "<?= get_role_check("training_skill4", $role_resources_ids) ?>",
									
								},
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_training_calendar'); ?>",
							value: "training_calendar", check: "<?= get_role_check("training_calendar", $role_resources_ids) ?>",
							
						},
					]
				},
				//Assets
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.xin_assets'); ?>",
					add_info: "",
					value: "hr_assets", check: "<?= get_role_check("hr_assets", $role_resources_ids) ?>",
					
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.xin_assets'); ?>",
							value: "asset1", check: "<?= get_role_check("asset1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "asset1", check: "<?= get_role_check("asset1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "asset2", check: "<?= get_role_check("asset2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "asset3", check: "<?= get_role_check("asset3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "asset4", check: "<?= get_role_check("asset4", $role_resources_ids) ?>",
									
								},
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.xin_category'); ?>",
							value: "asset_cat1", check: "<?= get_role_check("asset_cat1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "asset_cat1", check: "<?= get_role_check("asset_cat1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "asset_cat2", check: "<?= get_role_check("asset_cat2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "asset_cat3", check: "<?= get_role_check("asset_cat3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "asset_cat4", check: "<?= get_role_check("asset_cat4", $role_resources_ids) ?>",
									
								}
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Asset.xin_brands'); ?>",
							value: "asset_brand1", check: "<?= get_role_check("asset_brand1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "asset_brand1", check: "<?= get_role_check("asset_brand1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "asset_brand2", check: "<?= get_role_check("asset_brand2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "asset_brand3", check: "<?= get_role_check("asset_brand3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "asset_brand4", check: "<?= get_role_check("asset_brand4", $role_resources_ids) ?>",
									
								}
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Employees.xin_borrowing_goods'); ?>",
							value: "asset_borrow1", check: "<?= get_role_check("asset_borrow1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "asset_borrow1", check: "<?= get_role_check("asset_borrow1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "asset_borrow2", check: "<?= get_role_check("asset_borrow2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "asset_borrow3", check: "<?= get_role_check("asset_borrow3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "asset_borrow4", check: "<?= get_role_check("asset_borrow4", $role_resources_ids) ?>",
									
								}
							]
						},
					]
				},
				//Awards
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.left_awards'); ?>",
					add_info: "",
					value: "hr_awards", check: "<?= get_role_check("hr_awards", $role_resources_ids) ?>",
					
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_awards'); ?>",
							value: "award1", check: "<?= get_role_check("award1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "award1", check: "<?= get_role_check("award1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "award2", check: "<?= get_role_check("award2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "award3", check: "<?= get_role_check("award3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "award4", check: "<?= get_role_check("award4", $role_resources_ids) ?>",
									
								},
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Employees.xin_award_type'); ?>",
							value: "award_type1", check: "<?= get_role_check("award_type1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "award_type1", check: "<?= get_role_check("award_type1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "award_type2", check: "<?= get_role_check("award_type2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "award_type3", check: "<?= get_role_check("award_type3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "award_type4", check: "<?= get_role_check("award_type4", $role_resources_ids) ?>",
									
								}
							]
						},
					]
				},
				//Travel
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.left_travels'); ?>",
					add_info: "",
					
					value: "hr_travel", check: "<?= get_role_check("hr_travel", $role_resources_ids) ?>",
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_travels'); ?>",
							value: "travel1", check: "<?= get_role_check("travel1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "travel1", check: "<?= get_role_check("travel1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "travel2", check: "<?= get_role_check("travel2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "travel3", check: "<?= get_role_check("travel3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "travel4", check: "<?= get_role_check("travel4", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_update_status'); ?>",
									value: "travel5", check: "<?= get_role_check("travel5", $role_resources_ids) ?>",
									
								},
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Employees.xin_arragement_type'); ?>",
							value: "travel_type1", check: "<?= get_role_check("travel_type1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "travel_type1", check: "<?= get_role_check("travel_type1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "travel_type2", check: "<?= get_role_check("travel_type2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "travel_type3", check: "<?= get_role_check("travel_type3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "travel_type4", check: "<?= get_role_check("travel_type4", $role_resources_ids) ?>",
									
								}
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Employees.xin_travel_calendar'); ?>",
							
							value: "travel_calendar", check: "<?= get_role_check("travel_calendar", $role_resources_ids) ?>",
						},
					]
				},
				//Manage Leave
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Pengajuan & Sisa Cuti",
					add_info: "",
					
					value: "hr_leave", check: "<?= get_role_check("hr_leave", $role_resources_ids) ?>",
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Pengajuan & Sisa Cuti",
							value: "leave1", check: "<?= get_role_check("leave1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "leave2", check: "<?= get_role_check("leave2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "leave3", check: "<?= get_role_check("leave3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "leave4", check: "<?= get_role_check("leave4", $role_resources_ids) ?>",
									
								},

								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "leave6", check: "<?= get_role_check("leave6", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_update_status'); ?>",
									value: "leave7", check: "<?= get_role_check("leave7", $role_resources_ids) ?>",
									
								}
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Leave.xin_leave_calendar'); ?>",
							value: "leave_calendar", check: "<?= get_role_check("leave_calendar", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Leave.xin_leave_type'); ?>",
							value: "leave_type1", check: "<?= get_role_check("leave_type1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "leave_type1", check: "<?= get_role_check("leave_type1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "leave_type2", check: "<?= get_role_check("leave_type2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "leave_type3", check: "<?= get_role_check("leave_type3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "leave_type4", check: "<?= get_role_check("leave_type4", $role_resources_ids) ?>",
									
								},
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Kebijakan Cuti",
							value: "leave_policy1", check: "<?= get_role_check("leave_policy1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "leave_policy1", check: "<?= get_role_check("leave_policy1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "leave_policy2", check: "<?= get_role_check("leave_policy2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "leave_policy3", check: "<?= get_role_check("leave_policy3", $role_resources_ids) ?>",
									
								},
							]
						},
					]
				},
				// Overtime Request
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.xin_overtime_request'); ?>",
					value: "overtime_req1", check: "<?= get_role_check("overtime_req1", $role_resources_ids) ?>",
					
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_role_enable'); ?>",
							value: "overtime_req1", check: "<?= get_role_check("overtime_req1", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_add'); ?>",
							value: "overtime_req2", check: "<?= get_role_check("overtime_req2", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_edit'); ?>",
							value: "overtime_req3", check: "<?= get_role_check("overtime_req3", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_delete'); ?>",
							value: "overtime_req4", check: "<?= get_role_check("overtime_req4", $role_resources_ids) ?>",
							
						},
					]
				},
				//Complaints
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.left_complaints'); ?>",
					value: "hr_complaints", check: "<?= get_role_check("hr_complaints", $role_resources_ids) ?>",
					
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_role_enable'); ?>",
							value: "complaint1", check: "<?= get_role_check("complaint1", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_add'); ?>",
							value: "complaint2", check: "<?= get_role_check("complaint2", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_edit'); ?>",
							value: "complaint3", check: "<?= get_role_check("complaint3", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_delete'); ?>",
							value: "complaint4", check: "<?= get_role_check("complaint4", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "View Status Field", // The label you want
							value: "creative_status", check: "<?= get_role_check("creative_status", $role_resources_ids) ?>", // This matches the key in Roles.php
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Widget Ide Kreatif (Dashboard)",
							value: "creative_ideas_widget", check: "<?= get_role_check("creative_ideas_widget", $role_resources_ids) ?>",
							
						},
					]
				},
				//Resignations
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.left_resignations'); ?>",
					value: "hr_resignations", check: "<?= get_role_check("hr_resignations", $role_resources_ids) ?>",
					
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_role_enable'); ?>",
							value: "resignation1", check: "<?= get_role_check("resignation1", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_add'); ?>",
							value: "resignation2", check: "<?= get_role_check("resignation2", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_edit'); ?>",
							value: "resignation3", check: "<?= get_role_check("resignation3", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_delete'); ?>",
							value: "resignation4", check: "<?= get_role_check("resignation4", $role_resources_ids) ?>",
							
						},
					]
				},
				//Disciplinary Cases 
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.left_warnings'); ?>",
					add_info: "",
					
					value: "hr_disciplinary", check: "<?= get_role_check("hr_disciplinary", $role_resources_ids) ?>",
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_warnings'); ?>",
							value: "disciplinary1", check: "<?= get_role_check("disciplinary1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "disciplinary1", check: "<?= get_role_check("disciplinary1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "disciplinary2", check: "<?= get_role_check("disciplinary2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "disciplinary3", check: "<?= get_role_check("disciplinary3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "disciplinary5", check: "<?= get_role_check("disciplinary5", $role_resources_ids) ?>",
									
								}
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Employees.xin_case_type'); ?>",
							value: "case_type1", check: "<?= get_role_check("case_type1", $role_resources_ids) ?>",
							
							items: [{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_role_enable'); ?>",
									value: "case_type1", check: "<?= get_role_check("case_type1", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "case_type2", check: "<?= get_role_check("case_type2", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_edit'); ?>",
									value: "case_type3", check: "<?= get_role_check("case_type3", $role_resources_ids) ?>",
									
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "case_type4", check: "<?= get_role_check("case_type4", $role_resources_ids) ?>",
									
								},
							]
						},
					]
				},
				//Transfers 
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.left_transfers'); ?>",
					value: "hr_transfers", check: "<?= get_role_check("hr_transfers", $role_resources_ids) ?>",
					
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_role_enable'); ?>",
							value: "transfers1", check: "<?= get_role_check("transfers1", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_add'); ?>",
							value: "transfers2", check: "<?= get_role_check("transfers2", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_edit'); ?>",
							value: "transfers3", check: "<?= get_role_check("transfers3", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_delete'); ?>",
							value: "transfers4", check: "<?= get_role_check("transfers4", $role_resources_ids) ?>",
							
						},
					]
				},
				//Settings 
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Main.left_settings'); ?>",
					value: "hr_settings", check: "<?= get_role_check("hr_settings", $role_resources_ids) ?>",
					
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.left_settings'); ?>",
							value: "settings1", check: "<?= get_role_check("settings1", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.left_constants'); ?>",
							value: "settings2", check: "<?= get_role_check("settings2", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.left_email_templates'); ?>",
							value: "settings3", check: "<?= get_role_check("settings3", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_multi_language'); ?>",
							value: "settings4", check: "<?= get_role_check("settings4", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.header_db_log'); ?>",
							value: "settings5", check: "<?= get_role_check("settings5", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_currency_converter'); ?>",
							value: "settings6", check: "<?= get_role_check("settings6", $role_resources_ids) ?>",
							
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Main.xin_sms_templates'); ?>",
							value: "settings7", check: "<?= get_role_check("settings7", $role_resources_ids) ?>",
							
						},
					]
				},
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
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Main.xin_custom_fields'); ?>",
					value: "custom_fields", check: "<?= get_role_check("custom_fields", $role_resources_ids) ?>",
					
				},
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Inventory.xin_inventory_aja'); ?>",
					value: "inventory", check: "<?= get_role_check("inventory", $role_resources_ids) ?>",
					
					items: [{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Inventory.xin_warehouses') ?>",
							value: "inv_warehouse", check: "<?= get_role_check("inv_warehouse", $role_resources_ids) ?>",
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Inventory.xin_products_aja') ?>",
							value: "inv_products", check: "<?= get_role_check("inv_products", $role_resources_ids) ?>",
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Inventory.xin_suppliers') ?>",
							value: "inv_suppliers", check: "<?= get_role_check("inv_suppliers", $role_resources_ids) ?>",
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Inventory.xin_purchases') ?>",
							value: "inv_purchases", check: "<?= get_role_check("inv_purchases", $role_resources_ids) ?>",
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Inventory.xin_sales_order') ?>",
							value: "inv_salesorder", check: "<?= get_role_check("inv_salesorder", $role_resources_ids) ?>",
						},
					]
				},
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.dashboard_profile_complete') ?>",
					value: "profile_completeness", check: "<?= get_role_check("profile_completeness", $role_resources_ids) ?>",
				},
				//Telemetri & Log Menu
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.left_telemetry_logs') ?>",
					value: "telemetry_logs_enable", check: "<?= get_role_check("web_tracking1", $role_resources_ids) || get_role_check("mobile_app4", $role_resources_ids) || get_role_check("mobile_app1", $role_resources_ids) || get_role_check("bug5", $role_resources_ids) ? 'checked' : '' ?>",
					
					items: [
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_web_tracking') ?>",
							value: "web_tracking1", check: "<?= get_role_check("web_tracking1", $role_resources_ids) ?>",
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_mobile_tracking') ?>",
							value: "mobile_app4", check: "<?= get_role_check("mobile_app4", $role_resources_ids) ?>",
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_mobile_versions') ?>",
							value: "mobile_app1", check: "<?= get_role_check("mobile_app1", $role_resources_ids) ?>",
							items: [
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_add'); ?>",
									value: "mobile_app2", check: "<?= get_role_check("mobile_app2", $role_resources_ids) ?>",
								},
								{
									id: "",
									class: "<?= $p ?> custom-control-input input-light-primary",
									text: "<?= lang('Main.xin_delete'); ?>",
									value: "mobile_app3", check: "<?= get_role_check("mobile_app3", $role_resources_ids) ?>",
								}
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "System Logs",
							value: "bug5", check: "<?= get_role_check("bug5", $role_resources_ids) ?>",
						}
					]
				},
				// Notes
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Notes",
					value: "notes", check: "<?= get_role_check("notes", $role_resources_ids) ?>",
				}

