<!DOCTYPE html>
<html>

<head>
    <title><?= $title; ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            margin: 40px;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
        }

        .content {
            margin-bottom: 50px;
        }

        .signature-section {
            margin-top: 50px;
        }

        .signature-box {
            text-align: right;
            width: 300px;
            float: right;
        }

        .signature-img {
            border-bottom: 1px solid #000;
            margin-bottom: 5px;
            max-width: 200px;
        }

        .clear {
            clear: both;
        }

        @media print {
            .no-print {
                display: none;
            }

            body {
                margin: 0;
            }
        }
    </style>
</head>

<body onload="window.print();">
    <div class="no-print" style="margin-bottom: 20px;">
        <button onclick="window.print();">Print</button>
        <button onclick="window.close();">Close</button>
    </div>

    <div class="header">
        <h2><?= $xin_system['company_name']; ?></h2>
        <p><?= $xin_system['address_1']; ?>, <?= $xin_system['city']; ?>, <?= $xin_system['state']; ?></p>
    </div>

    <div class="content">
        <?= $signed_contract['contract_text']; ?>
    </div>

    <div class="signature-section">
        <div class="signature-box">
            <p>Ditandatangani pada: <?= date('d F Y H:i', strtotime($signed_contract['signed_at'])); ?></p>
            <p>Oleh,</p>
            <img src="<?= $signed_contract['signature_base64']; ?>" class="signature-img" />
            <p><strong>( <?= $user_info['first_name'] . ' ' . $user_info['last_name']; ?> )</strong></p>
            <p>IP: <?= $signed_contract['ip_address']; ?></p>
        </div>
        <div class="clear"></div>
    </div>
</body>

</html>