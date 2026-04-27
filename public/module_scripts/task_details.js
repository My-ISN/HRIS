$(document).ready(function(){
	/* add task note */
	$("#add_note").submit(function(e){
	/*Form Submit*/
	e.preventDefault();
		var obj = $(this), action = obj.attr('name');
		$.ajax({
			type: "POST",
			url: e.target.action,
			data: obj.serialize()+"&is_ajax=3&type=add_record&form="+action,
			cache: false,
			success: function (JSON) {
				if (JSON.error != '') {
					toastr.error(JSON.error);
					$('input[name="csrf_token"]').val(JSON.csrf_hash);
					Ladda.stopAll();
				} else {
					toastr.success(JSON.result);
					$('input[name="csrf_token"]').val(JSON.csrf_hash);
					Ladda.stopAll();
					setTimeout(function(){
						window.location = '';
					}, 3000);		
				}
			}
		});
	});
	/* add task discussion */
	$("#add_discussion").submit(function(e){
	/*Form Submit*/
	e.preventDefault();
		var obj = $(this), action = obj.attr('name');
		$.ajax({
			type: "POST",
			url: e.target.action,
			data: obj.serialize()+"&is_ajax=3&type=add_record&form="+action,
			cache: false,
			success: function (JSON) {
				if (JSON.error != '') {
					toastr.error(JSON.error);
					$('input[name="csrf_token"]').val(JSON.csrf_hash);
					Ladda.stopAll();
				} else {
					toastr.success(JSON.result);
					$('input[name="csrf_token"]').val(JSON.csrf_hash);
					Ladda.stopAll();
					setTimeout(function(){
						window.location = '';
					}, 3000);		
				}
			}
		});
	});
	/* Add data */ /*Form Submit*/
	$("#add_attachment").submit(function(e){
		var fd = new FormData(this);
		var obj = $(this), action = obj.attr('name');
		fd.append("is_ajax", 1);
		fd.append("type", 'add_record');
		fd.append("form", action);
		e.preventDefault();		
		$.ajax({
			url: e.target.action,
			type: "POST",
			data:  fd,
			contentType: false,
			cache: false,
			processData:false,
			success: function(JSON)
			{
				if (JSON.error != '') {
					toastr.error(JSON.error);
					$('input[name="csrf_token"]').val(JSON.csrf_hash);
					Ladda.stopAll();
				} else {
					toastr.success(JSON.result);
					$('input[name="csrf_token"]').val(JSON.csrf_hash);
					Ladda.stopAll();
					setTimeout(function(){
						window.location = '';
					}, 3000);
				}
			},
			error: function() 
			{
				toastr.error(JSON.error);
				$('input[name="csrf_token"]').val(JSON.csrf_hash);
					Ladda.stopAll();
			} 	        
	   });
	});
	/* update task */
	$("#update_task").submit(function(e){
	/*Form Submit*/
	e.preventDefault();
		var obj = $(this), action = obj.attr('name');
		$.ajax({
			type: "POST",
			url: e.target.action,
			data: obj.serialize()+"&is_ajax=3&type=edit_record&form="+action,
			cache: false,
			success: function (JSON) {
				if (JSON.error != '') {
					toastr.error(JSON.error);
					$('input[name="csrf_token"]').val(JSON.csrf_hash);
					Ladda.stopAll();
				} else {
					toastr.success(JSON.result);
					$('input[name="csrf_token"]').val(JSON.csrf_hash);
					Ladda.stopAll();
					setTimeout(function(){
						window.location = '';
					}, 3000);		
				}
			}
		});
	});
	/* update task progress */
	$("#update_task_progress").submit(function(e){
	/*Form Submit*/
	e.preventDefault();
		var obj = $(this), action = obj.attr('name');
		$.ajax({
			type: "POST",
			url: e.target.action,
			data: obj.serialize()+"&is_ajax=3&type=edit_record&form="+action,
			cache: false,
			success: function (JSON) {
				if (JSON.error != '') {
					toastr.error(JSON.error);
					$('input[name="csrf_token"]').val(JSON.csrf_hash);
					Ladda.stopAll();
				} else {
					toastr.success(JSON.result);
					$('input[name="csrf_token"]').val(JSON.csrf_hash);
					Ladda.stopAll();
					setTimeout(function(){
						window.location = '';
					}, 3000);		
				}
			}
		});
	});
	$(".delete_note").on("click", function() {
		var field_id = $(this).data('field');
		$('#note_option_id_'+field_id).fadeOut();
		$('.note_option_id_'+field_id).fadeOut();
		$.ajax({
			url : main_url+"tasks/delete_task_note",
			type: "GET",
			data: 'jd=1&data=task_note&field_id='+field_id,
			success: function (response) {
				if(response) {
					toastr.success(response.result);
					$('input[name="csrf_token"]').val(JSON.csrf_hash);
					Ladda.stopAll();
					setTimeout(function(){
						window.location = '';
					}, 3000);
				}
			}
		});
    });
	$(".delete_discussion").on("click", function() {
		var field_id = $(this).data('field');
		$('#discussion_option_id_'+field_id).fadeOut();
		$('.discussion_option_id_'+field_id).fadeOut();
		$.ajax({
			url : main_url+"tasks/delete_task_discussion",
			type: "GET",
			data: 'jd=1&data=task_discussion&field_id='+field_id,
			success: function (response) {
				if(response) {
					toastr.success(response.result);
					$('input[name="csrf_token"]').val(JSON.csrf_hash);
					Ladda.stopAll();
					setTimeout(function(){
						window.location = '';
					}, 3000);
				}
			}
		});
    });
	$(".delete_file").on("click", function() {
		var field_id = $(this).data('field');		
		$.ajax({
			url : main_url+"tasks/delete_task_file",
			type: "GET",
			data: 'jd=1&data=task_file&field_id='+field_id,
			success: function (response) {
				if(response) {
					$('#file_option_id_'+field_id).fadeOut();
					$('.file_option_id_'+field_id).remove();
					toastr.success(response.result);
					$('input[name="csrf_token"]').val(JSON.csrf_hash);
					Ladda.stopAll();
					setTimeout(function(){
						window.location = '';
					}, 3000);
				}
			}
		});
    });
	$('[data-plugin="select_hrm"]').select2($(this).attr('data-options'));
	$('[data-plugin="select_hrm"]').select2({ width:'100%' }); 

	/* Project Todo List Actions */
	$("#add_project_todo").submit(function(e){
		e.preventDefault();
		var obj = $(this), action = obj.attr('name');
		$.ajax({
			type: "POST",
			url: e.target.action,
			data: obj.serialize()+"&is_ajax=3&type=add_record&form="+action,
			cache: false,
			dataType: 'json',
			success: function (JSON) {
				if (JSON.error != '') {
					toastr.error(JSON.error);
					$('input[name="csrf_token"]').val(JSON.csrf_hash);
				} else {
					toastr.success(JSON.result);
					$('input[name="csrf_token"]').val(JSON.csrf_hash);
					// Clear the input field
					$('input[name="todo_text"]').val('');
					// Update progress bar
					if (JSON.new_progress !== undefined) {
						var slider = $("#range_grid").data("ionRangeSlider");
						slider.update({
							from: JSON.new_progress
						});
						$("#progres_val").val(JSON.new_progress);
					}
					// Refresh the page to show new todo and stay on Todo List tab
					setTimeout(function(){
						// Add a parameter to maintain tab state
						var currentUrl = window.location.href.split('#')[0];
						var newUrl = currentUrl + (currentUrl.indexOf('?') > -1 ? '&type=todo' : '?type=todo');
						window.location.href = newUrl;
					}, 1500);		
				}
			},
			error: function(xhr, status, error) {
				toastr.error('An error occurred. Please try again.');
				console.log('AJAX Error:', xhr.responseText);
				$('input[name="csrf_token"]').val($('input[name="csrf_token"]').val());
			}
		});
	});

	$(document).on("change", ".toggle-todo", function() {
		var todo_id = $(this).data('id');
		var is_completed = $(this).is(':checked') ? 1 : 0;
		var csrf_name = 'csrf_token';
		var csrf_hash = $('input[name="csrf_token"]').val();
		
		var label = $("#todo_text_label_" + todo_id);
		if (is_completed) {
			label.addClass('text-muted').css('text-decoration', 'line-through');
		} else {
			label.removeClass('text-muted').css('text-decoration', 'none');
		}

		$.ajax({
			url : main_url+"tasks/toggle_project_todo",
			type: "POST",
			data: {
				todo_id: todo_id,
				is_completed: is_completed,
				csrf_token: csrf_hash
			},
			success: function (JSON) {
				if (JSON.error != '') {
					toastr.error(JSON.error);
				} else {
					// toastr.success(JSON.result);
					// Update progress bar
					if (JSON.new_progress !== undefined) {
						var slider = $("#range_grid").data("ionRangeSlider");
						slider.update({
							from: JSON.new_progress
						});
						$("#progres_val").val(JSON.new_progress);
					}
				}
				$('input[name="csrf_token"]').val(JSON.csrf_hash);
			}
		});
	});

	$(document).on("click", ".delete-project-todo", function() {
		var field_id = $(this).data('id');
		if(confirm("Are you sure you want to delete this todo?")) {
			$('#todo_id_'+field_id).fadeOut();
			$.ajax({
				url : main_url+"tasks/delete_project_todo",
				type: "GET",
				data: 'jd=1&data=project_todo&field_id='+field_id,
				success: function (JSON) {
					if (JSON.error != '') {
						toastr.error(JSON.error);
						$('#todo_id_'+field_id).fadeIn();
					} else {
						toastr.success(JSON.result);
						// Update progress bar
						if (JSON.new_progress !== undefined) {
							var slider = $("#range_grid").data("ionRangeSlider");
							slider.update({
								from: JSON.new_progress
							});
							$("#progres_val").val(JSON.new_progress);
						}
					}
					$('input[name="csrf_token"]').val(JSON.csrf_hash);
				}
			});
		}
	});

	/* $(document).on("click", ".edit-todo", function() {
		var todo_id = $(this).data('id');
		var old_text = $(this).data('text');
		var new_text = prompt("Edit Todo:", old_text);
		
		if (new_text !== null && new_text !== "" && new_text !== old_text) {
			var csrf_hash = $('input[name="csrf_token"]').val();
			$.ajax({
				url : main_url+"tasks/edit_project_todo",
				type: "POST",
				data: {
					todo_id: todo_id,
					todo_text: new_text,
					type: 'edit_record',
					csrf_token: csrf_hash
				},
				success: function (JSON) {
					if (JSON.error != '') {
						toastr.error(JSON.error);
					} else {
						toastr.success(JSON.result);
						$("#todo_text_label_" + todo_id).text(new_text);
						// update data-text attribute
						$('.edit-todo[data-id="'+todo_id+'"]').data('text', new_text);
					}
					$('input[name="csrf_token"]').val(JSON.csrf_hash);
				}
			});
		}
	}); */
});