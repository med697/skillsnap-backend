<?php

namespace App\Notifications;

use App\Models\WorkAgreement;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WorkAgreementFundedNotification extends Notification
{
    use Queueable;

    protected $agreement;

    /**
     * Create a new notification instance.
     */
    public function __construct(WorkAgreement $agreement)
    {
        $this->agreement = $agreement;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $agreement = $this->agreement;
        $client = $agreement->client;
        
        return (new MailMessage)
                    ->subject('Agreement Funded - You Can Start Work Now!')
                    ->greeting('Hello ' . $notifiable->name . '!')
                    ->line('Great news! The client has signed and funded the agreement.')
                    ->line('**Job Title:** ' . $agreement->job_title)
                    ->line('**Client:** ' . $client->name)
                    ->line('**Total Price:** $' . number_format($agreement->total_price, 2))
                    ->line('**Escrow Amount:** $' . number_format($agreement->escrow_amount, 2))
                    ->line('You can now start working on the project. Once you begin, the client will be notified.')
                    ->action('Start Work', url('/agreements/' . $agreement->id))
                    ->line('Thank you for using SkillSnap!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'agreement_id' => $this->agreement->id,
            'job_title' => $this->agreement->job_title,
            'status' => $this->agreement->status,
        ];
    }
}
