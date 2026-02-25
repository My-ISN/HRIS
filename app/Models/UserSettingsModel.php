<?php
namespace App\Models;

use CodeIgniter\Model;

class UserSettingsModel extends Model {
	protected $table = "ci_erp_users_settings";
	
	protected $primaryKey = "id";

	protected $allowedFields = ["user_id", "chat_muted"];
}