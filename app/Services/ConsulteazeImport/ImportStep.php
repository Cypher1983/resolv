<?php

namespace App\Services\ConsulteazeImport;

interface ImportStep
{
    /**
     * Import this step's records and return how many were created.
     */
    public function run(ImportContext $context): int;
}
