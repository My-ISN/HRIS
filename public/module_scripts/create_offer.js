function update_total() { 
	var sub_total = 0;
	
	// calculate subtotal from all items
	$('.sub-total-item').each(function() {
        var total = parseFloat($(this).val());
		if (isNaN(total)) {
			total = 0;
		}
		sub_total = total + sub_total;
    });

	// calculate discount
	var discount_figure = parseFloat($('.discount_figure').val());
	if (isNaN(discount_figure) || discount_figure < 0) {
		discount_figure = 0;
	}
	var discount_amount = 0;
	if ($('.discount_type').val() == '1') { // Fixed
		discount_amount = discount_figure;
	} else { // Percentage
		discount_amount = sub_total / 100 * discount_figure;
	}
	$('.discount_amount').val(discount_amount.toFixed(2));

	// calculate tax (PPN)
	var tax_rate_val = parseFloat($(".tax_type").val());
	if (isNaN(tax_rate_val)) {
		tax_rate_val = 0;
	}
	var base_amount = sub_total - discount_amount;
	if (base_amount < 0) {
		base_amount = 0;
	}
	var tax_amount = base_amount / 100 * tax_rate_val;
	$('.tax_rate').val(tax_amount.toFixed(2));

	// grand total
	var grand_total = base_amount + tax_amount;
	
	jQuery('.sub_total').html(sub_total);
	jQuery('.items-sub-total').val(sub_total);
	$('.fgrand_total').val(grand_total.toFixed(2));
	$('.grand_total').html(grand_total.toFixed(2));
}
//Update total function ends here.

// for qty / unit price changes
jQuery(document).on('click keyup change', '.qty_hrs,.unit_price', function() {
	var row = $(this).closest('.item-row');
	var qty = parseFloat(row.find('.qty_hrs').val());
	var unit_price = parseFloat(row.find('.unit_price').val());
	if (isNaN(qty) || qty < 0) {
		qty = 0;
	}
	if (isNaN(unit_price) || unit_price < 0) {
		unit_price = 0;
	}
	var sub_total = qty * unit_price;
	row.find('.sub-total-item').val(sub_total); 
	update_total();
});

// for discount type / figure / tax changes
jQuery(document).on('click keyup change', '.discount_type, .discount_figure, .tax_type', function() {
	// Sanitize discount figure to not exceed subtotal if it is fixed discount
	var discount_figure_el = $('.discount_figure');
	var discount_figure = parseFloat(discount_figure_el.val());
	var sub_total = parseFloat($('.items-sub-total').val()) || 0;
	
	if (isNaN(discount_figure) || discount_figure < 0) {
		discount_figure = 0;
	}
	
	if ($('.discount_type').val() == '1' && discount_figure > sub_total) {
		discount_figure_el.val(0);
		toastr.warning('Diskon nominal tidak boleh melebihi subtotal.');
	}
	
	update_total();
});
jQuery(document).on('click','.remove-invoice-item', function () {
	$(this).closest('.item-row').fadeOut(300, function() {
		$(this).remove();
		update_total();
	});
});
jQuery(document).on('change click','.item_name', function () {
	 var qty = 0;
	 var item_price = 0;
	 var tax_rate = 0;
	 var element = $(this).closest('.item-row').find('.item_name').find('option:selected');
	 var item_price = element.attr("item-price");
	 var qty_hrs = jQuery(this).closest('.item-row').find('.qty_hrs').val(1);
	
	 //var eitem_price = qty_hrs * item_price;
	 jQuery(this).closest('.item-row').find('.unit_price').val(item_price);	 
	 jQuery(this).closest('.item-row').find('.sub-total-item').val(item_price);
	 update_total();
});
$(document).ready(function(){
	$('#add-invoice-item').click(function () {
        jQuery.get(main_url+"purchases/get_purchase_items", function(data, status){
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
		var laddaBtn = Ladda.create(this);
		laddaBtn.start();

		$.ajax({
			type: "POST",
			url: form.attr('action'),
			data: form.serialize() + "&is_ajax=1&type=add_record",
			cache: false,
			success: function (JSON) {
				_submitting = false;
				laddaBtn.stop();
				if (JSON.error != '') {
					toastr.error(JSON.error);
					$('input[name="csrf_token"]').val(JSON.csrf_hash);
				} else {
					toastr.success(JSON.result);
					$('input[name="csrf_token"]').val(JSON.csrf_hash);
					setTimeout(function() {
						window.location = main_url + 'offers';
					}, 1000);
				}
			},
			error: function() {
				_submitting = false;
				laddaBtn.stop();
				toastr.error("Terjadi kesalahan pada server. Silakan coba lagi.");
			}
		});
		return false;
	});
});
jQuery(document).on('click','.remove-invoice-item-ol', function () {
	var record_id = $(this).data('record-id');
	$(this).closest('.item-row').fadeOut(300, function() {
	jQuery.get(main_url+"/orders/delete_offer_items?record_id="+record_id, function(data, status){
	});
	$(this).remove();
		update_total();
	});
});