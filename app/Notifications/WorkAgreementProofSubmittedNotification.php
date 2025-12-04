<?php

namespace App\Notifications;

use App\Models\WorkAgreement;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WorkAgreementProofSubmittedNotification extends Notification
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
        $worker = $agreement->worker;
        
        return (new MailMessage)
                    ->subject('Proof of Work Submitted - ' . $agreement->job_title)
                    ->greeting('Hello ' . $notifiable->name . '!')
                    ->line('The worker has submitted proof of work for your review.')
                    ->line('**Job Title:** ' . $agreement->job_title)
                    ->line('**Worker:** ' . $worker->name)
                    ->line('**Submitted At:** ' . $agreement->proof_submitted_at->format('M d, Y g:i A'))
                    ->line('Please review the submitted work and confirm completion or raise any concerns.')
                    ->action('Review Proof', url('/agreements/' . $agreement->id))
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
