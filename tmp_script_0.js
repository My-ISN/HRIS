
		$(document).ready(function() {
			$("#role_access_modal").change(function() {
				var sel_val = $(this).val();
				if (sel_val == '1') {
					$('.role-checkbox-modal').prop('checked', true);
				} else {
					$('.role-checkbox-modal').prop("checked", false);
				}
			});
		});
	