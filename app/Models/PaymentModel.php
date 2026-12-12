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
        'amount' => 'required|decimal|greater_than[0]|less_than_equal_to[99999999.99]',
        'paid_at' => 'required|valid_date[Y-m-d]',
        'method' => 'permit_empty|in_list[Pix,Dinheiro,Cartão,Transferência,Outro]|max_length[50]',
        'notes' => 'permit_empty|max_length[16000]',
    ];
}
