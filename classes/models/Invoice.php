<?php

namespace models;

use DateTime;

class Invoice
{
    public static function getRawQueryAddition(int $clientid = null)
    {
        if ($clientid) {
            return ' AND clientid = :clientid ';
        }

        return '';
    }

    public static function getRawParameters(int $clientid = null, DateTime $yearMonth = null)
    {
        $timePeriod = $yearMonth ?? new DateTime('-1 month');

        if ($clientid) {
            return [
                ':previousMonth' => $timePeriod->format('Ym'),
                ':clientid' => $clientid ?? '',
            ];
        }

        return [
            ':previousMonth' => $timePeriod->format('Ym'),
        ];
    }

    public static function getEmailTemplateInfoVariables($data, DateTime $yearMonth = null)
    {
        $timePeriod = $yearMonth ?? new DateTime('-1 month');
        return [
            'EnterNameHere' => current(explode(' ', $data['clientinfo']['clientname'])),
            'EnterInvoicePeriodHere' => $timePeriod->format('F, Y'),
            'EnterLinkHere' => $data['companyinfo']['website'] . 'pay-now.html',
            'EnterCompanyNameHere' => $data['companyinfo']['companyname'],
            'EnterCompanyAddressHere' => $data['companyinfo']['companyaddress'],
            'EnterCompanyWebsiteHere' => $data['companyinfo']['website'],
            'EnterCompanyEmailHere' => $data['companyinfo']['companyemail'],
        ];
    }
}
