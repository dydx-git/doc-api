<?php

use Controller\StatisticsController;
use enums\Company;
use Mailer\Mailer;
use Medoo\Medoo;
use Readers\ClientsReader;
use Readers\CompaniesReader;
use Readers\OrdersReader;

class ReminderMailer extends Mailer
{
    private function getClientsToEmail()
    {
        $statsController = new StatisticsController();

        $clientsLeaving = $statsController->departingClientsAction();
        $slowerNow = $statsController->slowerClientsAction();
        $oneTime = $statsController->oneTimeClientsAction();

        $clientsToMail = array_merge(array_column($clientsLeaving, 'id'), array_column($slowerNow, 'id'), array_column($oneTime, 'id'));
        
        $clientsReader = new ClientsReader();
        $clientsToNotFollowup = $clientsReader->getNoFollowUpClients();

        $clientsToMail = array_diff($clientsToMail, $clientsToNotFollowup);

        return $clientsToMail;
    }

    public function getClientsToEmailToday(array $clientsToMail)
    {
        $now = new DateTime();

        foreach ($clientsToMail as $client) {
            if (is_null($client['last_emailed'])) {
                $clientsToMailToday[$client['id']] = $client;
                continue;
            }

            $lastEmailed = new DateTime($client['last_emailed']);
            $weeksPassed = intval($lastEmailed->diff($now)->days / 7);

            if (
                ($weeksPassed == (int)$client['frequency']
                    && 0 != (int)$client['frequency'])
                || $weeksPassed > 4
            ) {
                $clientsToMailToday[$client['id']] = $client;
            }
        }

        return $clientsToMailToday ?? null;
    }

    public function removeInactiveMails(array $clientsToMail)
    {
        $followUps = $this->database->select('follow_up', ['id']);
        $followUps = array_column($followUps, 'id');

        $inactiveClients = array_diff($followUps, $clientsToMail);

        if (!$inactiveClients) {
            return false;
        }

        $this->database->delete('follow_up', [
            'id' => $inactiveClients
        ]);
    }

    public function sendRushOrdersReminder()
    {
        $reader = new OrdersReader();
        $rushOrders = $reader->readSuperRushOrders();

        if (!$rushOrders) {
            return false;
        }

        $company = new Company(0);
        $gmail = new GmailAuthenticator($company);
        $gmail = $gmail->getThreadsHelper();

        $now = new DateTime();

        foreach ($rushOrders as $order) {
            if (!$order['fwd_threadid']) {
                continue;
            }

            $threadMessages = $gmail->getThread($order['fwd_threadid']);
            $threadMessages = $threadMessages->getMessages();
            $lastMessage = end($threadMessages);
            $lastMsgSentDateTime = $gmail->getDateTimeFromHexId($lastMessage->getId());

            $diffTimestamp = $now->getTimestamp() - $lastMsgSentDateTime->getTimestamp();
            if ($diffTimestamp < 3600) {
                continue; // only send reminder if an hour has passed
            }

            try {
                $gmail->replyToEmail(
                    [
                        'name' => $order['name'],
                        'email' => $order['email']
                    ],
                    "waiting. need this in rush..",
                    $order['fwd_threadid'],
                    $lastMessage->getId()
                );
            } catch (Throwable $th) {
                error_log($th->getMessage());
            }
        }
        return true;
    }

    public function updateLastEmailed(int $mailedClientKey, $now = null)
    {
        $now ??= new DateTime();

        $this->database->update(
            'follow_up',
            [
                'last_emailed' => $now->format('Y-m-d'),
            ],
            [
                'id' => $mailedClientKey
            ]
        );
    }

    private function insertNewMailingEntries(array $clientsToMail)
    {
        $followUps = $this->database->select('follow_up', [
            'id'
        ]);

        $newFollowUps = array_diff($clientsToMail, array_column($followUps, 'id'));

        $reader = new ClientsReader();
        $clientEmails = $reader->getAllEmails();

        foreach ($newFollowUps as $value) {
            $clientEmail = $clientEmails[$value];
            $this->database->insert('follow_up', [
                'id' => $value,
                'email' => is_array($clientEmail) ? implode('/', $clientEmail) : $clientEmail,
                'frequency' => 4,
                'last_emailed' => null,
            ]);
        }
    }

    public function prepareEmailBody(array $data): string
    {
        $infoVariables = [
            'EnterNameHere' => $data['clientname'],
            'EnterCompanyNameHere' => $data['companyname'],
            'EnterCompanyAddressHere' => $data['companyaddress']
        ];

        $emailContent = file_get_contents(__DIR__ . '/../../templates/client/reminder.html');

        foreach ($infoVariables as $infoReplace => $companyInfo) {
            $emailContent = str_replace($infoReplace, $companyInfo, $emailContent);
        }

        return $emailContent;
    }

    // it's better to use sendAll and use send like intended
    public function send($id = null): bool
    {
        $clientsToMail = $this->getClientsToEmail();

        $this->insertNewMailingEntries($clientsToMail);
        $this->removeInactiveMails($clientsToMail);

        $clientsToMail = $this->database->select(
            'follow_up',
            [
                '[>]client' => ['id' => 'id']
            ],
            [
                'name' => Medoo::raw("substring_index(`client`.`name`, ' ', 1)"),
                'follow_up.id',
                'follow_up.email',
                'frequency',
                'last_emailed',
                'companyid'
            ]
        );

        $clientsToMail = $this->getClientsToEmailToday($clientsToMail);

        if (!$clientsToMail) {
            echo json_encode('no one to send email to');
            return false;
        }

        $companiesReader = new CompaniesReader();
        $companies = $companiesReader->read();

        $clientsToMailByCompany = [];
        foreach ($clientsToMail as $client) {
            $clientsToMailByCompany[$client['companyid']][] = $client;
        }



        $thisWeek = new DateTime('-7 days');
        foreach ($clientsToMailByCompany as $companyid => $clients) {
            $gmail = null;
            try {
                $company = new Company((int)$companyid);
                $gmail = new GmailAuthenticator($company);
                $gmail = $gmail->getThreadsHelper();

                foreach ($clients as $client) {
                    $lastEmailedList = $gmail->getClientLastEmailedDetails($client['email']);
                    $lastEmailed = array_pop($lastEmailedList);
                    $lastEmailed = isset($lastEmailed['date'])
                        ? new DateTime($lastEmailed['date'])
                        : new DateTime("1970-01-01");

                    if ($lastEmailed && $lastEmailed >= $thisWeek) {
                        echo json_encode('email skipped as was already sent this week');
                        $this->updateLastEmailed($client['id'], $lastEmailed);
                        continue;
                    }

                    $company = $companies[$client['companyid']];

                    $emailContent = $this->prepareEmailBody([
                        'clientname' => $client['name'],
                        'companyname' => $company['name'],
                        'companyaddress' => $company['address']
                    ]);

                    $clientEmail = ClientsReader::parseMultipleEmails($client['email']);
                    $send = $gmail->sendEmail(
                        [
                            'email' => $clientEmail,
                            'name' => $client['name']
                        ],
                        'Any new orders?',
                        $emailContent
                    );

                    if ($send && reset($send->labelIds) === 'SENT') {
                        $this->updateLastEmailed($client['id']);
                        echo "email sent to " . $client['name'] . " from " . $company['name'];
                    }
                }
            } catch (Exception $e) {
                echo 'Error: ' . $e->getMessage();
                return false;
            }
        }
        return true;
    }
}
