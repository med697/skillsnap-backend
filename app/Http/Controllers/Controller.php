<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /**
     * Safely compare two IDs regardless of their type (string/int)
     * This prevents type casting issues when comparing database IDs
     */
    protected function compareIds($id1, $id2): bool
    {
        return (int)$id1 === (int)$id2;
    }

    /**
     * Check if authenticated user is the client of an agreement
     */
    protected function isClientOfAgreement($user, $agreement): bool
    {
        return $this->compareIds($user->id, $agreement->client_id);
    }

    /**
     * Check if authenticated user is the worker of an agreement
     */
    protected function isWorkerOfAgreement($user, $agreement): bool
    {
        return $this->compareIds($user->id, $agreement->worker_id);
    }

    /**
     * Check if authenticated user is a party to an agreement (client or worker)
     */
    protected function isPartyToAgreement($user, $agreement): bool
    {
        return $this->isClientOfAgreement($user, $agreement) || 
               $this->isWorkerOfAgreement($user, $agreement);
    }
}
