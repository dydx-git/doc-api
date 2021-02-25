<?php

use enums\Company;
use wataridori\SFS\SimpleFuzzySearch;
use Medoo\Medoo;
use Readers\ClientsReader;
use Readers\CompaniesReader;
use Readers\OrdersReader;
use Soundasleep\Html2Text;
use utilities\WorkTimeCalculator;

class GmailClientHelper
{
    protected Google_Client $client;
    protected Google_Service_Gmail $service;
    protected NamedEntityRecognizer $ner;
    protected SpellChecker $speller;
    protected Company $company;
    protected Medoo $database;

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
        $this->currentAuthenticatedUserEmail = $this->readUserEmailInfo()['emailAddress'];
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

        return $this->getMultipleMessagesDetails($messageIds);
    }

    public function readAllInAMonth(string $monthFromNow = '-1')
    {
        $dateRange = WorkTimeCalculator::getStartAndEndDateForMonth($monthFromNow);
        // listIds is a child method but vscode can't find
        // it for some reason
        $messageIdsThreads = $this->listIds(
            'me',
            "is:inbox after:{$dateRange['baseTime']->format('Y/n/j')} AND before:{$dateRange['endTime']->format('Y/n/j')}"
        );

        return $messageIdsThreads;
    }

    public function readAllInAWeek()
    {
        $headTime = new DateTime('+1 day');
        $baseTime = new DateTime('-1 week');

        // listIds is a child method but vscode can't find
        // it for some reason
        $messageIdsThreads = $this->listIds(
            'me',
            "is:inbox after:{$baseTime->format('Y/n/j')} AND before:{$headTime->format('Y/n/j')}"
        );

        return $messageIdsThreads;
    }

    public function getMultipleMessagesDetails(array $messageIds, array $clientEmails = [], bool $convertToHtml = false, bool $removeEntities = false)
    {
        $clientsReader = new ClientsReader();
        $allClientEmails = $clientEmails ?? $clientsReader->getAllEmails();

        $emails = [];
        foreach ($messageIds as $id) {
            $emails[] = $this->getMessageDetails($id, $allClientEmails, $convertToHtml, $removeEntities);
        }

        return $emails;
    }

    public function getMessageDetails(string $id, array $allClientEmails = [], bool $includeEmailBody = false)
    {
        $msg = $this->getMessage($id);
        $headers = $msg->getPayload()->getHeaders();
        $currentSender = strtolower($this->getCurrentSender($headers)['email']);
        if ($allClientEmails && !$this->isEmailProcessingNeeded($currentSender, $allClientEmails) && $this->currentAuthenticatedUserEmail !== $currentSender) {
            return false;
        }
        if ($includeEmailBody) {
            libxml_use_internal_errors(true);
            $msgHtml = $this->msg_body($msg);
            $msgBody = Html2Text::convert($msgHtml);
            // if ($removeEntities) {
            //     $entitiesToRemove = $this->ner->recognize($msgBody);

            //     foreach ($entitiesToRemove as $entity) {
            //         $msgBody = str_ireplace($entity, '', $msgBody);
            //     }
            // }
            // $emails['id'] = $id;
            $emails['bodyPlain'] = $msgBody;
            $emails['bodyHtml'] = $msgHtml;
        }
        $emails['email'] = $currentSender;
        $emails['date'] = $this->getHeader($headers, 'Date');
        // $emails['img'] = $this->extractImgSources($msgHtml);
        $subject = $this->getHeader($headers, 'Subject');
        $emails['designName'][] = $this->speller->check(ucwords($subject));
        $attachments = $this->getAttachments($id, $msg->getPayload()->parts);
        foreach ($attachments as $attachment) {
            $attachment = ucwords($this->speller->removeExtensions($attachment['filename']));
            if (!in_array($attachment, $emails['designName'])) {
                $emails['designName'][] = $attachment;
            }
        }

        return $emails;
    }

    private function extractImgSources(string $html)
    {
        preg_match_all('/(<img src=".*?")/', $html, $imgTags);

        if (!$imgTags) return false;

        $result = new RecursiveIteratorIterator(new RecursiveArrayIterator($imgTags));
        return array_unique(iterator_to_array($result));
    }

    public function isEmailSentThisWeek(string $emailToCheck)
    {
        $baseTime = new DateTime('+1 day');
        $endTime = new DateTime('+1 day');
        $endTime = $endTime->modify('-1 week')->format('Y/n/j');

        $clientsReader = new ClientsReader();
        $clientEmail = $clientsReader->parseMultipleEmails($emailToCheck);
        $clientEmail = count($clientEmail) == 1 ? [$clientEmail] : $clientEmail;
        foreach ($clientEmail as $email) {
            $emailIdsFromClient = $this->listMessages(
                'me',
                "is:sent {$email} after:{$endTime} before:{$baseTime->format('Y/n/j')}"
            );
            $result = count($emailIdsFromClient) > 0;
            if ($result == true) {
                return true;
            }
        }

        return false;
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

    public function removeJunkEmailTagsAndCommonJobWords($subject)
    {
        $subject = strtolower($subject);
        $subject = preg_replace("/Re\:|re\:|RE\:|Fwd\:|fwd\:|fw\:|FWD\:/i", '', $subject);
        $omit = ['vecto', 'digitize', 'digitizing', 'logo', 'vector', 'hats', 'caps', 'lc', 'fb', 'embroidery'];
        $subject = preg_replace('/\b(' . implode('|', $omit) . ")\b/u", ' ', trim($subject));
        $subject = preg_replace('!\s+!', ' ', $subject);
        return $subject;
    }

    private function createMessage(array $sender, array $to, $subject, $messageText, $attachment = null)
    {
        $message = new Google_Service_Gmail_Message();

        $boundary = uniqid(rand(), true);

        $senderEmail = $sender['email'];
        $senderName = $sender['name'];

        if ($senderEmail !== $this->currentAuthenticatedUserEmail) {
            echo 'user sending email is not the same as the one signed in';
            return false;
        }

        $recipientEmail = $to['email'];
        $recipientName = $to['name'];

        $rawMessageString = "From: {$senderName} <{$senderEmail}>\r\n";

        if (is_array($recipientEmail)) {
            $rawMessageString .= "To: {$recipientName} <{$recipientEmail[0]}>\r\n";
            array_shift($recipientEmail);
            foreach ($recipientEmail as $email) {
                $rawMessageString .= "CC: {$recipientName} <{$email}>\r\n";
            }
        } else {
            $rawMessageString .= "To: {$recipientName} <{$recipientEmail}>\r\n";
        }

        $rawMessageString .= 'Subject: =?utf-8?B?' . base64_encode($subject) . "?=\r\n";
        $rawMessageString .= "MIME-Version: 1.0\r\n";

        if ($attachment) {
            $fileName = $attachment['name'];
            $mimeType = 'application/octet-stream';
            $rawMessageString .= 'Content-type: Multipart/Mixed; boundary="' . $boundary . '"' . "\r\n";
            $rawMessageString .= "\r\n--{$boundary}\r\n";
            $rawMessageString .= 'Content-Type: ' . $mimeType . '; name="' . $fileName . '";' . "\r\n";
            $rawMessageString .= 'Content-ID: <' . $senderEmail . '>' . "\r\n";
            $rawMessageString .= 'Content-Description: ' . $fileName . ';' . "\r\n";
            $rawMessageString .= 'Content-Disposition: attachment; filename="' . $fileName . '";\r\n';
            $rawMessageString .= 'Content-Transfer-Encoding: base64' . "\r\n\r\n";
            $rawMessageString .= $attachment['content'] . "\r\n";
            $rawMessageString .= "--{$boundary}\r\n";
        }

        $rawMessageString .= "Content-Type: text/html; charset=utf-8\r\n";
        $rawMessageString .= 'Content-Transfer-Encoding: quoted-printable' . "\r\n\r\n";
        $rawMessageString .= "{$messageText}\r\n";

        $rawMessage = strtr(base64_encode($rawMessageString), ['+' => '-', '/' => '_']);

        $message->setRaw($rawMessage);
        return $message;
    }

    public function sendEmail(array $to, string $subject, string $messageText, $attachment = null)
    {
        $companiesReader = new CompaniesReader();
        $companies = $companiesReader->Read();
        $company = $companies[$this->company->getValue()];
        $message = $this->createMessage($company, $to, $subject, $messageText, $attachment);

        try {
            $message = $this->service->users_messages->send('me', $message);
            return $message;
        } catch (Exception $e) {
            error_log('An error occurred: ' . $e->getMessage());
        }
    }

    public function getLocalSavedMessageIdsGroupedByThreads(bool $unprocessedOnly = true)
    {
        $dateRange = WorkTimeCalculator::getStartAndEndDateForMonth();
        $result = $this->database->select(
            'gmail_msgs',
            [
                '[>]gmail_threads' => ['threadid' => 'id']
            ],
            [
                'threadid',
                'gmail_msgs.id(msgid)'
            ],
            [
                'is_processed' => $unprocessedOnly ? 0 : [0, 1],
                'gmail_msgs.date[<>](date)' => [
                    $dateRange['baseTime']->format('Y-m-d H:i:s'),
                    $dateRange['endTime']->format('Y-m-d H:i:s')
                ],
                'companyid' => $this->company->getValue()
            ]
        );

        $data = [];

        foreach ($result as $item) {
            $data[$item['threadid']][] = $item['msgid'];
        }

        return $data;
    }

    public function addToProcessedThreads(string $threadId, string $docMatch = null, int $emailMatch = null)
    {
        $dataFields = ['is_processed' => 1];

        if ($docMatch && $emailMatch) {
            $dataFields['doc_match'] = $docMatch;
            $dataFields['email_match'] = $emailMatch;
        }

        return $this->database->update('gmail_threads', $dataFields, [
            'id' => $threadId
        ])->rowCount() !== 0 ? true : false;
    }

    public function verifyDesignEntry()
    {
        $reader = new OrdersReader();
        $designsThisMonth = $reader->readSelectedColumnsWithinThisMonth(
            [
                'design.id(id)',
                'design.name(design(name))',
                'date',
                'clientid'
            ]
        );

        $designsGroupedByClientIds = [];
        $clientIdsByEmail = [];

        foreach ($designsThisMonth as $data) {
            $designsGroupedByClientIds[$data['clientid']][] = $data;
        }

        $clientsReader = new ClientsReader();
        $clientEmails = $clientsReader->getAllEmails();

        $relevantThreadIds = $this->getLocalSavedMessageIdsGroupedByThreads();

        if (!$relevantThreadIds) {
            echo json_encode('no threads found');
            return false;
        }

        $unsuccessfulSearchTerms = ['re: any new orders?', 'any new orders?'];

        // continue signifies an unsuccessful partial search
        // break signifies a match
        foreach ($relevantThreadIds as $threadId => $messageIds) {
            $messagesDetail = $this->getMultipleMessagesDetails($messageIds, $clientEmails);
            $matchFound = false;
            foreach ($messagesDetail as $detail) {
                if (!$detail) {
                    continue;
                }
                $messageReceivedDate = new DateTime($detail['date']);
                if (!array_key_exists($detail['email'], $clientIdsByEmail)) {
                    $clientId = $this->isEmailProcessingNeeded($detail['email'], $clientEmails, true);
                    if ($clientId) {
                        $clientIdsByEmail[$detail['email']] = $clientId;
                    }
                } else {
                    $clientId = $clientIdsByEmail[$detail['email']];
                }
                if (!in_array($clientId, array_keys($designsGroupedByClientIds))) {
                    break;
                }
                $fuzzy = new SimpleFuzzySearch($designsGroupedByClientIds[$clientId], ['name']);
                foreach ($detail['designName'] as $possibleDesignName) {
                    $possibleDesignName = $this->removeJunkEmailTagsAndCommonJobWords($possibleDesignName);

                    if ($this->isNameInvalid($possibleDesignName, $unsuccessfulSearchTerms)) {
                        $unsuccessfulSearchTerms[] = $possibleDesignName;
                        continue;
                    }

                    if ($this->isNameTooLong($possibleDesignName)) {
                        // if the query is too long or has lots
                        // of words then there's a possibility that it'll 
                        // attract many false positives. Hence, we leave
                        // the searching to the "breaking recursive" modules
                        $results = [];
                    } else {
                        $results = $fuzzy->search($possibleDesignName);
                    }
                    // breaking recursive modules:
                    $i = -1;
                    while (!$results) {
                        if ($i < -3) {
                            break;
                        }
                        $modifiedDesignName = explode(' ', $possibleDesignName, $i);
                        $i--;
                        if (count($modifiedDesignName) < 1) {
                            break;
                        }
                        $modifiedDesignName = trim(implode(' ', $modifiedDesignName));
                        if (!$modifiedDesignName) {
                            continue;
                        }
                        if (in_array($modifiedDesignName, $unsuccessfulSearchTerms)) {
                            break;
                        }
                        if (strlen($modifiedDesignName) > 30) {
                            $unsuccessfulSearchTerms[] = $modifiedDesignName;
                            continue;
                        }
                        $results = $fuzzy->search($modifiedDesignName);
                        if (!$results) {
                            $unsuccessfulSearchTerms[] = $modifiedDesignName;
                            continue;
                        }
                        if (count($results) > 5) {
                            $results = [];
                            break;
                        }
                    }

                    $j = 2;
                    while (!$results) {
                        if ($j > 5) {
                            break;
                        }
                        $modifiedDesignName = explode(' ', $possibleDesignName, $j);
                        $j++;
                        $modifiedDesignName = end($modifiedDesignName);
                        if (!$modifiedDesignName) {
                            continue;
                        }
                        if (in_array($modifiedDesignName, $unsuccessfulSearchTerms)) {
                            break;
                        }
                        if (strlen($modifiedDesignName) > 30) {
                            $unsuccessfulSearchTerms[] = $modifiedDesignName;
                            continue;
                        }
                        $results = $fuzzy->search($modifiedDesignName);
                        if (!$results) {
                            $unsuccessfulSearchTerms[] = $modifiedDesignName;
                            continue;
                        }
                        if (count($results) > 5) {
                            $results = [];
                            break;
                        }
                    }

                    if (!$results) {
                        $unsuccessfulSearchTerms[] = $possibleDesignName;

                        continue;
                    }

                    foreach ($results as $result) {
                        $clientEmail = $clientEmails[$result[0]['clientid']];
                        $clientEmail = is_array($clientEmail) ? $clientEmail : [$clientEmail];

                        if (in_array($clientEmail[0] . $possibleDesignName . $result[0]['name'], $unsuccessfulSearchTerms)) {
                            continue;
                        }

                        if (!in_array($detail['email'], $clientEmail)) {
                            $unsuccessfulSearchTerms[] = $clientEmail[0] . $possibleDesignName . $result[0]['name'];

                            continue;
                        }

                        $designDate = new DateTime($result[0]['date']);
                        $diff = $designDate->diff($messageReceivedDate)->d;

                        if ($diff > 2) {
                            continue;
                        }

                        $this->addToProcessedThreads($threadId, $possibleDesignName, $result[0]['id']);
                        $matchFound = true;
                        break 3;
                    }
                }
            }
            if (!$matchFound) {
                $this->addToProcessedThreads($threadId, null, null);
            }
        }
        $unsuccessfulSearchTerms = array_unique($unsuccessfulSearchTerms);
    }

    public function getDateTimeFromHexId(string $id): DateTime
    {
        $milliseconds = hexdec(substr($id, 0, -5));
        $seconds = ceil($milliseconds / 1000);
        // the @ is important. Without it, the date is totally wrong
        return new DateTime("@$seconds");
    }

    private function isNameInvalid(string $possibleDesignName, array $unsuccessfulSearchTerms)
    {
        $result =
            strlen(trim($possibleDesignName)) <= 2 ||
            strpos(trim($possibleDesignName), 'img') === 0 ||
            strpos(trim($possibleDesignName), 'image') === 0 ||
            strpos(trim($possibleDesignName), 'reminder') === 0 ||
            strpos(trim($possibleDesignName), 'as we discussed') !== false ||
            strpos(trim($possibleDesignName), 'invoice') === 0 ||
            in_array(trim($possibleDesignName), $unsuccessfulSearchTerms);

        return $result;
    }

    private function isNameTooLong($possibleDesignName)
    {
        return strlen($possibleDesignName) > 50;
    }

    public function labelUnmatchedEmails()
    {
        $currentUnmatchedLabel = 'unmatched: ' . (WorkTimeCalculator::getStartAndEndDateForMonth()['baseTime'])->format('M Y');
        $labelsData = $this->readLabels();
        $relevantLabelId = array_search($currentUnmatchedLabel, $labelsData);
        if (!$relevantLabelId) {
            $relevantLabelId = $this->createUnmatchedLabel()->getId();
        }

        $relevantThreadIds = $this->getLocalSavedProcessedUnmatchedThreadsIds();
        foreach ($relevantThreadIds as $threadId) {
            $this->addLabel($relevantLabelId, $threadId);
        }
    }

    public function readLabels()
    {
        $user = 'me';
        $results = $this->service->users_labels->listUsersLabels($user);

        foreach ($results->getLabels() as $label) {
            $data[$label->getId()] = $label->getName();
        }

        return $data;
    }

    public function createUnmatchedLabel()
    {
        $newLabel = new Google_Service_Gmail_Label();
        $newLabel->setLabelListVisibility('labelShow');
        $newLabel->setMessageListVisibility('show');
        $newLabel->setName('unmatched: ' . (WorkTimeCalculator::getStartAndEndDateForMonth()['baseTime'])->format('M Y'));
        return $this->service->users_labels->create('me', $newLabel);
    }

    protected function listMessages(string $userId, string $query, bool $listThreads = false)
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
                $response = $listThreads ?
                    $this->service->users_threads->listUsersThreads($userId, $opt_param) :
                    $this->service->users_messages->listUsersMessages($userId, $opt_param);

                if ($listThreads) {
                    if ($response->getThreads()) {
                        $messages = $response->getThreads();
                        $pageToken = $response->getNextPageToken();
                    }

                    continue;
                }

                if ($response->getMessages()) {
                    $messages = $response->getMessages();
                    $pageToken = $response->getNextPageToken();
                }
            } catch (Exception $e) {
                error_log('An error occurred: ' . $e->getMessage());
            }
        } while ($pageToken);

        return $listThreads ? array_column($messages, 'id') : array_column($messages, 'threadId', 'id');
    }

    public function isEmailProcessingNeeded($currentSender, $clientEmails, $searchForId = false)
    {
        if (!$currentSender) {
            return false;
        }
        $currentSender = strtolower($currentSender);
        foreach ($clientEmails as $id => $email) {
            if (is_array($email)) {
                if (in_array($currentSender, $email)) {
                    return $searchForId ? $id : true;
                };
            }
            if ($currentSender === $email) {
                return $searchForId ? $id : true;
            }
        }
        return false;
    }

    public function getUnprocessedEmailIds($currentEmailIds)
    {
        $dateRange = WorkTimeCalculator::getStartAndEndDateForMonth();
        $processedEmailsThisMonth = $this->database->select('processed_email', 'id');
        $processedEmailsThisMonth = $this->database->select('processed_email', 'id', [
            'date_processed[<>]' => [
                $dateRange['baseTime']->format('Y-m-d'),
                $dateRange['endTime']->format('Y-m-d')
            ]
        ]);
        return array_diff($currentEmailIds, $processedEmailsThisMonth);
    }

    private function getCurrentSender($header)
    {
        $currentSender = $this->getHeader($header, 'From');
        $nameAndEmailAddress = $this->extractEmailAddressAndNameFromHeader($currentSender);
        if ($nameAndEmailAddress['email'] == $this->currentAuthenticatedUserEmail) {
            $currentSender = $this->getHeader($header, 'To');
            if (is_null($currentSender) || strlen($currentSender) < 2) {
                $currentSender = $this->getHeader($header, 'Cc');
            }
            $nameAndEmailAddress = $this->extractEmailAddressAndNameFromHeader($currentSender);
        }
        return $nameAndEmailAddress;
    }

    private function extractEmailAddressAndNameFromHeader(string $headerEmail = null)
    {
        $data = ['name' => null, 'email' => null];
        if (!$headerEmail) {
            return $data;
        }
        if (preg_match_all('/<(.*?)>/', $headerEmail, $matches)) {
            $data['name'] = strtok($headerEmail, '<');
            $data['email'] = reset($matches[1]);
        }
        return $data;
    }

    private function getHeader($headers, $name)
    {
        foreach ($headers as $header) {
            if ($header['name'] == $name) {
                return $header['value'];
            }
        }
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

    public function getThread(string $threadId, string $userId = null)
    {
        try {
            $userId = $userId ?? 'me';

            return $this->service->users_threads->get($userId, $threadId);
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
