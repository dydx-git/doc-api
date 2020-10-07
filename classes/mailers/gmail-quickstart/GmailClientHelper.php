<?php

use enums\Company;
use Fuse\Fuse;
use Medoo\Medoo;
use Readers\EntitiesReader;
use Readers\OrdersReader;
use Soundasleep\Html2Text;

class GmailClientHelper
{
    protected Google_Client $client;
    protected Google_Service_Gmail $service;
    protected NamedEntityRecognizer $ner;
    protected SpellChecker $speller;
    protected Company $company;
    private Medoo $database;

    public function __construct(Google_Client $client, Company $company)
    {
        $this->client = $client;
        $this->service = new Google_Service_Gmail($this->client);
        $this->ner = new NamedEntityRecognizer();
        $this->speller = new SpellChecker();
        $this->company = $company;
        $this->database = new Medoo([
            'pdo' => DatabaseConnector::getPdo(),
            'database_type' => 'mysql',
        ]);
    }

    public function readUserEmailInfo()
    {
        $user = 'me';
        return $this->service->users->getProfile($user);
    }

    public function readUnreadEmails(string $timeRangeFromNow = '-1 week')
    {
        $baseTime = new DateTime('+1 day');
        $endTime = new DateTime('+1 day');
        $endTime = $endTime->modify($timeRangeFromNow)->format('Y/n/j');
        $messageIdsThreads = $this->listMessages(
            'me',
            "is:unread is:inbox after:{$endTime} before:{$baseTime->format('Y/n/j')}"
        );

        $messageIds = array_keys($messageIdsThreads);

        return $this->getMessageDetails($messageIds);
    }

    public function readAllEmailsInAMonth(string $monthFromNow = '-1')
    {
        $dateRange = $this->getStartAndEndDateForMonth($monthFromNow);
        $messageIdsThreads = $this->listMessages(
            'me',
            "is:inbox after:{$dateRange['baseTime']->format('Y/n/j')} AND before:{$dateRange['endTime']->format('Y/n/j')}"
        );

        $messageIds = array_keys($messageIdsThreads);

        return $messageIds;
    }

    private function getStartAndEndDateForMonth(string $monthFromNow = '-1')
    {
        $now = new DateTime();
        if ($now->format('d') > 5) {
            $monthFromNow = 'this';
        }
        $baseTime = new DateTime("first day of {$monthFromNow} month");
        $endTime = new DateTime("last day of {$monthFromNow} month");

        return ['baseTime' => $baseTime, 'endTime' => $endTime];
    }

    public function getMessageDetails(array $messageIds)
    {
        $allClientEmails = $this->getAllClientEmails();

        $emails = [];
        $i = 0;
        foreach ($messageIds as $id) {
            $msg = $this->getMessage($id);
            $headers = $msg->getPayload()->getHeaders();
            $currentSender = $this->getCurrentSender($headers)['email'];
            if (!$this->isEmailProcessingNeeded($currentSender, $allClientEmails)) {
                continue;
            }
            libxml_use_internal_errors(true);
            $msgBody = Html2Text::convert($this->msg_body($msg));
            $entitiesToRemove = $this->ner->recognize($msgBody);

            foreach ($entitiesToRemove as $entity) {
                $msgBody = str_ireplace($entity, '', $msgBody);
            }
            $emails[$i]['id'] = $id;
            $emails[$i]['body'] = $msgBody;
            $emails[$i]['email'] = $currentSender;
            $emails[$i]['date'] = $this->getHeader($headers, 'Date');
            $subject = $this->getHeader($headers, 'Subject');
            $emails[$i]['designName'][] = $this->speller->check(ucwords($subject));
            $attachment = $this->getAttachments($id, $msg->getPayload()->parts);
            $attachment = count($attachment) > 0 ? $attachment[0] : $attachment;
            if (array_key_exists('filename', $attachment)) {
                $emails[$i]['designName'][] = ucwords($this->speller->removeExtensions($attachment['filename']));
            }
            ++$i;
        }

        return $emails;
    }

    public function isEmailSentThisWeek(string $emailToCheck)
    {
        $baseTime = new DateTime('+1 day');
        $endTime = new DateTime('+1 day');
        $endTime = $endTime->modify('-1 week')->format('Y/n/j');

        $emailIdsFromClient = $this->listMessages(
            'me',
            "is:sent {$emailToCheck} after:{$endTime} before:{$baseTime->format('Y/n/j')}"
        );

        return count($emailIdsFromClient) > 0 ? true : false;
    }

    public function saveToProcessedEmails(array $data)
    {
        $query = 'INSERT IGNORE INTO <processed_email> (<id>, <matched>, <doc_match>, <email_match>) VALUES (:id, :matched, :doc_match, :email_match)';
        $this->database->query($query, [
            ':id' => $data['id'],
            ':matched' => $data['matched'],
            ':doc_match' => $data['doc_match'],
            ':email_match' => $data['email_match']
        ]);
    }

    public function removeJunkEmailTags($subject)
    {
        $subject = preg_replace("/([\[\(] *)?(RE?S?|FYI|FWD?) *([-:;)\]][ :;\])-]*|$)|\]+ *$/im", '', $subject);
        $omit = ['Logo', 'Vector', 'The', 'PO'];
        $subject = preg_replace('/\b(' . implode('|', $omit) . ')\b/u', '', $subject);
        return trim($subject);
    }

    private function createMessage($sender, $to, $subject, $messageText)
    {
        $message = new Google_Service_Gmail_Message();

        $rawMessageString = "From: <{$sender}>\r\n";
        $rawMessageString .= "To: <{$to}>\r\n";
        $rawMessageString .= 'Subject: =?utf-8?B?' . base64_encode($subject) . "?=\r\n";
        $rawMessageString .= "MIME-Version: 1.0\r\n";
        $rawMessageString .= "Content-Type: text/html; charset=utf-8\r\n";
        $rawMessageString .= 'Content-Transfer-Encoding: quoted-printable' . "\r\n\r\n";
        $rawMessageString .= "{$messageText}\r\n";

        $rawMessage = strtr(base64_encode($rawMessageString), array('+' => '-', '/' => '_'));

        $message->setRaw($rawMessage);
        return $message;
    }

    public function sendEmail(string $to, string $subject, string $messageText)
    {
        $entityReader = new EntitiesReader();
        $companyDetails = $entityReader->Read('company', 'email');
        $companyEmail = array_column($companyDetails, 'label', 'value');
        $companyEmail = $companyEmail[$this->company->getValue()];

        $message = $this->createMessage($companyEmail, $to, $subject, $messageText);

        try {
            $message = $this->service->users_messages->send("me", $message);
            echo 'Message with ID: ' . $message->getId() . ' sent.';
            return $message;
        } catch (Exception $e) {
            echo 'An error occurred: ' . $e->getMessage();
        }
    }

    public function verifyDesignEntry()
    {
        $reader = new OrdersReader();
        $designsThisMonth = $reader->read();

        $clientEmails = $this->getAllClientEmails();

        $i = 0;
        foreach ($designsThisMonth as $designDetails) {
            $design[$i]['name'] = $designDetails['name'];
            $design[$i]['date'] = $designDetails['date'];
            $design[$i]['email'] = $clientEmails[$designDetails['clientid']];
            $i++;
        }

        $fuse = new Fuse($design, [
            'includeScore' => true,
            'threshold' => 0.5,
            'keys' => ['name']
        ]);

        $emailIds = $this->readAllEmailsInAMonth();

        $relevantEmailIds = array_unique($this->getUnprocessedEmailIds($emailIds));
        $emails = $this->getMessageDetails($relevantEmailIds);

        $subjectsToIgnore = ['Re: Any New Orders?', 'Any New Orders?'];
        foreach ($emails as $email) {
            foreach ($email['designName'] as $possibleDesignName) {
                $matchFound = false;
                $possibleDesignName = $this->removeJunkEmailTags($possibleDesignName);

                if (strlen($possibleDesignName) <= 2 ||
                    strpos($possibleDesignName, 'IMG') === 0 ||
                    strpos($possibleDesignName, 'As We Discussed') !== false ||
                    strpos($possibleDesignName, 'Invoice') !== false ||
                    in_array($possibleDesignName, $subjectsToIgnore)) {
                    $this->saveToProcessedEmails([
                        'id' => $email['id'],
                        'matched' => 0,
                        'email_match' => $possibleDesignName,
                        'doc_match' => null
                    ]);
                    continue;
                }
                $results = $fuse->search($possibleDesignName);

                foreach ($results as $result) {
                    $clientEmail = $result['item']['email'];
                    $clientEmail = is_array($clientEmail) ? $clientEmail : [$clientEmail];

                    if (!in_array($email['email'], $clientEmail)) {
                        continue;
                    }

                    $emailDate = new DateTime($email['date']);
                    $designDate = new DateTime($result['item']['date']);
                    $diff = $designDate->diff($emailDate)->d;

                    if ($diff >= 2) {
                        continue;
                    }

                    $this->saveToProcessedEmails([
                        'id' => $email['id'],
                        'matched' => 1,
                        'email_match' => $possibleDesignName,
                        'doc_match' => $result['item']['name']
                    ]);
                    $matchFound = true;
                    break;
                }

                if ($matchFound) {
                    continue;
                }
                $this->saveToProcessedEmails([
                    'id' => $email['id'],
                    'matched' => 0,
                    'email_match' => $possibleDesignName,
                    'doc_match' => null
                ]);
            }
        }
    }

    public function readLabels()
    {
        $user = 'me';
        $results = $this->service->users_labels->listUsersLabels($user);

        if (0 != count($results->getLabels())) {
            echo "Labels:\n";
            foreach ($results->getLabels() as $label) {
                printf("- %s\n", $label->getName());
            }
        }
    }

    public function listMessages(string $userId, string $query)
    {
        $pageToken = null;
        $messages = [];
        $opt_param = [];
        do {
            try {
                if ($pageToken) {
                    $opt_param['pageToken'] = $pageToken;
                }
                if ($query) {
                    $opt_param['q'] = $query;
                }
                $opt_param['maxResults'] = 1000;
                $messagesResponse = $this->service->users_messages->listUsersMessages($userId, $opt_param);

                if ($messagesResponse->getMessages()) {
                    $messages = $messagesResponse->getMessages();
                    $pageToken = $messagesResponse->getNextPageToken();
                }
            } catch (Exception $e) {
                echo 'An error occurred: ' . $e->getMessage();
            }
        } while ($pageToken);

        return array_column($messages, 'threadId', 'id');
    }

    private function isEmailProcessingNeeded($currentSender, $clientEmails)
    {
        return in_array($currentSender, $clientEmails);
    }

    public function getUnprocessedEmailIds($currentEmailIds)
    {
        $dateRange = $this->getStartAndEndDateForMonth();
        $processedEmailsThisMonth = $this->database->select('processed_email', 'id');
        // $processedEmailsThisMonth = $this->database->select('processed_email', 'id', [
        //     'date_processed[<>]' => [
        //         $dateRange['baseTime']->format('Y-m-d'),
        //         $dateRange['endTime']->format('Y-m-d')
        //     ]
        // ]);
        return array_diff($currentEmailIds, $processedEmailsThisMonth);
    }

    private function getCurrentSender($header)
    {
        $currentSender = $this->getHeader($header, 'From');
        if (preg_match_all('/<(.*?)>/', $currentSender, $matches)) {
            return [
                'name' => strtok($currentSender, '<'),
                'email' => reset($matches[1])
            ];
        }

        return ['name' => null, 'email' => null];
    }

    private function getHeader($headers, $name)
    {
        foreach ($headers as $header) {
            if ($header['name'] == $name) {
                return $header['value'];
            }
        }
    }

    public function getAllClientEmails(array $data = null)
    {
        $entityReader = new EntitiesReader();
        $clientEmails = $entityReader->Read('client', 'email');
        $clientEmails = array_column($clientEmails, 'label', 'value');
        foreach ($clientEmails as $key => $value) {
            $parsedEmails = $this->parseMultipleEmails($value);
            $parsedClientEmails[$key] = count($parsedEmails) == 1 ? reset($parsedEmails) : $parsedEmails;
        }

        return $parsedClientEmails;
    }

    private function parseMultipleEmails(string $email)
    {
        // Here, I'm assuming that we want to send invoices
        // to all contacts. We'll put the emails inside
        // paranthesis for when we want to exclude an email

        $invoicing_email = explode('/', $email);
        foreach ($invoicing_email as $key => $value) {
            $invoicing_email[$key] = preg_replace('/\\([^)]+\\)/', '', $value); // implements exclusion rule
        }

        return array_filter($invoicing_email);
    }

    private function getMessage($messageId, string $userId = null)
    {
        try {
            $userId = $userId ?? 'me';

            return $this->service->users_messages->get($userId, $messageId, ['fields' => 'payload']);
            // echo 'Message with ID: '.$message->getId().' retrieved.';
        } catch (Exception $e) {
            echo 'An error occurred: ' . $e->getMessage();
        }
    }

    private function decodeBody($encoded)
    {
        $sanitizedData = strtr($encoded, '-_', '+/');

        return base64_decode($sanitizedData);
    }

    private function msg_body_recursive($part)
    {
        if ('text/html' == $part->mimeType) {
            return ['html' => $this->decodeBody($part->body->data)];
        }
        if ('text/plain' == $part->mimeType) {
            return ['plain' => $this->decodeBody($part->body->data)];
        }
        if ($part->parts) {
            $return = [];
            foreach ($part->parts as $sub_part) {
                $result = $this->msg_body_recursive($sub_part);
                $return = array_merge($return, $result);
                if (array_key_exists('html', $return)) {
                    break;
                }
            }

            return $return;
        }

        return [];
    }

    private function getAttachments($messageId, $parts)
    {
        $attachments = [];
        foreach ($parts as $part) {
            if (!empty($part->body->attachmentId)) {
                // $attachment = $this->service->users_messages_attachments->get('me', $messageId, $part->body->attachmentId);
                $attachments[] = [
                    'filename' => $part->filename,
                    'mimeType' => $part->mimeType,
                    // 'data' => strtr($attachment->data, '-_', '+/'),
                ];
            } elseif (!empty($part->parts)) {
                $attachments = array_merge($attachments, $this->getAttachments($messageId, $part->parts));
            }
        }

        return $attachments;
    }

    private function msg_body($msg)
    {
        $body = $this->msg_body_recursive($msg->payload);

        return array_key_exists('html', $body) ? $body['html'] : $body['plain'];
    }
}
