<?php

namespace Controller;

use Writers\InvoicesWriter;
use Writers\RevenueWriter;

class RevenueController extends Controller
{
    public function readAction()
    {
    }

    public function writeAction()
    {
        $writer = new InvoicesWriter();

        if ($writer->Write()) {
            $revenueWriter = new RevenueWriter();
            echo json_encode($revenueWriter->Write());
        } else {
            echo json_encode('there was a problem in generating revenue due to invoice generation');
        }
    }
}
