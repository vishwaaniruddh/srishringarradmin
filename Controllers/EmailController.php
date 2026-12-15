<?php
namespace Controllers;

use Core\Controller;
use Models\EmailModel;

class EmailController extends Controller {
    private EmailModel $model;

    public function __construct() {
        $this->model = new EmailModel();
        $this->model->createTable();
    }

    public function index() {
        $tab = trim((string)($_GET['tab'] ?? 'smtp'));
        $settings = $this->model->getSettings();
        $smtpProfiles = $this->model->getSmtpConfigs();
        $activeSmtp = $this->model->getActiveSmtp();
        $templates = $this->model->getTemplates();
        $selectedTpl = trim((string)($_GET['tpl'] ?? 'order_success'));
        if (!isset($templates[$selectedTpl])) {
            $selectedTpl = array_key_first($templates) ?: 'order_success';
        }

        $this->view('emails/index', [
            'tab' => $tab,
            'settings' => $settings,
            'smtpProfiles' => $smtpProfiles,
            'activeSmtp' => $activeSmtp,
            'templates' => $templates,
            'selectedTpl' => $selectedTpl,
            'flashMsg' => $_SESSION['email_flash_msg'] ?? '',
            'flashType' => $_SESSION['email_flash_type'] ?? 'success',
        ]);
        unset($_SESSION['email_flash_msg'], $_SESSION['email_flash_type']);
    }

    public function save() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('index.php?controller=email');
        }
        $formAction = $_POST['form_action'] ?? 'save_prefs';

        if ($formAction === 'save_smtp') {
            $ok = $this->model->saveSmtpProfile([
                'id' => (int)($_POST['smtp_id'] ?? 0),
                'config_name' => $_POST['config_name'] ?? 'Primary SMTP',
                'smtp_host' => $_POST['smtp_host'] ?? '',
                'smtp_port' => $_POST['smtp_port'] ?? 587,
                'smtp_user' => $_POST['smtp_user'] ?? '',
                'smtp_pass' => $_POST['smtp_pass'] ?? '',
                'from_email' => $_POST['from_email'] ?? '',
                'from_name' => $_POST['from_name'] ?? 'Sri Shringarr Fashion Studio',
                'is_active' => 1,
            ]);
            $_SESSION['email_flash_msg'] = $ok ? 'SMTP profile saved & set active.' : 'SMTP host & username are required.';
            $_SESSION['email_flash_type'] = $ok ? 'success' : 'error';
            $this->redirect('index.php?controller=email&tab=smtp');
        } elseif ($formAction === 'save_prefs') {
            $data = $_POST['settings'] ?? [];
            $data['enable_order_emails'] = isset($_POST['enable_order_emails']) ? '1' : '0';
            $data['enable_welcome_emails'] = isset($_POST['enable_welcome_emails']) ? '1' : '0';
            $this->model->updateSettings($data);
            $_SESSION['email_flash_msg'] = 'Notification preferences saved.';
            $_SESSION['email_flash_type'] = 'success';
            $this->redirect('index.php?controller=email&tab=smtp');
        } elseif ($formAction === 'test_email') {
            $to = trim((string)($_POST['test_to'] ?? ''));
            if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
                $_SESSION['email_flash_msg'] = 'Enter a valid test recipient email.';
                $_SESSION['email_flash_type'] = 'error';
            } else {
                $html = '<div style="font-family:Inter,Arial,sans-serif;padding:20px;border:1px solid #e2e8f0;border-radius:8px;">'
                    . '<h3>Sri Shringarr SMTP Test Passed</h3>'
                    . '<p>Your active SMTP configuration in <strong>new_admin</strong> is sending emails properly at ' . date('d M Y, h:i A') . ' IST.</p></div>';
                $res = $this->model->sendSmtpMail($to, 'Admin Test', 'SMTP Test - Sri Shringarr Admin', $html);
                $_SESSION['email_flash_msg'] = !empty($res['ok']) ? "Test email delivered to {$to}!" : ('Test failed: ' . ($res['error'] ?? 'Unknown error'));
                $_SESSION['email_flash_type'] = !empty($res['ok']) ? 'success' : 'error';
            }
            $this->redirect('index.php?controller=email&tab=smtp');
        } elseif ($formAction === 'save_template') {
            $key = trim((string)($_POST['template_key'] ?? ''));
            if (($_POST['reset_default'] ?? '') === '1') {
                $this->model->resetTemplate($key);
                $_SESSION['email_flash_msg'] = "Template '{$key}' reset to factory default.";
            } else {
                $this->model->saveTemplate($key, [
                    'subject' => $_POST['subject'] ?? '',
                    'badge_text' => $_POST['badge_text'] ?? '',
                    'headline' => $_POST['headline'] ?? '',
                    'subheading' => $_POST['subheading'] ?? '',
                    'footer_note' => $_POST['footer_note'] ?? '',
                    'is_enabled' => isset($_POST['is_enabled']) ? 1 : 0,
                ]);
                $_SESSION['email_flash_msg'] = "Email template '{$key}' saved.";
            }
            $_SESSION['email_flash_type'] = 'success';
            $this->redirect('index.php?controller=email&tab=templates&tpl=' . urlencode($key));
        }

        $this->redirect('index.php?controller=email');
    }
}
