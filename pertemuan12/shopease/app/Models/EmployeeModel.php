<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class EmployeeModel extends Model
{
    protected $table         = 'employees';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'employee_code', 'full_name', 'email', 'phone',
        'job_title', 'department', 'joined_on', 'status',
    ];

    /** @var array<string, string> */
    protected $validationRules = [
        'id'            => 'permit_empty|is_natural_no_zero',
        'employee_code' => 'required|regex_match[/^[A-Z0-9][A-Z0-9_-]{1,31}$/]|is_unique[employees.employee_code,id,{id}]',
        'full_name'     => 'required|min_length[2]|max_length[120]',
        'email'         => 'required|valid_email|max_length[191]|is_unique[employees.email,id,{id}]',
        'phone'         => 'permit_empty|max_length[25]|regex_match[/^\+?[0-9 ()-]{6,25}$/]',
        'job_title'     => 'required|min_length[2]|max_length[100]',
        'department'    => 'required|min_length[2]|max_length[100]',
        'joined_on'     => 'required|regex_match[/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/]|valid_date[Y-m-d]',
        'status'        => 'required|in_list[active,inactive]',
    ];
}
