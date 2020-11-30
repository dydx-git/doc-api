<?php

ini_set('max_execution_time', '0');
use PHPMailer\PHPMailer\PHPMailer;

$now = new DateTime();

// Don't send reminders on Saturday and Sunday
if ('Sat' != $now->format('D') || 'Sun' != $now->format('D')) {
    $authentication = new DatabaseTable($pdo, '2fa_pass', 'id');
    $companiesTable = new DatabaseTable($pdo, 'company', 'id');

    $mail = new PHPMailer();
    $mailer = new Mail($mail);

    $mail_initializer = new MailInitializer($authentication, $companiesTable, $mailer);

    $reminder = new Reminder();

    $follow_ups = $emailsTable->read(['id', 'email', 'frequency', 'last_emailed']);

    $clients_to_mail = $reminder->getClientsToMail($follow_ups, $clients, $slower_now, $clients_leaving);

    $reminder->insertNewMailingEntries($emailsTable, $follow_ups, $clients_to_mail);

    $clients_to_mail = $reminder->addEmailKey($clients_to_mail);

    $reminder->updateClientEmails($emailsTable, $clients_to_mail, $clients);

    $clients_to_mail_today = $reminder->getClientsToMailToday($clients_to_mail);

    $reminder->removeInactiveMails($emailsTable, $follow_ups, $clients_to_mail);

    if (!empty($clients_to_mail_today)) {
        foreach ($clients_to_mail_today as $key => $value) {
            $current_company_id = $value['companyid'];
            $full_name = explode(' ', $value['name']);

            $mailer = $mail_initializer->Start($current_company_id);

            $email_content = file_get_contents(__DIR__.'/../../../templates/client/reminder.html');

            $current_company = $mail_initializer->get_companies_info($current_company_id);

            $info_variables = [
                'EnterNameHere' => $full_name[0],
                'EnterCompanyNameHere' => $current_company['name'],
                'EnterCompanyAddressHere' => $current_company['address'],
            ];

            foreach ($info_variables as $info_replace => $company_info) {
                $email_content = str_replace($info_replace, $company_info, $email_content);
            }

            $mailer->setContent('Reminder (Digitizing & Vector Arts)', $email_content);

            // if ($mailer->mailTo($value)) {
            //     $reminder->updateLastEmailed($emailsTable, $key);
            // }

            $mailer->clearSenderInfo();
        }
    }
}
