<?php

namespace App\Notifications;

use App\Support\Content;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TestMail extends Notification
{
    public function via(object $notifiable): array { return ['mail']; }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Test email from ' . Content::get('shop_name'))->greeting('It works')->line('Orders from the shop will arrive in this inbox.')->salutation(Content::get('shop_name'));
    }
}
