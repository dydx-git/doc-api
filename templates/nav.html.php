<!DOCTYPE html>
<html lang="en" >
  <head>
    <meta charset="UTF-8">
    <?php if (isset($title) && !is_null($title)) { ?>
      <title><?php echo $title; ?></title>
    <?php } ?>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css">
    <link rel='stylesheet prefetch' href='https://fonts.googleapis.com/icon?family=Material+Icons'>
    <link href="https://fonts.googleapis.com/css?family=Roboto:400,500" rel="stylesheet">
    <link rel="stylesheet" href="/../doc/css/nprogress.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.6-rc.0/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2-bootstrap-theme/0.1.0-beta.10/select2-bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdn.datatables.net/rowreorder/1.2.5/css/rowReorder.dataTables.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="/../doc/css/style.css">
    <link rel="stylesheet" href="/../doc/css/revenue.css">
    <script src="/doc/js/svg-inject.min.js"></script>
    <script  src="https://unpkg.com/nprogress@0.2.0/nprogress.js"></script>
    <link rel="manifest" href="../app.webmanifest">
    <link rel="icon" type="image/png" href="/doc/public/favicon-32x32.png" sizes="32x32" />
    <script>
    // Check that service workers are registered
    if ('serviceWorker' in navigator) {
      // Use the window load event to keep the page load performant
      window.addEventListener('load', () => {
        navigator.serviceWorker.register('/doc/sw.js');
      });
    }
    </script>
  </head>
  <body style="background-color: #000000">
    <nav style="margin-bottom: 25px;">
      <div class="nav-wrapper #212121 grey darken-4">
        <a href="" class="brand-logo right" onclick="return false;"><img src="/doc/img/doc-logo.png" height="70px"></a>
        <ul class="left">
          <li><a href="/doc/">Orders</a></li>
          <li><a href="/doc/client">Clients</a></li>
          <li><a href="/doc/leads">Leads</a></li>
          <li><a href="/doc/stats">Revenue + Stats</a></li>
          <a class='dropdown-button btn' href='' data-target='dropdown1' style="color: LightGreen;" onclick="return false;">Collection</a>
          <!-- Dropdown Structure -->
          <ul id='dropdown1' class='dropdown-content' style="width: 9.8%;">
            <li><a href="/doc/collection/bww">BWW</a></li>
            <li><a href="/doc/collection/itec">iTec</a></li>
            <li><a href="/doc/collection/thread">Thread</a></li>
            <li><a href="/doc/collection/pending">Pending</a></li>
            <li><a href="/doc/collection/all">Total</a></li>
          </ul>
        </ul>
      </div>
    </nav>
    <?php if ($this->authenticator->isUserLoggedIn()) { ?>
      <div class="right white-text" 
           style="margin-right: 28px;
                  margin-top: -10px">
                    Signed in as <a class="tooltipped"
                                    href="/doc/logout"
                                    data-position="top"
                                    data-tooltip="Logout">
                                    <?php echo $this->authenticator->get_username(); ?>
                                  </a>
        </div>
    <?php } ?>
