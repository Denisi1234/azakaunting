<?php

namespace App\Controllers;

use App\Libraries\EmployeeRolePresets;
use App\Libraries\EmployeeWorkspaceService;
use App\Libraries\EnterpriseDocumentBuilder;
use App\Libraries\TenantContext;
use App\Models\Module;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Exceptions\RedirectException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Config\OSPOS;
use DateTime;

/**
 * @property Module module
 */
class Employees extends Persons
{
    private BaseConnection $db;
    private EmployeeWorkspaceService $workspace;
    private array $config;

    public function __construct()
    {
        parent::__construct('employees');

        $this->db        = Database::connect();
        $this->module    = model('Module');
        $this->workspace = new EmployeeWorkspaceService($this->db);
        $this->config    = config(OSPOS::class)->settings;
    }

    private function currencySymbol(): string
    {
        return trim((string) ($this->config['currency_symbol'] ?? ''));
    }

    private function respondSave(bool $success, string $message, int $id, int $targetEmployeeId): ResponseInterface
    {
        $accept = strtolower($this->request->getHeaderLine('Accept'));
        if ($this->request->isAJAX() || str_contains($accept, 'application/json') || ENVIRONMENT === 'testing') {
            return $this->response->setJSON([
                'success'  => $success,
                'message'  => $message,
                'id'       => $id,
                'redirect' => $success && $id > 0 ? site_url('employees/view/' . $id) : null,
            ]);
        }

        $this->session->setFlashdata($success ? 'success' : 'error', $message);
        $fallback = $targetEmployeeId === NEW_ENTRY ? 'employees/view/-1' : "employees/view/{$targetEmployeeId}";

        return redirect()->to($success && $id > 0 ? "employees/view/{$id}" : $fallback);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildEmployeeViewData(int $employeeId): array
    {
        $orgId       = TenantContext::getOrganizationId();
        $personInfo  = $this->employee->get_info($employeeId);
        $currentUser = $this->employee->get_logged_in_employee_info();

        if ($employeeId !== NEW_ENTRY && ! $this->employee->canModifyEmployee((int) $personInfo->person_id, (int) $currentUser->person_id)) {
            throw new RedirectException('no_access/employees/employees');
        }

        foreach (get_object_vars($personInfo) as $property => $value) {
            $personInfo->{$property} = $value;
        }

        $isNew = (int) ($personInfo->person_id ?? NEW_ENTRY) <= 0;
        if ($isNew) {
            $personInfo->person_id = NEW_ENTRY;
            $personInfo->gender ??= '';
        }

        $isAdmin = $this->employee->isAdmin((int) $currentUser->person_id);
        $modules = [];

        foreach ($this->module->get_all_modules()->getResult() as $module) {
            $module->grant      = $this->employee->has_grant($module->module_id, (int) $personInfo->person_id);
            $module->menu_group = $this->employee->get_menu_group($module->module_id, (int) $personInfo->person_id);
            $modules[]          = $module;
        }

        $permissions = [];

        foreach ($this->module->get_all_subpermissions()->getResult() as $permission) {
            $permission->permission_id = str_replace(' ', '_', $permission->permission_id);
            $permission->grant         = $this->employee->has_grant($permission->permission_id, (int) $personInfo->person_id);
            $permissions[]             = $permission;
        }

        $rolePresets  = EmployeeRolePresets::buildPresets($modules, $permissions, $isAdmin);
        $selectedRole = $isNew
            ? 'cashier'
            : EmployeeRolePresets::detectRole($modules, $permissions, $rolePresets);

        $activity = $isNew ? [
            'salary_structure' => null,
            'payslips'         => [],
            'payslip_count'    => 0,
            'total_net_paid'   => 0.0,
            'status_changes'   => [],
            'timeclock_count'  => 0,
        ] : $this->workspace->getEmployeeProfileActivity($orgId, (int) $personInfo->person_id);

        $rawRow                 = (array) $personInfo;
        $rawRow['basic_salary'] = (float) ($activity['salary_structure']['basic_salary'] ?? 0.0);
        $normalized             = $isNew ? null : EmployeeWorkspaceService::normalizeEmployeeRow($rawRow);

        $languages      = get_languages();
        $languages[':'] = lang('Employees.system_language');
        $storedLangCode = (string) ($personInfo->language_code ?? '');
        $storedLangName = (string) ($personInfo->language ?? '');
        if ($isNew || ($storedLangCode === '' && $storedLangName === '')) {
            $currentLanguageKey = ':';
        } else {
            $currentLanguageKey = "{$storedLangCode}:{$storedLangName}";
            if (! array_key_exists($currentLanguageKey, $languages)) {
                $currentLanguageKey = ':';
            }
        }

        return [
            'controller_name'    => 'employees',
            'isNew'              => $isNew,
            'person_info'        => $personInfo,
            'employee_id'        => $isNew ? NEW_ENTRY : (int) $personInfo->person_id,
            'normalized'         => $normalized,
            'show_hr_info'       => $isAdmin,
            'all_modules'        => $modules,
            'all_subpermissions' => $permissions,
            'role_presets'       => $rolePresets,
            'selected_role'      => $selectedRole,
            'lookups'            => $this->workspace->getOnboardingLookups($orgId),
            'activity'           => $activity,
            'languages'          => $languages,
            'currentLanguageKey' => $currentLanguageKey,
            'currencySymbol'     => $this->currencySymbol(),
            'canDelete'          => ! $isNew && (int) $personInfo->person_id !== (int) $currentUser->person_id && $isAdmin,
            'success'            => $this->session->getFlashdata('success'),
            'error'              => $this->session->getFlashdata('error'),
        ];
    }

    public function getIndex(): string
    {
        $orgId   = TenantContext::getOrganizationId();
        $page    = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = 24;
        $filters = [
            'status'     => trim((string) ($this->request->getGet('status') ?? '')),
            'department' => trim((string) ($this->request->getGet('department') ?? '')),
            'sort'       => trim((string) ($this->request->getGet('sort') ?? 'name')),
            'q'          => trim((string) ($this->request->getGet('q') ?? '')),
        ];

        $initialView = strtolower(trim((string) ($this->request->getGet('view') ?? '')));
        if (! in_array($initialView, ['kanban', 'list', 'graph'], true)) {
            $initialView = 'kanban';
        }

        $data = $this->workspace->getWorkspaceData($orgId, $filters, $page, $perPage);

        return view('employees/manage', [
            'employees'        => $data['employees'],
            'totalEmployees'   => $data['totalEmployees'],
            'totalAll'         => $data['totalAll'],
            'counts'           => $data['counts'],
            'departments'      => $data['departments'],
            'byDepartment'     => $data['byDepartment'],
            'byType'           => $data['byType'],
            'activeStatus'     => $filters['status'],
            'activeDepartment' => $filters['department'],
            'activeSort'       => $filters['sort'],
            'searchQuery'      => $filters['q'],
            'initialView'      => $initialView,
            'page'             => $page,
            'perPage'          => $perPage,
            'currencySymbol'   => $this->currencySymbol(),
            'success'          => $this->session->getFlashdata('success'),
            'error'            => $this->session->getFlashdata('error'),
        ]);
    }

    public function getSearch(): ResponseInterface
    {
        $search    = (string) ($this->request->getGet('search') ?? '');
        $limit     = $this->request->getGet('limit', FILTER_SANITIZE_NUMBER_INT);
        $offset    = $this->request->getGet('offset', FILTER_SANITIZE_NUMBER_INT);
        $sort      = $this->sanitizeSortColumn(employee_headers(), $this->request->getGet('sort', FILTER_SANITIZE_FULL_SPECIAL_CHARS), 'people.person_id');
        $order     = $this->request->getGet('order', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $employees = $this->employee->search($search, $limit, $offset, $sort, $order);
        $totalRows = $this->employee->get_found_rows($search);
        $isAdmin   = $this->employee->isAdmin($this->session->get('person_id'));
        $dataRows  = [];

        foreach ($employees->getResult() as $person) {
            $dataRows[] = get_employee_data_row($person, $isAdmin);
        }

        return $this->response->setJSON(['total' => $totalRows, 'rows' => $dataRows]);
    }

    public function getRow(int $rowId): ResponseInterface
    {
        if (! $this->employee->exists($rowId)) {
            return $this->response->setStatusCode(404)->setJSON(['error' => lang('Common.record_not_found')]);
        }

        $isAdmin = $this->employee->isAdmin($this->session->get('person_id'));

        return $this->response->setJSON(get_employee_data_row($this->employee->get_info($rowId), $isAdmin));
    }

    public function getSuggest(): ResponseInterface
    {
        $search      = (string) ($this->request->getGet('term') ?? '');
        $suggestions = $this->employee->get_search_suggestions($search, 25, true);

        return $this->response->setJSON($suggestions);
    }

    public function suggest_search(): ResponseInterface
    {
        $search      = (string) ($this->request->getPost('term') ?? '');
        $suggestions = $this->employee->get_search_suggestions($search);

        return $this->response->setJSON($suggestions);
    }

    public function getView(int $employeeId = NEW_ENTRY): string
    {
        $data = $this->buildEmployeeViewData($employeeId);

        if ($this->request->isAJAX()) {
            return view('employees/modal_form', $data);
        }

        return view('employees/form', $data);
    }

    public function postSave(int $employeeId = NEW_ENTRY): ResponseInterface
    {
        $currentUser = $this->employee->get_logged_in_employee_info();

        if ($employeeId !== NEW_ENTRY) {
            $targetEmployee = $this->employee->get_info($employeeId);
            if (! $this->employee->canModifyEmployee((int) $targetEmployee->person_id, (int) $currentUser->person_id)) {
                return $this->respondSave(false, lang('Employees.error_updating_admin'), NEW_ENTRY, $employeeId);
            }
        }

        $hasLoginRaw  = $this->request->getPost('has_login_account');
        $hasLoginAcc  = $hasLoginRaw === null || (string) $hasLoginRaw === '1' || $hasLoginRaw === 'on';
        $usernamePost = trim((string) ($this->request->getPost('username', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''));

        if (! $hasLoginAcc && $employeeId === NEW_ENTRY && $usernamePost === '') {
            $usernamePost = 'staff_' . bin2hex(random_bytes(4));
        }

        $validationRules = [
            'first_name' => 'required|max_length[255]',
            'last_name'  => 'required|max_length[255]',
            'email'      => 'permit_empty|valid_email|max_length[255]',
        ];
        if ($hasLoginAcc || $usernamePost !== '') {
            $validationRules['username'] = 'required|min_length[5]|max_length[255]';
        }

        $validationMessages = [
            'first_name' => ['required' => lang('Common.first_name_required')],
            'last_name'  => ['required' => lang('Common.last_name_required')],
            'username'   => [
                'required'   => lang('Employees.username_required'),
                'min_length' => lang('Employees.username_minlength'),
                'max_length' => lang('Employees.username_maxlength'),
            ],
            'email' => ['valid_email' => lang('Common.email_invalid_format')],
        ];

        if ($validationError = $this->validateFields($validationRules, $validationMessages, $employeeId)) {
            return $validationError;
        }

        $firstName      = (string) ($this->request->getPost('first_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '');
        $lastName       = (string) ($this->request->getPost('last_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '');
        $email          = strtolower((string) ($this->request->getPost('email', FILTER_SANITIZE_EMAIL) ?? ''));
        $username       = $usernamePost;
        $password       = (string) ($this->request->getPost('password') ?? '');
        $repeatPassword = (string) ($this->request->getPost('repeat_password') ?? '');

        if ($hasLoginAcc && $this->employee->username_exists($employeeId, $username)) {
            return $this->respondSave(false, lang('Employees.username_duplicate'), $employeeId, $employeeId);
        }

        if ($employeeId === NEW_ENTRY && $hasLoginAcc && $password === '') {
            return $this->respondSave(false, lang('Employees.password_required'), $employeeId, $employeeId);
        }

        if (! $hasLoginAcc && $employeeId === NEW_ENTRY && $password === '') {
            $password       = bin2hex(random_bytes(16));
            $repeatPassword = $password;
        }

        if ($password !== '' && strlen($password) < 8) {
            return $this->respondSave(false, lang('Employees.password_minlength'), $employeeId, $employeeId);
        }

        if ($password !== '' && $repeatPassword !== '' && $password !== $repeatPassword) {
            return $this->respondSave(false, lang('Employees.password_must_match'), $employeeId, $employeeId);
        }

        $firstName = $this->nameize($firstName);
        $lastName  = $this->nameize($lastName);

        $personData = [
            'first_name'   => $firstName,
            'last_name'    => $lastName,
            'gender'       => $this->request->getPost('gender', FILTER_SANITIZE_NUMBER_INT),
            'email'        => $email,
            'phone_number' => $this->request->getPost('phone_number', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '',
            'address_1'    => $this->request->getPost('address_1', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '',
            'address_2'    => $this->request->getPost('address_2', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '',
            'city'         => $this->request->getPost('city', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '',
            'state'        => $this->request->getPost('state', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '',
            'zip'          => $this->request->getPost('zip', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '',
            'country'      => $this->request->getPost('country', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '',
            'comments'     => $this->request->getPost('comments', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '',
        ];

        $isAdmin = $this->employee->isAdmin((int) $currentUser->person_id);
        $hrData  = [];

        if ($isAdmin) {
            $hireDate   = trim((string) ($this->request->getPost('hire_date', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''));
            $hourlyRate = trim((string) ($this->request->getPost('hourly_rate', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''));

            if ($hireDate !== '') {
                $parsedHireDate = DateTime::createFromFormat('Y-m-d', $hireDate);
                if ($parsedHireDate === false || $parsedHireDate->format('Y-m-d') !== $hireDate) {
                    return $this->respondSave(false, lang('Employees.hire_date_invalid'), $employeeId, $employeeId);
                }
            } else {
                $hireDate = null;
            }

            if ($hourlyRate !== '') {
                $parsedHourlyRate = parse_decimals($hourlyRate, 4);
                if (! is_numeric($parsedHourlyRate) || $parsedHourlyRate < 0) {
                    return $this->respondSave(false, lang('Employees.hourly_rate_invalid'), $employeeId, $employeeId);
                }
                $hourlyRate = (string) $parsedHourlyRate;
            } else {
                $hourlyRate = null;
            }

            $employeeNumber = trim((string) ($this->request->getPost('employee_number', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''));
            if ($this->employee->employeeNumberExists($employeeId, $employeeNumber)) {
                return $this->respondSave(false, lang('Employees.employee_number_duplicate'), $employeeId, $employeeId);
            }

            $hrData = [
                'employee_number'            => $employeeNumber === '' ? null : $employeeNumber,
                'job_title'                  => $this->request->getPost('job_title', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'department'                 => $this->request->getPost('department', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'hire_date'                  => $hireDate,
                'employment_type'            => $this->request->getPost('employment_type', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'hourly_rate'                => $hourlyRate,
                'emergency_contact_name'     => $this->request->getPost('emergency_contact_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'emergency_contact_phone'    => $this->request->getPost('emergency_contact_phone', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'emergency_contact_relation' => $this->request->getPost('emergency_contact_relation', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
            ];

            $postedStatus = strtolower(trim((string) ($this->request->getPost('employment_status', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '')));
            if ($this->db->fieldExists('employment_status', 'employees') && in_array($postedStatus, ['active', 'suspended', 'terminated'], true)) {
                $hrData['employment_status'] = $postedStatus;
            }
            if ($this->db->fieldExists('has_login_account', 'employees')) {
                $hrData['has_login_account'] = $hasLoginAcc ? 1 : 0;
            }
        }

        $grantsArray = [];

        foreach ($this->module->get_all_permissions()->getResult() as $permission) {
            $grant = $this->request->getPost('grant_' . $permission->permission_id) !== null
                ? $this->request->getPost('grant_' . $permission->permission_id, FILTER_SANITIZE_FULL_SPECIAL_CHARS)
                : '';

            if ($grant === $permission->permission_id) {
                if (! $isAdmin && ! $this->employee->has_grant($permission->permission_id, (int) $currentUser->person_id)) {
                    continue;
                }
                $grantsArray[] = [
                    'permission_id' => $permission->permission_id,
                    'menu_group'    => $this->request->getPost('menu_group_' . $permission->permission_id) !== null
                        ? $this->request->getPost('menu_group_' . $permission->permission_id, FILTER_SANITIZE_FULL_SPECIAL_CHARS)
                        : '--',
                ];
            }
        }

        if (! $isAdmin && $employeeId !== NEW_ENTRY) {
            $grantsArray = $this->preserveUnmanageableGrants($employeeId, $currentUser, $grantsArray);
        }

        $minimumGrants       = ['employees', 'home', 'office'];
        $missingMinimumGrant = array_diff($minimumGrants, array_column($grantsArray, 'permission_id'));

        if ($isAdmin && $employeeId === (int) $currentUser->person_id && ! empty($missingMinimumGrant)) {
            return $this->respondSave(false, lang('Employees.error_cannot_remove_own_minimum_grant'), $employeeId, $employeeId);
        }

        if (filter_var(getenv('DISALLOW_GRANT_CHANGE'), FILTER_VALIDATE_BOOLEAN)
            && $this->hasGrantsChanged($employeeId, $isAdmin, $currentUser, $grantsArray)) {
            return $this->respondSave(false, lang('Employees.error_grant_change_disallowed'), $employeeId, $employeeId);
        }

        if ($password !== '' && ENVIRONMENT !== 'testing' && filter_var(getenv('DISALLOW_PASSWORD_CHANGE'), FILTER_VALIDATE_BOOLEAN)) {
            return $this->respondSave(false, lang('Employees.error_password_change_disallowed'), $employeeId, $employeeId);
        }

        $rawLanguage = (string) ($this->request->getPost('language', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ':');
        $exploded    = explode(':', str_contains($rawLanguage, ':') ? $rawLanguage : ':');

        if ($password !== '' && ENVIRONMENT !== 'testing') {
            $employeeData = [
                'username'      => $username,
                'password'      => password_hash($password, PASSWORD_DEFAULT),
                'hash_version'  => 2,
                'language_code' => $exploded[0],
                'language'      => $exploded[1],
            ];
        } else {
            $employeeData = [
                'username'      => $username,
                'language_code' => $exploded[0],
                'language'      => $exploded[1],
            ];

            if (ENVIRONMENT === 'testing' && $employeeId === NEW_ENTRY) {
                $employeeData['password']     = password_hash('test-placeholder', PASSWORD_DEFAULT);
                $employeeData['hash_version'] = 2;
            }
        }

        $employeeData = array_merge($employeeData, $hrData);

        if ($this->employee->save_employee($personData, $employeeData, $grantsArray, $employeeId)) {
            if ($employeeId === NEW_ENTRY) {
                return $this->respondSave(
                    true,
                    lang('Employees.successful_adding') . ' ' . $firstName . ' ' . $lastName,
                    (int) $employeeData['person_id'],
                    $employeeId,
                );
            }

            $loggedInEmployeeId = (int) session()->get('person_id');
            if ($employeeId === $loggedInEmployeeId) {
                session()->set('language_code', $employeeData['language_code']);
                session()->set('language', $employeeData['language']);
            }

            return $this->respondSave(
                true,
                lang('Employees.successful_updating') . ' ' . $firstName . ' ' . $lastName,
                $employeeId,
                $employeeId,
            );
        }

        return $this->respondSave(false, lang('Employees.error_adding_updating') . ' ' . $firstName . ' ' . $lastName, NEW_ENTRY, $employeeId);
    }

    private function hasGrantsChanged(int $employeeId, bool $isAdmin, object $currentUser, array $grantsArray): bool
    {
        $currentGrantIds = [];

        if ($employeeId !== NEW_ENTRY) {
            $currentGrantIds = array_column($this->employee->get_employee_grants($employeeId), 'permission_id');

            if (! $isAdmin) {
                $currentGrantIds = array_values(array_filter(
                    $currentGrantIds,
                    fn ($permissionId) => $this->employee->has_grant($permissionId, $currentUser->person_id),
                ));
            }
        }

        $submittedGrantIds = array_column($grantsArray, 'permission_id');

        if (! $isAdmin) {
            $submittedGrantIds = array_values(array_filter(
                $submittedGrantIds,
                fn ($permissionId) => $this->employee->has_grant($permissionId, $currentUser->person_id),
            ));
        }

        sort($currentGrantIds);
        sort($submittedGrantIds);

        return $currentGrantIds !== $submittedGrantIds;
    }

    private function preserveUnmanageableGrants(int $employeeId, object $currentUser, array $submittedGrants): array
    {
        $preservedGrants = [];

        foreach ($this->employee->get_employee_grants($employeeId) as $grant) {
            if (! $this->employee->has_grant($grant['permission_id'], $currentUser->person_id)) {
                $preservedGrants[] = [
                    'permission_id' => $grant['permission_id'],
                    'menu_group'    => $grant['menu_group'] ?? 'home',
                ];
            }
        }

        return array_merge($preservedGrants, $submittedGrants);
    }

    public function postDelete(): ResponseInterface
    {
        $employeeIds = $this->request->getPost('ids');
        $employeeIds = is_array($employeeIds) ? $employeeIds : explode(',', (string) ($employeeIds ?? ''));
        $employeeIds = array_values(array_filter(array_map('intval', $employeeIds), static fn (int $employeeId): bool => $employeeId > 0));

        if ($employeeIds === []) {
            return $this->response->setJSON(['success' => false, 'message' => lang('Employees.none_selected')]);
        }

        $currentUser = $this->employee->get_logged_in_employee_info();

        if (in_array((int) $currentUser->person_id, $employeeIds, true)) {
            return $this->response->setJSON(['success' => false, 'message' => lang('Employees.cannot_delete_self')]);
        }

        if (! $this->employee->isAdmin((int) $currentUser->person_id)) {
            foreach ($employeeIds as $employeeId) {
                if ($this->employee->isAdmin($employeeId)) {
                    return $this->response->setJSON(['success' => false, 'message' => lang('Employees.error_deleting_admin')]);
                }
            }
        }

        if ($this->employee->delete_list($employeeIds)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => lang('Employees.successful_deleted') . ' ' . count($employeeIds) . ' ' . lang('Employees.one_or_multiple'),
            ]);
        }

        return $this->response->setJSON(['success' => false, 'message' => lang('Employees.cannot_be_deleted')]);
    }

    public function postRestore(): ResponseInterface
    {
        $employeeIds = $this->request->getPost('ids');
        $employeeIds = is_array($employeeIds) ? $employeeIds : explode(',', (string) ($employeeIds ?? ''));
        $employeeIds = array_values(array_filter(array_map('intval', $employeeIds), static fn (int $employeeId): bool => $employeeId > 0));

        if ($employeeIds === []) {
            return $this->response->setJSON(['success' => false, 'message' => lang('Employees.none_selected')]);
        }

        foreach ($employeeIds as $employeeId) {
            if (! $this->employee->canModifyEmployee($employeeId, (int) $this->session->get('person_id'))) {
                return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => lang('Common.not_authorized')]);
            }
        }

        $this->db->table('employees')
            ->whereIn('person_id', $this->employee->restorablePeople($employeeIds))
            ->where('deleted', 1)->update(['deleted' => 0]);
        $restored = $this->db->affectedRows();

        return $this->response->setJSON([
            'success' => $restored > 0,
            'message' => $restored > 0 ? $restored . ' employee(s) restored.' : lang('Common.not_authorized'),
        ]);
    }

    public function getPrint(int $employeeId): RedirectResponse|string
    {
        $data = $this->buildEmployeeViewData($employeeId);
        if ($data['isNew']) {
            $this->session->setFlashdata('error', 'Employee not found.');

            return redirect()->to('employees');
        }

        return view('employees/employee_doc', [
            'personInfo' => $data['person_info'],
            'normalized' => $data['normalized'],
            'activity'   => $data['activity'],
            'config'     => $this->config,
        ]);
    }

    public function getPdf(int $employeeId): ResponseInterface
    {
        $data = $this->buildEmployeeViewData($employeeId);
        if ($data['isNew']) {
            $this->session->setFlashdata('error', 'Employee not found.');

            return redirect()->to('employees');
        }

        $doc = EnterpriseDocumentBuilder::fromEmployeeProfile(
            $data['person_info'],
            $data['normalized'],
            $data['activity'],
            $this->config,
        );

        helper('dompdf');
        $html     = view('partial/doc_templates/pdf_enterprise', ['doc' => $doc]);
        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) (($doc['number'] ?? '') ?: 'employee-' . $employeeId)) . '.pdf';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody((string) create_pdf($html));
    }

    /**
     * Checks an employee username against the database.
     *
     * @param mixed $employeeId
     */
    public function getCheckUsername($employeeId): ResponseInterface
    {
        $exists = $this->employee->username_exists((int) $employeeId, (string) ($this->request->getGet('username') ?? ''));

        return $this->response->setJSON(! $exists ? 'true' : 'false');
    }
}
