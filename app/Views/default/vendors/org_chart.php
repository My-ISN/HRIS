<?php
/*
 * ===========================================================================
 * FINAL FIX: CONNECTED ROOT NODE
 * Fixes: "Floating" Root Node by forcing the connector line CSS.
 * ===========================================================================
 */

use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Models\DepartmentModel;
use App\Models\DesignationModel;
use App\Models\StaffdetailsModel;

$RolesModel = new RolesModel();
$UsersModel = new UsersModel();
$SystemModel = new SystemModel();
$DepartmentModel = new DepartmentModel();
$DesignationModel = new DesignationModel();
$StaffdetailsModel = new StaffdetailsModel();

$session = \Config\Services::session();
$usession = $session->get('sup_username');
$request = \Config\Services::request();

// --- 1. SETUP COMPANY ID ---
$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
if ($user_info['user_type'] == 'staff') {
    $company_id = $user_info['company_id'];
} else {
    $company_id = $usession['sup_user_id'];
}

// --- 2. FETCH ROOT NODE ---
$user_chart = $UsersModel->where('user_id', $company_id)->first();

$root_photo = 'default_profile.jpg'; 
$root_name = 'Company';
$root_title = 'Head Office';

if ($user_chart) {
    $root_photo = $user_chart['profile_photo'];
    $root_name = $user_chart['first_name'] . ' ' . $user_chart['last_name'];
    $root_title = $user_chart['company_name'];
}

// --- 3. FETCH DEPARTMENTS ---
$main_department = $DepartmentModel->where('company_id', $company_id)->where('department_head!=', 0)->findAll();
?>

<link rel="stylesheet" href="<?= base_url(); ?>/assets/plugins/orgchart/css/jquery.orgchart.css">

<style>
    /* =========================================
       1. CONTAINER SETUP
       ========================================= */
    #chart-container {
        position: relative;
        display: block;
        height: 750px;
        width: 100%;
        background-color: #f4f6f9 !important; /* Clean Gray Background */
        border-radius: 8px;
        overflow: auto;
        border: 1px solid #e9ecef;
        text-align: center;
    }

    .orgchart {
        background-image: none !important; 
        background-color: transparent !important;
        padding-top: 20px;
    }
    
    /* Fix table structure to prevent gaps */
    .orgchart table {
        border-collapse: separate !important;
        border-spacing: 0 !important;
    }

    /* =========================================
       2. CONNECTOR LINES (SUPER FORCED FIX)
       ========================================= */
    
    /* 1. The Vertical Line leaving the node (Down) */
    .orgchart .lines .downLine {
        background-color: #8898aa !important;
        margin: 0px auto !important;
        height: 20px !important;
        width: 2px !important;
        float: none !important;
    }

    /* 2. The Horizontal Line connecting children (Top) */
    .orgchart .lines .topLine {
        border-top: 2px solid #8898aa !important;
    }
    
    /* 3. The Vertical Lines entering the children (Up) */
    .orgchart .lines .rightLine { border-right: 2px solid #8898aa !important; }
    .orgchart .lines .leftLine { border-left: 2px solid #8898aa !important; }

    /* 4. EMERGENCY FIX: If the root line is still missing, this draws a fake one */
    .orgchart .node:first-child::after {
        content: '';
        position: absolute;
        bottom: -20px; /* Push it down below the card */
        left: 50%;
        width: 2px;
        height: 20px;
        background-color: #8898aa;
        transform: translateX(-50%);
        z-index: 0;
    }

    /* =========================================
       3. CARD STYLING
       ========================================= */
    .orgchart .node {
        width: 180px !important;
        background: #fff;
        border: none !important;
        border-radius: 10px;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
        padding: 15px 10px;
        display: flex;
        flex-direction: column;
        align-items: center;
        margin-bottom: 0; 
        position: relative; /* Needed for the ::after fix above */
    }
    
    .orgchart .node:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(94, 114, 228, 0.15);
        z-index: 20;
    }

    .node-avatar {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid #fff;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        margin-bottom: 8px;
    }

    .orgchart .node .title {
        background-color: transparent !important;
        color: #32325d !important;
        font-size: 13px !important;
        font-weight: 700 !important;
        width: 100% !important;
        padding: 0 !important;
        text-overflow: ellipsis;
        white-space: nowrap;
        overflow: hidden;
        border: none !important;
        margin-bottom: 3px;
    }

    .orgchart .node .content {
        background-color: transparent !important;
        color: #8898aa !important;
        font-size: 11px !important;
        font-weight: 600 !important;
        text-transform: uppercase;
        width: 100% !important;
        border: none !important;
    }
    
    .edge, .second-menu-icon { display: none !important; }
</style>

<div id="chart-container"></div>

<script type="text/javascript" src="<?= base_url(); ?>/assets/plugins/orgchart/js/html2canvas.min.js"></script>
<script type="text/javascript" src="<?= base_url(); ?>/assets/plugins/orgchart/js/jquery.orgchart.js"></script>
<script type="text/javascript">
  $(function() {

    // DATA
    var datascource = {
      'profile': '<?= base_url(); ?>/uploads/users/thumb/<?= $root_photo; ?>',
      'name': '<?= $root_name; ?>',
      'title': '<?= $root_title; ?>',
      'children': [
        <?php foreach ($main_department as $idepartment) { ?>
          <?php 
            $idep_head = $UsersModel->where('user_id', $idepartment['department_head'])->first(); 
            $head_photo = 'default_profile.jpg'; 
            $head_name = 'Vacant';
            
            if ($idep_head) {
                $head_photo = $idep_head['profile_photo'];
                $head_name = $idep_head['first_name'] . ' ' . $idep_head['last_name'];
            }
          ?> 
          {
            'profile': '<?= base_url(); ?>/uploads/users/thumb/<?= $head_photo; ?>',
            'name': '<?= $head_name; ?>',
            'title': '<?= $idepartment['department_name']; ?>',
            'children': [
              <?php 
                $subdesign = $DesignationModel->where('department_id', $idepartment['department_id'])->first(); 
                $idesignation = ($subdesign != null) ? $StaffdetailsModel->where('designation_id', $subdesign['designation_id'])->findAll() : null; 
                
                if ($idesignation != null): foreach ($idesignation as $sdesign) { 
                  $edesignation = $DesignationModel->where('designation_id', $sdesign['designation_id'])->first();
                  $iuser = $UsersModel->where('user_id', $sdesign['user_id'])->first(); 
                  if ($iuser) {
              ?>
                  {
                    'profile': '<?= base_url(); ?>/uploads/users/thumb/<?= $iuser['profile_photo']; ?>',
                    'name': '<?= $iuser['first_name'] . ' ' . $iuser['last_name']; ?>',
                    'title': '<?= $edesignation['designation_name']; ?>'
                  },
              <?php } } endif; ?>
            ]
          },
        <?php } ?>
      ]
    };

    // RENDER
    var oc = $('#chart-container').orgchart({
      'data': datascource,
      'nodeID': 'profile',
      'nodeTitle': 'name',
      'nodeContent': 'title',
      'verticalLevel': 3,
      'visibleLevel': 4,
      'pan': true,
      'zoom': true,
      'zoominLimit': 5,
      'direction': 't2b',
      'createNode': function($node, data) {
        var avatarUrl = data.profile;
        var avatarImg = '<img src="' + avatarUrl + '" class="node-avatar">';
        $node.prepend(avatarImg);
      }
    });
  });
</script>