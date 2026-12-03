<?php

namespace App\Models;

use CodeIgniter\Model;
use stdClass;

class Project_task extends Model
{
    protected $table            = 'project_tasks';
    protected $primaryKey       = 'task_id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'object';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $allowedFields    = [
        'project_id',
        'employee_id',
        'task_date',
        'description',
        'hours',
        'hourly_rate',
        'is_billable',
        'is_billed',
        'sale_id',
        'title',
        'stage',
        'status',
        'priority',
        'deadline',
        'tags',
        'assignees',
        'parent_task_id',
    ];

    public function get_info(int $taskId): object
    {
        $builder = $this->db->table('project_tasks AS pt');
        $builder->select('pt.*, projects.project_name, projects.project_number, people.first_name, people.last_name');
        $builder->join('projects', 'projects.project_id = pt.project_id', 'left');
        $builder->join('people', 'people.person_id = pt.employee_id', 'left');
        $builder->where('pt.task_id', $taskId);

        $row = $builder->get()->getRow();

        if ($row === null) {
            $row = new stdClass();

            foreach ($this->db->getFieldData('project_tasks') as $field) {
                $row->{$field->name} = in_array($field->type, ['int', 'tinyint', 'decimal'], true) ? 0 : null;
            }
            $row->project_name   = null;
            $row->project_number = null;
            $row->first_name     = null;
            $row->last_name      = null;
        }

        return $row;
    }

    public function get_tasks_for_project(int $projectId, bool $unbilledOnly = false): array
    {
        $builder = $this->db->table('project_tasks AS pt');
        $builder->select('pt.*, people.first_name, people.last_name');
        $builder->join('people', 'people.person_id = pt.employee_id', 'left');
        $builder->where('pt.project_id', $projectId);

        if ($unbilledOnly) {
            $builder->where('pt.is_billable', 1);
            $builder->where('pt.is_billed', 0);
        }

        $builder->orderBy('pt.task_date', 'desc');

        return $builder->get()->getResult();
    }

    public function get_unbilled_billable(int $projectId): array
    {
        return $this->get_tasks_for_project($projectId, true);
    }

    public function save_value(array $taskData, int $taskId = 0): bool
    {
        $builder = $this->db->table('project_tasks');

        if ($taskId === 0 || ! $this->exists($taskId)) {
            return $builder->insert($taskData);
        }

        $builder->where('task_id', $taskId);

        return $builder->update($taskData);
    }

    public function exists(int $taskId): bool
    {
        $builder = $this->db->table('project_tasks');
        $builder->where('task_id', $taskId);

        return $builder->get()->getNumRows() === 1;
    }

    public function delete_task(int $taskId): bool
    {
        $builder = $this->db->table('project_tasks');
        $builder->where('task_id', $taskId);

        return $builder->delete();
    }

    public function mark_billed(array $taskIds, int $saleId): bool
    {
        if (empty($taskIds)) {
            return false;
        }

        $builder = $this->db->table('project_tasks');
        $builder->whereIn('task_id', $taskIds);
        $builder->set('is_billed', 1);
        $builder->set('sale_id', $saleId);

        return $builder->update();
    }

    public function get_unbilled_total(int $projectId): float
    {
        $builder = $this->db->table('project_tasks');
        $builder->selectSum('hours * hourly_rate', 'total');
        $builder->where('project_id', $projectId);
        $builder->where('is_billable', 1);
        $builder->where('is_billed', 0);

        $row = $builder->get()->getRow();

        return (float) ($row->total ?? 0);
    }
}
