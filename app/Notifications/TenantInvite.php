<?php

namespace App\Notifications;

use App\Models\Tenant;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TenantInvite extends Notification
{
    public function __construct(public Tenant $tenant, public string $token)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function inviteUrl(string $email): string
    {
        return rtrim((string) config('app.hris_url'), '/').'/auth/set-password?'.http_build_query([
            'tenant' => $this->tenant->id,
            'email' => $email,
            'token' => $this->token,
        ]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your RWorkCentral account is ready')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('The RWorkCentral account for '.$this->tenant->company_name.' is ready.')
            ->action('Set your password', $this->inviteUrl($notifiable->email))
            ->line('This link expires in 3 days.');
    }
}
