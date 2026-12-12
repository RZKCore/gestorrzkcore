<?php

namespace App\Models;

use CodeIgniter\Model;

class PanelModel extends Model
{
    protected $table = 'panels';
    protected $allowedFields = ['name', 'provider', 'url', 'status', 'notes'];
    protected $useTimestamps = true;
    protected $validationRules = [
        'name' => 'required|min_length[2]|max_length[150]',
        'provider' => 'required|min_length[2]|max_length[100]',
        'url' => 'permit_empty|valid_url_strict|max_length[255]',
        'status' => 'required|in_list[Ativo,Inativo]',
        'notes' => 'permit_empty|max_length[16000]',
    ];

}
