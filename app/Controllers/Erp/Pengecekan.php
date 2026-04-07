<?php
/**
 * NOTICE OF LICENSE
 *
 * This source file is subject to the TimeHRM License
 * that is bundled with this package in the file license.txt.
 * It is also available through the world-wide-web at this URL:
 * http://www.timehrm.com/license.txt
 * If you did not receive a copy of the license and are unable to
 * obtain it through the world-wide-web, please send an email
 * to timehrm.official@gmail.com so we can send you a copy immediately.
 *
 * @author   TimeHRM
 * @author-email  timehrm.official@gmail.com
 * @copyright  Copyright © timehrm.com All Rights Reserved
 */
namespace App\Controllers\Erp;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\PengecekanModel;

class Pengecekan extends BaseController {

    public function pengecekan()
    {       
        $RolesModel  = new RolesModel();
        $UsersModel  = new UsersModel();
        $SystemModel = new SystemModel();
        $session     = \Config\Services::session();
        $usession    = $session->get('sup_username');   
        $xin_system  = $SystemModel->where('setting_id', 1)->first();
        $user_info   = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if(!$session->has('sup_username')){ 
            $session->setFlashdata('err_not_logged_in',lang('Dashboard.err_not_logged_in'));
            return redirect()->to(site_url('erp/login'));
        }
        if($user_info['user_type'] != 'company' && $user_info['user_type']!='staff'){
            $session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
            return redirect()->to(site_url('erp/desk'));
        }
        if($user_info['user_type'] != 'company'){
            if(!in_array('pengecekan_manage',staff_role_resource())) {
                $session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
                return redirect()->to(site_url('erp/desk'));
            }
        }
        $data['title']       = lang('inventory.xin_pengecekan').' | '.$xin_system['application_name'];
        $data['path_url']    = 'pengecekan';
        $data['breadcrumbs'] = lang('Dashboard.xin_category');

        $data['subview']     = view('erp/inventory/pengecekan_project_list', $data);
        return view('erp/layout/layout_main', $data);
    }

    // record list
    public function pengecekan_list()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        
        if(!$session->has('sup_username')){ 
            return redirect()->to(site_url('erp/login'));
        }       
        
        $UsersModel = new UsersModel();
        $PengecekanModel = new PengecekanModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
    
        $company_id = ($user_info['user_type'] == 'staff') 
            ? $user_info['company_id'] 
            : $usession['sup_user_id'];
    
        $records = $PengecekanModel
            ->where('company_id', $company_id)
            ->orderBy('pengecekan_id', 'ASC')
            ->findAll();
    
        $data = [];
        foreach($records as $r) {
            $edit = (in_array('pengecekan_edit', staff_role_resource()) || $user_info['user_type'] == 'company')
                ? '<button type="button" class="btn btn-sm btn-light-primary edit-btn" data-id="'. uencode($r['pengecekan_id']) .'">
                    <i class="feather icon-edit"></i>
                  </button>'
                : '';
            
            $delete = (in_array('pengecekan_delete', staff_role_resource()) || $user_info['user_type'] == 'company')
                ? '<button type="button" class="btn btn-sm btn-light-danger delete-btn" data-id="'. uencode($r['pengecekan_id']) .'">
                    <i class="feather icon-trash-2"></i>
                  </button>'
                : '';
    
            $data[] = [
                esc($r['pengecekan_nama']) . '<div class="overlay-edit">'.$edit.$delete.'</div>',
                set_date_format($r['created_at']),
                $r['is_done'] ? 
                    '<span class="badge badge-success">Done</span>' : 
                    '<span class="badge badge-warning">Pending</span>',
                uencode($r['pengecekan_id']) // Hidden ID untuk edit
            ];
        }
    
        return $this->response->setJSON(['data' => $data]);
    }            
    public function read_pengecekan()
    {
        $session = \Config\Services::session();
        $request = \Config\Services::request();
        
        if(!$session->has('sup_username')){
            return redirect()->to(site_url('erp/login'));
        }
        
        try {
            $id = udecode($request->getGet('field_id'));
            $PengecekanModel = new PengecekanModel();
            $result = $PengecekanModel->find($id);
            
            if(!$result) {
                throw new \Exception('Data tidak ditemukan');
            }
            
            return view('erp/inventory/pengecekan_project_dialog', [
                'field_id' => $request->getGet('field_id'),
                'result' => $result
            ]);
            
        } catch (\Exception $e) {
            log_message('error', $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON([
                'error' => 'Terjadi kesalahan server'
            ]);
        }
    }
    public function add_pengecekan()
    {
        $validation       = \Config\Services::validation();
        $session          = \Config\Services::session();
        $usession         = $session->get('sup_username');
        $Return           = ['result'=>'','error'=>'','csrf_hash'=>csrf_hash()];

        if ($this->request->getPost('type') === 'add_record') {
            if(!$this->validate(['name'=>'required'])){
                $Return['error'] = $validation->getError('name');
                return $this->response->setJSON($Return);
            }
            $name = $this->request->getPost('name',FILTER_SANITIZE_STRING);
            $done = $this->request->getPost('is_done')?1:0;

            $UsersModel = new UsersModel();
            $user_info  = $UsersModel->where('user_id',$usession['sup_user_id'])->first();
            $company_id = $user_info['user_type']=='staff'
                        ? $user_info['company_id']
                        : $usession['sup_user_id'];

            $data = [
                'company_id'      => $company_id,
                'type'            => 'pengecekan',
                'pengecekan_nama' => $name,
                // 'field_one'       => $one,
                // 'field_two'       => $two,
                'created_at'      => date('Y-m-d H:i:s'),
                'is_done'         => $done
            ];
            $PengecekanModel = new PengecekanModel();
            $result = $PengecekanModel->insert($data);
            $Return['result']    = $result ? lang('Success.ci_data_saved_msg') : lang('Main.xin_error_msg');
            $Return['csrf_hash'] = csrf_hash();
            return $this->response->setJSON($Return);
        }
        $Return['error'] = lang('Main.xin_error_msg');
        return $this->response->setJSON($Return);
    }

    public function update_pengecekan()
    {
        $validation       = \Config\Services::validation();
        $session          = \Config\Services::session();
        $usession         = $session->get('sup_username');
        $Return           = ['result'=>'','error'=>'','csrf_hash'=>csrf_hash()];

        if ($this->request->getPost('type') === 'edit_record') {
            if(!$this->validate(['name'=>'required'])){
                $Return['error'] = $validation->getError('name');
                return $this->response->setJSON($Return);
            }
            $id   = udecode($this->request->getPost('token',FILTER_SANITIZE_STRING));
            $name = $this->request->getPost('name',FILTER_SANITIZE_STRING);
            // $one  = $this->request->getPost('field_one',FILTER_SANITIZE_STRING);
            // $two  = $this->request->getPost('field_two',FILTER_SANITIZE_STRING);
            $done = $this->request->getPost('is_done')?1:0;

            $data = [
                'pengecekan_nama' => $name,
                // 'field_one'       => $one,
                // 'field_two'       => $two,
                'is_done'         => $done
            ];
            $PengecekanModel = new PengecekanModel();
            $result = $PengecekanModel->update($id,$data);
            $Return['result']    = $result ? lang('Success.ci_data_updated_msg') : lang('Main.xin_error_msg');
            $Return['csrf_hash'] = csrf_hash();
            return $this->response->setJSON($Return);
        }
        $Return['error'] = lang('Main.xin_error_msg');
        return $this->response->setJSON($Return);
    }

	public function delete_pengecekan() {
		
		if($this->request->getPost('type')=='delete_record') {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$id = udecode($this->request->getPost('_token',FILTER_SANITIZE_STRING));
			$Return['csrf_hash'] = csrf_hash();
			$PengecekanModel = new PengecekanModel();
			$UsersModel = new UsersModel();
			$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
			if($user_info['user_type'] == 'staff'){
				$company_id = $user_info['company_id'];
			} else {
				$company_id = $usession['sup_user_id'];
			}
			$result = $PengecekanModel->where('constants_id', $id)->where('company_id', $company_id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_data_deleted_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}
	public function update_status() {
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		$Return = ['result' => '', 'error' => '', 'csrf_hash' => csrf_hash()];
	
		if ($this->request->getPost('type') === 'update_status') {
			$id = udecode($this->request->getPost('id'));
			$status = $this->request->getPost('status');
	
			$PengecekanModel = new PengecekanModel();
			$data = ['is_done' => $status];
			
			if ($PengecekanModel->update($id, $data)) {
				$Return['result'] = lang('Success.ci_data_updated_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			
			return $this->response->setJSON($Return);
		}
	}
}