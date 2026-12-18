<?php

namespace App\Exceptions;

use Illuminate\Validation\ValidationException;

/**
 * Correct password, but the account is still pending or was rejected by an admin.
 * A ValidationException on "email", so the Blade login form shows it like any other
 * login error; the SPA AuthController passes the message through unchanged.
 */
class AccountNotApprovedException extends ValidationException
{
    public function __construct(string $message)
    {
        parent::__construct(\Illuminate\Support\Facades\Validator::make([], []));
        $this->validator->errors()->add('email', $message);
        $this->message = $message;
        $this->status = 403;
    }
}
