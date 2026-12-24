<?php

namespace App\Notifications;

use App\Models\Invitation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrganizationInvitation extends Notification
{
    use Queueable;

    public function __construct(public Invitation $invitation) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $group = $this->invitation->group;

        return (new MailMessage)
            ->subject('Undangan bergabung '.($group?->name ?? 'organisasi'))
            ->greeting('Halo!')
            ->line('Anda diundang bergabung ke '.($group?->name ?? 'sebuah organisasi').' di ORMAWAOS.')
            ->line('Silakan daftar atau masuk dengan email ini untuk menerima keanggotaan Anda.')
            ->action('Buka ORMAWAOS', url('/register'));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'invitation_id' => $this->invitation->id,
            'group_id' => $this->invitation->group_id,
            'email' => $this->invitation->email,
        ];
    }
}
