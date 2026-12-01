<?php

namespace App\Models;

use CodeIgniter\Model;

class PurchaseRequisition extends Model
{
    public const VALID_STATUSES = [
        'pending',
        'in_review',
        'returned',
        'approved',
        'rejected',
        'po_issued',
        'goods_received',
        'completed',
    ];

    protected $table            = 'purchase_requisitions';
    protected $primaryKey       = 'requisition_id';
    protected $useAutoIncrement = true;
    protected $allowedFields    = [
        'organization_id',
        'request_id',
        'requester_id',
        'department_id',
        'item_name',
        'quantity',
        'estimated_cost',
        'status',
        'workflow_instance_id',
        'activity_id',
        'po_reference',
        'receiving_reference',
        'created_at',
        'updated_at',
    ];
}
