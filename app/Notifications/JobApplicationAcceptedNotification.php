<?php

namespace App\Notifications;

use App\Models\JobApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class JobApplicationAcceptedNotification extends Notification
{
    use Queueable;

    protected $application;

    /**
     * Create a new notification instance.
     */
    public function __construct(JobApplication $application)
    {
        $this->application = $application;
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
        $application = $this->application;
        $jobOffer = $application->jobOffer;
        $client = $jobOffer->client;
        
        return (new MailMessage)
                    ->subject('Congratulations! Your Job Application Was Accepted')
                    ->greeting('Hello ' . $notifiable->name . '!')
                    ->line('Great news! Your job application has been accepted!')
                    ->line('**Job Title:** ' . $jobOffer->title)
                    ->line('**Client:** ' . $client->name)
                    ->line('**Client Email:** ' . $client->email)
                    ->line('A work agreement has been automatically created for you. Please review and accept it to begin working.')
                    ->action('View Work Agreement', url('/agreements'))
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
            'application_id' => $this->application->id,
            'job_offer_id' => $this->application->job_offer_id,
            'status' => $this->application->status,
        ];
    }
}
