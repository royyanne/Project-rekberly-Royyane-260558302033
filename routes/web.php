<?php

use App\Http\Controllers\Admin\AnnouncementController as AdminAnnouncementController;
use App\Http\Controllers\Admin\AuditLogController as AdminAuditLogController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DisputeController as AdminDisputeController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\PayoutController as AdminPayoutController;
use App\Http\Controllers\Admin\PlatformSettingController as AdminPlatformSettingController;
use App\Http\Controllers\Admin\QrisSettingController as AdminQrisSettingController;
use App\Http\Controllers\Admin\SupportChatController as AdminSupportChatController;
use App\Http\Controllers\Admin\TransactionController as AdminTransactionController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Buyer\DashboardController as BuyerDashboardController;
use App\Http\Controllers\Buyer\TransactionController as BuyerTransactionController;
use App\Http\Controllers\ConnectionSyncController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DisputeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PayoutController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\Seller\DashboardController as SellerDashboardController;
use App\Http\Controllers\Seller\TransactionController as SellerTransactionController;
use App\Http\Controllers\SupportChatController;
use App\Http\Controllers\TransactionMessageController;
use App\Http\Controllers\TransactionReceiptController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

// Public Pages
Route::get('/', [PublicPageController::class, 'home'])->name('home');
Route::get('/tentang', [PublicPageController::class, 'about'])->name('about');
Route::get('/cara-kerja', [PublicPageController::class, 'howItWorks'])->name('how-it-works');
Route::get('/faq', [PublicPageController::class, 'faq'])->name('faq');
Route::get('/kontak', [PublicPageController::class, 'contact'])->name('contact');
Route::get('/syarat-ketentuan', [PublicPageController::class, 'terms'])->name('terms');
Route::get('/kebijakan-privasi', [PublicPageController::class, 'privacy'])->name('privacy');
Route::get('/ruang-transaksi', [PublicPageController::class, 'transactionRoom'])->name('transaction-room.preview');

// Connection Health, PWA Offline & Server Error Pages
Route::get('/health/ping', [ConnectionSyncController::class, 'ping'])
    ->middleware('throttle:120,1')
    ->name('health.ping');
Route::get('/offline', [ConnectionSyncController::class, 'offline'])->name('offline');
Route::get('/server-error', [ConnectionSyncController::class, 'serverError'])->name('server.error');

// Payment Webhook (External / Sandbox)
Route::post('/webhooks/payment/{provider}', [WebhookController::class, 'handle'])
    ->middleware('throttle:120,1')
    ->name('webhooks.payment');

// Invitation Token Link (accessible to view summary; actions require buyer auth)
Route::get('/t/{token}', [BuyerTransactionController::class, 'showByToken'])
    ->middleware('throttle:60,1')
    ->name('transactions.invitation');

// Guest Authentication Routes
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('login.store');
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('register.store');
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.update');
});

// Authenticated Routes
Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Authoritative Transaction Status Sync (Buyer, Seller, Admin)
    Route::get('/sync/transactions', [ConnectionSyncController::class, 'transactionsBatch'])
        ->middleware('throttle:60,1')
        ->name('sync.transactions.batch');
    Route::get('/sync/transactions/{transaction}', [ConnectionSyncController::class, 'transactionStatus'])
        ->middleware('throttle:60,1')
        ->name('sync.transactions.show');

    // Profile & Bank Accounts
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])
        ->middleware('throttle:10,1')
        ->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
        ->middleware('throttle:6,1')
        ->name('profile.password');
    Route::post('/profile/bank-accounts', [ProfileController::class, 'storeBankAccount'])
        ->middleware('throttle:10,1')
        ->name('profile.bank-accounts.store');
    Route::patch('/profile/bank-accounts/{bankAccount}/primary', [ProfileController::class, 'setPrimaryBankAccount'])
        ->middleware('throttle:10,1')
        ->name('profile.bank-accounts.primary');
    Route::delete('/profile/bank-accounts/{bankAccount}', [ProfileController::class, 'destroyBankAccount'])
        ->middleware('throttle:10,1')
        ->name('profile.bank-accounts.destroy');

    // Customer Support Chat (Buyer & Seller)
    Route::get('/support/chat', [SupportChatController::class, 'index'])->name('support.chat');
    Route::get('/support/chat/messages', [SupportChatController::class, 'messages'])->name('support.chat.messages');
    Route::post('/support/chat', [SupportChatController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('support.chat.store');

    // In-App Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/unread-summary', [NotificationController::class, 'unreadSummary'])->name('notifications.unread-summary');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Transaction Messages & Printable Receipt & Shipment Proof
    Route::get('/transactions/{transaction}/messages', [TransactionMessageController::class, 'index'])->name('transactions.messages.index');
    Route::post('/transactions/{transaction}/messages', [TransactionMessageController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('transactions.messages.store');
    Route::get('/transactions/{transaction}/messages/{message}/attachment', [TransactionMessageController::class, 'attachment'])->name('transactions.messages.attachment');
    Route::get('/transactions/{transaction}/receipt', TransactionReceiptController::class)->name('transactions.receipt');
    Route::get('/transactions/{transaction}/shipment-proof', [SellerTransactionController::class, 'shipmentProof'])->name('transactions.shipment.proof');

    // Disputes (Seller, Buyer, Admin)
    Route::get('/disputes', [DisputeController::class, 'index'])->name('disputes.index');
    Route::get('/transactions/{transaction}/dispute/create', [DisputeController::class, 'create'])->name('disputes.create');
    Route::post('/transactions/{transaction}/dispute', [DisputeController::class, 'store'])
        ->middleware(['throttle:15,1', 'idempotent'])
        ->name('disputes.store');
    Route::get('/disputes/{dispute}', [DisputeController::class, 'show'])->name('disputes.show');
    Route::post('/disputes/{dispute}/messages', [DisputeController::class, 'storeMessage'])
        ->middleware('throttle:30,1')
        ->name('disputes.messages.store');
    Route::get('/disputes/{dispute}/evidence/{filename}', [DisputeController::class, 'evidence'])->name('disputes.evidence');

    // Payment Proof (Protected by auth + PaymentPolicy::view for Admin or owning Buyer)
    Route::get('/payments/{payment}/proof', [AdminPaymentController::class, 'proof'])
        ->name('admin.payments.proof');

    // Official QRIS Merchant Image (Authenticated Users)
    Route::get('/qris/merchant-image', [AdminQrisSettingController::class, 'image'])
        ->name('qris.merchant-image');

    // Seller Routes
    Route::prefix('seller')->name('seller.')->middleware('role:seller')->group(function (): void {
        Route::get('/dashboard', SellerDashboardController::class)->name('dashboard');
        Route::get('/transactions', [SellerTransactionController::class, 'index'])->name('transactions.index');
        Route::get('/transactions/create', [SellerTransactionController::class, 'create'])->name('transactions.create');
        Route::post('/transactions', [SellerTransactionController::class, 'store'])
            ->middleware('idempotent')
            ->name('transactions.store');
        Route::get('/transactions/history', [SellerTransactionController::class, 'history'])->name('transactions.history');
        Route::get('/transactions/{transaction}', [SellerTransactionController::class, 'show'])->name('transactions.show');
        Route::post('/transactions/{transaction}/process', [SellerTransactionController::class, 'startProcessing'])
            ->middleware('idempotent')
            ->name('transactions.process');
        Route::post('/transactions/{transaction}/reject-paid', [SellerTransactionController::class, 'rejectPaidOrder'])
            ->middleware(['throttle:10,1', 'idempotent'])
            ->name('transactions.reject-paid');
        Route::post('/transactions/{transaction}/shipment', [SellerTransactionController::class, 'storeShipment'])
            ->middleware(['throttle:15,1', 'idempotent'])
            ->name('transactions.shipment.store');
        Route::put('/transactions/{transaction}/shipment', [SellerTransactionController::class, 'updateShipment'])
            ->middleware(['throttle:15,1', 'idempotent'])
            ->name('transactions.shipment.update');
        Route::post('/transactions/{transaction}/cancel', [SellerTransactionController::class, 'cancel'])
            ->middleware('idempotent')
            ->name('transactions.cancel');
        Route::post('/disputes/{dispute}/accept', [DisputeController::class, 'acceptBySeller'])
            ->middleware(['throttle:15,1', 'idempotent'])
            ->name('disputes.accept');
        Route::get('/payouts', [PayoutController::class, 'index'])->name('payouts.index');
        Route::get('/payouts/{payout}/proof', [PayoutController::class, 'proof'])->name('payouts.proof');
        Route::post('/payouts/{payout}/confirm', [PayoutController::class, 'confirmReceipt'])
            ->middleware(['throttle:15,1', 'idempotent'])
            ->name('payouts.confirm');
        Route::post('/payouts/{payout}/report', [PayoutController::class, 'reportIssue'])
            ->middleware(['throttle:10,1', 'idempotent'])
            ->name('payouts.report');
    });

    // Buyer Routes
    Route::prefix('buyer')->name('buyer.')->middleware('role:buyer')->group(function (): void {
        Route::get('/dashboard', BuyerDashboardController::class)->name('dashboard');
        Route::post('/quick-join', [BuyerTransactionController::class, 'quickJoin'])->name('quick-join');
        Route::get('/invitations', [BuyerTransactionController::class, 'invitations'])->name('invitations.index');
        Route::get('/transactions', [BuyerTransactionController::class, 'index'])->name('transactions.index');
        Route::get('/transactions/history', [BuyerTransactionController::class, 'history'])->name('transactions.history');
        Route::get('/transactions/{transaction}', [BuyerTransactionController::class, 'show'])->name('transactions.show');
        Route::post('/transactions/{transaction}/approve', [BuyerTransactionController::class, 'approve'])
            ->middleware('idempotent')
            ->name('transactions.approve');
        Route::post('/transactions/{transaction}/reject', [BuyerTransactionController::class, 'reject'])
            ->middleware('idempotent')
            ->name('transactions.reject');
        Route::get('/transactions/{transaction}/pay', [BuyerTransactionController::class, 'paymentPage'])->name('transactions.pay');
        Route::post('/transactions/{transaction}/pay/upload-proof', [BuyerTransactionController::class, 'uploadProof'])
            ->middleware(['throttle:15,1', 'idempotent'])
            ->name('transactions.pay.upload-proof');
        Route::post('/transactions/{transaction}/pay/simulate', [BuyerTransactionController::class, 'simulatePayment'])
            ->middleware('idempotent')
            ->name('transactions.pay.simulate');
        Route::post('/transactions/{transaction}/confirm', [BuyerTransactionController::class, 'confirmReceipt'])
            ->middleware('idempotent')
            ->name('transactions.confirm');
        Route::post('/transactions/{transaction}/review', [BuyerTransactionController::class, 'storeReview'])
            ->middleware('idempotent')
            ->name('transactions.reviews.store');
        Route::post('/disputes/{dispute}/cancel', [DisputeController::class, 'cancelByBuyer'])
            ->middleware('idempotent')
            ->name('disputes.cancel');
        Route::get('/refunds', [PayoutController::class, 'index'])->name('refunds.index');
        Route::get('/payouts', [PayoutController::class, 'index'])->name('payouts.index');
        Route::get('/payouts/{payout}/proof', [PayoutController::class, 'proof'])->name('payouts.proof');
    });

    // Admin Routes
    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function (): void {
        Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
        Route::post('/users/{user}/toggle-status', [AdminUserController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');
        Route::get('/transactions', [AdminTransactionController::class, 'index'])->name('transactions.index');
        Route::get('/transactions/export', [AdminTransactionController::class, 'export'])->name('transactions.export');
        Route::get('/transactions/{transaction}', [AdminTransactionController::class, 'show'])->name('transactions.show');
        Route::post('/transactions/{transaction}/cancel', [AdminTransactionController::class, 'cancel'])
            ->middleware('idempotent')
            ->name('transactions.cancel');
        Route::get('/payments', [AdminPaymentController::class, 'index'])->name('payments.index');
        Route::post('/payments/{payment}/approve', [AdminPaymentController::class, 'approve'])
            ->middleware('idempotent')
            ->name('payments.approve');
        Route::post('/payments/{payment}/reject', [AdminPaymentController::class, 'reject'])
            ->middleware('idempotent')
            ->name('payments.reject');
        Route::get('/payouts', [AdminPayoutController::class, 'index'])->name('payouts.index');
        Route::post('/payouts/{payout}/process', [AdminPayoutController::class, 'process'])
            ->middleware(['throttle:30,1', 'idempotent'])
            ->name('payouts.process');
        Route::get('/payouts/{payout}/proof', [AdminPayoutController::class, 'proof'])->name('payouts.proof');
        Route::get('/disputes', [AdminDisputeController::class, 'index'])->name('disputes.index');
        Route::get('/disputes/{dispute}', [AdminDisputeController::class, 'show'])->name('disputes.show');
        Route::post('/disputes/{dispute}/resolve', [AdminDisputeController::class, 'resolve'])
            ->middleware('idempotent')
            ->name('disputes.resolve');
        Route::get('/audit-logs', [AdminAuditLogController::class, 'index'])->name('audit-logs.index');
        Route::get('/support-chats', [AdminSupportChatController::class, 'index'])->name('support-chats.index');
        Route::get('/support-chats/{user}/messages', [AdminSupportChatController::class, 'messages'])->name('support-chats.messages');
        Route::post('/support-chats/{user}', [AdminSupportChatController::class, 'store'])
            ->middleware('throttle:60,1')
            ->name('support-chats.store');
        Route::get('/settings/qris', [AdminQrisSettingController::class, 'edit'])->name('settings.qris.edit');
        Route::put('/settings/qris', [AdminQrisSettingController::class, 'update'])->name('settings.qris.update');
        Route::get('/settings', [AdminPlatformSettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [AdminPlatformSettingController::class, 'update'])->name('settings.update');
        Route::get('/announcement', [AdminAnnouncementController::class, 'edit'])->name('announcement.edit');
        Route::put('/announcement', [AdminAnnouncementController::class, 'update'])->name('announcement.update');
    });
});
