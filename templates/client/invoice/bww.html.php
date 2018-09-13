<!DOCTYPE html>
<html lang="en" >
    <head>
        <meta charset="UTF-8">
        <title>BWW Invoice</title>
        <link href="https://fonts.googleapis.com/css?family=Comfortaa:300,400" rel="stylesheet">
        <link rel='stylesheet prefetch' href='https://cdnjs.cloudflare.com/ajax/libs/foundation/6.3.1/css/foundation-flex.min.css'>
        <link rel='stylesheet prefetch' href='https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css'>
        <link rel="stylesheet" href="/../doc/css/invoice/bww.css">
        
    </head>
    <body>
        <section class="row">
            <div class="callout large invoice-container">
                <table class="invoice">
                    <tr class="header">
                        <td class="">
                            <img src="https://www.buffalowebwork.org/img/logo.png" alt="Buffalo Web Work" />
                        </td>
                        <td class="align-right">
                            <h2>Invoice #<?=$result?></h2>
                        </td>
                    </tr>
                    <tr class="intro">
                        <td class="">
                            Hello, <?=$client['name']?><br>
                            Thank you for your business.
                        </td>
                        <td class="text-right">
                            <span class="num">Invoice for the month of</span><br>
                            <?=$now->format('F Y')?>
                        </td>
                    </tr>
                    <tr class="details">
                        <td colspan="2">
                            <table>
                                <thead>
                                    <tr>
                                        <th class="id">Serial No.</th>
                                        <th class="desc">Order Name</th>
                                        <th>Date</th>
                                        <th class="amt">Price</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($designs as $design):
                                    $date = new DateTime($design['date']);
                                    $amount += $design['price'];?>
                                    <tr class="item">
                                        <td class="id num"><?=$scount++?></td>
                                        <td class="desc"><?=$design['name']?></td>
                                        <td><?=$date->format('jS F')?></td>
                                        <td class="amt">$<?=$design['price']?></td>
                                    </tr>
                                    <?php endforeach;?>
                                </tbody>
                            </table>
                        </td>
                    </tr>
                    <tr class="totals">
                        <td></td>
                        <td>
                            <table>
                                <tr class="subtotal">
                                    <td class="num">Subtotal</td>
                                    <td class="num">$<?=$amount?></td>
                                </tr>
                                <?php if ($client['paym'] == 'tc'): 
                                    $client['paym'] = 'Not Available'?>
                                <tr class="fees">
                                    <td class="num">Transaction Charges</td>
                                    <td class="num">3.2% is <?php
                                        $charges = $amount*(3.2/100);
                                        echo money_format('%.2n', $charges);?>
                                    </td>
                                </tr>
                                <?php elseif ($client['paym'] == 'pp'): 
                                    $client['paym'] = 'PayPal'?>
                                <tr class="fees">
                                    <td class="num">PayPal Charges</td>
                                    <td class="num">2.9% is <?php
                                        $charges = $amount*(2.9/100);
                                        echo money_format('%.2n', $charges);?>
                                    </td>
                                </tr>
                                <?php elseif ($client['paym'] == 'cc'): 
                                    $client['paym'] = 'Credit Card'?>
                                <tr class="fees">
                                    <td class="num">CC Processing Fees</td>
                                    <td class="num">2.39% is <?php
                                        $charges = $amount*(2.39/100);
                                        echo money_format('%.2n', $charges);?>
                                    </td>
                                </tr>
                                <?php elseif ($client['paym'] == 'ch'):
                                $charges=0;
                                $client['paym'] = 'Check'?>
                                <?php endif; ?>
                                <tr class="total">
                                    <td>Balance Due</td>
                                    <td>$<?=money_format('%.2n', $amount+$charges);?></td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
                
                <section class="additional-info">
                    <div class="row">
                        <div class="columns">
                            <h5>Billing Information</h5>
                            <p><?php
                            if (strlen($client['email']) > 25) {
                                $email = explode("/", $client['email']);
                                echo $email[0] . "\n and \n" .count($email) . " more";
                            } else {
                                echo $client['email'];
                            }
                                ?><br>
                                <?=$client['phone']?><br>
                                <?=$client['address']?><br>
                            </p>
                        </div>
                        <div class="columns">
                            <h5>Payment Method</h5>
                            <p><?=$client['paym']?></p>
                        </div>
                    </div>
                    <div class="row" style="margin-top: -100px">
                        <div class="columns"></div>
                        <div class="columns"><br>
                            <h5>Our Address</h5>
                            P.O. Box 721<br>
                            Stone Mountain, GA 30086<br>
                            Phone: (347) 308-7374<br>
                        </div>  
                    </div>
                </section>
            </div>
        </section>
        <script src='https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js'></script>
        <script src='https://cdnjs.cloudflare.com/ajax/libs/foundation/6.3.1/js/foundation.js'></script>
    </body>
</html>