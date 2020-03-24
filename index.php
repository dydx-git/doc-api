<?php

require_once __DIR__.'/../../doc_includes/DatabaseConnection.php';
require __DIR__.'/vendor/autoload.php';
require __DIR__.'/bootstrap.php';

$authTable = new DatabaseTable($pdo, 'authentication', 'id');

$trusted_IPs = array_values($authTable->read(['ip_address']));

$authenticator = new Login($pdo);

foreach ($trusted_IPs as $trusted_IP) {
    if (substr($trusted_IP['ip_address'], 0, 8) == substr($_SERVER['REMOTE_ADDR'], 0, 8)) {
        $isAuthenticated = 'True';

        break;
    }

    $isAuthenticated = 'False';
}

if ('False' == $isAuthenticated) {
    include __DIR__.'/index.html.php';
    if (isset($_POST['password'])) {
        $twoFATable = new BasicAuth($pdo, '2fa_pass', 'id');
        $twoFA_pass = $twoFATable->findAll(['password']);
        if (TokenAuth6238::verify($twoFA_pass[0]['password'], $_POST['password'])) {
            $authTable->insert([
                'ip_address' => $_SERVER['REMOTE_ADDR'], ]);
            $isAuthenticated = true;
            header('Refresh:0');
        }
    }
} else {
    if (!$authenticator->isUserLoggedIn()) {
        if (isset($_POST['username'], $_POST['password'])) {
            $authenticator->authenticate($_POST['username'], $_POST['password']);
            header('Refresh:0');
        } else {
            include __DIR__.'/templates/auth/login.html.php';
        }
    } else {
        $request = $_SERVER['REQUEST_URI'];
        $requestCopy = $request;
        if (strpos($request, '?action') || strpos($request, 'models') || strpos($request, 'views')) {
            $action = parse_url($request, PHP_URL_QUERY); // gets everything after ?
            $action = substr($action, strpos($action, '=') + 1); // gets everything after =
            $url_base = basename($request);
            $url_base = explode('?', $url_base);
            if (strpos($request, 'stats')) {
                $additional_url = 'stats/';
            } elseif (strpos($request, 'emails')) {
                $additional_url = 'emails/';
            } else {
                $additional_url = null;
            }
            if (strpos($request, 'models')) {
                require __DIR__.'/public/models/'.$additional_url.$url_base[0];
            } elseif (strpos($request, 'views')) {
                require __DIR__.'/public/views/'.$additional_url.$url_base[0];
            } else {
                require __DIR__.'/public/'.$url_base[0];
            }
        } else {
            $url_base = basename($request);
            if (false !== strpos($request, '?')) {
                $request = substr($request, 0, strpos($request, '?'));
            }
            switch ($request) {
                case '/doc/':
                    $action = 'design';
                    $title = 'Orders';
                    require __DIR__.'/public/home.php';

                    break;
                case '/doc/index.php':
                    $action = 'design';
                    $title = 'Orders';
                    require __DIR__.'/public/home.php';

                    break;
                case '/doc/design/all':
                    $title = 'All Orders';
                    require __DIR__.'/public/views/all-order.php';

                    break;
                case '/doc/client':
                    $action = 'client';
                    $title = 'Clients';
                    require __DIR__.'/public/home.php';

                    break;
                case '/doc/auth/email':
                    $title = 'Authorizing';
                    header("http://{$_SERVER['HTTP_HOST']}{$_SERVER['REQUEST_URI']}");

                    break;
                case '/doc/stats':
                    $title = 'Revenue + Stats';
                    require __DIR__.'/public/views/stats/nonvisual-stats.php';

                    break;
                case '/doc/collection/bww':
                    $action = 'bww';
                    $title = 'Collection: BWW';
                    require __DIR__.'/public/views/collection.php';

                    break;
                case '/doc/leads':
                    $title = 'Leads: ';
                    require __DIR__.'/templates/leads.html.php';

                    break;
                case '/doc/collection/itec':
                    $action = 'itec';
                    $title = 'Collection: iTec';
                    require __DIR__.'/public/views/collection.php';

                    break;
                case '/doc/collection/thread':
                    $action = 'thread';
                    $title = 'Collection: Thread';
                    require __DIR__.'/public/views/collection.php';

                    break;
                case '/doc/collection/pending':
                    $title = 'Pending Collection';
                    require __DIR__.'/public/views/pending-collection.php';

                    break;
                case '/doc/collection/all':
                    $title = 'All Collection';
                    require __DIR__.'/public/views/all-collection.php';

                    break;
                case '/doc/test':
                    $title = 'Test';
                    require __DIR__.'/test.php';

                    break;
                case '/doc/reset_password':
                    $title = 'Reset Password';
                    $url_base = explode('=', $url_base);
                    if (array_key_exists(1, $url_base)) {
                        $selector = $url_base[1];
                        $selector = explode('&',$selector)[0];
                        $token = $url_base[2];
                    }
                    if (isset($_POST['newPassword'])) {
                        $authenticator->reset_password($selector, $token, $_POST['newPassword']);
                        header("https://www.threadtapes.com/doc");
                    } else {
                        include __DIR__.'/templates/auth/pass-reset.html.php';
                    }

                    break;
                case '/doc/forgot_password':
                    $title = 'Forgot Password';
                    if (isset($_POST['forgotPasswordUsername'])) {
                        $authenticator->forgot_password($_POST['forgotPasswordUsername']);
                    } else {
                        include __DIR__.'/templates/auth/forgot-pass.html.php';
                    }
                    
                    break;
                case '/doc/logout':
                    $authenticator->logout();
                    header('Refresh:0');

                    break;
                default:
                    require __DIR__.'/templates/404.html.php';

                    break;
            }
        }
    }
}
