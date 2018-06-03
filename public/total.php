<?php
    include __DIR__ . "/../includes/DatabaseConnection.php";
    require __DIR__ . "/../classes/DatabaseTable.php";
    require __DIR__ . "/../classes/InvoiceTable.php";
    include __DIR__."/../templates/nav.html.php";

    $now = new DateTime();
    $now->modify('-1 month');
    $invoicesTable = new Invoice($pdo, 'invoice', 'id');
    $companiesTable = new CRUD($pdo, 'company', 'id');
    $clientsTable = new CRUD($pdo, 'client', 'id');

    $result = $invoicesTable->findAll(['awss', 'clientid'], $now->format('Y-m-d'));

    $company = 2;
    $buffalototal = 0;
    foreach ($result as $collection) {
        $client = $clientsTable->findByCompany($collection['clientid'], $company, ['name']);

        if (empty($client)) {
            unset($collection);
        } else {
            $collection['awss'] = floatval($collection['awss']);
            unset($collection['clientid']);
            foreach($collection as $each){
                $buffalototal = $buffalototal + $each;
            }
        }
    }

    $company = 1;
    $itectotal = 0;
    foreach ($result as $collection) {
        $client = $clientsTable->findByCompany($collection['clientid'], $company, ['name']);

        if (empty($client)) {
            unset($collection);
        } else {
            $collection['awss'] = floatval($collection['awss']);
            unset($collection['clientid']);
            foreach($collection as $each){
                $itectotal = $itectotal + $each;
            }
        }
    }

    $company = 3;
    $threadtotal = 0;

    foreach ($result as $collection) {
        $client = $clientsTable->findByCompany($collection['clientid'], $company, ['name']);

        if (empty($client)) {
            unset($collection);
        } else {
            $collection['awss'] = floatval($collection['awss']);
            unset($collection['clientid']);
            foreach($collection as $each){
                $threadtotal = $threadtotal + $each;
            }
        }
    }

    $total = $buffalototal + $itectotal + $threadtotal;
?>

<div class="container">
    <div class="row" style="padding: 10px;">
      <div class="card #424242 grey darken-3 col s12 m6 offset-m3 center">
        <h3>Total revenue for <?=$now->format('M')?></h3>
        <h1 class="#1b5e20 green-text darken-4">$<?=$total?></h1>
      </div>
      <div class="card #424242 grey darken-3 col s4 center">
        <h4>Buffalo Web Work</h4>
        <div class="icon" style="margin-top: -20px; margin-bottom: -10px;">
            <div class="circle">
                <h3 class="green-text" style="margin-top: 68px;">
                    $<?=$buffalototal?>
                </h3>
            </div>
        </div>
      </div>
      <div class="card #424242 grey darken-3 col s4 center">
        <h4>iTec Designs</h4>
        <div class="icon" style="margin-top: -20px; margin-bottom: -10px;">
            <div class="circle">
                <h3 class="green-text" style="margin-top: 68px;">
                    $<?=$itectotal?>
                </h3>
            </div>
        </div>
      </div>
      <div class="card #424242 grey darken-3 col s4 center">
      <h4>Thread Tapes</h4>
      <div class="icon" style="margin-top: -20px; margin-bottom: -10px;">
            <div class="circle">
                <h3 class="green-text" style="margin-top: 68px;">
                    $<?=$threadtotal?>
                </h3>
            </div>
        </div>
      </div>
    </div>
</div>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>
<script src='https://cdnjs.cloudflare.com/ajax/libs/materialize/0.97.0/js/materialize.min.js'></script>
<script>
        $( document ).ready(function() {
            $('.dropdown-button').dropdown({
              inDuration: 300,
              outDuration: 225,
              constrain_width: false, // Does not change width of dropdown to that of the activator
              hover: false, // Activate on click
              alignment: 'left', // Aligns dropdown to left or right edge (works with constrain_width)
              gutter: 0, // Spacing from edge
              belowOrigin: false // Displays dropdown below the button
            });
        });
</script>

</body>