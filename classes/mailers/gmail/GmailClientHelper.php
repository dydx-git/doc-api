<?php

use enums\Company;
use enums\OrderSendDirection;
use enums\OrderStatus;
use enums\UserEmailProcessMode;
use GuzzleHttp\Exception\RequestException;
use wataridori\SFS\SimpleFuzzySearch;
use Medoo\Medoo;
use Readers\ClientsReader;
use Readers\CompaniesReader;
use Readers\OrdersReader;
use Soundasleep\Html2Text;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Address;
use utilities\WorkTimeCalculator;
use Writers\OrdersWriter;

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

        return $this->getMultipleMessagesDetails($messageIds, UserEmailProcessMode::EXCEPTME());
    }

    public function readByRFCId(string $rfcId)
    {
        $inboxIdsThreads = $this->listIds(
            'me',
            $rfcId,
            true
        );
        return $inboxIdsThreads;
    }

    public function readAllWithinARange(array $dateRange = [])
    {
        if (!$dateRange) {
            $dateRange = WorkTimeCalculator::getStartAndEndDateForMonth();
        }
        // listIds is a child method but vscode can't find
        // it for some reason
        $inboxIdsThreads = $this->listIds(
            'me',
            "is:inbox after:{$dateRange['baseTime']->format('Y/n/j')} AND before:{$dateRange['endTime']->format('Y/n/j')}"
        );
        $sentIdsThreads = $this->listIds(
            'me',
            "is:sent after:{$dateRange['baseTime']->format('Y/n/j')} AND before:{$dateRange['endTime']->format('Y/n/j')}"
        );

        return array_merge($inboxIdsThreads, $sentIdsThreads);
    }

    public function getMultipleMessagesDetails(array $messageIds, UserEmailProcessMode $processEmailsFrom, array $clientEmails = [], bool $includeAttachments = false)
    {
        $clientsReader = new ClientsReader();

        $emails = [];
        foreach ($messageIds as $id) {
            $emails[] = $this->getMessageDetails($id, $processEmailsFrom, $clientEmails, $includeAttachments);
        }

        return $emails;
    }

    // if @param $allClientEmails is provided then only process for known clients
    public function getMessageDetails(string $id, UserEmailProcessMode $processEmailsFrom, array $allClientEmails = [], bool $includeAttachments = false)
    {
        try {
            $msg = $this->getMessage($id);
        } catch (RequestException $th) {
            return false;
        }
        if (!$msg) {
            return false;
        }
        $headers = $msg->getPayload()->getHeaders();

        if ($processEmailsFrom->getValue() === UserEmailProcessMode::ONLYME()->getValue() && !$this->isEmailFromMe($headers)) {
            return false;
        } elseif ($processEmailsFrom->getValue() === UserEmailProcessMode::EXCEPTME()->getValue() && $this->isEmailFromMe($headers)) {
            return false;
        }

        $currentSender = strtolower($this->getCurrentSender($headers)['email']);
        if ($allClientEmails && !$this->isEmailFromKnownClient($currentSender, $allClientEmails) && $this->currentAuthenticatedUserEmail !== $currentSender) {
            return false;
        }
        // if ($includeEmailBody) {
        //     libxml_use_internal_errors(true);
        //     $msgHtml = $this->msg_body($msg);
        //     $msgBody = Html2Text::convert($msgHtml);
        //     if ($removeEntities) {
        //         $entitiesToRemove = $this->ner->recognize($msgBody);

        //         foreach ($entitiesToRemove as $entity) {
        //             $msgBody = str_ireplace($entity, '', $msgBody);
        //         }
        //     }
        //     $emails['id'] = $id;
        //     $emails['bodyPlain'] = $msgBody;
        //     $emails['bodyHtml'] = $msgHtml;
        // }
        $emails['email'] = $currentSender;
        $emails['body'] = $this->msg_body($msg);
        $emails['date'] = $this->getHeader($headers, 'Date');
        // $emails['img'] = $this->extractImgSources($msgHtml);
        $subject = $this->getHeader($headers, 'Subject');
        $emails['designName'][] = $this->speller->check(ucwords($subject));
        $attachments = $this->getAttachments($id, $msg->getPayload()->parts, $includeAttachments);
        $emails['attachments'] = $attachments;
        foreach ($attachments as $attachment) {
            $attachmentsWithoutExt = ucwords($this->speller->removeExtensions($attachment['filename']));
            if (!in_array($attachmentsWithoutExt, $emails['designName'])) {
                $emails['designName'][] = $attachmentsWithoutExt;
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

        $clientEmail = ClientsReader::parseMultipleEmails($emailToCheck);
        $clientEmail = !is_array($clientEmail) ? [$clientEmail] : $clientEmail;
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
        $omit = ['vecto', 'digitize', 'digitizing', 'logo', 'vector', 'hats', 'caps', '(resized)', '( )', 'edit', '(fullback)', '(rev.)', 'hat', 'cap', 'lc', 'fb', 'embroidery', 'rev.', 'logo_sew'];
        $subject = preg_replace('/\b(' . implode('|', $omit) . ")\b/u", ' ', trim($subject));
        $subject = preg_replace('!\s+!', ' ', $subject);
        $subject = str_replace("( )", "", $subject);
        return trim($subject);
    }

    private function createMessage(array $sender, array $to, $subject, $messageText, $attachment = null)
    {
        $message = new Google_Service_Gmail_Message();
        $threadId = null;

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

        if (is_array($subject)) {
            $threadId = $subject['threadId'];
            $subject = $subject['content'];
        }
        $rawMessageString .= 'Subject: =?utf-8?B?' . base64_encode($subject) . "?=\r\n";
        $rawMessageString .= "MIME-Version: 1.0\r\n";
        $rawMessageString .= 'Content-type: Multipart/Mixed; boundary="' . $boundary . '"' . "\r\n";
        $rawMessageString .= "\r\n--{$boundary}\r\n";
        $rawMessageString .= "Content-Type: text/html; charset=utf-8\r\n";
        $rawMessageString .= 'Content-Transfer-Encoding: quoted-printable' . "\r\n\r\n";
        $rawMessageString .= "{$messageText}\r\n";
        $rawMessageString .= "--{$boundary}\r\n";

        if ($attachment) {
            // checks if array is multidimensional
            if (count($attachment) === count($attachment, COUNT_RECURSIVE)) {
                $attachment = [$attachment];
            }
            foreach ($attachment as $file) {
                $fileName = $file['name'];
                $mimeType = $file['type'] ?? "application/octet-stream";
                $rawMessageString .= "\r\n--{$boundary}\r\n";
                $rawMessageString .= 'Content-Type: ' . $mimeType . '; name="' . $fileName . '";' . "\r\n";
                $rawMessageString .= 'Content-ID: <' . $senderEmail . '>' . "\r\n";
                $rawMessageString .= 'Content-Description: ' . $fileName . ';' . "\r\n";
                $rawMessageString .= 'Content-Disposition: attachment; filename="' . $fileName . '";\r\n';
                $rawMessageString .= 'Content-Transfer-Encoding: base64' . "\r\n\r\n";
                if (isset($file['size'])) {
                    $file['content'] = str_replace(' ', '+', $file['content']);
                    $i = explode(',', $file['content']);
                    $fileData = array_pop($i);
                    $rawMessageString .= base64_decode($fileData) . "\r\n";
                } else {
                    $rawMessageString .= $file['content'] . "\r\n";
                }
                $rawMessageString .= "--{$boundary}\r\n";
            }
        }

        $rawMessage = strtr(base64_encode($rawMessageString), ['+' => '-', '/' => '_']);

        $message->setRaw($rawMessage);
        if ($threadId) {
            $message->setThreadId($threadId);
        }
        return $message;
    }

    private function createMimeMessage(array $sender, array $to, string $subject, string $messageText, $attachment = null, string $threadId = null, string $messageId = null)
    {
        $mimeMailer = new Email();
        $message = new Google_Service_Gmail_Message();

        $senderEmail = $sender['email'];
        $senderName = $sender['name'];

        if ($senderEmail !== $this->currentAuthenticatedUserEmail) {
            echo 'user sending email is not the same as the one signed in';
            return false;
        }

        $mimeMailer->addFrom(new Address($senderEmail, $senderName));

        $recipientEmail = $to['email'];
        $recipientName = $to['name'];

        if (is_array($recipientEmail)) {
            $mimeMailer->addTo(new Address($recipientEmail[0], $recipientName));
            array_shift($recipientEmail);
            foreach ($recipientEmail as $email)
                $mimeMailer->addCc(new Address($email, $recipientName));
        } else
            $mimeMailer->addTo(new Address($recipientEmail, $recipientName));

        $mimeMailer->subject($subject);

        if ($threadId) {
            $message->setThreadId($threadId);
            if ($messageId) {
                try {
                    $linkedMsgDetails = $this->getMessage($messageId);
                } catch (\Throwable $th) {
                    $linkedMsgDetails = $this->getMessage($threadId);
                }
                if ($linkedMsgDetails) {
                    $references = $this->getHeader($linkedMsgDetails->getPayload()['headers'], 'Message-ID');
                    $references = explode(" ", $references);
                    $headers = $mimeMailer->getHeaders();
                    $messageId = $headers->addTextHeader('In-Reply-To', end($references));
                    $references = $headers->addTextHeader('References', end($references));
                    $previousEmailSubject = $this->getHeader($linkedMsgDetails->getPayload()['headers'], 'Subject');
                    if (strpos(strtolower($previousEmailSubject), 're') !== false) {
                        $mimeMailer->subject($previousEmailSubject);
                    } else {
                        $mimeMailer->subject('Re: ' . $previousEmailSubject);
                    }
                }
            }
        }


        $mimeMailer->html($messageText);

        if ($attachment) {
            // checks if array is multidimensional
            if (count($attachment) === count($attachment, COUNT_RECURSIVE)) $attachment = [$attachment];
            foreach ($attachment as $file) {
                $fileName = $file['name'];
                $mimeType = $file['type'] ?? "application/octet-stream";
                if (isset($file['size'])) {
                    $file['content'] = str_replace(' ', '+', $file['content']);
                    $i = explode(',', $file['content']);
                    $fileData = array_pop($i);
                    $mimeMailer->attach(base64_decode($fileData), $fileName, $mimeType);
                } else {
                    $mimeMailer->attach($file['content'], $fileName, $mimeType);
                }
            }
        }

        $rawMessage = strtr(base64_encode($mimeMailer->toString()), ['+' => '-', '/' => '_']);

        $message->setRaw($rawMessage);

        return $message;
    }

    public function sendEmail(array $to, $subject, string $messageText, $attachment = null): \Google_Service_Gmail_Message
    {
        $companiesReader = new CompaniesReader();
        $companies = $companiesReader->Read(false);
        $company = $companies[$this->company->getValue()];
        $threadId = null;
        $messageId = null;
        if (is_array($subject)) {
            $messageId = $subject['messageId'];
            $threadId = $subject['threadId'];
            $subject = $subject['content'];
        }
        $message = $this->createMimeMessage($company, $to, $subject, $messageText, $attachment, $threadId, $messageId);

        $draft = new Google_Service_Gmail_Draft();
        $draft->setMessage($message);

        try {
            $draftMessage = $this->service->users_drafts->create('me', $draft);
            if (reset($draftMessage->getMessage()->labelIds) === "DRAFT") {
                $message = $this->service->users_drafts->send('me', $draftMessage);
            } else {
                $message = $this->service->users_messages->send('me', $message);
            }
            return $message;
        } catch (Exception $e) {
            error_log('An error occurred: ' . $e->getMessage());
            return $message;
        }
    }

    public function getVerifiedDesignsGroupedByThreadId(array $dateRange = [])
    {
        if (!$dateRange) {
            $dateRange = WorkTimeCalculator::getStartAndEndDateForMonth();
        }
        return $this->database->select(
            'design',
            [
                'design.bwd_threadid' => [
                    'design.name(name)',
                    'design.id(id)'
                ]
            ],
            [
                'date[<>]' => [
                    $dateRange['baseTime']->format('Y-m-d H:i:s'),
                    $dateRange['endTime']->format('Y-m-d H:i:s')
                ]
            ]
        );
    }

    public function getLocalSavedMessageIdsGroupedByThreadsWithinARange(array $dateRange = [], bool $unprocessedOnly = true)
    {
        if (!$dateRange) {
            $dateRange = WorkTimeCalculator::getStartAndEndDateForMonth();
        }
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

    public function markThreadAsRead(string $threadId)
    {
        $request = new Google_Service_Gmail_ModifyThreadRequest();
        $request->setRemoveLabelIds(array("UNREAD"));
        return $this->service->users_threads->modify('me', $threadId, $request);
    }

    public function suggestCompletedDesigns()
    {
        $dateRange = ['baseTime' => new DateTime('-20 days'), 'endTime' => new DateTime('+1 day')];
        $fuzzy = $this->initializeSearch($dateRange, [
            'design.id(id)',
            'design.name(design(name))',
            'status'
        ]);
        $designsStatus = array_column($fuzzy->getSearchData(), 'status', 'id');

        $relevantThreadIds = $this->getLocalSavedMessageIdsGroupedByThreadsWithinARange(['baseTime' => new DateTime('-2 days'), 'endTime' => new DateTime('+1 day')], false);

        if (!$relevantThreadIds) {
            echo json_encode('no threads found');
            return false;
        }

        $unsuccessfulSearchTerms = ['re: any new orders?', 'any new orders?'];
        $verifiedCompletedDesignIds = [];
        foreach ($relevantThreadIds as $threadId => $messageIds) {
            $messagesDetail = $this->getMultipleMessagesDetails($messageIds, UserEmailProcessMode::EXCEPTME());

            foreach ($messagesDetail as $detail) {
                if (!$detail) {
                    continue;
                }
                if (!$this->isDesignComplete(array_column($detail['attachments'], 'filename'))) {
                    continue;
                }
                foreach ($detail['designName'] as $possibleDesignName) {
                    $possibleDesignName = $this->removeJunkEmailTagsAndCommonJobWords($possibleDesignName);

                    if ($this->isNameInvalid($possibleDesignName, $unsuccessfulSearchTerms)) {
                        $unsuccessfulSearchTerms[] = $possibleDesignName;
                        continue;
                    }

                    [$results, $unsuccessfulSearchTerms] = $this->recursiveBreakSearch($fuzzy, $possibleDesignName, $unsuccessfulSearchTerms);

                    if (!$results) {
                        continue;
                    }

                    foreach ($results as $result) {
                        $designId = $result[0]['id'];
                        if ($designsStatus[$designId] == 0) {
                            echo $designsStatus[$designId];
                            echo " ";
                        }
                        if (!in_array($designId, $verifiedCompletedDesignIds) && $designsStatus[$designId] != OrderStatus::DONE()->getValue()) {
                            $verifiedCompletedDesignIds[] = $designId;
                        }
                    }
                }
            }
        }
        $ordersWriter = new OrdersWriter();
        $ordersWriter->Write($verifiedCompletedDesignIds);
    }

    public function verifyDesignEntry()
    {
        $fuzzy = $this->initializeSearch();

        $clientsReader = new ClientsReader();
        $clientEmails = $clientsReader->getAllEmails();

        $relevantThreadIds = $this->getLocalSavedMessageIdsGroupedByThreadsWithinARange();
        $verifiedDesignsGroupedByThreadId = $this->getVerifiedDesignsGroupedByThreadId();
        $verifiedThreadIds = array_keys($verifiedDesignsGroupedByThreadId);

        if (!$relevantThreadIds) {
            echo json_encode('no threads found');
            return false;
        }

        $unsuccessfulSearchTerms = ['re: any new orders?', 'any new orders?'];
        $successCounter = 0;

        // continue signifies an unsuccessful partial search
        // break signifies a match
        foreach ($relevantThreadIds as $threadId => $messageIds) {
            if (in_array($threadId, $verifiedThreadIds)) {
                $design = $verifiedDesignsGroupedByThreadId[$threadId];
                $this->addToProcessedThreads($threadId, $design['name'], $design['id']);
                $matchFound = true;
                $successCounter++;
                continue;
            }
            $messagesDetail = $this->getMultipleMessagesDetails($messageIds, UserEmailProcessMode::EVERYONE(), $clientEmails);
            $matchFound = false;
            foreach ($messagesDetail as $detail) {
                if (!$detail) {
                    continue;
                }
                $messageReceivedDate = new DateTime($detail['date']);
                foreach ($detail['designName'] as $possibleDesignName) {
                    $possibleDesignName = $this->removeJunkEmailTagsAndCommonJobWords($possibleDesignName);

                    if ($this->isNameInvalid($possibleDesignName, $unsuccessfulSearchTerms)) {
                        $unsuccessfulSearchTerms[] = $possibleDesignName;
                        continue;
                    }

                    [$results, $unsuccessfulSearchTerms] = $this->recursiveBreakSearch($fuzzy, $possibleDesignName, $unsuccessfulSearchTerms);

                    if (!$results) {
                        continue;
                    }

                    foreach ($results as $result) {
                        if (!$this->isClientSame($clientEmails, $result, $detail['email'], $possibleDesignName, $unsuccessfulSearchTerms)) {
                            continue;
                        }
                        if (!$this->isEmailDesignDateClose(new DateTime($result[0]['date']), $messageReceivedDate)) {
                            continue;
                        }
                        $this->addToProcessedThreads($threadId, $possibleDesignName, $result[0]['id']);
                        $matchFound = true;
                        $successCounter++;
                        break 3;
                    }
                }
            }
            if (!$matchFound) {
                $this->addToProcessedThreads($threadId, null, null);
            }
            $unsuccessfulSearchTerms = array_unique($unsuccessfulSearchTerms);
        }
        return $successCounter;
    }

    public function savePendingMailAttachments(OrderSendDirection $direction, string $saveDirectory): bool
    {
        $reader = new OrdersReader();

        if ($direction->getValue() === OrderSendDirection::FORWARD()->getValue()) {
            $companiesReader = new CompaniesReader();
            $companies = $companiesReader->Read($onlyIncludeFronts = false);
            $company = $companies[0]; // forward will always refer to alikhan
            if ($company['email'] !== $this->currentAuthenticatedUserEmail) {
                throw new Exception("Forward direction can only be called through authenticated alikhan");
                return false;
            }
            $threadIds = $reader->getPendingForwardOrderThreadIds();
            return $this->writeMailAttachmentsToDisk($threadIds, $saveDirectory, UserEmailProcessMode::EXCEPTME(), $direction);
        }
        return false;
    }

    public function writeMailAttachmentsToDisk(array $threadIds, string $uploadDirectory, UserEmailProcessMode $processMode, OrderSendDirection $direction, bool $bypassDesignCompleteCheck = false, bool $downloadAllMessagesInThread = true): bool
    {
        $result = [];
        foreach ($threadIds as $id => $threadId) {
            $threads = $downloadAllMessagesInThread ? $this->getThread($threadId) : [$threadId];
            $isSavedToDisk = false;
            foreach ($threads as $message) {
                $messageId = gettype($message) == "string" ? $message : $message->getId();
                $msg = $this->getMessageDetails($messageId, $processMode, [], true);
                if (!$msg || (!$this->isDesignComplete(array_column($msg['attachments'], 'filename')) && $direction->getValue() == OrderSendDirection::FORWARD()->getValue() && !$bypassDesignCompleteCheck)) {
                    continue;
                }
                $isSavedToDisk = true;
                $targetFolder = $uploadDirectory . DIRECTORY_SEPARATOR . $threadId;
                if (!file_exists($targetFolder)) {
                    mkdir($targetFolder, 0777, true);
                }
                foreach ($msg['attachments'] as $attachment) {
                    $target = fopen($targetFolder . DIRECTORY_SEPARATOR . $attachment["filename"], 'w');
                    $saved = $attachment['data'] ? (fwrite($target, base64_decode($attachment['data'])) ? true : false) : false;
                    fclose($target);
                    $result[] = $saved;
                }
                if ($direction->getValue() == OrderSendDirection::BACKWARD()->getValue()) {
                    $additionalInfoFile = new SplFileObject($targetFolder . DIRECTORY_SEPARATOR . "logs.txt", "w");
                    $additionalInfoFile->fwrite($msg['email']);
                    $thumbnailGenerator = new ThumbnailGenerator();
                    foreach ($msg['attachments'] as $attachment) {
                        $thumbnailGenerator->generate($targetFolder . DIRECTORY_SEPARATOR . $attachment["filename"], 100, 100, $targetFolder . DIRECTORY_SEPARATOR . "_thumb_" . $attachment["filename"] . ".jpg");
                    }
                }
            }
            if ($isSavedToDisk && $threadId && $direction->getValue() == OrderSendDirection::FORWARD()->getValue())
                $this->database->update('design', ['ssc' => OrderStatus::DONE()->getValue()], ['id' => $id]);
        }

        if ($result) {
            $count = count($result);
            if ($direction->getValue() == OrderSendDirection::FORWARD()->getValue()) {
                echo json_encode("email attachments saved successfully: $count");
            }
            return true;
        }
        if ($direction->getValue() == OrderSendDirection::FORWARD()->getValue()) {
            echo json_encode($result);
        }
        return false;
    }

    private function initializeSearch($dateRange = [], array $columns = [])
    {
        $reader = new OrdersReader();
        if (!$columns) {
            $columns = [
                'design.id(id)',
                'design.name(design(name))',
                'date',
                'clientid'
            ];
        }
        $designsThisMonth = $reader->readSelectedColumnsWithinARangeOfASpecificCompany($columns, $this->company, $dateRange);

        $fuzzy = new CustomFuzzySearch($designsThisMonth, ['name']);
        return $fuzzy;
    }

    private function isEmailDesignDateClose(DateTime $designDate, DateTime $emailDate, int $daysOld = 3)
    {
        $diff = $designDate->diff($emailDate)->d;

        return $diff <= $daysOld;
    }

    private function isClientSame(array $clientEmails, array $result, string $addressInEmail, string $possibleDesignName, array $unsuccessfulSearchTerms)
    {
        $clientEmail = $clientEmails[$result[0]['clientid']];
        $clientEmail = is_array($clientEmail) ? $clientEmail : [$clientEmail];

        if (in_array($clientEmail[0] . $possibleDesignName . $result[0]['name'], $unsuccessfulSearchTerms)) {
            return false;
        }

        if (!in_array($addressInEmail, $clientEmail)) {
            $unsuccessfulSearchTerms[] = $clientEmail[0] . $possibleDesignName . $result[0]['name'];
            return false;
        }
        return true;
    }

    private function recursiveBreakSearch(SimpleFuzzySearch $fuzzy, string $subject, array $unsuccessfulSearchTerms)
    {
        $results = [];
        if (!$this->isNameTooLong($subject)) {
            $results = $fuzzy->search($subject);
        }
        $i = -1;
        while (!$results) {
            if ($i < -3) {
                break;
            }
            $modifiedDesignName = explode(' ', $subject, $i);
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
            $modifiedDesignName = explode(' ', $subject, $j);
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
            $unsuccessfulSearchTerms[] = $subject;
        }

        return [$results, $unsuccessfulSearchTerms];
    }

    public function isDesignComplete(array $attachments, int $numberOfAttachmentsNeeded = 4): bool
    {
        if (count($attachments) < $numberOfAttachmentsNeeded) {
            return false;
        }
        if (count($attachments) > 10) {
            if (!$this->getPossibleAttachmentNames($attachments, $numberOfAttachmentsNeeded)) {
                return false;
            }
        }
        $extensionsProcessed = [];
        $digitizingScore = 0;
        $vectorScore = 0;
        foreach ($attachments as $attachment) {
            $extension = strtolower($this->speller->getExtension($attachment));
            if (!in_array($extension, $extensionsProcessed)) {
                switch ($extension) {
                    case '.dst':
                        $digitizingScore += 0.2;
                        break;
                    case '.emb':
                        $digitizingScore += 0.3;
                        break;
                    case '.pdf':
                        $digitizingScore += 0.2;
                        $vectorScore += 0.2;
                        break;
                    case '.bmp':
                        $digitizingScore += 0.1;
                        break;
                    case '.pes':
                        $digitizingScore += 0.1;
                        break;
                    case '.ai':
                        $vectorScore += 0.1;
                        break;
                    case '.cdr':
                        $vectorScore += 0.2;
                        break;
                    case '.svg':
                        $vectorScore += 0.3;
                        break;
                }
                $extensionsProcessed[] = $extension;
            }
        }
        if ($digitizingScore > $vectorScore) {
            return $this->areMostDigitizingFilesPresent($extensionsProcessed);
        } else if ($digitizingScore == $vectorScore) {
            return $this->areMostDigitizingFilesPresent($extensionsProcessed) || $this->areMostVectorFilesPresent($extensionsProcessed);;
        } else {
            return $this->areMostVectorFilesPresent($extensionsProcessed);
        }
    }

    private function areMostDigitizingFilesPresent(array $extensions): bool
    {
        $completionProbability = 0;
        foreach ($extensions as $extension) {
            switch ($extension) {
                case '.dst':
                    $completionProbability += 0.3;
                    break;
                case '.emb':
                    $completionProbability += 0.4;
                    break;
                case '.pdf':
                    $completionProbability += 0.2;
                    break;
                case '.jpg':
                    $completionProbability += 0.1;
                    break;
            }
        }
        return $completionProbability >= 0.8;
    }
    private function areMostVectorFilesPresent(array $extensions): bool
    {
        $completionProbability = 0;
        foreach ($extensions as $extension) {
            switch ($extension) {
                case '.svg':
                    $completionProbability += 0.25;
                    break;
                case '.ai':
                    $completionProbability += 0.2;
                    break;
                case '.cdr':
                    $completionProbability += 0.3;
                    break;
                case '.pdf':
                    $completionProbability += 0.15;
                    break;
                case '.jpg':
                    $completionProbability += 0.1;
                    break;
            }
        }
        return $completionProbability >= 0.75;
    }

    private function getPossibleAttachmentNames(array $attachments, int $numberOfAttachmentsNeeded): array
    {
        foreach ($attachments as $attachment) {
            $attachment = $this->speller->removeExtensions($attachment);
            $pieces = explode(' ', $attachment);
            $baseName = ' ';
            foreach ($pieces as $piece) {
                if (strlen($piece) < 4) {
                    $baseName = $piece . $baseName;
                    continue;
                }
                $piece = $baseName . $piece;
                $baseName = ' ';
                break;
            }
            $baseDesignNames[] = trim($piece);
        }
        $filesBelongingToASingleJobCount = array_count_values($baseDesignNames);
        $result = array_filter($filesBelongingToASingleJobCount, function ($n) use ($numberOfAttachmentsNeeded) {
            return $n >= $numberOfAttachmentsNeeded;
        });

        return $result;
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
        return strlen($possibleDesignName) > 50 || strlen(preg_replace('/\S/', '', $possibleDesignName)) > 3;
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

    protected function isEmailFromKnownClient($currentSender, $clientEmails, $searchForId = false)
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
                $dateRange['baseTime']->format('Y-m-d H:i:s'),
                $dateRange['endTime']->format('Y-m-d H:i:s')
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

    private function isEmailFromMe($header): bool
    {
        $currentSender = $this->getHeader($header, 'From');
        $nameAndEmailAddress = $this->extractEmailAddressAndNameFromHeader($currentSender);

        return $nameAndEmailAddress['email'] == $this->currentAuthenticatedUserEmail;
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
            error_log('An error occurred: ' . $e->getMessage());
            return false;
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

    private function getAttachments($messageId, $parts, bool $includeContent = false)
    {
        $attachments = [];
        foreach ($parts as $index => $part) {
            if (!empty($part->body->attachmentId)) {
                $attachments[$index] = [
                    'filename' => $part->filename
                ];
                if ($includeContent) {
                    $attachment = $this->service->users_messages_attachments->get('me', $messageId, $part->body->attachmentId);
                    $attachments[$index]['mimeType'] = $part->mimeType;
                    $attachments[$index]['data'] = strtr($attachment->data, '-_', '+/');
                }
            } elseif (!empty($part->parts)) {
                $attachments = array_merge($attachments, $this->getAttachments($messageId, $part->parts, $includeContent));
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
