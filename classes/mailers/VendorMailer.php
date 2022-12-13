<?php

namespace Mailer;

use enums\Company;
use enums\OrderStatus;
use GmailAuthenticator;
use Twig;
use Twig\Extension\DebugExtension;

class VendorMailer extends Mailer
{
    private array $data;
    private array $emailContentByVendor;

    public function __construct(array $data)
    {
        parent::__construct();
        $company = new Company(0);
        $gmail = new GmailAuthenticator($company);
        $this->gmail = $gmail->getMessagesHelper();
        $this->data = $data;
        $this->emailContentByVendor = [];
    }

    public function setEmailBodyByVendor()
    {
        $htmlContentByVendor = [];

        $dataByVendor = $this->addVendorDetailsGroupedByEmail($this->data);
        $this->data = $dataByVendor;

        foreach ($dataByVendor as $vendorid => $details) {
            $htmlContentByVendor[$vendorid] = $this->prepareEmailBody($details);
        }

        $this->emailContentByVendor = $htmlContentByVendor;
    }

    public function prepareEmailBody(array $data): string
    {
        $loader = new Twig\Loader\FilesystemLoader(__DIR__ . '/../../templates');
        $twig = new Twig\Environment($loader, ['debug' => true]);
        $twig->addExtension(new DebugExtension());

        $vendorNames = array_column($data, "vendorname");

        return $twig->render("vendor/reorder.html", [
            'vendorname' => reset($vendorNames),
            'rows' => $data
        ]);
    }

    public function sendAll()
    {
        $vendorIds = array_keys($this->data);
        foreach ($vendorIds as $id) {
            $this->send($id);
        }
    }

    public function send(int $vendorId): bool
    {
        $vendorEmail = array_column($this->data[$vendorId], "email");
        $vendorEmail = reset($vendorEmail);
        $vendorName = array_column($this->data[$vendorId], "vendorname");
        $vendorName = reset($vendorName);

        $emailBody = $this->emailContentByVendor[$vendorId];

        $send = $this->gmail->sendEmail(
            [
                'name' => $vendorName,
                'email' => $vendorEmail
            ],
            'FOLLOW DOC DESIGNS ORDER',
            $emailBody
        );

        if (reset($send->labelIds) === 'SENT') {
            http_response_code(200);
            return true;
        } else {
            http_response_code(500);
            return false;
        }
    }

    private function addVendorDetailsGroupedByEmail($designs)
    {
        $reorder = [];
        $data = $this->database->select(
            "design",
            [
                '[>]vendor' => ['vendorid' => 'id']
            ],
            [
                'design.id' => [
                    'vendor.email',
                    'vendor.id(vendorid)',
                    'design.name(designname)',
                    'vendor.name(vendorname)'
                ]
            ],
            [
                'design.id' => array_column($designs, 'id'),
                'status[!]' => OrderStatus::DONE()->getValue(),
                'ssc[!]' => OrderStatus::DONE()->getValue()
            ]
        );

        foreach ($designs as $order) {
            if (isset($data[$order['id']])) {
                $reorder[$data[$order['id']]['vendorid']][] = $data[$order['id']];
            }
        }

        return $reorder;
    }
}
