<?php

namespace Config;

use CodeIgniter\Events\Events;
use CodeIgniter\Exceptions\FrameworkException;

/*
 * --------------------------------------------------------------------
 * Application Events
 * --------------------------------------------------------------------
 * Events allow you to tap into the execution of the program without
 * modifying or extending core files. This file provides a central
 * location to define your events, though they can always be added
 * at run-time, also, if needed.
 *
 * You create code that can execute by subscribing to events with
 * the 'on()' method. This accepts any form of callable, including
 * Closures, that will be executed when the event is triggered.
 *
 * Example:
 *      Events::on('create', [$myInstance, 'myMethod']);
 */

Events::on('pre_system', function () {
	if (ENVIRONMENT !== 'testing')
	{
		if (ini_get('zlib.output_compression'))
		{
			throw FrameworkException::forEnabledZlibOutputCompression();
		}

		// while (ob_get_level() > 0)
		// {
		// 	ob_end_flush();
		// }

		ob_start(function ($buffer) {
			return $buffer;
		});
	}

	/*
	 * --------------------------------------------------------------------
	 * Debug Toolbar Listeners.
	 * --------------------------------------------------------------------
	 * If you delete, they will no longer be collected.
	 */
	if (CI_DEBUG && ! is_cli())
	{
		Events::on('DBQuery', 'CodeIgniter\Debug\Toolbar\Collectors\Database::collect');
		Services::toolbar()->respond();
	}
});


Events::on('post_system', function() {
	$usession = session()->get('sup_username');
	if ($usession == null) {
		return;
	}

	$users_model = new \App\Models\UsersModel();

	$user_info = $users_model->find($usession["sup_user_id"]);
	$previous_last_activity_timestamp = $user_info["last_activity_timestamp"];
	$previous_activity_length = $user_info["activity_length"];

	$users_model->update($usession["sup_user_id"], [
		'activity_length' => $previous_activity_length + (time() - $previous_last_activity_timestamp),
		'last_activity_timestamp' => time(),
	]);
});
