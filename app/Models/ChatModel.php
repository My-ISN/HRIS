<?php

namespace App\Models;

use CodeIgniter\Model;

// chat is this real
class ChatModel extends Model {
	protected $table = "ci_chat";
	protected $primaryKey = "id";
	                                                // unix timestamp
	protected $allowedFields = ["user_id", "message", "between_users", "read_by", "created_at", "yeeted_at"];
	
	public function get_unread($user_id, $comrade_id = null) {
		$db = \Config\Database::connect();
		
		if (is_null($comrade_id)) {
			$regexp = "^$";
		} elseif ($comrade_id == -1) {
			$regexp = "^$user_id,.*.$|^.*.,$user_id$|^$";
		} else {
			$regexp = "^$user_id,$comrade_id$|^$comrade_id,$user_id$";
		}

		$query = $db->query("SELECT * FROM ci_chat WHERE (between_users REGEXP '$regexp') AND (FIND_IN_SET('$user_id', TRIM(TRAILING ',' FROM read_by)) = 0 OR read_by IS NULL OR read_by = '')", null, false);
		return $query->getResultArray();
	}
	
	public function get_all($user_id, $comrade_id = null) {
		$db = \Config\Database::connect();
		
		if ($comrade_id == -1) {
			$query = $db->query("SELECT * FROM ci_chat");
			return $query->getResultArray();
		}
		
		if (is_null($comrade_id)) {
			$regexp = "^$";
		} elseif ($comrade_id == -1) {
			$regexp = "^$user_id,.*.$|^.*.,$user_id$|^$";
		} else {
			$regexp = "^$user_id,$comrade_id$|^$comrade_id,$user_id$";
		}

		$query = $db->query("SELECT * FROM ci_chat WHERE (between_users REGEXP '$regexp')", null, false);
		return $query->getResultArray();
	}
}