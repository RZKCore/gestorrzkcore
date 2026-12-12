<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentModel extends Model
{
    protected $table = 'payments';
    protected $allowedFields = ['client_id', 'amount', 'paid_at', 'method', 'notes'];
    protected $useTimestamps = false;
    protected $validationRules = [
        'client_id' => 'required|is_natural_no_zero',
        'amount' => 'required|decimal|greater_than[0]',
        'paid_at' => 'required|valid_date[Y-m-d]',
    ];
}
