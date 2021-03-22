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
            'EnterNameHere' => current(explode(' ', $data['clientname'])),
            'EnterInvoicePeriodHere' => $timePeriod->format('F, Y'),
            'EnterLinkHere' => $data['website'] . 'pay-now.html',
            'EnterCompanyNameHere' => $data['companyname'],
            'EnterCompanyAddressHere' => $data['companyaddress'],
            'EnterCompanyWebsiteHere' => $data['website'],
            'EnterCompanyEmailHere' => $data['companyemail'],
        ];
    }
}
