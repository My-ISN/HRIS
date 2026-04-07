<?php
use App\Models\SystemModel;
use App\Models\UsersModel;
use App\Models\InvoicesModel;
use App\Models\ProjectsModel;
use App\Models\ConstantsModel;
use App\Models\InvoiceitemsModel;


$request = \Config\Services::request();
$SystemModel = new SystemModel();
$UsersModel = new UsersModel();
$InvoicesModel = new InvoicesModel();
$ProjectsModel = new ProjectsModel();
$ConstantsModel = new ConstantsModel();
$InvoiceitemsModel = new InvoiceitemsModel();

/* Company Details view
*/		
$session = \Config\Services::session();
$usession = $session->get('sup_username');
$request = \Config\Services::request();
$segment_id = $request->uri->getSegment(3);
/////
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
$invoice_id = udecode($segment_id);
$xin_system = erp_company_settings();
$inv_company_info = $UsersModel->where('user_id', $xin_system['company_id'])->first();

$result = $InvoicesModel->where('invoice_id', $invoice_id)->first();
$company_info = $UsersModel->where('user_id', $result['client_id'])->where('user_type', 'customer')->first();
if($company_info){
	$company_contact = $company_info['first_name'].' '.$company_info['last_name'];
	$address_1 = $company_info['address_1'].' '.$company_info['address_2'];
	$cemail = $company_info['email'];
	$ccontact_number = $company_info['contact_number'];
	$csz = $company_info['city'].', '.$company_info['state'].' '.$company_info['zipcode'];
} else {
	$csz = '--';
	$cemail = '--';
	$address_1 = '--';
	$ccontact_number = '--';
	$company_contact = '--';
}
$invoice_items = $InvoiceitemsModel->where('invoice_id', $invoice_id)->findAll();

$ci_erp_settings = $SystemModel->where('setting_id', 1)->first();



if($result['status'] == 0){
	$status = '<span class="badge badge-light-danger">'.lang('Invoices.xin_unpaid').'</span>';
} else if($result['status'] == 1) {
	$status = '<span class="badge badge-light-success">'.lang('Invoices.xin_paid').'</span>';
} else {
	$status = '<span class="badge badge-light-info">'.lang('Projects.xin_project_cancelled').'</span>';
}
$_payment_method = $ConstantsModel->where('type','payment_method')->where('constants_id', $result['payment_method'])->first();
if($_payment_method){
	$ipayment_method = $_payment_method['category_name'];
} else {
	$ipayment_method = '--';
}
?>

<!-- Surat Perjanjian -->
<div class="row justify-content-md-center print-invoice"> 
  <!-- [ basic-alert ] start -->
  <div class="col-md-10"> 
    <!-- [ Invoice ] start -->
    <div class="container">
      <div>
        <div class="card" id="printTable">
          <div class="card-header">
            <h5>
              <?= lang('Invoices.xin_view_invoice').' #'.$result['invoice_number'];?>
            </h5>
            <div class="card-header-right"> <a href="<?= site_url('erp/print-invoice/').$segment_id;?>" target="_blank" class="collapsed btn btn-sm waves-effect waves-light btn-success m-0">
              <?= lang('Invoices.xin_print_download_invoice');?>
              </a>
              <?php if($user_info['user_type'] != 'customer'){ ?>
				  <?php if($result['status'] == 0) { ?>
					  <?php if(in_array('invoice4',staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
                      <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-invoice_id="<?php echo $segment_id; ?>" data-target=".view-modal-data">
                      <?= lang('Invoices.xin_pay_invoice');?>
                      </button>
                      <a href="<?= site_url('erp/invoices/pay-flip/').$segment_id;?>" class="btn btn-sm btn-info">
                        <i class="fas fa-credit-card"></i> Bayar dengan Flip
                      </a>
                      <?php } ?>
                      <?php if(in_array('invoice4',staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
                      <a href="<?= site_url('erp/edit-invoice/').$segment_id;?>" class="collapsed btn btn-sm waves-effect waves-light btn-primary m-0">
                      <?= lang('Main.xin_edit');?>
                      </a>
                      <?php } ?>
                  <?php } ?>
              <?php } ?>
            </div>
          </div>
          <div class="card-body">
            <div class="row ">
              <div class="col-md-8 invoice-contact">
                <div class="invoice-box row">
                  <div class="col-sm-12">
                    <table class="table table-responsive invoice-table table-borderless">
                      <tbody>
                        <tr>
                          <td><a href="#!"><img class="img-fluid" width="171" height="30" src="<?= base_url();?>/uploads/logo/other/<?= $ci_erp_settings['other_logo'];?>" alt="<?= $inv_company_info['company_name'];?>"></a></td>
                        </tr>
                        <tr>
                          <td><?= $inv_company_info['company_name'];?></td>
                        </tr>
                        <tr>
                          <td><?= $inv_company_info['address_1'];?>
                            , <br>
                            <?= $inv_company_info['address_2'];?></td>
                        </tr>
                        <tr>
                          <td><a class="text-secondary" href="mailto:<?= $inv_company_info['email'];?>" target="_top">
                            <?= $inv_company_info['email'];?>
                            </a></td>
                        </tr>
                        <tr>
                          <td><?= $inv_company_info['contact_number'];?></td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
              <div class="col-md-4"></div>
            </div>
            <div class="row mb-4">
              <!-- Baris 1: Nomor & Tanggal -->
              <div class="col-md-4">
                <p class="mb-1"><strong>Nomor</strong> : <?= esc($result['invoice_number'] ?? 'USR169'); ?></p>
              </div>
              <div class="col-md-4">
                <p class="mb-1"><strong>Tanggal</strong> : 
                  <?= isset($result['start_date'], $result['end_date'])
                      ? date('d M Y',strtotime($result['start_date'])) .' s.d '. date('d M Y',strtotime($result['end_date']))
                      : '04 Mei 2025 s.d 06 Mei 2025'; ?>
                </p>
              </div>
              <div class="col-md-4"></div>
            </div>
            <div class="row mb-4">
              <!-- Baris 2: Penyewa & Pihak Istana Komputer -->
              <div class="col-md-4">
                <p class="mb-1"><strong>Penyewa</strong> : <?= esc($company_contact ?? 'ALIFKA AJENG SUSENO'); ?></p>
              </div>
              <div class="col-md-4">
                <p class="mb-1"><strong>Sedang Melihat Sebagai</strong> : <?= esc($user_info['first_name'].' '.$user_info['last_name'] ?? 'RIDWAN'); ?></p>
              </div>
              <div class="col-md-4"></div>
            </div>
            <div class="row">
              <div class="col-sm-12">
                <p class="mb-4">
                  Penyewa dengan ini sepakat untuk menyewa laptop dari Istana Komputer / PT.ISKOM SARANA NUSANTARA 
                  dengan Obyek Sewa, Waktu Sewa dan Biaya Sewa sebagai berikut:
                </p>
              </div>
            </div>
            <div class="row">
              <div class="col-sm-12">
                <div class="bg-light p-4 rounded mb-4">
                  <div class="row">
                    <!-- KIRI: Jenis/Merek & Processor/Harddisk/RAM -->
                  </div>
                </div>
              </div>
            </div>
            <div class="row">
              <div class="col-sm-12">
                <h6>
                  <?= lang('Invoices.xin_terms_condition');?> :
                </h6>
                <div class="row">
                  <div class="col-md-6">
                    <ol start="1">
                      <li>Pihak ISTANA KOMPUTER (selanjutnya disebut pihak PENYEDIA JASA) akan menyediakan Komputer / NoteBook / Peralatan lainnya sesuai dengan penawaran harga yang diminta oleh PELANGGAN (selanjutnya disebut pihak PENYEWA).</li>
                      <li>Pihak PENYEWA bertanggung jawab atas segala kehilangan dan kerusakan fisik sebagian atau seluruh Komputer / Notebook / Peralatan lainnya yang disewa. Dan bila terjadi kerusakan atau kehilangan, pihak PENYEWA bersedia mengganti ataupun membayar ganti rugi perangkat tersebut sesuai harga pasar yang berlaku saat itu. Termasuk di dalamnya kerusakan ataupun kehilangan sebagian atau seluruh perangkat yang disewakan diakibatkan karena bencana alam, gempa bumi, kebanjiran, kebakaran, perampokan, pencurian, tersiram cairan, kehujanan ataupun hal lainnya.</li>
                      <li>Pihak PENYEDIA JASA tidak menyewakan Operating System / Software, yang disewakan hanya hardwarenya saja.</li>
                      <li>Pihak PENYEDIA JASA tidak meng-instal Software, dan akan memberikan bantuan Technical Support hanya pada peralatan yang disewakan saja, tidak termasuk software di dalamnya.</li>
                      <li>Apabila pihak PENYEWA ingin memperpanjang kontrak sewa perangkat Komputer / NoteBook / Peralatan lainnya diharapkan menghubungi pihak PENYEDIA JASA melalui telepon / email, tiga hari sebelum masa kontrak berakhir.</li>
                      <li>Pihak PENYEDIA JASA tidak bertanggung jawab terhadap data yang tertinggal di dalam Komputer / NoteBook / Peralatan lainnya, ataupun kerusakan data yang disebabkan oleh kerusakan hardware, virus, gangguan listrik, dan lain-lain.</li>
                    </ol>
                  </div>
                  <div class="col-md-6">
                    <ol start="7">
                      <li>Pihak PENYEDIA JASA akan memperbaiki / mengganti Komputer / NoteBook / Peralatan lainnya yang disewa apabila mengalami kerusakan, paling lambat 1 x 24 jam (hari kerja) setelah pihak PENYEWA melaporkan kerusakan.</li>
                      <li>Semua peralatan Komputer / NoteBook / Peralatan lainnya disegel dengan stiker dan tidak diperkenankan untuk dibuka.</li>
                      <li>Tidak ada pemotongan harga sewa / pengembalian uang apabila PENYEWA mempersingkat masa sewa atau mengurangi jumlah unit yang disewa.</li>
                      <li>Komputer / NoteBook / Peralatan lainnya yang disewakan tidak boleh dibeli oleh pihak PENYEWA.</li>
                      <li>Dengan melakukan transaksi dengan PENYEDIA JASA, berarti pihak PENYEWA menyetujui isi SURAT PERJANJIAN SEWA ini dan bersedia mengikuti ketentuan ini.</li>
                      <li>Apabila pihak PENYEWA lalai dalam menepati jadwal pembayaran maka barang yang disewa akan ditarik kembali oleh pihak PENYEDIA JASA dan pihak PENYEWA wajib membayar biaya sewa barang terhitung sejak 1 hari setelah barang diterima sampai saat penarikan barang dengan perhitungan sesuai dengan penawaran / daftar harga dari PENYEDIA JASA.</li>
                      <li>Jika PENYEWA tidak ada kabar atau tidak bisa dihubungi, PENYEDIA JASA diperbolehkan menghubungi pihak keluarga, RT/RW setempat, atau tetangga, jika penyewa tidak bertanggung jawab, seperti menjual atau menghilangkan barang, PENYEDIA JASA diperbolehkan melaporkan kepada pihak yang berwajib atau menyebarkan informasi pribadi di media sosial, poster, tempat kerja, sekolah dll.</li>
                    </ol>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <!-- [ Invoice ] end --> 
  </div>
  <!-- [ basic-alert ] end --> 
</div>



<!-- Surat Serah Terima -->
<div class="row justify-content-md-center print-invoice"> 
  <!-- [ basic-alert ] start -->
  <div class="col-md-10"> 
    <!-- [ Invoice ] start -->
    <div class="container">
      <div>
        <div class="card" id="printTable">
          <div class="card-header">
            <h5>
              <?= lang('Invoices.xin_view_invoice').' #'.$result['invoice_number'];?>
            </h5>
            <div class="card-header-right"> <a href="<?= site_url('erp/print-invoice/').$segment_id;?>" target="_blank" class="collapsed btn btn-sm waves-effect waves-light btn-success m-0">
              <?= lang('Invoices.xin_print_download_invoice');?>
              </a>
              <?php if($user_info['user_type'] != 'customer'){ ?>
				  <?php if($result['status'] == 0) { ?>
					  <?php if(in_array('invoice4',staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
                      <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-invoice_id="<?php echo $segment_id; ?>" data-target=".view-modal-data">
                      <?= lang('Invoices.xin_pay_invoice');?>
                      </button>
                      <a href="<?= site_url('erp/invoices/pay-flip/').$segment_id;?>" class="btn btn-sm btn-info">
                        <i class="fas fa-credit-card"></i> Bayar dengan Flip
                      </a>
                      <?php } ?>
                      <?php if(in_array('invoice4',staff_role_resource()) || $user_info['user_type'] == 'company') { ?>
                      <a href="<?= site_url('erp/edit-invoice/').$segment_id;?>" class="collapsed btn btn-sm waves-effect waves-light btn-primary m-0">
                      <?= lang('Main.xin_edit');?>
                      </a>
                      <?php } ?>
                  <?php } ?>
              <?php } ?>
            </div>
          </div>
          <div class="card-body">
            <div class="row ">
              <div class="col-md-8 invoice-contact">
                <div class="invoice-box row">
                  <div class="col-sm-12">
                    <table class="table table-responsive invoice-table table-borderless">
                      <tbody>
                        <tr>
                          <td><a href="#!"><img class="img-fluid" width="171" height="30" src="<?= base_url();?>/uploads/logo/other/<?= $ci_erp_settings['other_logo'];?>" alt="<?= $inv_company_info['company_name'];?>"></a></td>
                        </tr>
                        <tr>
                          <td><?= $inv_company_info['first_name'].' '.$inv_company_info['last_name'];?></td>
                        </tr>
                        <tr>
                          <td><?= $inv_company_info['address_1'];?>
                            , <br>
                            <?= $inv_company_info['address_2'];?></td>
                        </tr>
                        <tr>
                          <td><a class="text-secondary" href="mailto:<?= $inv_company_info['email'];?>" target="_top">
                            <?= $inv_company_info['email'];?>
                            </a></td>
                        </tr>
                        <tr>
                          <td><?= $inv_company_info['contact_number'];?></td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
              <div class="col-md-4"></div>
            </div>
            <div class="row mb-4">
              <!-- KOLOM KIRI: PIHAK PERTAMA -->
              <div class="col-md-6">
                <p class="mb-2"><strong>Nama :</strong>
                  <?= esc($first_party['name']   ?? 'Ridwan'); ?>
                </p>
                <p class="mb-2"><strong>Alamat :</strong>
                  <?= esc($first_party['address'] ?? 'KP. LENGKONG GUDANG, RT 05/01, SERPONG, TANGSEL.'); ?>
                </p>
                <p class="mt-4">Selanjutnya disebut <strong>PIHAK PERTAMA</strong></p>
              </div>
              <!-- KOLOM KANAN: PIHAK KEDUA -->
              <div class="col-md-6">
                <p class="mb-2"><strong>Nama :</strong>
                  <?= esc($second_party['name']    ?? 'ALIFKA AJENG SUSENO'); ?>
                </p>
                <p class="mb-2"><strong>Alamat :</strong>
                  <?= esc($second_party['address'] ?? 'Dki Jakarta, Kota Adm. Jakarta Selatan, Jagakarsa, Ciganjur, Jalan Mlh Kahfi 1 Gang Keranji Rt 006/006 Perum Hanif Cluster No. 80, Indonesia.'); ?>
                </p>
                <p class="mt-4">Selanjutnya disebut <strong>PIHAK KEDUA</strong></p>
              </div>
            </div>
            <div class="row">
              <div class="col-sm-12">
                <p class="mb-4">
                  PIHAK PERTAMA menyerahkan barang kepada PIHAK KEDUA, dan PIHAK KEDUA menyatakan telah menerima barang dari
                  PIHAK PERTAMA berupa daftar terlampir :
                </p>
              </div>
            </div>
            <div class="row">
              <div class="col-sm-12">
                <div class="bg-light p-4 rounded mb-4">
                  <div class="table-responsive">
                    <table class="table table-bordered mb-0">
                      <thead class="thead-light">
                        <tr>
                          <th colspan="2" class="text-center">DESCRIPTION</th>
                        </tr>
                      </thead>
                      <tbody>
                        <!-- Baris pertama: ringkasan laptop -->
                        <tr>
                          <td colspan="2">
                            <strong>
                              <?= 'Laptop ' 
                                .(isset($result['device_brand']) ? $result['device_brand'] : 'Lenovo B490')
                                .' Core '.(isset($result['processor']) ? $result['processor'] : 'i3')
                                .', RAM '.(isset($result['ram']) ? $result['ram'] : '4 GB')
                                .', SSD '.(isset($result['storage']) ? $result['storage'] : '128 GB');
                              ?>
                            </strong>
                          </td>
                        </tr>
                        <?php
                        // Ambil nama-nama item dari invoice_items
                        $descs = array_column($invoice_items, 'item_name');
                        // Cetak per dua kolom
                        for ($i = 0; $i < count($descs); $i += 2) {
                            $left  = $descs[$i];
                            $right = isset($descs[$i+1]) ? $descs[$i+1] : '';
                            echo '<tr>';
                            echo '  <td>'.esc($left).'</td>';
                            echo '  <td>'.esc($right).'</td>';
                            echo '</tr>';
                        }
                        ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
            <div class="row">
              <div class="col-sm-12">
                <p>
                  Demikianlah berita acara serah terima barang ini di perbuat oleh kedua belah pihak, adapun barang-barang tersebut dalam
                  keadaan baik dan cukup, sejak penandatanganan berita acara ini, maka barang tersebut, menjadi tanggung jawab PIHAK
                  KEDUA, memelihara / merawat dengan baik serta dipergunakan dengan semestinya.
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <!-- [ Invoice ] end --> 
  </div>
  <!-- [ basic-alert ] end --> 
</div>