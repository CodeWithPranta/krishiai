<?php

namespace App;

/**
 * The reasons a one-time code can be sent to a phone number. Each purpose has
 * its own code so one flow can never consume another flow's verification.
 */
enum OtpPurpose: string
{
    case PhoneVerification = 'phone-verification';
    case PasswordReset = 'password-reset';
    case PhoneChange = 'phone-change';
}
