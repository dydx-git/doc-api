<?php

class MailInitializer
{
    private DatabaseTable $authentication;
    private DatabaseTable $companiesTable;
    private array $email_passes;
    private Mail $mailer;

    public function __construct(DatabaseTable $authentication, DatabaseTable $companiesTable, Mail $mailer)
    {
        $this->authentication = $authentication;
        $this->companiesTable = $companiesTable;
        $this->mailer = $mailer;
        $email_passes = $this->authentication->read(['id', 'password']);
        $this->email_passes = array_column($email_passes, 'password', 'id');
    }

    public function Start($company_id)
    {
        $companies = $this->get_companies_info();
        [$company_name, $company_email, $email_pass] = $this->get_credentials($companies, $company_id);

        $this->mailer->initializeAuthentication(
            $this->email_passes['4'], // clientSecret must always have an id of 4
            $email_pass,
            $company_email,
            $company_name
        );

        return $this->mailer;
    }

    public function get_companies_info($company_id = false)
    {
        $companies = $this->companiesTable->read(['id', 'name', 'email', 'paym_link', 'website', 'address']);
        foreach ($companies as $company) {
            $companies_by_id[$company['id']] = $company;
            unset($companies_by_id[$company['id']]['id']);
        }

        return (!$company_id) ? $companies_by_id : $companies_by_id[$company_id];
    }

    private function get_credentials(array $companies_by_id, $company_id)
    {
        $email_pass_raw = $this->email_passes[$company_id];
        $email_pass = $this->Decrypt($email_pass_raw);
        $current_company = $companies_by_id[$company_id];
        $company_email = $current_company['email'];
        $company_name = $current_company['name'];

        return [$company_name, $company_email, $email_pass];
    }

    private function Decrypt(string $password)
    {
        $encryption_key = openssl_digest(php_uname(), 'SHA256', true);
        $cryptor = new Cryptor($encryption_key);

        return $cryptor->decrypt($password);
    }
}
