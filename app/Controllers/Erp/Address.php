<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\AddressModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\SystemModel;

use Config\Services;

class Address extends BaseController {
	function title($name) {
		$SystemModel = new SystemModel();
		$system_info = $SystemModel->first();

		return $name . " | " . $system_info["application_name"];
	}

	public function index() {
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$request = Services::request();
		$session = Services::session();
		
		$usession = $session->get('sup_username');
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if(!$session->has('sup_username')){ 
			$session->setFlashdata('err_not_logged_in',lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));
		}
		//if($user_info['user_type'] != 'company' && $user_info['user_type']!='staff'){
		//	$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
		//	return redirect()->to(site_url('erp/desk'));
		//}
		//if($user_info['user_type'] != 'company'){
		//	if(!in_array('product1',staff_role_resource())) {
		//		$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
		//		return redirect()->to(site_url('erp/desk'));
		//	}
		//}
		
		$subdata["title"] = $this->title(lang("Main.xin_address"));
		$subdata["path_url"] = 'address';
		$subdata["breadcrumbs"] = lang("Main.xin_address");

		$data["subview"] = view("erp/address/key_address", $subdata);

		return view('erp/layout/layout_main', $data);
	}
	
	public function list() {
		$request = Services::request();
		$response = Services::response();
		$session = Services::session();
		
		if(!$session->has('sup_username')){ 
			$session->setFlashdata('err_not_logged_in',lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));
		}
		
		$address_model = new AddressModel();
		
		$addresses = $address_model->findAll();
		
		$edit_lang = lang('Main.xin_edit');
		$delete_lang = lang('Main.xin_delete');

		foreach ($addresses as $index => $address) {
			$id = $address["id"];

			$addresses[$index]["address_name"] .= <<<HTML
				<div class="overlay-edit d-flex justify-content-start px-5">
					<span data-toggle="tooltip" data-placement="top" data-state="primary" title="$edit_lang">
						<button 
							type="button" 
							class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light" 
							data-toggle="modal" data-target=".edit-modal" data-id="$id" data-action="update"
						>
							<i class="feather icon-edit"></i>
						</button>
					</span>

					<span data-toggle="tooltip" data-placement="top" data-state="primary" title="$delete_lang">
						<button 
							type="button" 
							class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" 
							data-toggle="modal" data-target=".edit-modal" data-id="$id" data-action="delete"
						>
							<i class="feather icon-trash-2"></i>
						</button>
					</span>
				</div>
			HTML;
		}
		
		return $response->setJSON(["data" => $addresses]);
	}
	
	public function store() {
		$request = Services::request();
		$session = Services::session();

		if(!$session->has('sup_username')){ 
			$session->setFlashdata('err_not_logged_in',lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));
		}
		
		$address_model = new AddressModel();
		
		$address_model->insert([
			"address_name" => $request->getPost("address_name"),
			"address_code" => $request->getPost("address_code"),
		]);
		
		return redirect()->to("erp/address");
	}
	
	public function update() {
		$request = Services::request();
		$session = Services::session();
		
		if(!$session->has('sup_username')){ 
			$session->setFlashdata('err_not_logged_in',lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));
		}
		
		$address_model = new AddressModel();
		
		$id = $request->getPost("id");
		$prev_data = $address_model->find($id);

		$address_model->update($id, [
			"address_name" => $request->getPost("address_name") ?? $prev_data["address_name"],
			"address_code" => $request->getPost("address_code") ?? $prev_data["address_code"],
		]);

		return redirect()->to("erp/address");
	}
	
	public function delete()  {
		$request = Services::request();
		$session = Services::session();
		
		if(!$session->has('sup_username')){ 
			$session->setFlashdata('err_not_logged_in',lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));
		}
		
		$address_model = new AddressModel();
		
		$id = $request->getPost("id");
		$address_model->delete($id);

		return redirect()->to("erp/address");
	}
	
	public function dialog_update($id) {
		$request = Services::request();
		$session = Services::session();
		
		if(!$session->has('sup_username')){ 
			$session->setFlashdata('err_not_logged_in',lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));
		}

		$address_model = new AddressModel();
		
		$data = $address_model->find($id);

		return view("erp/address/dialog_address_update", $data);
	}
	
	public function dialog_delete($id) {
		$request = Services::request();
		$session = Services::session();
		
		if(!$session->has('sup_username')){ 
			$session->setFlashdata('err_not_logged_in',lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));
		}

		$address_model = new AddressModel();
		
		$data = $address_model->find($id);

		return view("erp/address/dialog_address_delete", $data);
	}
}
