<?php

namespace Mailer;

use enums\Company;
use Exception;
use GmailAuthenticator;
use GmailThreadsHelper;
use Google_Service_Gmail_Message;
use Readers\AttachmentsReader;
use Readers\CompaniesReader;
use Readers\EmailTemplatesReader;
use Readers\FollowupReader;
use Utilities\SmartContentReader;

class EmailTemplateMailer extends Mailer
{
    private static $targetFolder = __DIR__ . "/../../.emails";
    private AttachmentsReader $attachmentsReader;

    public function __construct()
    {
        parent::__construct();
        $this->attachmentsReader = new AttachmentsReader();
        $this->attachmentsReader->uploadDirectory = self::$targetFolder;
    }


    public function send(int $templateId = null, string $client = null, array $variables = null): bool
    {
        if ($templateId && $client) {
            return $this->ReadAndSend(['templateId' => $templateId, 'clientId' => $client], $variables);
        }

        $followUpReader = new FollowupReader();
        $scheduledEmails = $followUpReader->read();

        foreach ($scheduledEmails as $scheduled) {
            $this->ReadAndSend($scheduled, $variables);
        }

        return true;
    }

    private function ReadAndSend(array $data, array $variables): bool
    {
        $templatesReader = new EmailTemplatesReader();
        $template = $templatesReader->read($data['templateId']);
        $client = $data['clientId'];
        $isSendingToClient = isset($data['clientid']) && is_numeric($data['clientid']);
        if ($isSendingToClient) {
            $clientInfo = $this->database->select('client', ['email', 'name'], ['id' => $client]);
        } else {
            $clientInfo = [['email' => $client, 'name' => $client]];
        }

        $clientInfo = reset($clientInfo);
        $companiesReader = new CompaniesReader();
        if ($isSendingToClient) {
            $companyInfo = $companiesReader->getCompanyFromClientId($client);
        } else {
            $companyInfo = $companiesReader->getCompanyFromCurrentEmployee();
        }

        $parentEmailBody = $this->prepareEmailBody($template, $variables);
        $childrenTemplateIds = $template['childrenTemplateIds'];
        $childrenEmailBody = [];
        if ($template['childrenTemplateIds']) {
            foreach ($childrenTemplateIds as $id) {
                $childrenEmailBody[] = $templatesReader->read($id);
            }
        }

        $company = new Company((int)$companyInfo['id']);
        $gmail = new GmailAuthenticator($company);
        $gmail = $gmail->getThreadsHelper();

        try {
            $parentSend = $this->sendEmail(
                $gmail,
                $clientInfo,
                $parentEmailBody,
                $template
            );
            if (!$this->isEmailSent($parentSend)) {
                return false;
            }

            $childSend = null;
            $isFirstChild = true;
            foreach ($childrenEmailBody as $childTemplate) {
                if (!$isFirstChild && !$this->isEmailSent($childSend)) {
                    continue;
                }
                $isFirstChild = false;
                $childSend = $this->replyToEmail(
                    $gmail,
                    $clientInfo,
                    $this->prepareEmailBody($childTemplate, $variables),
                    $childTemplate,
                    $parentSend
                );
            }
        } catch (Exception $e) {
            return false;
        }

        return true;
    }

    private function isEmailSent(Google_Service_Gmail_Message $send = null): bool
    {
        $result = !is_null($send) && reset($send->labelIds) == 'SENT';
        if (!$result) {
            error_log('Email not sent: ' . json_encode($send));
        }
        return $result;
    }

    public function prepareEmailBody(array $data, array $variables = null): string
    {
        $content = $data['content'];
        $smartReader = new SmartContentReader();
        $smartReader->id = $data['id'];
        $parsed = $smartReader->Parse($smartReader->Read($content), $variables);

        return $parsed->content;
    }

    private function sendEmail(GmailThreadsHelper $gmail, array $clientInfo, string $emailBody, array $template): Google_Service_Gmail_Message
    {
        return $gmail->sendEmail(
            [
                'name' => $clientInfo['name'],
                'email' => $clientInfo['email'],
            ],
            $template['title'],
            $emailBody,
            $this->attachmentsReader->read(null, $template['attachedFileNames'])
        );
    }

    private function replyToEmail(GmailThreadsHelper $gmail, array $clientInfo, string $emailBody, array $template, Google_Service_Gmail_Message $parentSend): Google_Service_Gmail_Message
    {
        return $gmail->replyToEmail(
            [
                'name' => $clientInfo['name'],
                'email' => $clientInfo['email'],
            ],
            $emailBody,
            $parentSend->getThreadId(),
            $parentSend->getId(),
            $this->attachmentsReader->read(null, $template['attachedFileNames'])
        );
    }
}
