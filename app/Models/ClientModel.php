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
        'phone' => 'permit_empty|max_length[40]',
        'email' => 'permit_empty|valid_email|max_length[190]',
        'plan' => 'permit_empty|max_length[120]',
        'price' => 'permit_empty|decimal|greater_than_equal_to[0]|less_than_equal_to[99999999.99]',
        'due_date' => 'permit_empty|valid_date[Y-m-d]',
        'status' => 'required|in_list[Ativo,Pausado,Cancelado]',
        'panel_id' => 'permit_empty|is_natural_no_zero|is_not_unique[panels.id]',
        'notes' => 'permit_empty|max_length[16000]',
    ];
}
