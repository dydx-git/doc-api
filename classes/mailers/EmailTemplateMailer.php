<?php

namespace Mailer;

use auth\Login;
use enums\Company;
use GmailAuthenticator;
use GmailThreadsHelper;
use Readers\AttachmentsReader;
use Readers\ClientsReader;
use Readers\CompaniesReader;
use Readers\EmailTemplatesReader;
use Readers\FollowupReader;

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

    // $id is not used
    public function send(int $id = null): bool
    {
        $followUpReader = new FollowupReader();
        $scheduledEmails = $followUpReader->Read();

        $followUpReader->

        $templatesReader = new EmailTemplatesReader();
        foreach ($scheduledEmails as $scheduled) {
            $template = $templatesReader->Read($scheduled['templateid']);

            $clientInfo = $this->database->select('client', ['email', 'name'], ['id' => $scheduled['clientid']]);

            $companyInfo = (new CompaniesReader())->getCompanyFromClientId($scheduled['clientid']);

            $parentEmailBody = $this->prepareEmailBody(array_merge($template, $clientInfo, $companyInfo));
            $childrenTemplateIds = $template['childrenTemplateIds'];
            $childrenEmailBody = [];
            if ($template['childrenTemplateIds'])
                foreach ($childrenTemplateIds as $id)
                    $childrenEmailBody[] = $templatesReader->Read($id);

            $company = new Company($companyInfo['id']);
            $gmail = new GmailAuthenticator($company);
            $gmail = $gmail->getThreadsHelper();

            $parentSend = $this->sendEmail(
                $gmail,
                $clientInfo,
                $parentEmailBody,
                $template
            );
            if (!$this->isEmailSent($parentSend))
                continue;
            
            $childSend = null;
            $isFirstChild = true;
            foreach ($childrenEmailBody as $childTemplate) {
                if (!$isFirstChild && !$this->isEmailSent($childSend))
                    continue;
                $isFirstChild = false;
                $childSend = $this->sendEmail(
                    $gmail, 
                    $clientInfo, 
                    $this->prepareEmailBody($childTemplate), 
                    $childTemplate
                );
            }
        }

        return true;
    }

    private function isEmailSent(\Google_Service_Gmail_Message $send = null) : bool
    {
        $result = !is_null($send) && reset($send->labelIds) == 'SENT';
        if (!$result) error_log('Email not sent: ' . json_encode($send));
        return $result;
    }

    public function prepareEmailBody(array $data): string
    {
        $auth = new Login();
        $employeeName = $auth->getCurrentEmployeeName();
        $content = $data['content'];
        $infoVariables = [
            'EnterCompanyNameHere' => $data['companyname'],
            'EnterCompanyAddressHere' => $data['companyaddress'],
            'EnterCompanyWebsiteHere' => $data['website'],
            'EnterCompanyEmailHere' => $data['companyemail'],
            'EnterEmployeeName' => $employeeName,
            'EnterClientNameHere' => $data['name'],
        ];

        foreach ($infoVariables as $infoReplace => $companyInfo)
            $content = str_replace($infoReplace, $companyInfo, $content);

        return $content;
    }

    private function sendEmail(GmailThreadsHelper $gmail, array $clientInfo, string $emailBody, array $template): \Google_Service_Gmail_Message
    {
        return $gmail->sendEmail(
            [
                'name' => $clientInfo['name'],
                'email' => $clientInfo['email'],
            ],
            $template['title'],
            $emailBody,
            $this->attachmentsReader->Read($template['attachedFileNames'])
        );
    }
}
