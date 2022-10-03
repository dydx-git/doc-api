<?php

namespace Readers;

use auth\Login;
use DateTime;
use DateTimeZone;
use enums\Company;
use enums\OrderApprovalStatus;
use enums\OrderStatus;
use enums\UserEmailProcessMode;
use GmailAuthenticator;
use GmailThreadsHelper;
use Medoo\Medoo;
use UploadHandler;
use utilities\SerialRanker;
use utilities\WorkTimeCalculator;

class OrdersReader extends Reader
{
    public function Read(bool $showAllOrders = false): array
    {
        $whereParameters = [
            'date[<>]' => [(new DateTime('-40 days'))->format('Y-m-d H:i:s'), (new DateTime('+10 days'))->format('Y-m-d H:i:s')],
            'ORDER' => ['design.serial' => 'DESC']
        ];

        if ($showAllOrders) {
            $whereParameters = [
                'ORDER' => ['design.date' => 'DESC']
            ];
        }

        $designData = $this->database->select(
            'design',
            [
                '[>]client' => ['clientid' => 'id'],
                '[>]vendor' => ['vendorid' => 'id']
            ],
            [
                'design.id(designid)',
                'serial',
                'design.name(design(name))',
                'price',
                'pct_paid(pctpaid)',
                'status',
                'ssc',
                'approved_by(approvedBy)',
                'fwd_sent(fwdsent)',
                'bwd_threadid',
                'date',
                'rush',
                'clientid',
                'vendorid',
                'client.name(clientname)',
                'vendor.name(vendorname)'
            ],
            $whereParameters
        );

        return $this->bindOrRemoveAdditionalInfo($designData, $showAllOrders);
    }

    public function shouldRead(DateTime $lastFetched): bool
    {
        $lastUpdated = $this->database->select(
            'logs',
            'last_updated',
            [
                'table_name' => 'design',
                'ORDER' => ['last_updated' => 'DESC'],
                'LIMIT' => 1
            ]
        );
        $lastUpdated = new DateTime(reset($lastUpdated), new DateTimeZone('America/New_York'));
        $lastUpdated->setTimezone(new DateTimeZone('Asia/Karachi'));

        return $lastUpdated > $lastFetched;
    }

    public function readSelectedColumnsWithinARange(array $columnsToInclude, array $dateRange = [])
    {
        if (!$dateRange) {
            $dateRange = WorkTimeCalculator::getStartAndEndDateForMonth();
        }
        return $this->database->select(
            'design',
            $columnsToInclude,
            [
                'date[<>]' => [
                    $dateRange['baseTime']->format('Y-m-d H:i:s'),
                    $dateRange['endTime']->format('Y-m-d H:i:s')
                ]
            ]
        );
    }

    public function readSuperRushOrders($onlyApprovedOrLate = false): array
    {
        $whereParameters = [
            'status' => OrderStatus::PENDING()->getValue(),
            'rush' => OrderStatus::SUPERRUSH()->getValue(),
            'fwd_threadid[!]' => null
        ];

        $data = $this->database->select(
            'design',
            [
                '[>]vendor' => ['vendorid' => 'id']
            ],
            [
                'design.id',
                'fwd_threadid',
                'vendor.email(email)',
                'vendor.name(name)',
                'approved_by(approvedBy)'
            ],
            $whereParameters
        );

        if (!$onlyApprovedOrLate) return $data;

        $result = [];

        try {
            $gmail = new GmailAuthenticator(new Company(0));
            $gmail = $gmail->getMessagesHelper();

            foreach ($data as $design) {
                $threadId = $design['fwd_threadid'];
                $designReceived = $gmail->getDateTimeFromHexId($gmail->getThreadLastMessageId($threadId));
                $diff = $designReceived->diff(new DateTime());
                $minsPassed = (($diff->h + ($diff->days * 24)) * 60) + $diff->m;

                if ($minsPassed >= 30) $result[] = $design;
                else {
                    $isApproved = $design['approved_by'] != null ||  $design['approved_by'] != 0;
                    if ($isApproved) $result[] = $design;
                }
            }

            return $data;
        } catch (\Throwable $th) {
            error_log($th->getMessage());
            return $data;
        }

        return $data;
    }

    public function readSelectedColumnsWithinARangeOfASpecificCompany(array $columnsToInclude, Company $company, array $dateRange = [])
    {
        if (!$dateRange) {
            $dateRange = WorkTimeCalculator::getStartAndEndDateForMonth();
        }
        return $this->database->select(
            'design',
            [
                '[>]client' => ['clientid' => 'id']
            ],
            $columnsToInclude,
            [
                'date[<>]' => [
                    $dateRange['baseTime']->format('Y-m-d H:i:s'),
                    $dateRange['endTime']->format('Y-m-d H:i:s')
                ],
                'companyid' => $company->getValue()
            ]
        );
    }

    public function readOrderById($id)
    {
        $result = $this->database->select(
            "design",
            [
                '[>]client' => ['clientid' => 'id'],
                '[>]company' => ['client.companyid' => 'id'],
                '[>]vendor' => ['vendorid' => 'id']
            ],
            [
                'design.id(designid)',
                'design.name(design(name))',
                'ssc',
                'fwd_threadid',
                'bwd_threadid',
                'emergencymode',
                'clientid',
                'vendorid',
                'client.name(clientname)',
                'client.email(email)',
                'vendor.name(vendorname)',
                'company.id(companyid)'
            ],
            [
                'design.id' => $id
            ]
        );
        $result = reset($result);
        $clientEmail = ClientsReader::parseMultipleEmails($result['email']);
        $result['email'] = is_string($clientEmail) ? [$clientEmail] : $clientEmail;

        return $result;
    }

    public function readSelectedColumnsWithinMonthRangeOfSpecificVendor(array $columnsToInclude, int $vendorId, $monthFromNow = '-1')
    {
        $dateRange = WorkTimeCalculator::getStartAndEndDateForMonth($monthFromNow);

        return $this->database->select(
            'design',
            $columnsToInclude,
            [
                'date[<>]' => [
                    $dateRange['baseTime']->format('Y-m-d H:i:s'),
                    $dateRange['endTime']->format('Y-m-d H:i:s')
                ],
                'vendorid' => $vendorId
            ]
        );
    }

    private function bindOrRemoveAdditionalInfo(array $designs, bool $showAllOrders)
    {
        $designsRanker = new SerialRanker();

        $designs = $this->bindStatusInfo($designs);

        foreach ($designs as $design) {
            if ($showAllOrders) {
                unset(
                    $design['status'],
                    $design['rush'],
                    $design['serial'],
                    $design['approvedBy'],
                    $design['bwd_threadid'],
                    $design['combinedStatus'],
                    $design['fwdsent'],
                    $design['pctpaid'],
                    $design['ssc'],
                    $design['statusDesc'],
                    $design['statusInfo'],
                );
                $design['revisionCount'] = $design['revisionCount'] > 0 ? "Revised" : "";
                $result[] = $design;

                continue;
            }

            $design['serial'] = $designsRanker->Rank($design['combinedStatus'], $design['serial']);
            unset($design['combinedStatus']);

            $result[] = $design;
        }

        if (!$showAllOrders) {
            usort($result, function ($a, $b) {
                return $b['serial'] <=> $a['serial'];
            });
        }

        return $result;
    }

    public function getLatestPendingRevisionFwdMsgIds(array $designIds)
    {
        $designRevisions = $this->getLatestRevision($designIds);
        $result = [];
        if (count($designRevisions) > 0) {
            $result = $this->database->select(
                "revision",
                [
                    "designid" => ["fwd_msgid"]
                ],
                [
                    'id' => array_column($designRevisions, "id"),
                    "status" => OrderStatus::PENDING()->getValue()
                ]
            );
        }

        return $result;
    }

    public function getLatestRevision(array $designIds)
    {
        return $this->database->select(
            'revision',
            [
                'designid' => [
                    'id' => Medoo::raw("MAX(id)"),
                    'count' => Medoo::raw("COUNT(id)"),
                    'designid'
                ]
            ],
            [
                'designid' => $designIds,
                'GROUP' => 'designid',
                'ORDER' => ['id' => 'DESC']
            ]
        );
    }

    public function getLatestNotes(int $designId)
    {
        $revisionNotes = $this->getLatestRevisionNotes($designId);

        if ($revisionNotes) return reset($revisionNotes['notes']);

        $notes = $this->database->select('design', 'notes', ['id' => $designId]);
        $notes = reset($notes);

        return $notes ?? "";
    }

    public function getLatestRevisionNotes(int $designId)
    {
        $revisions = $this->getLatestRevision([$designId]);
        if (!$revisions) return false;

        $revision = reset($revisions);

        return [
            'id' => $revision['id'],
            'notes' => $this->database->select('revision', 'notes', ['id' => $revision['id']])
        ];
    }

    private function bindStatusInfo(array $designs)
    {
        $result = [];

        if (!$designs) return $result;

        $revisionCount = $this->getLatestRevision(array_column($designs, 'designid'));
        $revisionCountByDesignId = array_column($revisionCount, 'count', 'designid');
        $latestRevisionIds = array_column($revisionCount, 'id');
        $revisionStatusByDesignId = [];

        if (count($revisionCount) > 0) {
            $revisionStatus = $this->database->select(
                'revision',
                [
                    'status',
                    'designid'
                ],
                [
                    'id' => $latestRevisionIds,
                    'GROUP' => 'designid',
                    'ORDER' => ['id' => 'DESC']
                ]
            );
            $revisionStatusByDesignId = array_column($revisionStatus, 'status', 'designid');
        }

        foreach ($designs as $design) {
            $revisionStatus = null;
            if (array_key_exists($design['designid'], $revisionCountByDesignId)) {
                $design['revisionCount'] = $revisionCountByDesignId[$design['designid']];
                $revisionStatus = $revisionStatusByDesignId[$design['designid']];
            } else {
                $design['revisionCount'] = 0;
            }

            if (!is_null($revisionStatus)) {
                $combinedStatus = $revisionStatus * $design['status'];
            } else {
                $combinedStatus = $design['status'];
            }

            switch ((string) $combinedStatus) {
                case OrderStatus::DONE():
                    $design['statusInfo'] = 'Completed';
                    break;

                case OrderStatus::PENDING():
                    $designDate = new DateTime($design['date']);

                    $diff = $designDate->diff($this->now);
                    $hoursPassed = $diff->h + ($diff->days * 24);

                    if (is_null($revisionStatus) || $revisionStatus == OrderStatus::DONE()->getValue()) {
                        $design['statusInfo'] = ($hoursPassed > 24) ? 'Overdue' : 'Pending';
                        if (isset($design['rush'])) {
                            if ($design['rush'] == OrderStatus::RUSH()) {
                                $design['statusInfo'] = 'Rush';
                            } else if ($design['rush'] == OrderStatus::SUPERRUSH()) {
                                $design['statusInfo'] = 'Super Rush';
                            }
                        }
                    } else {
                        $design['statusInfo'] = 'Revision';
                    }

                    break;
            }

            $design['statusDesc'] = (int)$combinedStatus !== 1 ? 'pending' : 'completed';
            $design['combinedStatus'] = $combinedStatus;

            // this might cause overwriting when order is incomplete but a revision is already in order
            if ($design['ssc'] == OrderStatus::DONE() && !is_null($design['bwd_threadid']) && $design['statusDesc'] != 'completed') {
                $statusInfo = 'Send';
                $approvedBy = $design['approvedBy'];
                if (is_null($approvedBy)) {
                    $statusInfo = 'Approval Pending';
                    $design['statusDesc'] .= ' send';
                } else {
                    switch ($design['approvedBy']) {
                        case 0:
                            $statusInfo = 'Revision Approval';
                            $design['statusDesc'] .= ' send';
                            break;

                        default:
                            break;
                    }
                }

                $design['statusInfo'] = $statusInfo;
            }
            $design['statusDesc'] = $design['statusDesc'] . ($design['revisionCount'] > 0 ? ' has revision' : '');
            $result[] = $design;
        }

        return $result;
    }

    public function readPendingDesigns(int $employeeId = null, bool $onlyReadyToSend = false)
    {
        $result = [];

        $whereParameters = [
            'date[<>]' => [(new DateTime('-10 days'))->format('Y-m-d H:i:s'), (new DateTime('+2 days'))->format('Y-m-d H:i:s')],
            'ORDER' => ['design.id' => 'DESC']
        ];
        if ($employeeId) $whereParameters['employeeid'] = $employeeId;

        $designs = $this->database->select(
            'design',
            [
                '[>]client' => ['clientid' => 'id'],
                '[>]vendor' => ['vendorid' => 'id']
            ],
            [
                'design.id(designid)',
                'design.name(design(name))',
                'status',
                'price',
                'date',
                'client.name(clientname)',
                'vendor.name(vendorname)',
                'approved_by(approvedBy)',
                'ssc',
                'bwd_threadid',
                'fwd_threadid'
            ],
            $whereParameters
        );
        $designs = $this->bindStatusInfo($designs);

        foreach ($designs as $design) {
            unset($design['combinedStatus']);
            if (strpos($design['statusDesc'], 'pending') !== false) {
                if ($onlyReadyToSend) {
                    if (in_array($design['statusInfo'], ['Revision Approval', 'Approval Pending']))
                        $result[] = $design;
                } else {
                    if ($employeeId) $design['notes'] = $this->getLatestNotes($design['designid']);

                    $result[] = $design;
                }
            }
        }

        return $result;
    }

    public function getCompanyFromOrderId(int $id): int
    {
        $result = $this->database->select(
            'design',
            [
                '[>]client' => ['clientid' => 'id'],
                '[>]company' => ['client.companyid' => 'id'],
            ],
            [
                'company.id(id)'
            ],
            [
                'design.id' => $id
            ]
        );
        $result = reset($result);
        return reset($result);
    }

    public function getPendingForwardOrderThreadIds()
    {
        $pendingOrders = $this->readPendingDesigns();

        return array_filter(array_column($pendingOrders, 'fwd_threadid', 'designid'));
    }
}
