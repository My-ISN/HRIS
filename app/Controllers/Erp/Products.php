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
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\I18n\Time;
 
use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\MainModel;
use App\Models\CountryModel;
use App\Models\ProductsModel;
use App\Models\ProductsssModel;
use App\Models\ConstantsModel;
use App\Models\WarehouseModel;
use App\Models\Moduleattributes;
use App\Models\Moduleattributesval;
use App\Models\Moduleattributesvalsel;

class Products extends BaseController {

	public function index()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$request = \Config\Services::request();
		$session = \Config\Services::session();
		
		$usession = $session->get('sup_username');
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if(!$session->has('sup_username')){ 
			$session->setFlashdata('err_not_logged_in',lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));
		}
		if($user_info['user_type'] != 'company' && $user_info['user_type']!='staff'){
			$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		if($user_info['user_type'] != 'company'){
			if(!in_array('product1',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Inventory.xin_products').' | '.$xin_system['application_name'];
		$data['path_url'] = 'products';
		$data['breadcrumbs'] = lang('Inventory.xin_products');

		$LaptoppriceModel = new \App\Models\LaptoppriceModel();
		$price_groups = $LaptoppriceModel->select('nama_group')->distinct()->findAll();
		$data['price_groups']  = array_unique(array_column($price_groups, 'nama_group'));

		$data['subview'] = view('erp/inventory/key_products', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function out_of_stock()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$request = \Config\Services::request();
		$session = \Config\Services::session();
		
		$usession = $session->get('sup_username');
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if(!$session->has('sup_username')){ 
			$session->setFlashdata('err_not_logged_in',lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));
		}
		if($user_info['user_type'] != 'company' && $user_info['user_type']!='staff'){
			$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		if($user_info['user_type'] != 'company'){
			if(!in_array('out_of_stock',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Inventory.xin_out_of_stock').' | '.$xin_system['application_name'];
		$data['path_url'] = 'products_outofstock';
		$data['breadcrumbs'] = lang('Inventory.xin_out_of_stock');

		$data['subview'] = view('erp/inventory/key_products_outofstock', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function expired_stock()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$request = \Config\Services::request();
		$session = \Config\Services::session();
		
		$usession = $session->get('sup_username');
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if(!$session->has('sup_username')){ 
			$session->setFlashdata('err_not_logged_in',lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));
		}
		if($user_info['user_type'] != 'company' && $user_info['user_type']!='staff'){
			$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		if($user_info['user_type'] != 'company'){
			if(!in_array('expired_product',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$xin_system = $SystemModel->where('setting_id', 1)->first();
		$data['title'] = lang('Inventory.xin_expired_products').' | '.$xin_system['application_name'];
		$data['path_url'] = 'products_expired';
		$data['breadcrumbs'] = lang('Inventory.xin_expired_products');

		$data['subview'] = view('erp/inventory/key_products_expired', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	public function product_view()
	{		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
        // FIX: Use the correct model!
		$ProductsModel = new \App\Models\ProductsModel(); 
		
        $session = \Config\Services::session();		
		$usession = $session->get('sup_username');
		$request = \Config\Services::request();
		
        $ifield_id = udecode($request->uri->getSegment(3));
        
        // FIX: Search using 'id' instead of 'product_id'
		$isegment_val = $ProductsModel->where('id', $ifield_id)->first();
		
        if(!$isegment_val){
            // This is the line that was kicking you out!
			$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		
        $xin_system = $SystemModel->where('setting_id', 1)->first();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		
        if(!$session->has('sup_username')){ 
			$session->setFlashdata('err_not_logged_in',lang('Dashboard.err_not_logged_in'));
			return redirect()->to(site_url('erp/login'));
		}
		if($user_info['user_type'] != 'company' && $user_info['user_type']!='staff'){
			$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
			return redirect()->to(site_url('erp/desk'));
		}
		if($user_info['user_type'] != 'company'){
			if(!in_array('product1',staff_role_resource())) {
				$session->setFlashdata('unauthorized_module',lang('Dashboard.xin_error_unauthorized_module'));
				return redirect()->to(site_url('erp/desk'));
			}
		}
		$data['title'] = lang('Inventory.xin_product_details').' | '.$xin_system['application_name'];
		$data['path_url'] = 'product_detailss';
		$data['breadcrumbs'] = lang('Inventory.xin_product_details');

		$LaptoppriceModel = new \App\Models\LaptoppriceModel();
		$price_groups = $LaptoppriceModel->select('nama_group')->distinct()->findAll();
		$data['price_groups']  = array_unique(array_column($price_groups, 'nama_group'));
		$data['laptop_data']   = $isegment_val;
		$data['subview'] = view('erp/inventory/product_view', $data);
		return view('erp/layout/layout_main', $data); //page load
	}
	// record list
	public function product_list() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
        
		// FIX: We must use ProductsModel here, NOT ProductsssModel!
		$ProductsModel = new \App\Models\ProductsModel(); 
        
		$ConstantsModel = new ConstantsModel();
		$WarehouseModel = new WarehouseModel();
		$xin_system = erp_company_settings();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		
		if($user_info['user_type'] == 'staff'){
			$get_data = $ProductsModel->orderBy('id', 'DESC')->findAll();
		} else {
			$get_data = $ProductsModel->orderBy('id', 'DESC')->findAll();
		}
		$data = array();
		
    	foreach($get_data as $r) {
			$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_view_details').'"><a href="'.site_url().'erp/product-view/'.uencode($r['id']).'"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light"><span class="fa fa-arrow-circle-right"></span></button></a></span>';
			
            if(in_array('product4',staff_role_resource()) || $user_info['user_type'] == 'company') { 
				$delete = '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="'.lang('Main.xin_delete').'"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-toggle="modal" data-target=".delete-modal" data-record-id="'. uencode($r['id']) . '"><i class="feather icon-trash-2"></i></button></span>';
			} else {
				$delete = '';
			}
			
            $gambar = !empty($r['gambar']) ? $r['gambar'] : 'default.png'; 
			$iproduct = '<img src="'.base_url().'/uploads/products/'.$gambar.'" alt="" title="" class="rounded mr-3" height="48">
			<p class="m-0 d-inline-block align-middle font-16">
				<a href="#!" class="text-body">'.$r['nama_laptop'].'</a>
                <br><small class="text-muted">'.$r['kode_laptop'].'</small>
			</p>';
			
			$combhr = $edit.$delete;
			$ivisitor_name = '
				'.$iproduct.'
				<div class="overlay-edit">
					'.$combhr.'
				</div>';
            
			$data[] = array(
				$ivisitor_name,
				$r['price_group'] ?: '-',
				strtoupper($r['procesor']),
				$r['stok'],
				$r['ram'],    
				$r['hardisk']  
			);
		}
		
        $output = array(
			"data" => $data
        );
        echo json_encode($output);
        exit();
    }
	// record list
	public function out_of_stock_list() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$ProductsssModel = new ProductsssModel();
		$ConstantsModel = new ConstantsModel();
		$WarehouseModel = new WarehouseModel();
		$xin_system = erp_company_settings();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if($user_info['user_type'] == 'staff'){
			$get_data = $ProductsssModel->where('company_id',$user_info['company_id'])->where('product_qty',0)->orderBy('product_id', 'ASC')->findAll();
		} else {
			$get_data = $ProductsssModel->where('company_id',$usession['sup_user_id'])->where('product_qty',0)->orderBy('product_id', 'ASC')->findAll();
		}
		$data = array();
		
        foreach($get_data as $r) {
		
			$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_view_details').'"><a href="'.site_url().'erp/product-view/'.uencode($r['product_id']).'"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light"><span class="fa fa-arrow-circle-right"></span></button></a></span>';
			
			$created_at = set_date_format($r['created_at']);
			// category
			$category_info = $ConstantsModel->where('constants_id', $r['category_id'])->first();
			if($category_info){
				$category_name = $category_info['category_name'];
			} else {
				$category_name = '--';
			}
			// warehouse
			$warehouse_info = $WarehouseModel->where('warehouse_id', $r['warehouse_id'])->first();
			if($warehouse_info){
				$warehouse_name = $warehouse_info['warehouse_name'];
			} else {
				$warehouse_name = '--';
			}
			// purchase price
			$purchase_price = number_to_currency($r['purchase_price'], $xin_system['default_currency'],null,0);
			// selling price
			$retail_price = number_to_currency($r['retail_price'], $xin_system['default_currency'],null,0);
			// product rating
			$rating_val = $r['product_rating'];
			$total_stars = '<span class="overall-stars">';
			for ( $i = 1; $i <= 5; $i++ ) {
				if ( round( $rating_val - .49 ) >= $i ) {
					$total_stars .= "<span class='text-warning feather icon-star-on'></span>"; //fas fa-star for v5
				} elseif ( round( $rating_val + .49 ) >= $i ) {
					$total_stars .= "<span class='text-warning feather icon-star'></span>"; //fas fa-star-half-alt for v5
				} else {
					$total_stars .= "<span class='text-warning feather icon-star'></span>"; //far fa-star for v5
				}
			}
			$total_stars .= '</span> ';
			$iproduct = '<img src="'.base_url().'/uploads/products/'.$r['product_image'].'" alt="" title="" class="rounded mr-3" height="48">
			<p class="m-0 d-inline-block align-middle font-16">
				<a href="#!" class="text-body">'.$r['product_name'].'</a>
				<br>
				'.$total_stars.'
			</p>';
			$combhr = $edit;
			$ivisitor_name = '
				'.$iproduct.'
				<div class="overlay-edit">
					'.$combhr.'
				</div>';
			$data[] = array(
				$ivisitor_name,
				$warehouse_name,
				$category_name,
				$r['product_qty'],
				$purchase_price,
				$retail_price,
				$created_at
			);
			
		}
          $output = array(
               //"draw" => $draw,
			   "data" => $data
            );
          echo json_encode($output);
          exit();
     }
	 // record list
	public function expired_product_list() {

		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}		
		$RolesModel = new RolesModel();
		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$ProductsssModel = new ProductsssModel();
		$ConstantsModel = new ConstantsModel();
		$WarehouseModel = new WarehouseModel();
		$xin_system = erp_company_settings();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		if($user_info['user_type'] == 'staff'){
			$get_data = $ProductsssModel->where('company_id',$user_info['company_id'])->where('expiration_date < CURDATE()')->orderBy('product_id', 'ASC')->findAll();
		} else {
			$get_data = $ProductsssModel->where('company_id',$usession['sup_user_id'])->where('expiration_date < CURDATE()')->orderBy('product_id', 'ASC')->findAll();
		}
		$data = array();
		
          foreach($get_data as $r) {
			  
			$edit = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="'.lang('Main.xin_view_details').'"><a href="'.site_url().'erp/product-view/'.uencode($r['product_id']).'"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light"><span class="fa fa-arrow-circle-right"></span></button></a></span>';
			
			$created_at = set_date_format($r['created_at']);
			// category
			$category_info = $ConstantsModel->where('constants_id', $r['category_id'])->first();
			if($category_info){
				$category_name = $category_info['category_name'];
			} else {
				$category_name = '--';
			}
			// warehouse
			$warehouse_info = $WarehouseModel->where('warehouse_id', $r['warehouse_id'])->first();
			if($warehouse_info){
				$warehouse_name = $warehouse_info['warehouse_name'];
			} else {
				$warehouse_name = '--';
			}
			// purchase price
			$purchase_price = number_to_currency($r['purchase_price'], $xin_system['default_currency'],null,0);
			// selling price
			$retail_price = number_to_currency($r['retail_price'], $xin_system['default_currency'],null,0);
			// product rating
			$rating_val = $r['product_rating'];
			$total_stars = '<span class="overall-stars">';
			for ( $i = 1; $i <= 5; $i++ ) {
				if ( round( $rating_val - .49 ) >= $i ) {
					$total_stars .= "<span class='text-warning feather icon-star-on'></span>"; //fas fa-star for v5
				} elseif ( round( $rating_val + .49 ) >= $i ) {
					$total_stars .= "<span class='text-warning feather icon-star'></span>"; //fas fa-star-half-alt for v5
				} else {
					$total_stars .= "<span class='text-warning feather icon-star'></span>"; //far fa-star for v5
				}
			}
			$total_stars .= '</span> ';
			$iproduct = '<img src="'.base_url().'/uploads/products/'.$r['product_image'].'" alt="" title="" class="rounded mr-3" height="48">
			<p class="m-0 d-inline-block align-middle font-16">
				<a href="#!" class="text-body">'.$r['product_name'].'</a>
				<br>
				'.$total_stars.'
			</p>';
			$combhr = $edit;
			$ivisitor_name = '
				'.$iproduct.'
				<div class="overlay-edit">
					'.$combhr.'
				</div>';
			$data[] = array(
				$ivisitor_name,
				$warehouse_name,
				$category_name,
				$r['product_qty'],
				$purchase_price,
				$retail_price,
				$created_at
			);
			
		}
          $output = array(
               //"draw" => $draw,
			   "data" => $data
            );
          echo json_encode($output);
          exit();
     }
	// |||add record|||
	public function add_product() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'add_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
$rules = [
	'name' => [
		'rules'  => 'required',
		'errors' => [
			'required' => lang('Main.xin_error_field_text')
		]
	],
	'category' => [
		'rules'  => 'required',
		'errors' => [
			'required' => lang('Main.xin_error_field_text')
		]
	],
	'qty' => [
		'rules'  => 'required',
		'errors' => [
			'required' => lang('Main.xin_error_field_text')
		]
	],
	'purchase_price' => [
		'rules'  => 'required',
		'errors' => [
			'required' => lang('Main.xin_error_field_text')
		]
	],
	'product_image' => [
		'rules'  => 'uploaded[product_image]|mime_in[product_image,image/jpg,image/jpeg,image/gif,image/png]|max_size[product_image,3072]',
		'errors' => [
			'uploaded' => lang('Main.xin_error_field_text'),
			'mime_in' => 'wrong size'
		]
	]
];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "name" => $validation->getError('name'),
					"category" => $validation->getError('category'),
					"qty" => $validation->getError('qty'),
					"purchase_price" => $validation->getError('purchase_price'),
					"product_image" => $validation->getError('product_image')
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
				} else {
				// upload file
				$product_image = $this->request->getFile('product_image');
				$file_name = $product_image->getName();
				$product_image->move('uploads/products/');
				
                // Grab Foxgeen inputs
				$name = $this->request->getPost('name',FILTER_SANITIZE_STRING);
				$processor = $this->request->getPost('category',FILTER_SANITIZE_STRING); // Reusing category dropdown for processor
				$qty = $this->request->getPost('qty',FILTER_SANITIZE_STRING);
                $ram = $this->request->getPost('ram',FILTER_SANITIZE_STRING);
                $storage = $this->request->getPost('storage',FILTER_SANITIZE_STRING);
				$product_description = $this->request->getPost('product_description',FILTER_SANITIZE_STRING);
				
                $ProductsssModel = new ProductsssModel();

                // --- AUTO-GENERATE KODE LAPTOP (e.g., KDL012) ---
                $lastRecord = $ProductsssModel->orderBy('id', 'DESC')->first();
                if ($lastRecord && !empty($lastRecord['kode_laptop'])) {
                    $lastNumber = (int) substr($lastRecord['kode_laptop'], 3);
                    $newKode = 'KDL' . str_pad($lastNumber + 1, 3, '0', STR_PAD_LEFT);
                } else {
                    $newKode = 'KDL001'; 
                }

				// --- ADD THIS LOGIC BEFORE THE $data ARRAY ---
				$pengecekan_array = $this->request->getPost('pengecekan');
				$kode_pengecekan_final = 'IND000'; 
				if (is_array($pengecekan_array)) {
					$baik_codes = [];
					foreach ($pengecekan_array as $kode => $status) {
						if ($status === 'baik') { $baik_codes[] = $kode; }
					}
					if (count($baik_codes) > 0) { $kode_pengecekan_final = implode(',', $baik_codes); }
				}

				$price_group = $this->request->getPost('price_group', FILTER_SANITIZE_STRING) ?: null;

				$data = [
					'kode_laptop'     => $newKode,
					'nama_laptop'     => $name,
					'procesor'        => $processor,
					'stok'            => $qty,
					'ram'             => $ram,
					'hardisk'         => $storage,
					'catatan'         => $product_description,
					'kondisi'         => 'baik',
					'kode_pengecekan' => $kode_pengecekan_final, // Now saves the checklist!
					'uid'             => $usession['sup_user_id'], // Automatically tag the creator
					'gambar'          => $file_name,
					'price_group'     => $price_group
				];
				
				$result = $ProductsssModel->insert($data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_product_added_msg');
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
				}
				$this->output($Return);
				exit;
			}
		}
	}
	// update record
	public function update_product_image() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}	
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			//$image = service('image');
			// set rules
			$validated = $this->validate([
				'product_image' => [
					'uploaded[product_image]',
					'mime_in[product_image,image/jpg,image/jpeg,image/gif,image/png]',
					'max_size[product_image,4096]',
				],
			]);
			if (!$validated) {
				$Return['error'] = lang('Inventory.xin_product_image_field_error');
			} else {
				$product_image = $this->request->getFile('product_image');
				$file_name = $product_image->getName();
				$product_image->move('uploads/products/');
				/*$image->withFile(filesrc($file_name))
				->fit(100, 100, 'center')
				->save('uploads/products/thumb/'.$file_name);*/
			}
			if($Return['error']!=''){
				$this->output($Return);
			}
			$id = udecode($this->request->getPost('token',FILTER_SANITIZE_STRING));
			$ProductsssModel = new ProductsssModel();
			if ($validated) {
				$data = [
					'product_image'  => $file_name
				];
				$result = $ProductsssModel->update($id, $data);
				$Return['csrf_hash'] = csrf_hash();	
				$Return['result'] = lang('Inventory.xin_product_image_updated_success');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
			exit;
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
			$this->output($Return);
			exit;
		}
	}
	// |||update record|||
	public function update_product() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'name' => [
					'rules'  => 'required',
					'errors' => [
						'required' =>  lang('Main.xin_error_field_text')
					]
				],
				'ram' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],

				'processor' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],

				'screen_size' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],

				'storage' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],

				'qty' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
				'purchase_price' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				]
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "name" => $validation->getError('name'),
					"ram" => $validation->getError('ram'),
					"processor" => $validation->getError('processor'),
					"screen_size" => $validation->getError('screen_size'),
					"storage" => $validation->getError('storage'),
					"qty" => $validation->getError('qty'),
					"purchase_price" => $validation->getError('purchase_price'),
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {				
				$name = $this->request->getPost('name',FILTER_SANITIZE_STRING);
				$ram = $this->request->getPost('ram',FILTER_SANITIZE_STRING);
				$processor = $this->request->getPost('processor',FILTER_SANITIZE_STRING);
				$screen_size = $this->request->getPost('screen_size',FILTER_SANITIZE_STRING);
				$storage = $this->request->getPost('storage',FILTER_SANITIZE_STRING);
				$qty = $this->request->getPost('qty',FILTER_SANITIZE_STRING);
				$purchase_price = $this->request->getPost('purchase_price',FILTER_SANITIZE_STRING);
				$product_description = $this->request->getPost('product_description',FILTER_SANITIZE_STRING);
				$id = udecode($this->request->getPost('token',FILTER_SANITIZE_STRING));
				
				$UsersModel = new UsersModel();
				$MainModel = new MainModel();
				$Moduleattributes = new Moduleattributes();
				$Moduleattributesval = new Moduleattributesval();
				$Moduleattributesvalsel = new Moduleattributesvalsel();
				$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
				if($user_info['user_type'] == 'staff'){
					$company_id = $user_info['company_id'];
					$count_module_attributes = $Moduleattributes->where('company_id',$company_id)->where('module_id',7)->orderBy('custom_field_id', 'ASC')->countAllResults();
					$module_attributes = $Moduleattributes->where('company_id',$company_id)->where('module_id',7)->orderBy('custom_field_id', 'ASC')->findAll();
				} else {
					$company_id = $usession['sup_user_id'];
					$count_module_attributes = $Moduleattributes->where('company_id',$company_id)->where('module_id',7)->orderBy('custom_field_id', 'ASC')->countAllResults();
					$module_attributes = $Moduleattributes->where('company_id',$company_id)->where('module_id',7)->orderBy('custom_field_id', 'ASC')->findAll();
				}
				$i=1;
				if($count_module_attributes > 0){
					foreach($module_attributes as $mattribute) {
						if($mattribute['validation'] == 1){
							if($this->request->getPost($mattribute['attribute'])=='') {
								$Return['error'] = $mattribute['attribute_label'].' '.lang('Main.xin_field_is_required');
							}
						}
						$i++;
					}		
					if($Return['error']!=''){
						$this->output($Return);
					}	
				}
				$pengecekan_array = $this->request->getPost('pengecekan');
				$kode_pengecekan_final = 'IND000'; // Default if everything is broken/empty
				
				if (is_array($pengecekan_array)) {
					$baik_codes = [];
					foreach ($pengecekan_array as $kode => $status) {
						if ($status === 'baik') {
							$baik_codes[] = $kode; // Keep only the good ones!
						}
					}
					if (count($baik_codes) > 0) {
						// Combine them into a single string: "IND002,IND005,IND017"
						$kode_pengecekan_final = implode(',', $baik_codes);
					}
				}

				$price_group = $this->request->getPost('price_group', FILTER_SANITIZE_STRING) ?: null;
				// --- UPDATE THE DATA ARRAY ---
				$data = [
					'nama_laptop'     => $name,
					'ram'             => $ram,
					'procesor'        => $processor,
					'hardisk'         => $storage,
					'stok'            => $qty,
					'catatan'         => $product_description,
					'kode_pengecekan' => $kode_pengecekan_final,
					'price_group'     => $price_group,
				];
				
				$ProductsModel = new \App\Models\ProductsModel();

				// Ambil stok lama sebelum update untuk log
				$oldProduct = $ProductsModel->find($id);
				$oldStok    = $oldProduct['stok'] ?? 0;

				$result = $ProductsModel->update($id, $data);
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					// Log perubahan stok jika berubah
					if ((int)$oldStok !== (int)$qty) {
						$UserlogsModel = new \App\Models\UserlogsModel();
						$namaLaptop = $oldProduct['nama_laptop'] ?? $oldProduct['kode_laptop'] ?? $id;
						$UserlogsModel->insert([
							'user_id'     => $usession['sup_user_id'],
							'action'      => 'UPDATE_STOK',
							'table_name'  => 'mas_laptop',
							'record_id'   => $id,
							'description' => "Stok laptop [{$namaLaptop}] diubah dari {$oldStok} menjadi {$qty}",
							'created_at'  => date('Y-m-d H:i:s'),
						]);
					}
					$Return['result'] = lang('Success.ci_product_updated_msg');
					if($count_module_attributes > 0){
					foreach($module_attributes as $mattribute) {
						
						// update value
						$count_exist_values = $Moduleattributesval->where('user_id',$id)->where('module_attributes_id',$mattribute['custom_field_id'])->countAllResults();
						if($count_exist_values > 0){
							$attr_data = array(
								'attribute_value' => $this->request->getPost($mattribute['attribute']),
							);
							$MainModel->update_attributes_value_record($mattribute['custom_field_id'],$attr_data);
						} else {
							// add value
							if($this->request->getPost($mattribute['attribute']) == ''){
								$file_val = '';
							} else {
								$file_val = $this->request->getPost($mattribute['attribute']);
							}
							$iattr_data = array(
								'company_id' => $company_id,
								'user_id' => $id,
								'module_attributes_id' => $mattribute['custom_field_id'],
								'attribute_value' => $file_val,
								'created_at' => date('Y-m-d h:i:s')
							);
							$Moduleattributesval->insert($iattr_data);
						}
					}
				}
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
				}
				$this->output($Return);
				exit;
			}			
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
			$this->output($Return);
			exit;
		}
	}
	// |||update record|||
	public function update_rating() {
			
		$validation =  \Config\Services::validation();
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		$usession = $session->get('sup_username');	
		if ($this->request->getPost('type') === 'edit_record') {
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$Return['csrf_hash'] = csrf_hash();
			// set rules
			$rules = [
				'product_rating' => [
					'rules'  => 'required',
					'errors' => [
						'required' => lang('Main.xin_error_field_text')
					]
				],
			];
			if(!$this->validate($rules)){
				$ruleErrors = [
                    "product_rating" => $validation->getError('product_rating'),
                ];
				foreach($ruleErrors as $err){
					$Return['error'] = $err;
					if($Return['error']!=''){
						$this->output($Return);
					}
				}
			} else {
				$product_rating = $this->request->getPost('product_rating',FILTER_SANITIZE_STRING);
				$id = udecode($this->request->getPost('token',FILTER_SANITIZE_STRING));
				$data = [
					'product_rating' => $product_rating,
				];
				$ProductsssModel = new ProductsssModel();
				$result = $ProductsssModel->update($id,$data);	
				$Return['csrf_hash'] = csrf_hash();	
				if ($result == TRUE) {
					$Return['result'] = lang('Success.ci_product_rating_updated_msg');
				} else {
					$Return['error'] = lang('Main.xin_error_msg');
				}
				$this->output($Return);
				exit;
			}
		} else {
			$Return['error'] = lang('Main.xin_error_msg');
			$this->output($Return);
			exit;
		}
	}
	// read product record
	public function read_product() {
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		if(!$session->has('sup_username')){ 
			return $this->response->setJSON(['error' => 'Not logged in']);
		}
		$id = $request->getGet('id');
		$ProductsModel = new \App\Models\ProductsModel();
		$product = $ProductsModel->find($id);
		if(!$product){
			return $this->response->setJSON(['error' => 'Product not found']);
		}
		
		$gambar = !empty($product['gambar']) ? $product['gambar'] : 'default.png'; 
		$gambar_url = base_url() . '/uploads/products/' . $gambar;
		
		$data = [
			'token' => uencode($product['id']),
			'nama_laptop' => $product['nama_laptop'],
			'stok' => $product['stok'],
			'catatan' => $product['catatan'],
			'gambar_url' => $gambar_url,
			'procesor' => $product['procesor'],
			'ram' => $product['ram'],
			'hardisk' => $product['hardisk'],
			'kode_pengecekan' => $product['kode_pengecekan'],
			'price_group' => $product['price_group'] ?? '',
		];
		return $this->response->setJSON($data);
	}

	// read record
	public function read_warehouse()
	{
		$session = \Config\Services::session();
		$request = \Config\Services::request();
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}
		$id = $request->getGet('field_id');
		$data = [
				'field_id' => $id,
			];
		if($session->has('sup_username')){
			return view('erp/inventory/dialog_warehouse', $data);
		} else {
			return redirect()->to(site_url('erp/login'));
		}
	}
	// delete record
	public function delete_product() {
		
		if($this->request->getPost('type')=='delete_record') {
			/* Define return | here result is used to return user data and error for error message */
			$Return = array('result'=>'', 'error'=>'', 'csrf_hash'=>'');
			$session = \Config\Services::session();
			$request = \Config\Services::request();
			$usession = $session->get('sup_username');
			$id = udecode($this->request->getPost('_token',FILTER_SANITIZE_STRING));
			$Return['csrf_hash'] = csrf_hash();
			$ProductsssModel = new ProductsssModel();
			$result = $ProductsssModel->where('product_id', $id)->delete($id);
			if ($result == TRUE) {
				$Return['result'] = lang('Success.ci_product_deleted_msg');
			} else {
				$Return['error'] = lang('Main.xin_error_msg');
			}
			$this->output($Return);
		}
	}
}
