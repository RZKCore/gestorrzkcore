<?php

namespace App\Models;

use CodeIgniter\Model;

class ServerModel extends Model
{
    protected $table = 'servers';
    protected $allowedFields = ['name', 'host', 'port', 'provider', 'status', 'notes'];
    protected $useTimestamps = true;
    protected $validationRules = [
        'name' => 'required|min_length[2]|max_length[150]',
        'host' => 'permit_empty|max_length[255]',
        'port' => 'permit_empty|is_natural_no_zero|less_than_equal_to[65535]',
        'provider' => 'permit_empty|max_length[150]',
        'status' => 'required|in_list[Ativo,Manutenção,Inativo]',
        'notes' => 'permit_empty|max_length[16000]',
    ];
}
