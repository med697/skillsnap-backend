<?php

namespace App\Notifications;

use App\Models\WorkAgreement;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WorkAgreementCreatedNotification extends Notification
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
                    ->subject('New Work Agreement Created - ' . $agreement->job_title)
                    ->greeting('Hello ' . $notifiable->name . '!')
                    ->line('A new work agreement has been created for you.')
                    ->line('**Job Title:** ' . $agreement->job_title)
                    ->line('**Client:** ' . $client->name)
                    ->line('**Total Price:** $' . number_format($agreement->total_price, 2))
                    ->line('**Start Date:** ' . $agreement->start_date->format('M d, Y'))
                    ->line('**End Date:** ' . $agreement->end_date->format('M d, Y'))
                    ->line('Please review the agreement and accept or decline it.')
                    ->action('View Agreement', url('/agreements/' . $agreement->id))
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
