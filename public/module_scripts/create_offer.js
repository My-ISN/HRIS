// Helper to parse localized / Indonesian number strings (e.g. "500.000", "1.500.000", "500000")
function parseMoney(val) {
	if (typeof val === 'number') return isNaN(val) ? 0 : val;
	if (!val) return 0;
	var str = val.toString().trim();
	if (!str) return 0;

	// If string contains both dots and commas, determine which is decimal
	// Indonesian format: 1.500.000,00 -> remove dots, replace comma with dot
	if (str.indexOf('.') !== -1 && str.indexOf(',') !== -1) {
		str = str.replace(/\./g, '').replace(',', '.');
	} else if (str.indexOf('.') !== -1) {
		// e.g. "500.000" or "1.500.000" -> thousands separator in IDR
		str = str.replace(/\./g, '');
	} else if (str.indexOf(',') !== -1) {
		// e.g. "500,000" -> thousands separator
		str = str.replace(/,/g, '');
	}

	var num = parseFloat(str);
	return isNaN(num) ? 0 : num;
}

// Helper to format number to Indonesian Rupiah standard format (e.g. 500000 -> "500.000")
function formatRupiah(num) {
	var n = Math.round(num);
	return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}

function update_total() { 
	var sub_total = 0;
	
	// calculate subtotal from all items
	$('.item-row').each(function() {
		var row = $(this);
		var qty = parseMoney(row.find('.qty_hrs').val()) || 0;
		var unit_price = parseMoney(row.find('.unit_price').val()) || 0;
		var item_sub = qty * unit_price;
		row.find('.sub-total-item').val(formatRupiah(item_sub));
		sub_total += item_sub;
	});

	// calculate discount
	var discount_figure = parseMoney($('.discount_figure').val()) || 0;
	var discount_type = $('.discount_type').val();
	var discount_amount = 0;
	if (discount_type == '1') { // Fixed Rp
		discount_amount = discount_figure;
		if (discount_amount > sub_total) {
			discount_amount = sub_total;
			$('.discount_figure').val(formatRupiah(sub_total));
		}
	} else { // Percentage %
		discount_amount = (sub_total / 100) * discount_figure;
	}
	$('.discount_amount').val(formatRupiah(discount_amount));

	// calculate tax (PPN)
	var tax_rate_val = parseFloat($(".tax_type").val()) || 0;
	var base_amount = sub_total - discount_amount;
	if (base_amount < 0) {
		base_amount = 0;
	}
	var tax_amount = Math.round((base_amount / 100) * tax_rate_val);
	$('.tax_rate').val(formatRupiah(tax_amount));

	// grand total
	var grand_total = base_amount + tax_amount;
	
	$('.sub_total').html(formatRupiah(sub_total));
	$('.items-sub-total').val(sub_total);
	$('.fgrand_total').val(grand_total);
	$('.grand_total').html(formatRupiah(grand_total));
}
//Update total function ends here.

// for qty / unit price changes
jQuery(document).on('input keyup change', '.qty_hrs, .unit_price', function() {
	var row = $(this).closest('.item-row');
	var qty = parseMoney(row.find('.qty_hrs').val()) || 0;
	var unit_price = parseMoney(row.find('.unit_price').val()) || 0;
	var sub_total = qty * unit_price;
	row.find('.sub-total-item').val(formatRupiah(sub_total)); 
	update_total();
});

// Format unit_price saat blur agar rapi bertitik (e.g. 500000 -> 500.000)
jQuery(document).on('blur', '.unit_price', function() {
	var val = parseMoney($(this).val());
	if (val > 0) {
		$(this).val(formatRupiah(val));
	} else {
		$(this).val('0');
	}
});

// for discount type / figure / tax changes
jQuery(document).on('input keyup change', '.discount_type, .discount_figure, .tax_type', function() {
	var discount_figure_el = $('.discount_figure');
	var discount_figure = parseMoney(discount_figure_el.val()) || 0;
	var sub_total = parseMoney($('.items-sub-total').val()) || 0;
	
	if ($('.discount_type').val() == '1' && discount_figure > sub_total) {
		discount_figure_el.val(formatRupiah(sub_total));
		toastr.warning('Diskon nominal tidak boleh melebihi subtotal.');
	}
	
	update_total();
});

jQuery(document).on('blur', '.discount_figure', function() {
	if ($('.discount_type').val() == '1') {
		var val = parseMoney($(this).val());
		if (val > 0) {
			$(this).val(formatRupiah(val));
		} else {
			$(this).val('0');
		}
	}
});

jQuery(document).on('click', '.remove-invoice-item', function () {
	$(this).closest('.item-row').fadeOut(300, function() {
		$(this).remove();
		update_total();
	});
});

jQuery(document).on('change', '.item_name', function () {
	var row = $(this).closest('.item-row');
	var element = row.find('.item_name option:selected');
	var item_price = parseMoney(element.attr("item-price")) || 0;
	var qty = parseMoney(row.find('.qty_hrs').val()) || 1;
	
	row.find('.qty_hrs').val(qty);
	row.find('.unit_price').val(formatRupiah(item_price));	 
	row.find('.sub-total-item').val(formatRupiah(qty * item_price));
	update_total();
});

$(document).ready(function(){
	$('#add-invoice-item').click(function () {
		jQuery.get(main_url + "purchases/get_purchase_items", function(data, status){
			$('#item-list').append(data).fadeIn(500);
		});		
	});	
});

$(document).ready(function() {	
	var _submitting = false;

	// Use click event on submit button with propagation blocking to bypass Ladda double-submits
	$('#xin-form').find('.save').on('click', function(e) {
		e.preventDefault();
		e.stopImmediatePropagation();

		if (_submitting) return false;
		_submitting = true;

		var form = $('#xin-form');
		var laddaBtn = (typeof Ladda !== 'undefined') ? Ladda.create(this) : null;
		if (laddaBtn) laddaBtn.start();

		$.ajax({
			type: "POST",
			url: form.attr('action'),
			data: form.serialize() + "&is_ajax=1&type=add_record",
			cache: false,
			success: function (JSON) {
				_submitting = false;
				if (laddaBtn) laddaBtn.stop();
				if (JSON.error != '') {
					toastr.error(JSON.error);
					if (JSON.csrf_hash) $('input[name="csrf_token"]').val(JSON.csrf_hash);
				} else {
					toastr.success(JSON.result);
					if (JSON.csrf_hash) $('input[name="csrf_token"]').val(JSON.csrf_hash);
					setTimeout(function() {
						window.location = main_url + 'offers';
					}, 1000);
				}
			},
			error: function() {
				_submitting = false;
				if (laddaBtn) laddaBtn.stop();
				toastr.error("Terjadi kesalahan pada server. Silakan coba lagi.");
			}
		});
		return false;
	});
});

jQuery(document).on('click', '.remove-invoice-item-ol', function () {
	var record_id = $(this).data('record-id');
	$(this).closest('.item-row').fadeOut(300, function() {
		jQuery.get(main_url + "/orders/delete_offer_items?record_id=" + record_id, function(data, status){
		});
		$(this).remove();
		update_total();
	});
});