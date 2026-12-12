<?php

namespace App\Models;

use CodeIgniter\Model;

class ClientModel extends Model
{
    protected $table = 'clients';
    protected $allowedFields = ['name', 'phone', 'email', 'plan', 'price', 'due_date', 'status', 'notes', 'panel_id'];
    protected $useTimestamps = true;
    protected $validationRules = [
        'name' => 'required|min_length[2]|max_length[150]',
        'email' => 'permit_empty|valid_email|max_length[190]',
        'price' => 'permit_empty|decimal|greater_than_equal_to[0]',
        'status' => 'required|in_list[Ativo,Pausado,Cancelado]',
        'panel_id' => 'permit_empty|is_natural_no_zero',
    ];
}
