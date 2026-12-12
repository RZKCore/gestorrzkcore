<?php

namespace App\Libraries;

use CodeIgniter\Email\Email;
use Throwable;

/** Sends reset links without writing the message body or token to application logs. */
class RecoveryEmail extends Email
{
    protected function spoolEmail()
    {
        $this->unwrapSpecials();
        $protocol = $this->getProtocol();
        $method = 'sendWith' . ucfirst($protocol);

        try {
            $sent = $this->{$method}();
        } catch (Throwable $exception) {
            $sent = false;
        }

        if (! $sent) {
            $message = lang('Email.sendFailure' . ($protocol === 'mail' ? 'PHPMail' : ucfirst($protocol)));
            log_message('error', 'Falha no envio do e-mail de recuperação. O conteúdo da mensagem foi omitido do log.');
            $this->setErrorMessage($message);
            return false;
        }

        $this->setErrorMessage(lang('Email.sent', [$protocol]));
        return true;
    }
}
