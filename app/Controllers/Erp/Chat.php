<?php

namespace App\Controllers\Erp;

use Config\Services;

use App\Controllers\BaseController;
use App\Models\ChatModel;
use App\Models\UserSettingsModel;
use App\Models\UsersModel;
use CodeIgniter\HTTP\Exceptions\HTTPException;

class Chat extends BaseController {
	public function index($comrade_id = 0) {
		$users_model = new UsersModel();
		$usession = session()->get('sup_username');
		$current_user_id = $usession["sup_user_id"];
		
		// Fetch current user and the person they want to chat with
		$current_user = $users_model->where('user_id', $current_user_id)->first();
		$comrade = $users_model->where('user_id', $comrade_id)->first();

		$current_role_id = $current_user['user_role_id'];

		// Fetch ONLY the allowed contacts using the new Model method
        $data['chat_contacts'] = $users_model->getAllowedChatUsers($current_user_id, $current_user['user_role_id']);

        // --- ROLE RESTRICTION LOGIC ---
        // If current user is a regular staff member...
        if ($comrade && !in_array($current_user['user_type'], ['super_user', 'company'])) {
            // If the person they are trying to chat with is NOT an admin, their roles MUST match
            if (!in_array($comrade['user_type'], ['super_user', 'company']) && $current_user['user_role_id'] != $comrade['user_role_id']) {
                return redirect()->to(site_url('erp/dashboard'))->with('error', 'You can only chat with users in your role, or Admins.');
            }
        }
        // ------------------------------

		$data["title"] = "Chat";
		if ($comrade != null) {
			$data["title"] = $comrade["first_name"] . (($comrade["last_name"] != null) ? (" " . $comrade["last_name"]) : "") . " | Chat";
		}
		$data["breadcrumbs"] = $data["title"];
		$data["path_url"] = "chat";
		$data["comrade_id"] = $comrade_id;
		
		$data["subview"] = view("erp/chat/index", $data);
		return view("erp/layout/layout_main", $data);
	}
	
	// todo: change this to only list ids and yeeted at times because 65.7kb of data sent every 1.5 seconds not gud (or maybe i could do this in another way)
	public function list($comrade_id = 0, ...$args) {
		if ($comrade_id != "all" && (!is_numeric($comrade_id) || $comrade_id != floor($comrade_id))) {
			throw new HTTPException("comrade_id isn't \"all\" or an integer", 400);
		}
		
		$request = Services::request();

		$usession = session()->get('sup_username');
		$user_id = $usession["sup_user_id"];

		$chat_model = new ChatModel();
		$users_model = new UsersModel();
		
		$chats = [];	

		if ($comrade_id == 0) {
			if (in_array("unread", $args ?? [])) {
				$chats = $chat_model->get_unread($user_id);
			} else {
				$chats = $chat_model->get_all($user_id);
			}
		} elseif ($comrade_id == "all") {
			if (in_array("unread", $args ?? [])) {
				// Return grouped unread per sender
				$raw = $chat_model->get_unread($user_id, -1);
				$users_all = $users_model->findAll();
				$grouped = [];
				foreach ($raw as $msg) {
					if ($msg['between_users'] == '') continue; // skip public
					$sender_id = $msg['user_id'];
					if ($sender_id == $user_id) continue; // skip own messages
					$already_read = in_array("$user_id", explode(",", $msg['read_by'] ?? ''));
					if (!isset($grouped[$sender_id])) {
						$ukey = array_search($sender_id, array_column($users_all, 'user_id'));
						$udata = $ukey !== false ? $users_all[$ukey] : null;
						$grouped[$sender_id] = [
							'user_id'      => $sender_id,
							'first_name'   => $udata['first_name'] ?? 'User',
							'last_name'    => $udata['last_name'] ?? '',
							'pfp'          => $udata['profile_photo'] ?? '',
							'message'      => $msg['message'],
							'between_users'=> $msg['between_users'],
							'unread'       => 0,
						];
					}
					if (!$already_read) $grouped[$sender_id]['unread']++;
					$grouped[$sender_id]['message'] = $msg['message']; // latest
				}
				return $this->response->setJSON(array_values($grouped));
			} else {
				$chats = $chat_model->get_all($user_id, -1);
			}
		} else {
			if (in_array("unread", $args ?? [])) {
				$chats = $chat_model->get_unread($user_id, $comrade_id);
			} else {
				$chats = $chat_model->get_all($user_id, $comrade_id);
			}
		}
		$users = $users_model->findAll();

		foreach ($chats as $index => $chat) {
			if ($request->getGet("exclude_deleted_messages") == "true" && $chats[$index]["yeeted_at"] != null) {
				unset($chats[$index]);
				continue;
			}

			$user_key = array_search($chat["user_id"], array_column($users, 'user_id'));
			if ($user_key === false && $request->getGet("exclude_deleted_accounts") == "true") {
				unset($chats[$index]);
				continue;
			}

			$between_users = explode(",", $chats[$index]["between_users"]);
			if ($chats[$index]["between_users"] != "" && (
				!in_array($between_users[0], array_column($users, 'user_id')) || 
				!in_array($between_users[1], array_column($users, 'user_id'))
			)) {
				unset($chats[$index]);
				continue;
			}

			$user = $users[$user_key] ?? null;
			
			$chats[$index]["username"] = $user["username"];
			$chats[$index]["first_name"] = $user["first_name"];
			$chats[$index]["last_name"] = $user["last_name"] ?? "";
			$chats[$index]["pfp"] = $user["profile_photo"] ?? "";
			
			if (!in_array("$user_id", explode(",", $chats[$index]["read_by"])) && $request->getGet("mark_as_read_after") == "true") {
				$chat_model->update($chats[$index]["id"], [
					"read_by" => $chats[$index]["read_by"] . "$user_id,"
				]);
			}
			
			if ($chats[$index]["yeeted_at"] != null) {
				$chats[$index]["message"] = "[This message was yeeted]";
			}
			
			$max_length = $request->getGet("truncate_message_after");

			if ($max_length != null && (!is_numeric($max_length) || $max_length != floor($max_length))) {
				throw new HTTPException("truncate_messages_after isn't an integer", 400);
			}

			if ($max_length > 0) {
				$chats[$index]["message"] = (strlen($chats[$index]["message"]) > $max_length) ? substr($chats[$index]["message"], 0, $max_length) . "..." : $chats[$index]["message"];
			}
		}
		
		return $this->response->setJSON($chats);
	}
	
	public function store($comrade_id = 0) {
		$request = Services::request();
		$chat_model = new ChatModel();
		$users_model = new UsersModel();
		
		$usession = session()->get('sup_username');
		$user_id = $usession["sup_user_id"];

		// --- SECURITY CHECK ON SEND ---
        if ($comrade_id != 0) {
            $me = $users_model->find($user_id);
            $them = $users_model->find($comrade_id);
            
            // If sender is NOT an admin...
            if (!in_array($me['user_type'], ['super_user', 'company'])) {
                // And the receiver is NOT an admin, their roles MUST match
                if (!in_array($them['user_type'], ['super_user', 'company']) && $me['user_role_id'] != $them['user_role_id']) {
                    return $this->response->setStatusCode(403)->setJSON(['error' => 'Unauthorized role']);
                }
            }
        }
        // ------------------------------

		$chat_model->save([
			"user_id" => $user_id,
			"message" => $request->getPost("message"),
			"created_at" => time(),
			"between_users" => ($comrade_id != 0) ? "$user_id,$comrade_id" : ""
		]);
	}
	
	public function yeet($message_id) {
		$chat_model = new ChatModel();

		$usession = session()->get('sup_username');
		$user_id = $usession["sup_user_id"];

		$chat = $chat_model->where('id', $message_id)->first();
		if ($chat["user_id"] != $user_id) {
			return;
		}

		$chat_model->update($message_id, [
			"yeeted_at" => time(),
			"message" => "[This message was yeeted]",
			"read_by" => "",
		]);
	}
	
	public function set_chat_muted($muted = null) {
		if (!in_array($muted, ["0", "1"])) {
			throw new HTTPException("muted is neither 0 or 1", 400);
		}

		$user_settings_model = new UserSettingsModel();
		
		$usession = session()->get('sup_username');
		$user_id = $usession["sup_user_id"];
		
		$user_settings = $user_settings_model->where('user_id', $user_id)->first();
		if ($user_settings == null) {
			$user_settings_model->insert([
				"user_id" => $user_id,
			]);
			$user_settings = $user_settings_model->where('user_id', $user_id)->first();
		}
		
		$user_settings_model->update($user_settings['id'], [
			"chat_muted" => (int)$muted,
		]);
	}
	
	public function get_chat_muted() {
		$user_settings_model = new UserSettingsModel();
		
		$usession = session()->get('sup_username');
		$user_id = $usession["sup_user_id"];
		
		$user_settings = $user_settings_model->where('user_id', $user_id)->first();
		if ($user_settings == null) {
			return 0;
		}
		
		return $user_settings["chat_muted"];
	}
}