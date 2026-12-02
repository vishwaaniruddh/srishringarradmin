<?php
namespace Controllers;

use Core\Controller;
use Core\Auth;
use Core\Database;
use Core\EmailHook;

class AuthController extends Controller {

    /**
     * Show the login page and handle JWT + single-device authentication.
     */
    public function login() {
        // If already logged in, redirect to dashboard (or return_url)
        if (Auth::isLoggedIn()) {
            $this->redirect('index.php');
            return;
        }

        $error = '';
        $notice = '';
        if (($_GET['reason'] ?? '') === 'session_replaced') {
            $notice = 'You were signed out because this account was logged in from another device.';
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            if (empty($username) || empty($password)) {
                $error = 'Please enter both username and password.';
            } else {
                $db = Database::getConnection('con');
                if (!$db) {
                    $error = 'Database connection failed. Please try again.';
                } else {
                    Auth::ensureSecurityColumns($db);
                    $stmt = $db->prepare("SELECT id, username, password, email, status FROM admin_users WHERE username = ? LIMIT 1");
                    $stmt->bind_param('s', $username);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $user = $result->fetch_assoc();
                    $stmt->close();

                    if (!$user) {
                        $error = 'Invalid username or password.';
                    } elseif ($user['status'] !== 'active') {
                        $error = 'Your account has been deactivated. Contact support.';
                    } elseif (!password_verify($password, $user['password'])) {
                        $error = 'Invalid username or password.';
                    } else {
                        // Single-device login + JWT issuance
                        Auth::login($user, $db);

                        // Send admin login email alert notification (non-blocking / safe)
                        try {
                            EmailHook::sendAdminLoginAlert($user, [
                                'ip'     => Auth::getClientIp(),
                                'device' => Auth::getDeviceSummary(),
                            ]);
                        } catch (\Throwable $mailErr) {
                            error_log("Admin login alert mail error: " . $mailErr->getMessage());
                        }

                        // Redirect to dashboard
                        $this->redirect('index.php');
                        return;
                    }
                }
            }
        }

        $this->view('auth/login', ['error' => $error, 'notice' => $notice]);
    }

    /**
     * Log the user out and invalidate single-device JWT session.
     */
    public function logout() {
        Auth::logout();
        $this->redirect('index.php?controller=auth&action=login');
    }
}
