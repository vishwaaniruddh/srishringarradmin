<?php
namespace Controllers;

use Core\Controller;
use Core\Auth;
use Core\Database;
use Core\EmailHook;

class AuthController extends Controller {

    /**
     * Show the login page and handle JWT + single-device + email-verified authentication.
     */
    public function login() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' && Auth::isLoggedIn()) {
            $this->redirect('index.php');
            return;
        }

        $error = '';
        $notice = '';
        $unverifiedUsername = '';
        if (($_GET['reason'] ?? '') === 'session_replaced') {
            $notice = 'You were signed out because this account was logged in from another device.';
        } elseif (($_GET['verified'] ?? '') === '1') {
            $notice = 'Email verified successfully! You can now sign in.';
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
                    $stmt = $db->prepare("SELECT id, username, password, email, role, permissions, status, email_verified FROM admin_users WHERE username = ? LIMIT 1");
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
                    } elseif ((int)($user['email_verified'] ?? 0) !== 1) {
                        $unverifiedUsername = $user['username'];
                        $error = 'Your email address is not verified yet. Please verify via the link or OTP sent to your email.';
                    } else {
                        Auth::login($user, $db);

                        try {
                            EmailHook::sendAdminLoginAlert($user, [
                                'ip'     => Auth::getClientIp(),
                                'device' => Auth::getDeviceSummary(),
                            ]);
                        } catch (\Throwable $mailErr) {
                            error_log("Admin login alert mail error: " . $mailErr->getMessage());
                        }

                        $this->redirect('index.php');
                        return;
                    }
                }
            }
        }

        $this->view('auth/login', [
            'error'              => $error,
            'notice'             => $notice,
            'unverifiedUsername' => $unverifiedUsername,
        ]);
    }

    /**
     * Public email verification endpoint: supports one-click ?token=... OR 6-digit OTP form.
     */
    public function verifyEmail() {
        $db = Database::getConnection('con');
        if ($db) {
            Auth::ensureSecurityColumns($db);
        }

        $error = '';
        $success = '';
        $token = trim($_GET['token'] ?? '');
        $prefillUser = trim($_GET['username'] ?? '');

        // 1. One-click token verification
        if ($token !== '' && $db) {
            $stmt = $db->prepare(
                "SELECT id, username, email_verified, verification_expires_at
                 FROM admin_users WHERE verification_token = ? LIMIT 1"
            );
            $stmt->bind_param('s', $token);
            $stmt->execute();
            $res = $stmt->get_result();
            $row = $res ? $res->fetch_assoc() : null;
            $stmt->close();

            if (!$row) {
                $error = 'Invalid or already used verification link.';
            } elseif (!empty($row['verification_expires_at']) && strtotime($row['verification_expires_at']) < time()) {
                $error = 'This verification link has expired. Please request a new OTP below.';
                $prefillUser = $row['username'];
            } else {
                $up = $db->prepare(
                    "UPDATE admin_users
                     SET email_verified = 1, verification_token = NULL, verification_otp = NULL, verification_expires_at = NULL
                     WHERE id = ?"
                );
                $uid = (int)$row['id'];
                $up->bind_param('i', $uid);
                $up->execute();
                $up->close();
                $this->redirect('index.php?controller=auth&action=login&verified=1');
                return;
            }
        }

        // 2. OTP submission
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db) {
            $identifier = trim($_POST['identifier'] ?? '');
            $otp = trim($_POST['otp'] ?? '');
            $prefillUser = $identifier;

            if ($identifier === '' || $otp === '') {
                $error = 'Please enter both your username/email and the 6-digit OTP.';
            } else {
                $stmt = $db->prepare(
                    "SELECT id, username, verification_otp, verification_expires_at
                     FROM admin_users WHERE username = ? OR email = ? LIMIT 1"
                );
                $stmt->bind_param('ss', $identifier, $identifier);
                $stmt->execute();
                $res = $stmt->get_result();
                $row = $res ? $res->fetch_assoc() : null;
                $stmt->close();

                if (!$row || empty($row['verification_otp']) || !hash_equals((string)$row['verification_otp'], $otp)) {
                    $error = 'Invalid OTP code. Please check your email and try again.';
                } elseif (!empty($row['verification_expires_at']) && strtotime($row['verification_expires_at']) < time()) {
                    $error = 'This OTP has expired. Ask an administrator to resend verification.';
                } else {
                    $up = $db->prepare(
                        "UPDATE admin_users
                         SET email_verified = 1, verification_token = NULL, verification_otp = NULL, verification_expires_at = NULL
                         WHERE id = ?"
                    );
                    $uid = (int)$row['id'];
                    $up->bind_param('i', $uid);
                    $up->execute();
                    $up->close();
                    $this->redirect('index.php?controller=auth&action=login&verified=1');
                    return;
                }
            }
        }

        $this->view('auth/verify_email', [
            'error'       => $error,
            'success'     => $success,
            'prefillUser' => $prefillUser,
        ]);
    }

    /**
     * Log the user out and invalidate single-device JWT session.
     */
    public function logout() {
        Auth::logout();
        $this->redirect('index.php?controller=auth&action=login');
    }
}
