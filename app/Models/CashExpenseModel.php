<?php

namespace App\Models;

use CodeIgniter\Model;

class CashExpenseModel extends Model
{
    protected $table            = 'cash_expenses';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'expense_date',
        'purpose',
        'amount',
        'added_by',
        'notes'
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
