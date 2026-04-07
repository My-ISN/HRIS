<!-- bingung w wadehel -->

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title><?= lang('Invoices.xin_invoice_due') ?></title>
    <style>
        /* Email styles */
        .email-wrapper {
            max-width: 600px;
            margin: 0 auto;
            font-family: Arial, sans-serif;
            line-height: 1.6;
        }
        .header {
            background-color: #f8f9fa;
            padding: 20px;
            text-align: center;
        }
        .bill-details {
            padding: 20px;
            border: 1px solid #dee2e6;
            margin: 20px 0;
        }
        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 0.9em;
        }
        .due-date {
            color: #dc3545;
            font-weight: bold;
        }
        .payment-button {
            background-color: #007bff;
            color: white !important;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 4px;
            display: inline-block;
            margin: 15px 0;
        }
        .footer {
            text-align: center;
            color: #6c757d;
            font-size: 0.9em;
            padding: 20px;
        }
    </style>
</head>
<body>
    <div class="email-wrapper">
        <div class="header">
            <h2><?= lang('Invoices.xin_invoice_due_reminder') ?></h2>
            <p><?= "" //$xin_system['company_name'] ?></p>
        </div>

        <div class="bill-details">
            <table width="100%" cellpadding="8">
		<thead>
                    <tr>
                        <th>#</th>
                        <th>Bill Name</th>
                        <th>Due Date</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <?php 
                            $no = 1;
                            foreach ($bills as $bill) {
                                ?>
                                    <td>
                                        <?= $no++ ?>
                                    </td>
                                    <td>
                                        <?= $bill["bill_name"] ?>
                                    </td>
                                    <td>
                                        <?= $bill["due_date"] ?>
                                    </td>
                                <?php
                            }
                        ?>
                        
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>