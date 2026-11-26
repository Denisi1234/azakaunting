<?php

namespace App\Models;

use App\Libraries\ApprovalWorkflowService;
use App\Libraries\DomainEventBus;
use CodeIgniter\Model;

class Document extends Model
{
    public const VALID_STATUSES = [
        'draft',
        'pending_approval',
        'returned',
        'approved',
        'rejected',
        'expired',
        'archived',
    ];
    public const VALID_VISIBILITIES = [
        'private',
        'department',
        'organization',
        'restricted',
    ];
    public const PERMISSION_LEVELS = [
        'view'     => 1,
        'download' => 2,
        'edit'     => 3,
        'approve'  => 4,
        'manage'   => 5,
    ];
    public const GRANTEE_TYPES = ['user', 'department', 'role', 'organization'];

    protected $table            = 'documents';
    protected $primaryKey       = 'document_id';
    protected $useAutoIncrement = true;
    protected $allowedFields    = [
        'organization_id',
        'document_number',
        'title',
        'description',
        'category_id',
        'template_id',
        'department_id',
        'owner_id',
        'entity_type',
        'entity_id',
        'file_path',
        'original_name',
        'mime_type',
        'size_bytes',
        'checksum_sha256',
        'category',
        'version',
        'current_version_id',
        'status',
        'visibility',
        'tags',
        'workflow_instance_id',
        'approved_by',
        'approved_at',
        'effective_date',
        'expires_at',
        'reminder_days_before',
        'last_reminder_sent_at',
        'is_archived',
        'archived_at',
        'archived_by',
        'archive_reason',
        'retention_until',
        'uploaded_by',
        'created_at',
        'updated_at',
    ];

    public function attachFile(
        int $organizationId,
        string $entityType,
        int $entityId,
        string $filePath,
        string $originalName,
        string $mimeType,
        int $sizeBytes,
        int $uploadedBy,
        string $category = 'attachment',
    ): false|int {
        $existingMax = $this->db->table($this->table)
            ->selectMax('version')
            ->where('organization_id', $organizationId)
            ->where('entity_type', $entityType)
            ->where('entity_id', $entityId)
            ->where('original_name', $originalName)
            ->get()
            ->getRowArray();

        $version = ((int) ($existingMax['version'] ?? 0)) + 1;
        $now     = date('Y-m-d H:i:s');

        $insertData = [
            'organization_id' => $organizationId,
            'entity_type'     => $entityType,
            'entity_id'       => $entityId,
            'file_path'       => $filePath,
            'original_name'   => $originalName,
            'mime_type'       => $mimeType,
            'size_bytes'      => $sizeBytes,
            'category'        => $category,
            'version'         => $version,
            'uploaded_by'     => $uploadedBy,
            'created_at'      => $now,
        ];

        if ($this->db->fieldExists('title', $this->table)) {
            $insertData['title']      = $originalName;
            $insertData['owner_id']   = $uploadedBy;
            $insertData['status']     = 'approved';
            $insertData['visibility'] = 'organization';
            $insertData['updated_at'] = $now;
        }

        if (! $this->insert($insertData)) {
            return false;
        }

        $documentId = (int) $this->getInsertID();
        if ($this->db->tableExists('document_versions')) {
            $this->db->table('document_versions')->insert([
                'organization_id' => $organizationId,
                'document_id'     => $documentId,
                'version_number'  => $version,
                'version_label'   => $version . '.0',
                'file_path'       => $filePath,
                'original_name'   => $originalName,
                'mime_type'       => $mimeType,
                'size_bytes'      => $sizeBytes,
                'checksum_sha256' => $this->computeFileChecksum($filePath),
                'change_notes'    => 'Initial attachment',
                'uploaded_by'     => $uploadedBy,
                'is_current'      => 1,
                'created_at'      => $now,
            ]);
            $versionId = (int) $this->db->insertID();
            if ($this->db->fieldExists('current_version_id', $this->table)) {
                $this->update($documentId, ['current_version_id' => $versionId]);
            }
        }

        return $documentId;
    }

    public function getForEntity(int $organizationId, string $entityType, int $entityId): array
    {
        return $this->db->table($this->table)
            ->select('documents.*, people.first_name, people.last_name')
            ->join('people', 'people.person_id = documents.uploaded_by', 'left')
            ->where('documents.organization_id', $organizationId)
            ->where('documents.entity_type', $entityType)
            ->where('documents.entity_id', $entityId)
            ->orderBy('documents.document_id', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function ensureDefaultCategories(int $organizationId): void
    {
        if (! $this->db->tableExists('document_categories')) {
            return;
        }

        $count = $this->db->table('document_categories')
            ->where('organization_id', $organizationId)
            ->countAllResults();

        if ($count > 0) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('document_categories')->insertBatch([
            ['organization_id' => $organizationId, 'code' => 'POL', 'name' => 'Policies & Procedures', 'number_prefix' => 'POL', 'retention_days' => 2555, 'default_reminder_days' => 30, 'requires_approval' => 1, 'is_active' => 1, 'created_at' => $now],
            ['organization_id' => $organizationId, 'code' => 'CTR', 'name' => 'Contracts & Agreements', 'number_prefix' => 'CTR', 'retention_days' => 3650, 'default_reminder_days' => 60, 'requires_approval' => 1, 'is_active' => 1, 'created_at' => $now],
            ['organization_id' => $organizationId, 'code' => 'SOP', 'name' => 'Standard Operating Procedures', 'number_prefix' => 'SOP', 'retention_days' => 1825, 'default_reminder_days' => 30, 'requires_approval' => 1, 'is_active' => 1, 'created_at' => $now],
            ['organization_id' => $organizationId, 'code' => 'FIN', 'name' => 'Financial & Tax Records', 'number_prefix' => 'FIN', 'retention_days' => 2555, 'default_reminder_days' => 30, 'requires_approval' => 1, 'is_active' => 1, 'created_at' => $now],
            ['organization_id' => $organizationId, 'code' => 'HR', 'name' => 'HR & Personnel', 'number_prefix' => 'HRD', 'retention_days' => 2555, 'default_reminder_days' => 30, 'requires_approval' => 0, 'is_active' => 1, 'created_at' => $now],
            ['organization_id' => $organizationId, 'code' => 'LIC', 'name' => 'Licenses & Compliance', 'number_prefix' => 'LIC', 'retention_days' => 3650, 'default_reminder_days' => 45, 'requires_approval' => 1, 'is_active' => 1, 'created_at' => $now],
            ['organization_id' => $organizationId, 'code' => 'GEN', 'name' => 'General Documents', 'number_prefix' => 'DOC', 'retention_days' => 1095, 'default_reminder_days' => 14, 'requires_approval' => 0, 'is_active' => 1, 'created_at' => $now],
        ]);
    }

    public function saveCategory(int $organizationId, array $data): false|int
    {
        if (! $this->db->tableExists('document_categories')) {
            return false;
        }

        $code = strtoupper(trim((string) ($data['code'] ?? '')));
        $name = trim((string) ($data['name'] ?? ''));
        if ($code === '' || $name === '') {
            return false;
        }

        $prefix   = strtoupper(trim((string) ($data['number_prefix'] ?? $code))) ?: 'DOC';
        $parentId = ! empty($data['parent_category_id']) ? (int) $data['parent_category_id'] : null;

        $existing = $this->db->table('document_categories')
            ->where('organization_id', $organizationId)
            ->where('code', $code)
            ->get(1)
            ->getRowArray();

        $row = [
            'organization_id'       => $organizationId,
            'parent_category_id'    => $parentId,
            'code'                  => $code,
            'name'                  => $name,
            'number_prefix'         => $prefix,
            'retention_days'        => max(1, (int) ($data['retention_days'] ?? 2555)),
            'default_reminder_days' => max(1, (int) ($data['default_reminder_days'] ?? 30)),
            'requires_approval'     => ! empty($data['requires_approval']) ? 1 : 0,
            'description'           => trim((string) ($data['description'] ?? '')) ?: null,
            'is_active'             => isset($data['is_active']) ? (int) (bool) $data['is_active'] : 1,
        ];

        if ($existing !== null) {
            $this->db->table('document_categories')
                ->where('category_id', (int) $existing['category_id'])
                ->update($row);

            return (int) $existing['category_id'];
        }

        $row['created_at'] = date('Y-m-d H:i:s');
        $inserted          = $this->db->table('document_categories')->insert($row);

        return $inserted ? (int) $this->db->insertID() : false;
    }

    public function getCategories(int $organizationId, bool $activeOnly = false): array
    {
        if (! $this->db->tableExists('document_categories')) {
            return [];
        }

        $this->ensureDefaultCategories($organizationId);

        $builder = $this->db->table('document_categories')
            ->select('document_categories.*, parent.name AS parent_name')
            ->join('document_categories AS parent', 'parent.category_id = document_categories.parent_category_id', 'left')
            ->where('document_categories.organization_id', $organizationId);

        if ($activeOnly) {
            $builder->where('document_categories.is_active', 1);
        }

        return $builder->orderBy('document_categories.name', 'ASC')->get()->getResultArray();
    }

    public function generateDocumentNumber(int $organizationId, ?int $categoryId = null, ?string $prefixOverride = null): string
    {
        $prefix = strtoupper(trim((string) ($prefixOverride ?? '')));

        if ($prefix === '' && $categoryId !== null && $categoryId > 0 && $this->db->tableExists('document_categories')) {
            $cat = $this->db->table('document_categories')
                ->where('organization_id', $organizationId)
                ->where('category_id', $categoryId)
                ->get(1)
                ->getRowArray();
            if ($cat !== null && ! empty($cat['number_prefix'])) {
                $prefix = strtoupper(trim((string) $cat['number_prefix']));
            }
        }

        if ($prefix === '') {
            $prefix = 'DOC';
        }

        $year         = date('Y');
        $sequenceType = 'dms_' . strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $prefix));

        if ($this->db->tableExists('document_sequences')) {
            $sequence = new DocumentSequence($this->db);

            return $sequence->nextNumber($sequenceType, $organizationId, $year, $prefix . '-' . $year . '-', 4);
        }

        $next = $this->db->table($this->table)->where('organization_id', $organizationId)->countAllResults() + 1;

        return sprintf('%s-%s-%04d', $prefix, $year, $next);
    }

    public function registerDocument(array $data): false|int
    {
        $organizationId = (int) ($data['organization_id'] ?? 1);
        $title          = trim((string) ($data['title'] ?? ''));
        $uploadedBy     = (int) ($data['uploaded_by'] ?? ($data['owner_id'] ?? 0));
        if ($title === '' || $uploadedBy <= 0) {
            return false;
        }

        $categoryId  = ! empty($data['category_id']) ? (int) $data['category_id'] : null;
        $categoryRow = null;
        if ($categoryId !== null && $this->db->tableExists('document_categories')) {
            $categoryRow = $this->db->table('document_categories')
                ->where('organization_id', $organizationId)
                ->where('category_id', $categoryId)
                ->get(1)
                ->getRowArray();
        }

        $categoryCode   = trim((string) ($data['category'] ?? ($categoryRow['code'] ?? 'GEN'))) ?: 'GEN';
        $documentNumber = trim((string) ($data['document_number'] ?? ''))
            ?: $this->generateDocumentNumber($organizationId, $categoryId, $categoryRow['number_prefix'] ?? null);

        $visibility = (string) ($data['visibility'] ?? 'department');
        if (! in_array($visibility, self::VALID_VISIBILITIES, true)) {
            $visibility = 'department';
        }

        $status = (string) ($data['status'] ?? 'draft');
        if (! in_array($status, self::VALID_STATUSES, true)) {
            $status = 'draft';
        }

        $reminderDays = isset($data['reminder_days_before']) && $data['reminder_days_before'] !== ''
            ? max(1, (int) $data['reminder_days_before'])
            : max(1, (int) ($categoryRow['default_reminder_days'] ?? 30));

        $filePath     = trim((string) ($data['file_path'] ?? ''));
        $originalName = trim((string) ($data['original_name'] ?? '')) ?: ($filePath !== '' ? basename($filePath) : null);
        $checksum     = trim((string) ($data['checksum_sha256'] ?? '')) ?: ($filePath !== '' ? $this->computeFileChecksum($filePath) : null);
        $now          = date('Y-m-d H:i:s');

        $insertData = [
            'organization_id'      => $organizationId,
            'document_number'      => $documentNumber,
            'title'                => $title,
            'description'          => trim((string) ($data['description'] ?? '')) ?: null,
            'category_id'          => $categoryId,
            'template_id'          => ! empty($data['template_id']) ? (int) $data['template_id'] : null,
            'department_id'        => ! empty($data['department_id']) ? (int) $data['department_id'] : null,
            'owner_id'             => ! empty($data['owner_id']) ? (int) $data['owner_id'] : $uploadedBy,
            'entity_type'          => trim((string) ($data['entity_type'] ?? 'repository')) ?: 'repository',
            'entity_id'            => max(0, (int) ($data['entity_id'] ?? 0)),
            'file_path'            => $filePath,
            'original_name'        => $originalName,
            'mime_type'            => trim((string) ($data['mime_type'] ?? '')) ?: null,
            'size_bytes'           => max(0, (int) ($data['size_bytes'] ?? 0)),
            'checksum_sha256'      => $checksum,
            'category'             => $categoryCode,
            'version'              => 1,
            'status'               => $status,
            'visibility'           => $visibility,
            'tags'                 => trim((string) ($data['tags'] ?? '')) ?: null,
            'effective_date'       => ! empty($data['effective_date']) ? (string) $data['effective_date'] : null,
            'expires_at'           => ! empty($data['expires_at']) ? $this->normalizeDateTime((string) $data['expires_at']) : null,
            'reminder_days_before' => $reminderDays,
            'is_archived'          => 0,
            'uploaded_by'          => $uploadedBy,
            'created_at'           => $now,
            'updated_at'           => $now,
        ];

        if (! $this->insert($insertData)) {
            return false;
        }

        $documentId = (int) $this->getInsertID();

        if ($filePath !== '' && $this->db->tableExists('document_versions')) {
            $this->db->table('document_versions')->insert([
                'organization_id' => $organizationId,
                'document_id'     => $documentId,
                'version_number'  => 1,
                'version_label'   => trim((string) ($data['version_label'] ?? '1.0')) ?: '1.0',
                'file_path'       => $filePath,
                'original_name'   => $originalName,
                'mime_type'       => $insertData['mime_type'],
                'size_bytes'      => $insertData['size_bytes'],
                'checksum_sha256' => $checksum,
                'change_notes'    => trim((string) ($data['change_notes'] ?? 'Initial registration')) ?: 'Initial registration',
                'uploaded_by'     => $uploadedBy,
                'is_current'      => 1,
                'created_at'      => $now,
            ]);
            $versionId = (int) $this->db->insertID();
            $this->update($documentId, ['current_version_id' => $versionId]);
        }

        (new DomainEventBus($this->db))->publish($organizationId, 'DocumentRegistered', [
            'document_id'     => $documentId,
            'document_number' => $documentNumber,
            'title'           => $title,
            'category'        => $categoryCode,
            'owner_id'        => $insertData['owner_id'],
        ]);

        if (! empty($data['submit_for_approval'])) {
            $this->submitForApproval($organizationId, $documentId, $uploadedBy);
        }

        return $documentId;
    }

    public function addVersion(
        int $organizationId,
        int $documentId,
        array $fileData,
        int $uploadedBy,
        ?string $changeNotes = null,
        bool $majorBump = false,
    ): array {
        $doc = $this->asArray()->where('organization_id', $organizationId)->find($documentId);
        if ($doc === null) {
            return ['success' => false, 'message' => 'Document not found.'];
        }
        if ((int) ($doc['is_archived'] ?? 0) === 1 || $doc['status'] === 'archived') {
            return ['success' => false, 'message' => 'Cannot upload new versions to an archived document.'];
        }

        $filePath = trim((string) ($fileData['file_path'] ?? ''));
        if ($filePath === '') {
            return ['success' => false, 'message' => 'File path is required for a new version.'];
        }

        $now    = date('Y-m-d H:i:s');
        $latest = $this->db->tableExists('document_versions')
            ? $this->db->table('document_versions')
                ->where('organization_id', $organizationId)
                ->where('document_id', $documentId)
                ->orderBy('version_number', 'DESC')
                ->get(1)
                ->getRowArray()
            : null;

        $nextNumber = $latest !== null ? ((int) $latest['version_number'] + 1) : ((int) ($doc['version'] ?? 0) + 1);
        $nextLabel  = trim((string) ($fileData['version_label'] ?? ''));
        if ($nextLabel === '') {
            $nextLabel = $this->computeNextVersionLabel($latest['version_label'] ?? null, $nextNumber, $majorBump);
        }

        $originalName = trim((string) ($fileData['original_name'] ?? '')) ?: basename($filePath);
        $mimeType     = trim((string) ($fileData['mime_type'] ?? '')) ?: null;
        $sizeBytes    = max(0, (int) ($fileData['size_bytes'] ?? 0));
        $checksum     = trim((string) ($fileData['checksum_sha256'] ?? '')) ?: $this->computeFileChecksum($filePath);

        $versionId = null;
        if ($this->db->tableExists('document_versions')) {
            $this->db->table('document_versions')
                ->where('organization_id', $organizationId)
                ->where('document_id', $documentId)
                ->update(['is_current' => 0]);

            $this->db->table('document_versions')->insert([
                'organization_id' => $organizationId,
                'document_id'     => $documentId,
                'version_number'  => $nextNumber,
                'version_label'   => $nextLabel,
                'file_path'       => $filePath,
                'original_name'   => $originalName,
                'mime_type'       => $mimeType,
                'size_bytes'      => $sizeBytes,
                'checksum_sha256' => $checksum,
                'change_notes'    => trim((string) ($changeNotes ?? '')) ?: 'Uploaded version ' . $nextLabel,
                'uploaded_by'     => $uploadedBy,
                'is_current'      => 1,
                'created_at'      => $now,
            ]);
            $versionId = (int) $this->db->insertID();
        }

        $docUpdate = [
            'version'         => $nextNumber,
            'file_path'       => $filePath,
            'original_name'   => $originalName,
            'mime_type'       => $mimeType,
            'size_bytes'      => $sizeBytes,
            'checksum_sha256' => $checksum,
            'updated_at'      => $now,
        ];
        if ($versionId !== null) {
            $docUpdate['current_version_id'] = $versionId;
        }
        if (! empty($fileData['reset_approval']) && $doc['status'] === 'approved') {
            $docUpdate['status']      = 'draft';
            $docUpdate['approved_by'] = null;
            $docUpdate['approved_at'] = null;
        }

        $this->update($documentId, $docUpdate);

        (new DomainEventBus($this->db))->publish($organizationId, 'DocumentVersionUploaded', [
            'document_id'    => $documentId,
            'version_id'     => $versionId,
            'version_number' => $nextNumber,
            'version_label'  => $nextLabel,
            'uploaded_by'    => $uploadedBy,
        ]);

        return [
            'success'        => true,
            'version_id'     => $versionId,
            'version_number' => $nextNumber,
            'version_label'  => $nextLabel,
        ];
    }

    public function getVersions(int $organizationId, int $documentId): array
    {
        if (! $this->db->tableExists('document_versions')) {
            return [];
        }

        return $this->db->table('document_versions')
            ->select('document_versions.*, people.first_name, people.last_name')
            ->join('people', 'people.person_id = document_versions.uploaded_by', 'left')
            ->where('document_versions.organization_id', $organizationId)
            ->where('document_versions.document_id', $documentId)
            ->orderBy('document_versions.version_number', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function getVersion(int $organizationId, int $versionId): ?array
    {
        if (! $this->db->tableExists('document_versions')) {
            return null;
        }

        $row = $this->db->table('document_versions')
            ->where('organization_id', $organizationId)
            ->where('version_id', $versionId)
            ->get(1)
            ->getRowArray();

        return $row ?: null;
    }

    public function restoreVersion(int $organizationId, int $documentId, int $versionId, int $actorId, ?string $note = null): array
    {
        $target = $this->db->table('document_versions')
            ->where('organization_id', $organizationId)
            ->where('document_id', $documentId)
            ->where('version_id', $versionId)
            ->get(1)
            ->getRowArray();

        if ($target === null) {
            return ['success' => false, 'message' => 'Target document version not found.'];
        }

        $reason = 'Restored from v' . $target['version_label'];
        if ($note !== null && trim($note) !== '') {
            $reason .= ' — ' . trim($note);
        }

        return $this->addVersion($organizationId, $documentId, [
            'file_path'       => $target['file_path'],
            'original_name'   => $target['original_name'],
            'mime_type'       => $target['mime_type'],
            'size_bytes'      => (int) $target['size_bytes'],
            'checksum_sha256' => $target['checksum_sha256'],
        ], $actorId, $reason, false);
    }

    public function saveTemplate(int $organizationId, array $data): false|int
    {
        if (! $this->db->tableExists('document_templates')) {
            return false;
        }

        $code = strtoupper(trim((string) ($data['code'] ?? '')));
        $name = trim((string) ($data['name'] ?? ''));
        if ($code === '' || $name === '') {
            return false;
        }

        $body         = (string) ($data['body_template'] ?? '');
        $placeholders = [];
        if (! empty($data['placeholders']) && is_array($data['placeholders'])) {
            $placeholders = array_values(array_unique(array_filter(array_map('trim', $data['placeholders']))));
        } elseif ($body !== '') {
            preg_match_all('/\{\{\s*([a-zA-Z0-9_.-]+)\s*\}\}/', $body, $matches);
            $placeholders = array_values(array_unique($matches[1] ?? []));
        }

        $visibility = (string) ($data['default_visibility'] ?? 'department');
        if (! in_array($visibility, self::VALID_VISIBILITIES, true)) {
            $visibility = 'department';
        }

        $now = date('Y-m-d H:i:s');
        $row = [
            'organization_id'     => $organizationId,
            'category_id'         => ! empty($data['category_id']) ? (int) $data['category_id'] : null,
            'code'                => $code,
            'name'                => $name,
            'description'         => trim((string) ($data['description'] ?? '')) ?: null,
            'body_template'       => $body !== '' ? $body : null,
            'placeholders_json'   => $placeholders !== [] ? json_encode($placeholders) : null,
            'file_path'           => trim((string) ($data['file_path'] ?? '')) ?: null,
            'original_name'       => trim((string) ($data['original_name'] ?? '')) ?: null,
            'mime_type'           => trim((string) ($data['mime_type'] ?? '')) ?: null,
            'default_visibility'  => $visibility,
            'requires_approval'   => isset($data['requires_approval']) ? (int) (bool) $data['requires_approval'] : 1,
            'default_expiry_days' => ! empty($data['default_expiry_days']) ? max(1, (int) $data['default_expiry_days']) : null,
            'is_active'           => isset($data['is_active']) ? (int) (bool) $data['is_active'] : 1,
            'created_by'          => ! empty($data['created_by']) ? (int) $data['created_by'] : null,
            'updated_at'          => $now,
        ];

        $existing = $this->db->table('document_templates')
            ->where('organization_id', $organizationId)
            ->where('code', $code)
            ->get(1)
            ->getRowArray();

        if ($existing !== null) {
            $this->db->table('document_templates')
                ->where('template_id', (int) $existing['template_id'])
                ->update($row);

            return (int) $existing['template_id'];
        }

        $row['created_at'] = $now;
        $inserted          = $this->db->table('document_templates')->insert($row);

        return $inserted ? (int) $this->db->insertID() : false;
    }

    public function getTemplates(int $organizationId, bool $activeOnly = false): array
    {
        if (! $this->db->tableExists('document_templates')) {
            return [];
        }

        $builder = $this->db->table('document_templates')
            ->select('document_templates.*, document_categories.name AS category_name, document_categories.code AS category_code')
            ->join('document_categories', 'document_categories.category_id = document_templates.category_id', 'left')
            ->where('document_templates.organization_id', $organizationId);

        if ($activeOnly) {
            $builder->where('document_templates.is_active', 1);
        }

        $rows = $builder->orderBy('document_templates.name', 'ASC')->get()->getResultArray();

        foreach ($rows as &$row) {
            $row['placeholders'] = ! empty($row['placeholders_json'])
                ? (json_decode((string) $row['placeholders_json'], true) ?: [])
                : [];
        }
        unset($row);

        return $rows;
    }

    public function generateFromTemplate(
        int $organizationId,
        int $templateId,
        int $actorId,
        array $variables = [],
        array $overrides = [],
    ): array {
        if (! $this->db->tableExists('document_templates')) {
            return ['success' => false, 'message' => 'Document templates table is not available.'];
        }

        $template = $this->db->table('document_templates')
            ->where('organization_id', $organizationId)
            ->where('template_id', $templateId)
            ->where('is_active', 1)
            ->get(1)
            ->getRowArray();

        if ($template === null) {
            return ['success' => false, 'message' => 'Active template not found.'];
        }

        $categoryId = ! empty($overrides['category_id'])
            ? (int) $overrides['category_id']
            : (! empty($template['category_id']) ? (int) $template['category_id'] : null);
        $title          = trim((string) ($overrides['title'] ?? ($variables['title'] ?? $template['name'])));
        $documentNumber = $this->generateDocumentNumber($organizationId, $categoryId);

        $mergedVars = array_merge([
            'document_number' => $documentNumber,
            'title'           => $title,
            'date'            => date('Y-m-d'),
            'effective_date'  => (string) ($overrides['effective_date'] ?? date('Y-m-d')),
        ], $variables);

        $rendered = (string) ($template['body_template'] ?? '');

        foreach ($mergedVars as $key => $val) {
            $rendered = (string) preg_replace('/\{\{\s*' . preg_quote((string) $key, '/') . '\s*\}\}/', (string) $val, $rendered);
        }

        $filePath     = (string) ($template['file_path'] ?? '');
        $originalName = (string) ($template['original_name'] ?? '');
        $mimeType     = (string) ($template['mime_type'] ?? 'text/plain');
        $sizeBytes    = 0;
        $checksum     = null;

        if ($rendered !== '') {
            $isHtml   = $rendered !== strip_tags($rendered);
            $ext      = $isHtml ? 'html' : 'txt';
            $mimeType = $isHtml ? 'text/html' : 'text/plain';
            $dir      = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'documents';
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $safeNum    = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $documentNumber);
            $storedName = 'tpl_' . $safeNum . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $fullPath   = $dir . DIRECTORY_SEPARATOR . $storedName;
            file_put_contents($fullPath, $rendered);
            $filePath     = 'uploads/documents/' . $storedName;
            $originalName = $safeNum . '.' . $ext;
            $sizeBytes    = strlen($rendered);
            $checksum     = hash('sha256', $rendered);
        }

        $expiresAt = $overrides['expires_at'] ?? null;
        if (empty($expiresAt) && ! empty($template['default_expiry_days'])) {
            $days      = max(1, (int) $template['default_expiry_days']);
            $expiresAt = date('Y-m-d 23:59:59', strtotime("+{$days} days"));
        }

        $documentId = $this->registerDocument([
            'organization_id'     => $organizationId,
            'document_number'     => $documentNumber,
            'title'               => $title,
            'description'         => $overrides['description'] ?? $template['description'],
            'category_id'         => $categoryId,
            'template_id'         => $templateId,
            'department_id'       => $overrides['department_id'] ?? null,
            'owner_id'            => $overrides['owner_id'] ?? $actorId,
            'uploaded_by'         => $actorId,
            'file_path'           => $filePath,
            'original_name'       => $originalName,
            'mime_type'           => $mimeType,
            'size_bytes'          => $sizeBytes,
            'checksum_sha256'     => $checksum,
            'visibility'          => $overrides['visibility'] ?? $template['default_visibility'] ?? 'department',
            'tags'                => $overrides['tags'] ?? null,
            'effective_date'      => $overrides['effective_date'] ?? date('Y-m-d'),
            'expires_at'          => $expiresAt,
            'change_notes'        => 'Generated from template ' . $template['code'],
            'submit_for_approval' => $overrides['submit_for_approval'] ?? false,
        ]);

        if ($documentId === false) {
            return ['success' => false, 'message' => 'Failed to generate document from template.'];
        }

        return [
            'success'          => true,
            'document_id'      => $documentId,
            'document_number'  => $documentNumber,
            'rendered_content' => $rendered,
            'file_path'        => $filePath,
        ];
    }

    public function submitForApproval(
        int $organizationId,
        int $documentId,
        int $actorId,
        float $amount = 0.0,
        string $priority = 'normal',
    ): array {
        $doc = $this->asArray()->where('organization_id', $organizationId)->find($documentId);
        if ($doc === null) {
            return ['success' => false, 'message' => 'Document not found.'];
        }
        if ((int) ($doc['is_archived'] ?? 0) === 1 || $doc['status'] === 'archived') {
            return ['success' => false, 'message' => 'Archived documents cannot be submitted for approval.'];
        }
        if (in_array($doc['status'], ['pending_approval', 'approved'], true)) {
            return ['success' => false, 'message' => 'Document is already pending approval or approved.'];
        }

        $workflowService = new ApprovalWorkflowService($this->db);
        $label           = trim(($doc['document_number'] ?? ('DOC #' . $documentId)) . ': ' . ($doc['title'] ?? $doc['original_name'] ?? 'Document'));
        $started         = $workflowService->startWorkflow($organizationId, 'document', $documentId, [
            'request_type'  => 'document',
            'requester_id'  => $actorId,
            'department_id' => ! empty($doc['department_id']) ? (int) $doc['department_id'] : null,
            'amount'        => $amount,
            'priority'      => $priority,
            'title'         => $label,
            'payload'       => [
                'document_number' => $doc['document_number'] ?? null,
                'category'        => $doc['category'] ?? null,
                'version'         => (int) ($doc['version'] ?? 1),
            ],
        ]);

        $now       = date('Y-m-d H:i:s');
        $newStatus = ($started['status'] ?? 'pending') === 'approved' ? 'approved' : 'pending_approval';
        $update    = [
            'status'               => $newStatus,
            'workflow_instance_id' => $started['instance_id'] ?? null,
            'updated_at'           => $now,
        ];
        if ($newStatus === 'approved') {
            $update['approved_by'] = $actorId;
            $update['approved_at'] = $now;
        }
        $this->update($documentId, $update);

        return [
            'success'     => true,
            'status'      => $newStatus,
            'instance_id' => $started['instance_id'] ?? null,
            'total_steps' => $started['total_steps'] ?? 1,
        ];
    }

    public function decideApproval(
        int $organizationId,
        int $documentId,
        int $actorId,
        string $decision,
        ?string $comment = null,
    ): array {
        $doc = $this->asArray()->where('organization_id', $organizationId)->find($documentId);
        if ($doc === null || $doc['status'] !== 'pending_approval') {
            return ['success' => false, 'message' => 'Document is not pending approval.'];
        }

        $instanceId = ! empty($doc['workflow_instance_id']) ? (int) $doc['workflow_instance_id'] : 0;
        if ($instanceId <= 0) {
            return ['success' => false, 'message' => 'Document has no active approval workflow instance.'];
        }

        $workflowService = new ApprovalWorkflowService($this->db);
        $result          = $workflowService->decideStep($organizationId, $instanceId, $actorId, $decision, $comment);
        if (! ($result['success'] ?? false)) {
            return $result;
        }

        $now = date('Y-m-d H:i:s');
        if ($result['status'] === 'approved') {
            $this->update($documentId, [
                'status'      => 'approved',
                'approved_by' => $actorId,
                'approved_at' => $now,
                'updated_at'  => $now,
            ]);
            (new DomainEventBus($this->db))->publish($organizationId, 'DocumentApproved', [
                'document_id'     => $documentId,
                'document_number' => $doc['document_number'] ?? null,
                'approved_by'     => $actorId,
            ]);

            return array_merge($result, ['document_status' => 'approved']);
        }

        if (in_array($result['status'], ['rejected', 'returned'], true)) {
            $this->update($documentId, [
                'status'     => $result['status'],
                'updated_at' => $now,
            ]);

            return array_merge($result, ['document_status' => $result['status']]);
        }

        $this->update($documentId, ['updated_at' => $now]);

        return array_merge($result, ['document_status' => 'pending_approval']);
    }

    public function resubmitForApproval(int $organizationId, int $documentId, int $actorId, ?string $note = null): array
    {
        $doc = $this->asArray()->where('organization_id', $organizationId)->find($documentId);
        if ($doc === null || ! in_array($doc['status'], ['rejected', 'returned'], true)) {
            return ['success' => false, 'message' => 'Only rejected or returned documents can be resubmitted.'];
        }

        $instanceId = ! empty($doc['workflow_instance_id']) ? (int) $doc['workflow_instance_id'] : 0;
        if ($instanceId <= 0) {
            return $this->submitForApproval($organizationId, $documentId, $actorId);
        }

        $workflowService = new ApprovalWorkflowService($this->db);
        $res             = $workflowService->resubmitInstance($organizationId, $instanceId, $actorId, [
            'payload' => [
                'document_number' => $doc['document_number'] ?? null,
                'version'         => (int) ($doc['version'] ?? 1),
            ],
        ], $note);

        if (! ($res['success'] ?? false)) {
            return $res;
        }

        $newStatus = ($res['status'] ?? 'pending') === 'approved' ? 'approved' : 'pending_approval';
        $this->update($documentId, [
            'status'     => $newStatus,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return array_merge($res, ['document_status' => $newStatus]);
    }

    public function syncFromWorkflowInstance(int $organizationId, int $instanceId, int $actorId = 0): void
    {
        if (! $this->db->tableExists('workflow_instances')) {
            return;
        }

        $instance = $this->db->table('workflow_instances')
            ->where('organization_id', $organizationId)
            ->where('instance_id', $instanceId)
            ->get(1)
            ->getRowArray();

        if ($instance === null || $instance['entity_type'] !== 'document') {
            return;
        }

        $documentId = (int) $instance['entity_id'];
        $existing   = $this->asArray()->where('organization_id', $organizationId)->find($documentId);
        if ($existing === null) {
            return;
        }

        $mappedStatus = match ($instance['status']) {
            'approved' => 'approved',
            'rejected' => 'rejected',
            'returned' => 'returned',
            default    => 'pending_approval',
        };

        $now    = date('Y-m-d H:i:s');
        $update = [
            'status'     => $mappedStatus,
            'updated_at' => $now,
        ];
        if ($mappedStatus === 'approved' && empty($existing['approved_at'])) {
            $update['approved_by'] = $actorId ?: (int) ($existing['owner_id'] ?? 0);
            $update['approved_at'] = $now;
        }

        $this->update($documentId, $update);
    }

    public function grantShare(
        int $organizationId,
        int $documentId,
        string $granteeType,
        ?int $granteeId,
        string $permission,
        int $sharedBy,
        ?string $expiresAt = null,
    ): false|int {
        if (! $this->db->tableExists('document_shares')) {
            return false;
        }
        if (! in_array($granteeType, self::GRANTEE_TYPES, true) || ! array_key_exists($permission, self::PERMISSION_LEVELS)) {
            return false;
        }

        $doc = $this->asArray()->where('organization_id', $organizationId)->find($documentId);
        if ($doc === null || (int) ($doc['is_archived'] ?? 0) === 1) {
            return false;
        }

        if ($granteeType !== 'organization' && ($granteeId === null || $granteeId <= 0)) {
            return false;
        }

        $normalizedGranteeId = $granteeType === 'organization' ? null : (int) $granteeId;
        $now                 = date('Y-m-d H:i:s');

        $existingBuilder = $this->db->table('document_shares')
            ->where('organization_id', $organizationId)
            ->where('document_id', $documentId)
            ->where('grantee_type', $granteeType)
            ->where('is_active', 1);

        if ($normalizedGranteeId === null) {
            $existingBuilder->where('grantee_id', null);
        } else {
            $existingBuilder->where('grantee_id', $normalizedGranteeId);
        }

        $existing         = $existingBuilder->get(1)->getRowArray();
        $normalizedExpiry = $expiresAt !== null && trim($expiresAt) !== '' ? $this->normalizeDateTime($expiresAt) : null;

        if ($existing !== null) {
            $this->db->table('document_shares')
                ->where('share_id', (int) $existing['share_id'])
                ->update([
                    'permission' => $permission,
                    'shared_by'  => $sharedBy,
                    'expires_at' => $normalizedExpiry,
                    'revoked_at' => null,
                ]);
            $shareId = (int) $existing['share_id'];
        } else {
            $inserted = $this->db->table('document_shares')->insert([
                'organization_id' => $organizationId,
                'document_id'     => $documentId,
                'grantee_type'    => $granteeType,
                'grantee_id'      => $normalizedGranteeId,
                'permission'      => $permission,
                'shared_by'       => $sharedBy,
                'expires_at'      => $normalizedExpiry,
                'is_active'       => 1,
                'created_at'      => $now,
            ]);
            if (! $inserted) {
                return false;
            }
            $shareId = (int) $this->db->insertID();
        }

        if ($granteeType === 'user' && $normalizedGranteeId !== null && $normalizedGranteeId !== $sharedBy) {
            $this->sendNotification(
                $normalizedGranteeId,
                'Document Shared With You: ' . ($doc['title'] ?? $doc['document_number'] ?? ('#' . $documentId)),
                'You have been granted "' . $permission . '" access to ' . ($doc['document_number'] ?? ('Document #' . $documentId)) . '.',
                'info',
                'documents?document_id=' . $documentId,
            );
        }

        return $shareId;
    }

    public function revokeShare(int $organizationId, int $shareId): bool
    {
        if (! $this->db->tableExists('document_shares')) {
            return false;
        }

        $row = $this->db->table('document_shares')
            ->where('organization_id', $organizationId)
            ->where('share_id', $shareId)
            ->get(1)
            ->getRowArray();

        if ($row === null) {
            return false;
        }

        return (bool) $this->db->table('document_shares')
            ->where('share_id', $shareId)
            ->update([
                'is_active'  => 0,
                'revoked_at' => date('Y-m-d H:i:s'),
            ]);
    }

    public function getShares(int $organizationId, int $documentId): array
    {
        if (! $this->db->tableExists('document_shares')) {
            return [];
        }

        $rows = $this->db->table('document_shares')
            ->select('document_shares.*, sharer.first_name AS shared_by_first_name, sharer.last_name AS shared_by_last_name')
            ->join('people AS sharer', 'sharer.person_id = document_shares.shared_by', 'left')
            ->where('document_shares.organization_id', $organizationId)
            ->where('document_shares.document_id', $documentId)
            ->orderBy('document_shares.share_id', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($rows as &$row) {
            $row['grantee_label'] = $this->resolveGranteeLabel($organizationId, (string) $row['grantee_type'], ! empty($row['grantee_id']) ? (int) $row['grantee_id'] : null);
        }
        unset($row);

        return $rows;
    }

    public function getEffectivePermission(int $organizationId, int $documentId, int $personId, ?string $atTime = null): ?string
    {
        $doc = $this->asArray()->where('organization_id', $organizationId)->find($documentId);
        if ($doc === null || $personId <= 0) {
            return null;
        }

        if ((int) ($doc['owner_id'] ?? 0) === $personId || (int) ($doc['uploaded_by'] ?? 0) === $personId) {
            return 'manage';
        }

        $bestLevel  = 0;
        $visibility = (string) ($doc['visibility'] ?? 'private');

        if ($visibility === 'organization') {
            $bestLevel = max($bestLevel, self::PERMISSION_LEVELS['download']);
        } elseif ($visibility === 'department' && ! empty($doc['department_id'])) {
            $userDepts = $this->getUserDepartmentAndAncestors($organizationId, $personId);
            if (in_array((int) $doc['department_id'], $userDepts, true)) {
                $bestLevel = max($bestLevel, self::PERMISSION_LEVELS['download']);
            }
        }

        if ($this->db->tableExists('document_shares')) {
            $now    = $atTime ?? date('Y-m-d H:i:s');
            $shares = $this->db->table('document_shares')
                ->where('organization_id', $organizationId)
                ->where('document_id', $documentId)
                ->where('is_active', 1)
                ->where('revoked_at', null)
                ->groupStart()
                ->where('expires_at', null)
                ->orWhere('expires_at >=', $now)
                ->groupEnd()
                ->get()
                ->getResultArray();

            if ($shares !== []) {
                $userDepts = $this->getUserDepartmentAndAncestors($organizationId, $personId);
                $userRoles = $this->getUserRoleIds($organizationId, $personId);

                foreach ($shares as $share) {
                    $matches = match ($share['grantee_type']) {
                        'organization' => true,
                        'user'         => (int) ($share['grantee_id'] ?? 0) === $personId,
                        'department'   => in_array((int) ($share['grantee_id'] ?? 0), $userDepts, true),
                        'role'         => in_array((int) ($share['grantee_id'] ?? 0), $userRoles, true),
                        default        => false,
                    };

                    if ($matches) {
                        $level     = self::PERMISSION_LEVELS[$share['permission']] ?? 0;
                        $bestLevel = max($bestLevel, $level);
                    }
                }
            }
        }

        if ($bestLevel === 0) {
            return null;
        }

        $flipped = array_flip(self::PERMISSION_LEVELS);

        return $flipped[$bestLevel] ?? null;
    }

    public function canAccess(int $organizationId, int $documentId, int $personId, string $requiredPermission = 'view', ?string $atTime = null): bool
    {
        $requiredLevel = self::PERMISSION_LEVELS[$requiredPermission] ?? 1;
        $effective     = $this->getEffectivePermission($organizationId, $documentId, $personId, $atTime);
        if ($effective === null) {
            return false;
        }

        return (self::PERMISSION_LEVELS[$effective] ?? 0) >= $requiredLevel;
    }

    public function getExpiringDocuments(int $organizationId, ?int $withinDays = null, ?string $asOfTime = null): array
    {
        if (! $this->db->fieldExists('expires_at', $this->table)) {
            return [];
        }

        $nowTs = strtotime($asOfTime ?? date('Y-m-d H:i:s'));
        $rows  = $this->db->table($this->table)
            ->select('documents.*, document_categories.name AS category_name, owner.first_name AS owner_first_name, owner.last_name AS owner_last_name, departments.name AS department_name, departments.head_employee_id')
            ->join('document_categories', 'document_categories.category_id = documents.category_id', 'left')
            ->join('people AS owner', 'owner.person_id = documents.owner_id', 'left')
            ->join('departments', 'departments.department_id = documents.department_id', 'left')
            ->where('documents.organization_id', $organizationId)
            ->where('documents.is_archived', 0)
            ->where('documents.expires_at !=', null)
            ->orderBy('documents.expires_at', 'ASC')
            ->get()
            ->getResultArray();

        $matching = [];

        foreach ($rows as $row) {
            $expTs = strtotime((string) $row['expires_at']);
            if ($expTs === false) {
                continue;
            }
            $daysRemaining = (int) floor(($expTs - $nowTs) / 86400);
            $threshold     = $withinDays ?? max(1, (int) ($row['reminder_days_before'] ?? 30));

            if ($daysRemaining <= $threshold) {
                $row['days_remaining'] = $daysRemaining;
                $row['is_expired']     = $expTs <= $nowTs;
                $matching[]            = $row;
            }
        }

        return $matching;
    }

    public function processExpiryReminders(int $organizationId, ?string $asOfTime = null): array
    {
        $now        = $asOfTime ?? date('Y-m-d H:i:s');
        $today      = substr($now, 0, 10);
        $expiring   = $this->getExpiringDocuments($organizationId, null, $now);
        $dispatched = [];

        foreach ($expiring as $doc) {
            $documentId    = (int) $doc['document_id'];
            $isExpired     = (bool) $doc['is_expired'];
            $daysRemaining = (int) $doc['days_remaining'];
            $reminderType  = $isExpired ? 'expired' : 'expiring_soon';
            $newlyExpired  = $isExpired && $doc['status'] !== 'expired';

            if ($newlyExpired) {
                $this->update($documentId, [
                    'status'     => 'expired',
                    'updated_at' => $now,
                ]);
            }

            $lastSentDate = ! empty($doc['last_reminder_sent_at']) ? substr((string) $doc['last_reminder_sent_at'], 0, 10) : null;
            if (! $newlyExpired && $lastSentDate === $today) {
                continue;
            }

            $recipients = [];
            $ownerId    = ! empty($doc['owner_id']) ? (int) $doc['owner_id'] : (int) ($doc['uploaded_by'] ?? 0);
            if ($ownerId > 0) {
                $recipients[$ownerId] = true;
            }
            if (! empty($doc['head_employee_id'])) {
                $recipients[(int) $doc['head_employee_id']] = true;
            }

            $label        = trim(($doc['document_number'] ?? ('DOC #' . $documentId)) . ': ' . ($doc['title'] ?? $doc['original_name'] ?? 'Document'));
            $notifTitle   = $isExpired ? ('Document Expired: ' . $label) : ('Document Expiring Soon: ' . $label);
            $notifMessage = $isExpired
                ? ('Expired on ' . $doc['expires_at'] . '. Please renew or archive this document.')
                : ('Expires in ' . max(0, $daysRemaining) . ' day(s) on ' . $doc['expires_at'] . '.');
            $notifType = $isExpired ? 'danger' : 'warning';

            foreach (array_keys($recipients) as $recipientId) {
                $this->sendNotification($recipientId, $notifTitle, $notifMessage, $notifType, 'documents?document_id=' . $documentId);

                if ($this->db->tableExists('document_reminders')) {
                    $this->db->table('document_reminders')->insert([
                        'organization_id' => $organizationId,
                        'document_id'     => $documentId,
                        'recipient_id'    => $recipientId,
                        'reminder_type'   => $reminderType,
                        'days_remaining'  => $daysRemaining,
                        'sent_at'         => $now,
                    ]);
                }
            }

            $this->update($documentId, [
                'last_reminder_sent_at' => $now,
                'updated_at'            => $now,
            ]);

            (new DomainEventBus($this->db))->publish($organizationId, 'DocumentExpiryReminderSent', [
                'document_id'     => $documentId,
                'document_number' => $doc['document_number'] ?? null,
                'reminder_type'   => $reminderType,
                'days_remaining'  => $daysRemaining,
                'recipients'      => array_keys($recipients),
            ]);

            $dispatched[] = [
                'document_id'     => $documentId,
                'document_number' => $doc['document_number'] ?? null,
                'reminder_type'   => $reminderType,
                'days_remaining'  => $daysRemaining,
                'recipient_count' => count($recipients),
            ];
        }

        return $dispatched;
    }

    public function archiveDocument(
        int $organizationId,
        int $documentId,
        int $actorId,
        string $reason = '',
        ?string $retentionUntil = null,
    ): bool {
        $doc = $this->asArray()->where('organization_id', $organizationId)->find($documentId);
        if ($doc === null || (int) ($doc['is_archived'] ?? 0) === 1) {
            return false;
        }

        $retentionDate = $retentionUntil !== null && trim($retentionUntil) !== '' ? trim($retentionUntil) : null;
        if ($retentionDate === null) {
            $retentionDays = 2555;
            if (! empty($doc['category_id']) && $this->db->tableExists('document_categories')) {
                $cat = $this->db->table('document_categories')
                    ->where('organization_id', $organizationId)
                    ->where('category_id', (int) $doc['category_id'])
                    ->get(1)
                    ->getRowArray();
                if ($cat !== null && ! empty($cat['retention_days'])) {
                    $retentionDays = max(1, (int) $cat['retention_days']);
                }
            }
            $retentionDate = date('Y-m-d', strtotime("+{$retentionDays} days"));
        }

        $now   = date('Y-m-d H:i:s');
        $saved = $this->update($documentId, [
            'status'          => 'archived',
            'is_archived'     => 1,
            'archived_at'     => $now,
            'archived_by'     => $actorId,
            'archive_reason'  => trim($reason) ?: 'Archived to digital vault',
            'retention_until' => $retentionDate,
            'updated_at'      => $now,
        ]);

        if ($saved) {
            (new DomainEventBus($this->db))->publish($organizationId, 'DocumentArchived', [
                'document_id'     => $documentId,
                'document_number' => $doc['document_number'] ?? null,
                'archived_by'     => $actorId,
                'retention_until' => $retentionDate,
            ]);
        }

        return $saved;
    }

    public function restoreFromArchive(int $organizationId, int $documentId, int $actorId): bool
    {
        $doc = $this->asArray()->where('organization_id', $organizationId)->find($documentId);
        if ($doc === null || (int) ($doc['is_archived'] ?? 0) !== 1) {
            return false;
        }

        $restoredStatus = ! empty($doc['approved_at']) ? 'approved' : 'draft';
        $saved          = $this->update($documentId, [
            'status'         => $restoredStatus,
            'is_archived'    => 0,
            'archived_at'    => null,
            'archived_by'    => null,
            'archive_reason' => null,
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);

        if ($saved) {
            (new DomainEventBus($this->db))->publish($organizationId, 'DocumentRestoredFromArchive', [
                'document_id' => $documentId,
                'restored_by' => $actorId,
                'status'      => $restoredStatus,
            ]);
        }

        return $saved;
    }

    public function getFiltered(int $organizationId, array $filters = [], ?int $viewerPersonId = null): array
    {
        $builder = $this->db->table($this->table)
            ->select('documents.*, document_categories.name AS category_name, document_templates.name AS template_name, departments.name AS department_name, owner.first_name AS owner_first_name, owner.last_name AS owner_last_name, uploader.first_name AS uploader_first_name, uploader.last_name AS uploader_last_name')
            ->join('document_categories', 'document_categories.category_id = documents.category_id', 'left')
            ->join('document_templates', 'document_templates.template_id = documents.template_id', 'left')
            ->join('departments', 'departments.department_id = documents.department_id', 'left')
            ->join('people AS owner', 'owner.person_id = documents.owner_id', 'left')
            ->join('people AS uploader', 'uploader.person_id = documents.uploaded_by', 'left')
            ->where('documents.organization_id', $organizationId);

        if (array_key_exists('is_archived', $filters)) {
            $builder->where('documents.is_archived', (int) (bool) $filters['is_archived']);
        }
        if (! empty($filters['category_id'])) {
            $builder->where('documents.category_id', (int) $filters['category_id']);
        }
        if (! empty($filters['status'])) {
            $builder->where('documents.status', (string) $filters['status']);
        }
        if (! empty($filters['visibility'])) {
            $builder->where('documents.visibility', (string) $filters['visibility']);
        }
        if (! empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            $builder->groupStart()
                ->like('documents.title', $term)
                ->orLike('documents.document_number', $term)
                ->orLike('documents.original_name', $term)
                ->orLike('documents.tags', $term)
                ->orLike('documents.description', $term)
                ->groupEnd();
        }

        $rows = $builder->orderBy('documents.document_id', 'DESC')->get()->getResultArray();
        if ($viewerPersonId === null || $viewerPersonId <= 0) {
            return $rows;
        }

        $visible = [];

        foreach ($rows as $row) {
            $perm = $this->getEffectivePermission($organizationId, (int) $row['document_id'], $viewerPersonId);
            if ($perm !== null) {
                $row['effective_permission'] = $perm;
                $visible[]                   = $row;
            }
        }

        return $visible;
    }

    public function getDocumentDetails(int $organizationId, int $documentId): ?array
    {
        $rows = $this->getFiltered($organizationId);
        $doc  = null;

        foreach ($rows as $row) {
            if ((int) $row['document_id'] === $documentId) {
                $doc = $row;
                break;
            }
        }

        if ($doc === null) {
            return null;
        }

        $workflowService  = new ApprovalWorkflowService($this->db);
        $doc['versions']  = $this->getVersions($organizationId, $documentId);
        $doc['shares']    = $this->getShares($organizationId, $documentId);
        $doc['reminders'] = $this->db->tableExists('document_reminders')
            ? $this->db->table('document_reminders')
                ->select('document_reminders.*, people.first_name, people.last_name')
                ->join('people', 'people.person_id = document_reminders.recipient_id', 'left')
                ->where('document_reminders.organization_id', $organizationId)
                ->where('document_reminders.document_id', $documentId)
                ->orderBy('document_reminders.reminder_id', 'DESC')
                ->get()
                ->getResultArray()
            : [];
        $doc['workflow_instance'] = ! empty($doc['workflow_instance_id'])
            ? $workflowService->getInstanceDetails($organizationId, (int) $doc['workflow_instance_id'])
            : null;
        $doc['workflow_history'] = $workflowService->getWorkflowHistory('document', $documentId, $organizationId);

        return $doc;
    }

    public function getDashboardCounts(int $organizationId): array
    {
        $all    = $this->asArray()->where('organization_id', $organizationId)->findAll();
        $counts = [
            'active'           => 0,
            'draft'            => 0,
            'pending_approval' => 0,
            'approved'         => 0,
            'expired'          => 0,
            'archived'         => 0,
            'expiring_soon'    => count($this->getExpiringDocuments($organizationId)),
            'templates'        => $this->db->tableExists('document_templates')
                ? $this->db->table('document_templates')->where('organization_id', $organizationId)->where('is_active', 1)->countAllResults()
                : 0,
            'categories' => $this->db->tableExists('document_categories')
                ? $this->db->table('document_categories')->where('organization_id', $organizationId)->where('is_active', 1)->countAllResults()
                : 0,
        ];

        foreach ($all as $row) {
            if ((int) ($row['is_archived'] ?? 0) === 1 || ($row['status'] ?? '') === 'archived') {
                $counts['archived']++;

                continue;
            }
            $counts['active']++;
            $status = (string) ($row['status'] ?? 'draft');
            if (isset($counts[$status])) {
                $counts[$status]++;
            }
        }

        return $counts;
    }

    private function computeNextVersionLabel(?string $currentLabel, int $nextNumber, bool $majorBump): string
    {
        if ($currentLabel === null || ! str_contains($currentLabel, '.')) {
            return $nextNumber . '.0';
        }

        $parts = explode('.', $currentLabel, 2);
        $major = max(1, (int) $parts[0]);
        $minor = max(0, (int) $parts[1]);

        return $majorBump ? (($major + 1) . '.0') : ($major . '.' . ($minor + 1));
    }

    private function computeFileChecksum(string $relativePath): ?string
    {
        $fullPath = WRITEPATH . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath);
        if (is_file($fullPath)) {
            return hash_file('sha256', $fullPath) ?: null;
        }

        return null;
    }

    private function normalizeDateTime(string $raw): string
    {
        $clean = str_replace('T', ' ', trim($raw));
        if (strlen($clean) === 10) {
            return $clean . ' 23:59:59';
        }
        if (strlen($clean) === 16) {
            return $clean . ':00';
        }

        $ts = strtotime($clean);

        return $ts !== false ? date('Y-m-d H:i:s', $ts) : date('Y-m-d H:i:s');
    }

    private function getUserDepartmentAndAncestors(int $organizationId, int $personId): array
    {
        if (! $this->db->tableExists('employee_assignments')) {
            return [];
        }

        $builder = $this->db->table('employee_assignments')
            ->select('department_id')
            ->where('organization_id', $organizationId)
            ->where('employee_id', $personId);

        if ($this->db->fieldExists('status', 'employee_assignments')) {
            $builder->where('status', 'active');
        }

        $rows            = $builder->get()->getResultArray();
        $deptIds         = [];
        $departmentModel = new Department($this->db);

        foreach ($rows as $row) {
            $deptId = (int) ($row['department_id'] ?? 0);
            if ($deptId > 0) {
                foreach ($departmentModel->getAncestorIds($deptId) as $ancId) {
                    $deptIds[$ancId] = true;
                }
            }
        }

        return array_keys($deptIds);
    }

    private function getUserRoleIds(int $organizationId, int $personId): array
    {
        if (! $this->db->tableExists('user_accounts') || ! $this->db->tableExists('user_roles')) {
            return [];
        }

        $rows = $this->db->table('user_roles')
            ->select('user_roles.role_id')
            ->join('user_accounts', 'user_accounts.account_id = user_roles.account_id')
            ->where('user_accounts.organization_id', $organizationId)
            ->where('user_accounts.person_id', $personId)
            ->where('user_accounts.status', 'active')
            ->get()
            ->getResultArray();

        $ids = [];

        foreach ($rows as $row) {
            $ids[] = (int) $row['role_id'];
        }

        return array_values(array_unique($ids));
    }

    private function resolveGranteeLabel(int $organizationId, string $granteeType, ?int $granteeId): string
    {
        if ($granteeType === 'organization') {
            return 'Entire Organization';
        }
        if ($granteeId === null || $granteeId <= 0) {
            return ucfirst($granteeType);
        }

        if ($granteeType === 'user') {
            $p = $this->db->table('people')->select('first_name, last_name')->where('person_id', $granteeId)->get(1)->getRowArray();

            return $p ? trim(($p['first_name'] ?? '') . ' ' . ($p['last_name'] ?? '')) : ('User #' . $granteeId);
        }

        if ($granteeType === 'department' && $this->db->tableExists('departments')) {
            $d = $this->db->table('departments')->select('name')->where('organization_id', $organizationId)->where('department_id', $granteeId)->get(1)->getRowArray();

            return $d ? ('Dept: ' . $d['name']) : ('Department #' . $granteeId);
        }

        if ($granteeType === 'role' && $this->db->tableExists('roles')) {
            $r = $this->db->table('roles')->select('name')->where('organization_id', $organizationId)->where('role_id', $granteeId)->get(1)->getRowArray();

            return $r ? ('Role: ' . $r['name']) : ('Role #' . $granteeId);
        }

        return ucfirst($granteeType) . ' #' . $granteeId;
    }

    private function sendNotification(int $personId, string $title, string $message, string $type = 'info', ?string $link = null): void
    {
        if ($personId <= 0 || ! $this->db->tableExists('notifications') || ! $this->db->tableExists('people')) {
            return;
        }

        $exists = $this->db->table('people')->where('person_id', $personId)->countAllResults() > 0;
        if (! $exists) {
            return;
        }

        (new Notification($this->db))->create($personId, $title, $message, $type, $link);
    }
}
