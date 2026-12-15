<?php
namespace Controllers;

use Core\Controller;
use Models\OrderModel;
use Models\EmailModel;

class OrdersController extends Controller {
    public function index() {
        $orderModel = new OrderModel();
        $status = trim((string)($_GET['status'] ?? 'all'));
        $search = trim((string)($_GET['s'] ?? ''));
        $orders = $orderModel->getOrders(200, 0, $status, $search);
        $statusCounts = $orderModel->getStatusCounts();

        if (($_GET['export'] ?? '') === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="orders_export_' . date('Y-m-d') . '.csv"');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['#', 'Order No', 'Customer', 'Phone', 'Email', 'City', 'State', 'Items', 'Total INR', 'Status', 'Created At']);
            foreach ($orders as $idx => $o) {
                fputcsv($out, [
                    $idx + 1,
                    'SR-' . ((int)$o['id'] + 5000),
                    $o['cust_name'] ?: 'Guest',
                    $o['phone'] ?? '',
                    $o['email'] ?? '',
                    $o['city'] ?? '',
                    $o['state'] ?? '',
                    $o['item_count'] ?? 0,
                    $o['total_amount'] ?? 0,
                    $o['status'] ?: 'Pending',
                    $o['created_at'] ?? '',
                ]);
            }
            fclose($out);
            exit;
        }

        $this->view('orders/index', [
            'orders' => $orders,
            'statusCounts' => $statusCounts,
            'currentStatus' => $status,
            'search' => $search,
            'pageTitle' => 'Orders Management',
        ]);
    }

    /**
     * Compatibility bridge: routes (`action=view`) invoke with 0 args while Controller::view takes ($view, $data).
     */
    public function view($view = null, $data = []) {
        if ($view !== null) {
            parent::view($view, $data);
            return;
        }
        $this->detail();
    }

    public function detail() {
        $billId = (int)($_GET['id'] ?? 0);
        if ($billId <= 0) {
            $this->redirect('index.php?controller=orders');
        }

        $orderModel = new OrderModel();
        $flashMsg = '';
        $flashType = 'success';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $postAction = $_POST['post_action'] ?? '';
            $orderSummary = $orderModel->getOrderSummary($billId);

            if ($postAction === 'update_status') {
                $newStatus = trim((string)($_POST['status'] ?? 'Pending'));
                $trackingId = trim((string)($_POST['tracking_id'] ?? ''));
                $trackingUrl = trim((string)($_POST['tracking_url'] ?? ''));
                $note = trim((string)($_POST['message'] ?? ''));
                $notifyEmail = !empty($_POST['send_email']);

                if ($orderModel->updateOrderStatus($billId, $newStatus, $trackingId, $trackingUrl, $note, (string)($orderSummary['email'] ?? ''))) {
                    $flashMsg = "Order #SR-" . ($billId + 5000) . " updated to '{$newStatus}'.";
                    if ($notifyEmail && !empty($orderSummary['email'])) {
                        $emailModel = new EmailModel();
                        $emailModel->createTable();
                        $mailRes = $emailModel->sendOrderNotification($billId, $newStatus, $trackingId, $trackingUrl);
                        $flashMsg .= !empty($mailRes['ok']) ? ' Customer notified by email.' : (' (Email note: ' . ($mailRes['error'] ?? 'failed') . ')');
                    }
                } else {
                    $flashMsg = 'Failed to update order status.';
                    $flashType = 'error';
                }
            } elseif ($postAction === 'resend_email') {
                $emailModel = new EmailModel();
                $emailModel->createTable();
                $mailRes = $emailModel->sendOrderNotification($billId, (string)($orderSummary['status'] ?? 'success'));
                if (!empty($mailRes['ok'])) {
                    $flashMsg = 'Confirmation email resent to ' . ($orderSummary['email'] ?? '') . '.';
                } else {
                    $flashMsg = 'Could not send email: ' . ($mailRes['error'] ?? 'Unknown error');
                    $flashType = 'error';
                }
            }
        }

        $order = $orderModel->getOrderSummary($billId);
        if (!$order) {
            $this->redirect('index.php?controller=orders');
        }
        $details = $orderModel->getOrderDetails($billId);
        $history = $orderModel->getStatusHistory($billId);

        $this->view('orders/view', [
            'order' => $order,
            'details' => $details,
            'history' => $history,
            'flashMsg' => $flashMsg,
            'flashType' => $flashType,
            'pageTitle' => 'Order #SR-' . ($order['id'] + 5000),
        ]);
    }

    public function invoice() {
        $billId = (int)($_GET['id'] ?? 0);
        if ($billId <= 0) {
            $this->redirect('index.php?controller=orders');
        }

        $orderModel = new OrderModel();
        $order = $orderModel->getOrderSummary($billId);
        if (!$order) {
            die('Order not found.');
        }
        $details = $orderModel->getOrderDetails($billId);

        $this->view('orders/invoice', [
            'order' => $order,
            'details' => $details,
        ]);
    }
}
