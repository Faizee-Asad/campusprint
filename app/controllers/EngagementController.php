<?php
/**
 * Engagement Controller — Milestone 10.
 * Handles customer Reviews, Complaints, Support history, and In-App Notifications.
 */

declare(strict_types=1);

class EngagementController extends Controller
{
    /**
     * POST /orders/{order_no}/review — Submit/update 1–5 star review after delivery.
     */
    public function submitReview(Request $request): void
    {
        $user = Auth::user();
        $orderNo = trim((string) $request->param('order_no'));
        $order = Order::findByOrderNoForCustomer($orderNo, (int) $user['id']);

        if ($order === null) {
            Session::flash('error', 'Order not found.');
            $this->redirect('/orders');
        }
        if ($order['status'] !== 'delivered') {
            Session::flash('warning', 'You can rate an order after it is delivered.');
            $this->redirect('/orders/' . $orderNo);
        }

        $v = Validator::make($request->all(), [
            'rating'  => 'required|int|min_val:1|max_val:5',
            'comment' => 'max:500',
        ]);
        if ($v->fails()) {
            Session::flash('error', (string) $v->firstError());
            $this->redirect('/orders/' . $orderNo);
        }

        $rating = (int) $request->input('rating');
        $comment = (string) $request->input('comment', '');

        Review::upsert((int) $order['id'], (int) $user['id'], (int) $order['shop_id'], $rating, $comment);
        Security::audit('review_submitted', 'order', (int) $order['id'], ['rating' => $rating]);
        Session::flash('success', 'Thank you for rating your order!');
        $this->redirect('/orders/' . $orderNo);
    }

    /**
     * POST /orders/{order_no}/complaint — Raise a support ticket for an order.
     */
    public function submitComplaint(Request $request): void
    {
        $user = Auth::user();
        $orderNo = trim((string) $request->param('order_no'));
        $order = Order::findByOrderNoForCustomer($orderNo, (int) $user['id']);

        if ($order === null) {
            Session::flash('error', 'Order not found.');
            $this->redirect('/orders');
        }

        $v = Validator::make($request->all(), [
            'type'        => 'required|in:wrong_print,late,quality,payment,safety,other',
            'description' => 'required|min:8|max:2000',
        ], ['description' => 'Issue description']);

        if ($v->fails()) {
            Session::flash('error', (string) $v->firstError());
            $this->redirect('/orders/' . $orderNo);
        }

        $id = Complaint::create(
            (int) $order['id'],
            (int) $user['id'],
            (string) $request->input('type'),
            (string) $request->input('description')
        );
        Security::audit('complaint_created', 'complaint', $id, ['order_no' => $orderNo, 'type' => $request->input('type')]);
        Session::flash('success', 'Issue reported. Our team will review and respond shortly.');
        $this->redirect('/orders/' . $orderNo);
    }

    /**
     * GET /support — Customer support & complaint status history.
     */
    public function support(Request $request): void
    {
        $user = Auth::user();
        $this->render('support/index', [
            'pageTitle'  => 'Help & Support — ' . config('app.name'),
            'complaints' => Complaint::forUser((int) $user['id']),
        ]);
    }

    /**
     * GET /notifications — In-app notification inbox.
     */
    public function notifications(Request $request): void
    {
        $user = Auth::user();
        $this->render('notifications/index', [
            'pageTitle'     => 'Notifications — ' . config('app.name'),
            'notifications' => Notification::listForUser((int) $user['id']),
        ]);
    }

    /**
     * POST /notifications/read-all
     */
    public function markAllRead(Request $request): void
    {
        $user = Auth::user();
        Notification::markAllRead((int) $user['id']);
        Session::flash('success', 'All notifications marked as read.');
        $this->redirect('/notifications');
    }
}
