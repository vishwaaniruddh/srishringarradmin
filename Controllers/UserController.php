<?php
namespace Controllers;

use Core\Controller;
use Core\Auth;
use Core\Permissions;
use Core\EmailHook;
use Models\UserModel;

class UserController extends Controller {
    private UserModel $model;

    public function __construct() {
        $this->model = new UserModel();
    }

    private function buildVerifyUrl(string $token): string {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $basePath = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'), '/\\');
        return "$scheme://$host$basePath/index.php?controller=auth&action=verifyEmail&token=" . urlencode($token);
    }

    public function index() {
        $users = $this->model->getAll();
        $editId = isset($_GET['edit_id']) ? (int)$_GET['edit_id'] : 0;
        $editUser = $editId > 0 ? $this->model->getById($editId) : null;

        $this->view('users/index', [
            'users'        => $users,
            'editUser'     => $editUser,
            'currentUser'  => Auth::user(),
            'roles'        => Permissions::ROLES,
            'capabilities' => Permissions::ALL_CAPABILITIES,
            'pageTitle'    => 'Admin Users & Roles',
        ]);
    }

    public function save() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('index.php?controller=user&action=index');
            return;
        }

        $id       = (int)($_POST['id'] ?? 0);
        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $role     = trim($_POST['role'] ?? 'editor');
        $status   = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
        $permsIn  = $_POST['permissions'] ?? [];
        $current  = Auth::user();
        $selfId   = (int)($current['id'] ?? 0);
        $editBack = $id > 0 ? "&edit_id=$id" : '';

        if ($username === '' || !preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username)) {
            $this->redirect("index.php?controller=user$editBack&error=" . urlencode('Username must be 3-50 characters (letters, numbers, _, ., -).'));
            return;
        }

        [$emailOk, $emailErr] = UserModel::validateDeliverableEmail($email);
        if (!$emailOk) {
            $this->redirect("index.php?controller=user$editBack&error=" . urlencode($emailErr));
            return;
        }

        if (!array_key_exists($role, Permissions::ROLES)) {
            $role = 'editor';
        }

        if ($this->model->usernameExists($username, $id > 0 ? $id : null)) {
            $this->redirect("index.php?controller=user$editBack&error=" . urlencode('That username is already taken.'));
            return;
        }

        if ($this->model->emailExists($email, $id > 0 ? $id : null)) {
            $this->redirect("index.php?controller=user$editBack&error=" . urlencode('That email address is already registered to another admin account.'));
            return;
        }

        if ($id === 0 && strlen($password) < 6) {
            $this->redirect("index.php?controller=user&error=" . urlencode('Password must be at least 6 characters for a new user.'));
            return;
        }

        if ($id > 0 && $password !== '' && strlen($password) < 6) {
            $this->redirect("index.php?controller=user$editBack&error=" . urlencode('New password must be at least 6 characters.'));
            return;
        }

        if ($id > 0 && $id === $selfId && $status !== 'active') {
            $this->redirect("index.php?controller=user$editBack&error=" . urlencode('You cannot deactivate your own currently signed-in account.'));
            return;
        }

        $validPerms = array_values(array_intersect(
            is_array($permsIn) ? $permsIn : [],
            array_keys(Permissions::ALL_CAPABILITIES)
        ));
        $permissionsJson = ($role === 'administrator')
            ? null
            : json_encode($validPerms);

        $payload = [
            'username'         => $username,
            'email'            => $email,
            'role'             => $role,
            'permissions_json' => $permissionsJson,
            'password'         => $password,
            'status'           => $status,
        ];

        if ($id > 0) {
            $existing = $this->model->getById($id);
            $emailChanged = $existing && strtolower(trim((string)$existing['email'])) !== strtolower($email);
            $res = $this->model->update($id, $payload, $emailChanged);
            if ($res && $emailChanged && !empty($res['verification'])) {
                $v = $res['verification'];
                $mailSent = EmailHook::sendUserVerificationEmail(
                    ['username' => $username, 'email' => $email, 'role' => $role],
                    $v['otp'],
                    $this->buildVerifyUrl($v['token'])
                );
                $msg = $mailSent
                    ? 'User updated. Verification email & OTP sent to the new address.'
                    : 'User updated, but email delivery failed (check SMTP). Use Verify OTP with code: ' . $v['otp'];
            } else {
                $msg = $res ? 'Admin user updated successfully.' : 'Failed to update admin user.';
            }
            $param = $res ? 'success' : 'error';
        } else {
            $res = $this->model->create($payload);
            if ($res) {
                $mailSent = EmailHook::sendUserVerificationEmail(
                    ['username' => $username, 'email' => $email, 'role' => $role],
                    $res['otp'],
                    $this->buildVerifyUrl($res['token'])
                );
                $msg = $mailSent
                    ? "User created! Verification OTP & link sent to $email."
                    : "User created, but SMTP failed. Verify using OTP: " . $res['otp'];
                $param = 'success';
            } else {
                $msg = 'Failed to create admin user.';
                $param = 'error';
            }
        }

        $this->redirect("index.php?controller=user&$param=" . urlencode($msg));
    }

    public function verifyOtp() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('index.php?controller=user');
            return;
        }
        $id  = (int)($_POST['id'] ?? 0);
        $otp = trim($_POST['otp'] ?? '');
        [$ok, $msg] = $this->model->verifyOtpForUser($id, $otp);
        $param = $ok ? 'success' : 'error';
        $this->redirect("index.php?controller=user&$param=" . urlencode($msg));
    }

    public function resendVerification() {
        $id = (int)($_GET['id'] ?? 0);
        $user = $id > 0 ? $this->model->getById($id) : null;
        if (!$user) {
            $this->redirect('index.php?controller=user&error=' . urlencode('User not found.'));
            return;
        }
        [$emailOk, $emailErr] = UserModel::validateDeliverableEmail((string)$user['email']);
        if (!$emailOk) {
            $this->redirect('index.php?controller=user&error=' . urlencode("Cannot send verification: $emailErr"));
            return;
        }
        $creds = $this->model->refreshVerification($id);
        if (!$creds) {
            $this->redirect('index.php?controller=user&error=' . urlencode('Failed to generate verification code.'));
            return;
        }
        $mailSent = EmailHook::sendUserVerificationEmail(
            $user,
            $creds['otp'],
            $this->buildVerifyUrl($creds['token'])
        );
        $msg = $mailSent
            ? 'Verification email & OTP resent to ' . $user['email']
            : 'SMTP failed. Verify using OTP: ' . $creds['otp'];
        $this->redirect('index.php?controller=user&success=' . urlencode($msg));
    }

    public function forceLogout() {
        $id = (int)($_GET['id'] ?? 0);
        $current = Auth::user();
        $selfId = (int)($current['id'] ?? 0);

        if ($id <= 0) {
            $this->redirect('index.php?controller=user&error=' . urlencode('Invalid user ID.'));
            return;
        }
        if ($id === $selfId) {
            $this->redirect('index.php?controller=user&error=' . urlencode('Use Logout to sign out of your own session.'));
            return;
        }

        $this->model->forceLogout($id);
        $this->redirect('index.php?controller=user&success=' . urlencode('Active device session terminated.'));
    }

    public function delete() {
        $id = (int)($_GET['id'] ?? 0);
        $current = Auth::user();
        $selfId = (int)($current['id'] ?? 0);

        if ($id <= 0) {
            $this->redirect('index.php?controller=user&error=' . urlencode('Invalid user ID.'));
            return;
        }
        if ($id === $selfId) {
            $this->redirect('index.php?controller=user&error=' . urlencode('You cannot delete your own account.'));
            return;
        }

        $this->model->delete($id);
        $this->redirect('index.php?controller=user&success=' . urlencode('Admin user deleted.'));
    }
}
