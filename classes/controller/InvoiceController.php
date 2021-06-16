<?php

namespace Controller;

use DateTime;
use enums\Company;
use InvoiceSender;
use InvoiceReminder;
use Mailer\ThankYouMailer;
use Readers\InvoicesReader;

class InvoiceController extends Controller
{
    public function readAction($id = '')
    {
        $invoicesReader = new InvoicesReader();

        $companyToEnums = [
            'bww' => Company::BWW(),
            'itec' => Company::ITEC(),
            'thread' => Company::THREAD(),
        ];

        if (!array_key_exists($id, $companyToEnums)) {
            echo json_encode($invoicesReader->Read(null, $id !== 'all'));

            return true;
        }

        $companyEnum = $companyToEnums[$id];
        echo json_encode($invoicesReader->Read($companyEnum));
    }

    public function updateStatusAction($id = '')
    {
        $post = json_decode(file_get_contents('php://input'), true);

        $result = $this->database->query(
            'UPDATE `invoice` SET `status` =' . '
            CASE
                WHEN `status` = 0 THEN 1
                WHEN `status` = 1 THEN -1
                WHEN `status` = -1 THEN 0
            END' .
                ' WHERE `id` = :id',
            [
                ':id' => $post['id']
            ]
        )->rowCount() !== 0 ? true : false;

        $result ? http_response_code(200) : http_response_code(500);
        echo json_encode($result);
    }

    public function sendThankYouForPaymentEmailAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);

        $mailer = new ThankYouMailer();
        $mailer->send($post['id']);
    }

    public function sendAllInvoicesPDFAction()
    {
        $InvoiceSender = new InvoiceSender();
        $InvoiceSender->sendAll();
    }

    public function sendInvoicePDFAction($id = '')
    {
        ob_start();
        $post = json_decode(file_get_contents('php://input'), true);
        // decrement by 1 for compensating UI select box
        // limitation in setting 0 as a value
        $id = ($id ?: -1) - 1;

        if (!$post) {
            echo 'nothing posted';
            http_response_code(400);
            return false;
        }

        $date = new DateTime("first day of -{$id} month");
        $InvoiceSender = new InvoiceSender($date);
        if (!$InvoiceSender->send($post['id'], $post['mode'])) {
            echo 'data fetch failed. most probably no designs exist';
            http_response_code(500);
            return false;
        }
    }

    public function sendPaymentReminderAction()
    {
        ob_start();
        $post = json_decode(file_get_contents('php://input'), true);

        if (!$post) {
            echo 'nothing posted';
            http_response_code(500);
            return false;
        }
        $yearMonth = DateTime::createFromFormat('Y-m-d', $post['date']);
        $InvoiceSender = new InvoiceReminder($yearMonth);
        $InvoiceSender->send($post['id']);
    }
}
