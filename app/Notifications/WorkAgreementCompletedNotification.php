<?php

namespace App\Notifications;

use App\Models\WorkAgreement;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WorkAgreementCompletedNotification extends Notification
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
        $isClient = $notifiable->id === $agreement->client_id;
        $otherParty = $isClient ? $agreement->worker : $agreement->client;
        
        $message = (new MailMessage)
                    ->subject('Work Agreement Completed - ' . $agreement->job_title)
                    ->greeting('Hello ' . $notifiable->name . '!');
        
        if ($isClient) {
            $message->line('Congratulations! The work agreement has been completed and payment has been released to the worker.')
                    ->line('**Job Title:** ' . $agreement->job_title)
                    ->line('**Worker:** ' . $otherParty->name)
                    ->line('**Total Paid:** $' . number_format($agreement->total_price, 2))
                    ->line('**Completed At:** ' . $agreement->work_completed_at->format('M d, Y g:i A'))
                    ->line('We hope you are satisfied with the work. Please consider leaving a review!');
        } else {
            $message->line('Congratulations! The client has confirmed completion and your payment has been released!')
                    ->line('**Job Title:** ' . $agreement->job_title)
                    ->line('**Client:** ' . $otherParty->name)
                    ->line('**Payment Amount:** $' . number_format($agreement->worker_payout_amount, 2))
                    ->line('**Completed At:** ' . $agreement->work_completed_at->format('M d, Y g:i A'))
                    ->line('Thank you for your excellent work!');
        }
        
        return $message->action('View Agreement', url('/agreements/' . $agreement->id))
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
