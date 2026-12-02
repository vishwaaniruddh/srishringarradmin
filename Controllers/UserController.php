<?php
namespace Controllers;

use Core\Controller;
use Core\Auth;
use Models\UserModel;

class UserController extends Controller {
    private UserModel $model;

    public function __construct() {
        $this->model = new UserModel();
    }

    public function index() {
        $users = $this->model->getAll();
        $editId = isset($_GET['edit_id']) ? (int)$_GET['edit_id'] : 0;
        $editUser = $editId > 0 ? $this->model->getById($editId) : null;

        $this->view('users/index', [
            'users'       => $users,
            'editUser'    => $editUser,
            'currentUser' => Auth::user(),
            'pageTitle'   => 'Admin Users',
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
        $status   = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
        $current  = Auth::user();
        $selfId   = (int)($current['id'] ?? 0);

        if ($username === '' || !preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username)) {
            $this->redirect('index.php?controller=user&error=' . urlencode('Username must be 3-50 characters (letters, numbers, _, ., -).'));
            return;
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->redirect('index.php?controller=user&error=' . urlencode('Please enter a valid email address.'));
            return;
        }

        if ($this->model->usernameExists($username, $id > 0 ? $id : null)) {
            $this->redirect('index.php?controller=user&error=' . urlencode('That username is already taken.'));
            return;
        }

        if ($id === 0 && strlen($password) < 6) {
            $this->redirect('index.php?controller=user&error=' . urlencode('Password must be at least 6 characters for a new user.'));
            return;
        }

        if ($id > 0 && $password !== '' && strlen($password) < 6) {
            $this->redirect('index.php?controller=user&edit_id=' . $id . '&error=' . urlencode('New password must be at least 6 characters.'));
            return;
        }

        if ($id > 0 && $id === $selfId && $status !== 'active') {
            $this->redirect('index.php?controller=user&edit_id=' . $id . '&error=' . urlencode('You cannot deactivate your own currently signed-in account.'));
            return;
        }

        $payload = [
            'username' => $username,
            'email'    => $email,
            'password' => $password,
            'status'   => $status,
        ];

        if ($id > 0) {
            $ok = $this->model->update($id, $payload);
            $msg = $ok ? 'Admin user updated successfully.' : 'Failed to update admin user.';
        } else {
            $newId = $this->model->create($payload);
            $ok = $newId !== false;
            $msg = $ok ? 'Admin user created successfully.' : 'Failed to create admin user.';
        }

        $param = $ok ? 'success' : 'error';
        $this->redirect("index.php?controller=user&$param=" . urlencode($msg));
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
