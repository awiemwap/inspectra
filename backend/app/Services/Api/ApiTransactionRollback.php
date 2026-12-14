<?php
namespace App\Services\Api;

use Symfony\Component\HttpFoundation\Response;

/** Laravel's route pipeline may already have converted an exception to an HTTP response. */
final class ApiTransactionRollback extends \RuntimeException
{
    public function __construct(public readonly Response $response) {parent::__construct('API request rolled back');}
}
