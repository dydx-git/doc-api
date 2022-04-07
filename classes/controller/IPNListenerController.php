<?php

namespace Controller;

use Mdb\PayPal\Ipn\ListenerBuilder\Guzzle\InputStreamListenerBuilder as ListenerBuilder;
use Mdb\PayPal\Ipn\Event\MessageVerifiedEvent;
use Mdb\PayPal\Ipn\Event\MessageInvalidEvent;
use Mdb\PayPal\Ipn\Event\MessageVerificationFailureEvent;

class IPNListenerController extends Controller
{
    public function readAction()
    {
        $listenerBuilder = new ListenerBuilder();

        $listener = $listenerBuilder->build();

        $listener->listen();

        $listener->onVerified(function (MessageVerifiedEvent $event) {
            $ipnMessage = $event->getMessage();
            $paymentStatus = $ipnMessage->get("payment_status");
            $addressCity = $ipnMessage->get("address_city");
            $payerEmail = $ipnMessage->get("payer_email");
            $addressName = $ipnMessage->get("address_name");
            $paymentAmount = $ipnMessage->get("payment_gross");

            error_log(json_encode([
                $paymentStatus,
                $addressCity,
                $payerEmail,
                $addressName,
                $paymentAmount
            ]));

            http_response_code(200);
            return true;
        });

        $listener->onInvalid(function (MessageInvalidEvent $event) {
            $ipnMessage = $event->getMessage();

            http_response_code(500);
            return false;
        });

        $listener->onVerificationFailure(function (MessageVerificationFailureEvent $event) {
            $error = $event->getError();

            http_response_code(500);
            return false;
        });
    }
}
