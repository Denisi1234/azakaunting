<?php

namespace App\Controllers;

use App\Libraries\ContactWorkspaceService;
use App\Libraries\Sms_lib;
use App\Libraries\TenantContext;
use App\Models\Person;
use CodeIgniter\HTTP\ResponseInterface;

class Messages extends Secure_Controller
{
    private Sms_lib $sms_lib;

    public function __construct()
    {
        parent::__construct('messages');

        $this->sms_lib = new Sms_lib();
    }

    public function getIndex(): string
    {
        $orgId      = TenantContext::getOrganizationId();
        $recipients = (new ContactWorkspaceService())->getMessageRecipients($orgId);

        return view('messages/sms', [
            'recipients' => $recipients,
            'prefill'    => trim((string) ($this->request->getGet('phone') ?? '')),
            'success'    => $this->session->getFlashdata('success'),
            'error'      => $this->session->getFlashdata('error'),
        ]);
    }

    public function getView(int $person_id = NEW_ENTRY): string
    {
        $person = model(Person::class);
        $info   = $person->get_info($person_id);

        foreach (get_object_vars($info) as $property => $value) {
            $info->{$property} = $value;
        }
        $data['person_info'] = $info;

        return view('messages/form_sms', $data);
    }

    public function send(): ResponseInterface
    {
        $phone   = trim((string) ($this->request->getPost('phone', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''));
        $message = trim((string) ($this->request->getPost('message', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''));

        if ($phone === '' || $message === '') {
            $msg = $phone === '' ? lang('Messages.phone_number_required') : lang('Messages.message_required');
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => false, 'message' => $msg]);
            }
            $this->session->setFlashdata('error', $msg);

            return redirect()->to('messages');
        }

        $response = $this->sms_lib->sendSMS($phone, $message);
        $msg      = $response
            ? lang('Messages.successfully_sent') . ' ' . esc($phone)
            : lang('Messages.unsuccessfully_sent') . ' ' . esc($phone);

        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['success' => (bool) $response, 'message' => $msg]);
        }

        $this->session->setFlashdata($response ? 'success' : 'error', $msg);

        return redirect()->to('messages');
    }

    /**
     * Sends an SMS message to a user. Used in app/Views/messages/form_sms.php.
     *
     * @noinspection PhpUnused
     */
    public function send_form(int $person_id = NEW_ENTRY): ResponseInterface
    {
        $phone   = (string) ($this->request->getPost('phone', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '');
        $message = (string) ($this->request->getPost('message', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '');

        $response = $this->sms_lib->sendSMS($phone, $message);

        if ($response) {
            return $this->response->setJSON([
                'success'   => true,
                'message'   => lang('Messages.successfully_sent') . ' ' . esc($phone),
                'person_id' => $person_id,
            ]);
        }

        return $this->response->setJSON([
            'success'   => false,
            'message'   => lang('Messages.unsuccessfully_sent') . ' ' . esc($phone),
            'person_id' => NEW_ENTRY,
        ]);
    }
}
