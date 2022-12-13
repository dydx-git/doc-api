<?php

namespace utilities;

use AddressParser;
use CustomFuzzySearch;
use DatabaseConnector;
use DateTime;
use enums\InvoiceStatus;
use Medoo\Medoo;
use Readers\ClientsReader;
use Throwable;

class IPNProcessor
{
    protected Medoo $database;

    public function __construct()
    {
        $this->database = new Medoo([
            'pdo' => DatabaseConnector::getPdo(),
            'database_type' => 'mysql',
        ]);
    }

    public function process($data)
    {
        if (!$data) {
            return false;
        }

        $paymentStatus = $data["payment_status"];
        $addressCity = $data["address_city"];
        $addressState = $data["address_state"];
        $addressZip = $data["address_zip"];
        $payerEmail = strtolower($data["payer_email"]);
        $addressName = $data["address_name"];
        $paymentAmount = $data["payment_gross"] ? $data["payment_gross"] : $data["mc_gross"];
        $txnId = $data["txn_id"];

        if ($paymentStatus != "Completed") {
            return false;
        }

        $headDate = new DateTime('-1 month');
        $headDate = $headDate->format('Y-m-2 H:i:10');
        $baseDate = new DateTime('-4 months');
        $baseDate = $baseDate->format('Y-m-2');

        $invoiceData = $this->database->select(
            "invoice",
            [
                '[>]client' => ['clientid' => 'id']
            ],
            [
                "name" => Medoo::raw("TRIM(client.name)"),
                "client.address",
                "client.email",
                "invoice.awss(amount)",
                "invoice.id(id)",
                "invoice.date"
            ],
            [
                "status" => InvoiceStatus::PENDING()->getValue(),
                "date[<>]" => [$baseDate, $headDate]
            ]
        );

        $found = [];

        $fuzzy = new CustomFuzzySearch($invoiceData, ['name']);
        $nameSearchResults = [];
        $nameSearchResults = $fuzzy->search($addressName);
        if (!$nameSearchResults) {
            $nameSearchResults = $fuzzy->iterativeBreakSearch($addressName)[0];
        }

        $addressParser = new AddressParser();

        try {
            foreach ($invoiceData as $client) {
                $matchScore = 0;
                $amountMatch = false;

                $clientEmail = ClientsReader::parseMultipleEmails($client["email"]);
                if (is_string($clientEmail) ? $clientEmail == $payerEmail : in_array($payerEmail, $clientEmail)) {
                    $matchScore += 0.4;
                }

                if ($client["amount"] == $paymentAmount) {
                    $matchScore += 0.3;
                    $amountMatch = true;
                } elseif ((int)$client["amount"] == (int)$paymentAmount) {
                    $matchScore += 0.25;
                    $amountMatch = false;
                }

                foreach ($nameSearchResults as $candidate) {
                    $candidateEmail = ClientsReader::parseMultipleEmails($candidate[0]["email"]);
                    if (is_string($candidateEmail) ? $candidateEmail == $payerEmail : in_array($payerEmail, $candidateEmail)) {
                        $matchScore += 0.1;
                    }
                }

                if ($matchScore > 0.1) {
                    $parsedAddress = $addressParser->parse($client["address"]);
                    if (is_array($parsedAddress)) {
                        if (strcasecmp(str_replace(" ", "", $parsedAddress["zipCode"]), str_replace(" ", "", $addressZip)) == 0) {
                            $matchScore += 0.3;
                        } elseif ($parsedAddress["city"] == $addressCity) {
                            $matchScore += 0.1;
                        } elseif ($parsedAddress["state"] == $addressState) {
                            $matchScore += 0.05;
                        }
                    }
                }

                if ($matchScore < 0.5) {
                    $matchScore = 0;
                    continue;
                }

                $found[$client['id']]["invoiceDate"] = $client["date"];
                $found[$client['id']]["matchScore"] = $matchScore;
                $found[$client['id']]["amountMatch"] = $amountMatch;
                $found[$client['id']]["invoiceId"] = $client['id'];
            }

            $entryInsertedAlready = $this->database->has("paypal_ipn", ["id" => $txnId]);

            if (!$found) {
                if (!$entryInsertedAlready) {
                    $this->database->insert(
                        "paypal_ipn",
                        [
                            'id' => $txnId,
                            'invoiceid' => null,
                            'amount' => $paymentAmount,
                            'email' => $payerEmail,
                            "payload" => json_encode($data)
                        ]
                    );
                    error_log($txnId . " failed to find any matches");
                    http_response_code(404);
                }
                return false;
            }

            $maxMatchScore = max(array_column($found, "matchScore"));
            $relevantFind = [];

            usort($found, function ($a, $b) {
                return new DateTime($a['invoiceDate']) <=> new DateTime($b['invoiceDate']);
            });

            foreach ($found as $invoiceid => $searchResult) {
                if ($searchResult["matchScore"] == $maxMatchScore && $searchResult["amountMatch"]) {
                    $relevantFind[$invoiceid] = $searchResult;
                }
            }

            // so basically get the oldest invoice where amount matches
            if (count($relevantFind) == 0 || count($relevantFind) > 1) {
                $relevantFind = $this->GetFirstHitWhereAmountMatch($found);
            }

            $invoiceId = reset($relevantFind)["invoiceId"];

            if ((!$invoiceId && !$entryInsertedAlready) || !$this->database->has("paypal_ipn", ["invoiceid" => $invoiceId])) {
                $this->database->delete('paypal_ipn', ['id' => $txnId]);
                $this->database->insert(
                    "paypal_ipn",
                    [
                        'id' => $txnId,
                        'invoiceid' => $invoiceId,
                        'amount' => $paymentAmount,
                        'email' => $payerEmail,
                        "payload" => json_encode($data)
                    ]
                );
                if ($invoiceId) {
                    $this->database->update("invoice", ['status' => InvoiceStatus::PAID()->getValue()], ['id' => $invoiceId]);
                } else {
                    http_response_code(404);
                }
            }
        } catch (Throwable $th) {
            http_response_code(500);
            error_log($th->getMessage());
            error_log("An error occured while processing " . $txnId);
        }
    }

    private function GetFirstHitWhereAmountMatch($found)
    {
        $result = [];
        foreach ($found as $invoiceid => $searchResult) {
            if ($searchResult["amountMatch"]) {
                $result[$invoiceid] = $searchResult;
                return $result;
            }
        }
        return [reset($found)];
    }
}
