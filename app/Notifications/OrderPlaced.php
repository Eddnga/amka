<?php

namespace App\Notifications;

use App\Models\Order;
use App\Support\Content;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The order email: one version for the shop, one for the customer */
class OrderPlaced extends Notification
{
    public function __construct(public Order $order, public bool $forShop) {}

    public function via(object $notifiable): array { return ['mail']; }

    public function toMail(object $notifiable): MailMessage
    {
        $o = $this->order;
        $mail = (new MailMessage)
            ->subject($this->forShop ? "New order {$o->number}: " . money($o->total) . " from {$o->customer}" : "Your order {$o->number} with " . Content::get('shop_name'))
            ->view('emails.order', ['order' => $o, 'forShop' => $this->forShop]);
        // Replying to the email answers the other person
        $reply = $this->forShop ? $o->email : Content::get('contact_email');

        return $reply ? $mail->replyTo($reply) : $mail;
    }
}
