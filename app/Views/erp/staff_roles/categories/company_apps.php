<?php
$p = $role_class_prefix ?? 'role-checkbox';
?>
				// 1. Report & Accounting (Laporan Keuangan & Akuntansi)
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Report & Accounting",
					value: "hr_report_accounting", check: "<?= get_role_check("hr_report_accounting", $role_resources_ids) ?>",
					items: [
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Profit & Loss (Laba / Rugi)",
							value: "profit_loss1", check: "<?= get_role_check("profit_loss1", $role_resources_ids) ?>"
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Balance Sheet (Neraca)",
							value: "balance_sheet1", check: "<?= get_role_check("balance_sheet1", $role_resources_ids) ?>"
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Cash Flow (Arus Kas)",
							value: "cash_flow1", check: "<?= get_role_check("cash_flow1", $role_resources_ids) ?>"
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Akun Kas & Bank (Accounts)",
							value: "accounts1_cat", check: "<?= get_role_check("accounts1_cat", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "accounts1", check: "<?= get_role_check("accounts1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "accounts2", check: "<?= get_role_check("accounts2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "accounts3", check: "<?= get_role_check("accounts3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "accounts4", check: "<?= get_role_check("accounts4", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Deposit & Penerimaan (Deposits)",
							value: "deposit1_cat", check: "<?= get_role_check("deposit1_cat", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "deposit1", check: "<?= get_role_check("deposit1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "deposit2", check: "<?= get_role_check("deposit2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "deposit3", check: "<?= get_role_check("deposit3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "deposit4", check: "<?= get_role_check("deposit4", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Pengeluaran & Beban (Expenses)",
							value: "expense1_cat", check: "<?= get_role_check("expense1_cat", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "expense1", check: "<?= get_role_check("expense1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "expense2", check: "<?= get_role_check("expense2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "expense3", check: "<?= get_role_check("expense3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "expense4", check: "<?= get_role_check("expense4", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Riwayat Transaksi (Transactions)",
							value: "transaction1", check: "<?= get_role_check("transaction1", $role_resources_ids) ?>"
						}
					]
				},

				// 2. Budget & Expenses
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

				// 3. Personal Finance
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.left_personal_finance'); ?>",
					value: "personal_finance1", check: "<?= get_role_check("personal_finance1", $role_resources_ids) ?>",
					items: [
						{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "personal_finance1", check: "<?= get_role_check("personal_finance1", $role_resources_ids) ?>" },
						{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "personal_finance2", check: "<?= get_role_check("personal_finance2", $role_resources_ids) ?>" },
						{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "personal_finance3", check: "<?= get_role_check("personal_finance3", $role_resources_ids) ?>" },
						{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "personal_finance4", check: "<?= get_role_check("personal_finance4", $role_resources_ids) ?>" }
					]
				},

				// 4. Hutang
//Hutang
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Piutang & Hutang Perusahaan",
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

				// 5. Koperasi (Savings Cooperative)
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

				// 6. Bagi Hasil Investor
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

				// 7. Laptop Rental Invoice
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Laptop Rental Invoice",
					value: "rental_invoice", check: "<?= (get_role_check("rental_invoice_paid", $role_resources_ids) || get_role_check("rental_invoice_unpaid", $role_resources_ids)) ? 'checked' : '' ?>",
					items: [
						{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "Invoice Lunas (Paid Orders)", value: "rental_invoice_paid", check: "<?= get_role_check("rental_invoice_paid", $role_resources_ids) ?>" },
						{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "Invoice Belum Lunas (Unpaid Orders)", value: "rental_invoice_unpaid", check: "<?= get_role_check("rental_invoice_unpaid", $role_resources_ids) ?>" }
					]
				},

				// 8. Personal Invoice
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Personal Invoice",
					value: "invoice1", check: "<?= get_role_check("invoice1", $role_resources_ids) ?>",
					items: [
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Daftar Invoice",
							value: "invoice1", check: "<?= get_role_check("invoice1", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "invoice1", check: "<?= get_role_check("invoice1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "invoice2", check: "<?= get_role_check("invoice2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "invoice3", check: "<?= get_role_check("invoice3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "invoice4", check: "<?= get_role_check("invoice4", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.xin_acc_invoice_payments'); ?>",
							value: "invoice_payments", check: "<?= get_role_check("invoice_payments", $role_resources_ids) ?>"
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.xin_invoice_calendar'); ?>",
							value: "invoice_calendar", check: "<?= get_role_check("invoice_calendar", $role_resources_ids) ?>"
						}
					]
				},

				// 9. Estimates
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.xin_estimates'); ?>",
					value: "estimate2", check: "<?= get_role_check("estimate2", $role_resources_ids) ?>",
					items: [
						{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "estimate2", check: "<?= get_role_check("estimate2", $role_resources_ids) ?>" },
						{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "estimate3", check: "<?= get_role_check("estimate3", $role_resources_ids) ?>" },
						{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "estimate4", check: "<?= get_role_check("estimate4", $role_resources_ids) ?>" },
						{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "estimate5", check: "<?= get_role_check("estimate5", $role_resources_ids) ?>" },
						{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_convert_estimate'); ?>", value: "estimate6", check: "<?= get_role_check("estimate6", $role_resources_ids) ?>" },
						{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_print'); ?>", value: "estimate7", check: "<?= get_role_check("estimate7", $role_resources_ids) ?>" },
						{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_download'); ?>", value: "estimate8", check: "<?= get_role_check("estimate8", $role_resources_ids) ?>" },
						{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Dashboard.xin_acc_calendar'); ?>", value: "estimates_calendar", check: "<?= get_role_check("estimates_calendar", $role_resources_ids) ?>" }
					]
				},

				// 10. Leads
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Leads",
					value: "leads1", check: "<?= get_role_check("leads1", $role_resources_ids) ?>",
					items: [
						{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "leads1", check: "<?= get_role_check("leads1", $role_resources_ids) ?>" },
						{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "leads2", check: "<?= get_role_check("leads2", $role_resources_ids) ?>" },
						{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "leads3", check: "<?= get_role_check("leads3", $role_resources_ids) ?>" },
						{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "leads4", check: "<?= get_role_check("leads4", $role_resources_ids) ?>" },
						{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_convert_to_client'); ?>", value: "leads5", check: "<?= get_role_check("leads5", $role_resources_ids) ?>" }
					]
				},

				// 11. CRM & Penawaran
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.left_crm_offers'); ?>",
					value: "crm_offers", check: "<?= get_role_check("crm_offers", $role_resources_ids) ?>",
					items: [
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_crm_lead'); ?>",
							value: "crm_leads1", check: "<?= (get_role_check("crm_leads1", $role_resources_ids) || get_role_check("hr_crm_leads", $role_resources_ids)) ? 'checked' : '' ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "crm_leads1", check: "<?= get_role_check("crm_leads1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "crm_leads2", check: "<?= get_role_check("crm_leads2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "crm_leads3", check: "<?= get_role_check("crm_leads3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "crm_leads4", check: "<?= get_role_check("crm_leads4", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Template Chat WA",
							value: "crm_chat_templates1", check: "<?= (get_role_check("crm_chat_templates1", $role_resources_ids) || get_role_check("hr_chat_templates", $role_resources_ids)) ? 'checked' : '' ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "crm_chat_templates1", check: "<?= get_role_check("crm_chat_templates1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "crm_chat_templates2", check: "<?= get_role_check("crm_chat_templates2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "crm_chat_templates3", check: "<?= get_role_check("crm_chat_templates3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "crm_chat_templates4", check: "<?= get_role_check("crm_chat_templates4", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Analisis AI Lead Loss",
							value: "crm_ai_analysis1", check: "<?= (get_role_check("crm_ai_analysis1", $role_resources_ids) || get_role_check("hr_crm_ai_analysis", $role_resources_ids)) ? 'checked' : '' ?>"
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "CRM Customer",
							value: "crm_customers1", check: "<?= (get_role_check("crm_customers1", $role_resources_ids) || get_role_check("hr_crm_customers", $role_resources_ids)) ? 'checked' : '' ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "crm_customers1", check: "<?= get_role_check("crm_customers1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "crm_customers2", check: "<?= get_role_check("crm_customers2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "crm_customers3", check: "<?= get_role_check("crm_customers3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "crm_customers4", check: "<?= get_role_check("crm_customers4", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "Competitor Intelligence Map",
							value: "competitor1", check: "<?= (get_role_check("competitor1", $role_resources_ids) || get_role_check("hr_competitor_map", $role_resources_ids)) ? 'checked' : '' ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "competitor1", check: "<?= get_role_check("competitor1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "competitor2", check: "<?= get_role_check("competitor2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "competitor3", check: "<?= get_role_check("competitor3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "competitor4", check: "<?= get_role_check("competitor4", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_offers_tracking'); ?>",
							value: "offers1", check: "<?= (get_role_check("offers1", $role_resources_ids) || get_role_check("hr_offers", $role_resources_ids)) ? 'checked' : '' ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "offers1", check: "<?= get_role_check("offers1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "offers2", check: "<?= get_role_check("offers2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "offers3", check: "<?= get_role_check("offers3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "offers4", check: "<?= get_role_check("offers4", $role_resources_ids) ?>" }
							]
						}
					]
				},

				// 12. Helpdesk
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

				// 13. Recruitment (ATS)
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Recruitment.xin_recruitment_ats'); ?>",
					value: "ats2", check: "<?= get_role_check("ats2", $role_resources_ids) ?>",
					items: [
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Recruitment.xin_jobs'); ?>",
							value: "ats2", check: "<?= get_role_check("ats2", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "ats2", check: "<?= get_role_check("ats2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "ats3", check: "<?= get_role_check("ats3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "ats4", check: "<?= get_role_check("ats4", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "ats5", check: "<?= get_role_check("ats5", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Recruitment.xin_candidates'); ?>",
							value: "candidate", check: "<?= get_role_check("candidate", $role_resources_ids) ?>"
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Recruitment.xin_interviews'); ?>",
							value: "interview", check: "<?= get_role_check("interview", $role_resources_ids) ?>"
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_promotions'); ?>",
							value: "promotion", check: "<?= get_role_check("promotion", $role_resources_ids) ?>"
						}
					]
				},

				// 14. Performance (PMS) / Talent Management
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.left_talent_management'); ?>",
					value: "talent_management", check: "<?= (get_role_check("indicator1", $role_resources_ids) || get_role_check("appraisal1", $role_resources_ids)) ? 'checked' : '' ?>",
					items: [
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_performance_indicator'); ?>",
							value: "indicator1", check: "<?= get_role_check("indicator1", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "indicator1", check: "<?= get_role_check("indicator1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "indicator2", check: "<?= get_role_check("indicator2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "indicator3", check: "<?= get_role_check("indicator3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "indicator4", check: "<?= get_role_check("indicator4", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_performance_appraisal'); ?>",
							value: "appraisal1", check: "<?= get_role_check("appraisal1", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "appraisal1", check: "<?= get_role_check("appraisal1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "appraisal2", check: "<?= get_role_check("appraisal2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "appraisal3", check: "<?= get_role_check("appraisal3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "appraisal4", check: "<?= get_role_check("appraisal4", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Performance.xin_competencies'); ?>",
							value: "competency1", check: "<?= get_role_check("competency1", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "competency1", check: "<?= get_role_check("competency1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "competency2", check: "<?= get_role_check("competency2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "competency3", check: "<?= get_role_check("competency3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "competency4", check: "<?= get_role_check("competency4", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.xin_hr_goal_tracking'); ?>",
							value: "tracking1", check: "<?= get_role_check("tracking1", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "tracking1", check: "<?= get_role_check("tracking1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "tracking2", check: "<?= get_role_check("tracking2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "tracking3", check: "<?= get_role_check("tracking3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "tracking4", check: "<?= get_role_check("tracking4", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.xin_hr_goal_tracking_type'); ?>",
							value: "track_type1", check: "<?= get_role_check("track_type1", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "track_type1", check: "<?= get_role_check("track_type1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "track_type2", check: "<?= get_role_check("track_type2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "track_type3", check: "<?= get_role_check("track_type3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "track_type4", check: "<?= get_role_check("track_type4", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Performance.xin_goals_calendar'); ?>",
							value: "track_calendar", check: "<?= get_role_check("track_calendar", $role_resources_ids) ?>"
						}
					]
				},

				// 15. Training (Pelatihan)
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

				// 16. Disciplinary (Tindakan Disiplin)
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

				// 17. Software Download
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Software",
					value: "software1", check: "<?= (get_role_check("software1", $role_resources_ids) || get_role_check("software2", $role_resources_ids)) ? 'checked' : '' ?>",
					items: [
						{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "Lihat Software", value: "software1", check: "<?= get_role_check("software1", $role_resources_ids) ?>" },
						{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "Kelola Software (Tambah/Edit/Hapus)", value: "software2", check: "<?= get_role_check("software2", $role_resources_ids) ?>" }
					]
				},

				// 18. Notes
// Notes
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Notes",
					value: "notes", check: "<?= get_role_check("notes", $role_resources_ids) ?>",
				},

				// 19. Reminders
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Pengingat (Reminder)",
					value: "reminders", check: "<?= get_role_check("reminders", $role_resources_ids) ?>"
				},

				// 20. Mind Map
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.left_mindmap'); ?>",
					value: "mindmap", check: "<?= (get_role_check("mindmap", $role_resources_ids) || get_role_check("mindmap_view", $role_resources_ids)) ? 'checked' : '' ?>",
					items: [
						{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "Lihat Mind Map", value: "mindmap_view", check: "<?= get_role_check("mindmap_view", $role_resources_ids) ?>" },
						{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "Buat Mind Map Baru", value: "mindmap_add", check: "<?= get_role_check("mindmap_add", $role_resources_ids) ?>" },
						{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "Edit Mind Map", value: "mindmap_edit", check: "<?= get_role_check("mindmap_edit", $role_resources_ids) ?>" },
						{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "Hapus Mind Map", value: "mindmap_delete", check: "<?= get_role_check("mindmap_delete", $role_resources_ids) ?>" }
					]
				},

				// 21. AI Bots
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.left_ai_bots'); ?>",
					value: "ai_bots", check: "<?= (get_role_check("ai_bots", $role_resources_ids) || get_role_check("ai_assistant", $role_resources_ids)) ? 'checked' : '' ?>",
					items: [
						{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Dashboard.left_ai_assistant'); ?>", value: "ai_assistant", check: "<?= get_role_check("ai_assistant", $role_resources_ids) ?>" },
						{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Dashboard.left_whatsapp_bot'); ?>", value: "whatsapp_bot", check: "<?= get_role_check("whatsapp_bot", $role_resources_ids) ?>" },
						{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Dashboard.left_broadcast_wa'); ?>", value: "broadcast_wa", check: "<?= get_role_check("broadcast_wa", $role_resources_ids) ?>" }
					]
				},

				// 22. QuickSend
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.left_quicksend'); ?>",
					value: "quicksend", check: "<?= (get_role_check("quicksend", $role_resources_ids) || get_role_check("quicksend_manage", $role_resources_ids)) ? 'checked' : '' ?>",
					items: [
						{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "Kelola Kontak & Item", value: "quicksend_manage", check: "<?= get_role_check("quicksend_manage", $role_resources_ids) ?>" }
					]
				},

				// 23. Intercom Rumah
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "<?= lang('Dashboard.left_intercom'); ?>",
					value: "intercom_rumah", check: "<?= get_role_check("intercom_rumah", $role_resources_ids) ?>"
				},

				// 24. Subscription (Masa Aktif Langganan)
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

				// 25. Bugs Management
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

				// 26. Telemetri & Log Sistem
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

				// 27. Manajemen Dokumen & Event Kantor
				{
					id: "",
					class: "<?= $p ?> custom-control-input input-light-primary",
					text: "Manajemen Dokumen & Event",
					value: "office_management", check: "<?= get_role_check("office_management", $role_resources_ids) ?>",
					items: [
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Employees.xin_general_documents'); ?>",
							value: "file1", check: "<?= get_role_check("file1", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "file1", check: "<?= get_role_check("file1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "file2", check: "<?= get_role_check("file2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "file4", check: "<?= get_role_check("file4", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Employees.xin_official_documents'); ?>",
							value: "officialfile1", check: "<?= get_role_check("officialfile1", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "officialfile1", check: "<?= get_role_check("officialfile1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "officialfile2", check: "<?= get_role_check("officialfile2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "officialfile4", check: "<?= get_role_check("officialfile4", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.xin_conference_room_booking'); ?>",
							value: "conference1", check: "<?= get_role_check("conference1", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "conference1", check: "<?= get_role_check("conference1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "conference2", check: "<?= get_role_check("conference2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "conference3", check: "<?= get_role_check("conference3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "conference4", check: "<?= get_role_check("conference4", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Dashboard.xin_acc_calendar'); ?>", value: "conference_calendar", check: "<?= get_role_check("conference_calendar", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.left_holidays'); ?>",
							value: "holiday1", check: "<?= get_role_check("holiday1", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "holiday1", check: "<?= get_role_check("holiday1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "holiday2", check: "<?= get_role_check("holiday2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "holiday3", check: "<?= get_role_check("holiday3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "holiday4", check: "<?= get_role_check("holiday4", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Dashboard.xin_acc_calendar'); ?>", value: "holidays_calendar", check: "<?= get_role_check("holidays_calendar", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.xin_visitor_book'); ?>",
							value: "visitor1", check: "<?= get_role_check("visitor1", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "visitor1", check: "<?= get_role_check("visitor1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "visitor2", check: "<?= get_role_check("visitor2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "visitor3", check: "<?= get_role_check("visitor3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "visitor4", check: "<?= get_role_check("visitor4", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.xin_hr_events'); ?>",
							value: "hr_event1", check: "<?= get_role_check("hr_event1", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "hr_event1", check: "<?= get_role_check("hr_event1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_add'); ?>", value: "event2", check: "<?= get_role_check("event2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_edit'); ?>", value: "event3", check: "<?= get_role_check("event3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_delete'); ?>", value: "event4", check: "<?= get_role_check("event4", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Dashboard.xin_acc_calendar'); ?>", value: "events_calendar", check: "<?= get_role_check("events_calendar", $role_resources_ids) ?>" }
							]
						},
						{
							id: "",
							class: "<?= $p ?> custom-control-input input-light-primary",
							text: "<?= lang('Dashboard.xin_system_reports'); ?>",
							value: "report1", check: "<?= get_role_check("report1", $role_resources_ids) ?>",
							items: [
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Main.xin_role_enable'); ?>", value: "report1", check: "<?= get_role_check("report1", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Reports.xin_user_roles_report'); ?>", value: "report2", check: "<?= get_role_check("report2", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Reports.xin_employee_exit_report'); ?>", value: "report3", check: "<?= get_role_check("report3", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Reports.xin_attendance_report'); ?>", value: "report4", check: "<?= get_role_check("report4", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Reports.xin_training_report'); ?>", value: "report5", check: "<?= get_role_check("report5", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Reports.xin_payslip_report'); ?>", value: "report6", check: "<?= get_role_check("report6", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Reports.xin_expense_report'); ?>", value: "report7", check: "<?= get_role_check("report7", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Reports.xin_income_report'); ?>", value: "report8", check: "<?= get_role_check("report8", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Reports.xin_task_report'); ?>", value: "report9", check: "<?= get_role_check("report9", $role_resources_ids) ?>" },
								{ id: "", class: "<?= $p ?> custom-control-input input-light-primary", text: "<?= lang('Reports.xin_project_report'); ?>", value: "report10", check: "<?= get_role_check("report10", $role_resources_ids) ?>" }
							]
						}
					]
				}
