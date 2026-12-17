<?php

namespace App\Listeners;

use App\Enums\NotificationEventType;
use App\Events\NotificationCreated;
use App\Mail\TransactionalNotificationMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendNotificationEmailListener implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Handle the event.
     */
    public function handle(NotificationCreated $event): void
    {
        $notification = $event->notification;
        $user = $notification->user;

        if (! $user || empty($user->email) || $this->isNonDeliverableTestEmail((string) $user->email)) {
            return;
        }

        $eventType = NotificationEventType::tryFrom($notification->event_type);
        if (! $eventType) {
            return;
        }

        $actionUrl = null;
        $actionText = 'Lihat Detail';
        $itemTitle = null;
        $amountFormatted = null;

        if ($notification->transaction_id) {
            $notification->loadMissing(['transaction.agreement']);
            $tx = $notification->transaction;

            $actionUrl = route('transactions.show', ['transaction' => $notification->transaction_id]);
            $actionText = 'Lihat Detail Transaksi';

            if ($tx && $tx->agreement) {
                $agreement = $tx->agreement;
                $itemTitle = $agreement->item_title;

                $amount = $user->user_id === $agreement->seller_id
                    ? ($agreement->seller_net ?? $agreement->base_price)
                    : ($agreement->buyer_total ?? $agreement->base_price);

                if ($amount !== null) {
                    $amountFormatted = 'Rp '.number_format((float) $amount, 0, ',', '.');
                }
            }
        } elseif (in_array($eventType, [NotificationEventType::AGREEMENT_PROPOSED, NotificationEventType::AGREEMENT_REVISED], true)) {
            $actionUrl = route('conversations.index');
            $actionText = 'Buka Percakapan Chat';
        } elseif ($eventType === NotificationEventType::PAYOUT_READY) {
            $actionUrl = route('seller.payout-accounts.index');
            $actionText = 'Kelola Rekening Payout';
        } else {
            $actionUrl = url('/dashboard');
            $actionText = 'Buka Dashboard';
        }

        try {
            Mail::to($user->email)->send(
                new TransactionalNotificationMail(
                    notification: $notification,
                    actionUrl: $actionUrl,
                    actionText: $actionText,
                    itemTitle: $itemTitle,
                    amountFormatted: $amountFormatted
                )
            );
        } catch (\Throwable $e) {
            Log::error('Failed to send notification email', [
                'notification_id' => $notification->notification_id,
                'user_id' => $user->user_id,
                'email' => $user->email,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Cegah pengiriman email SMTP ke alamat dummy/reserved yang pasti memicu bounce di Brevo.
     */
    protected function isNonDeliverableTestEmail(string $email): bool
    {
        $normalized = strtolower(trim($email));

        if ($normalized === '' || filter_var($normalized, FILTER_VALIDATE_EMAIL) === false) {
            return true;
        }

        $atPos = strrpos($normalized, '@');
        if ($atPos === false) {
            return true;
        }

        $domain = substr($normalized, $atPos + 1);

        if ($domain === 'localhost') {
            return true;
        }

        foreach (['.test', '.local', '.localhost', '.invalid'] as $reservedSuffix) {
            if (str_ends_with($domain, $reservedSuffix)) {
                return true;
            }
        }

        $isLiveSmtpOrProduction = app()->isProduction() || config('mail.default') === 'smtp';
        if ($isLiveSmtpOrProduction) {
            foreach (['example.com', 'example.net', 'example.org'] as $exampleDomain) {
                if ($domain === $exampleDomain || str_ends_with($domain, '.'.$exampleDomain)) {
                    return true;
                }
            }
        }

        return false;
    }
}
