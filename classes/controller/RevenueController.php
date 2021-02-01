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

        $writer->Write();
        $revenueWriter = new RevenueWriter();
        echo json_encode($revenueWriter->Write());
    }
}
