<?php

namespace App\Notifications;

use App\Models\JobApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class JobApplicationRejectedNotification extends Notification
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
        
        return (new MailMessage)
                    ->subject('Job Application Update - ' . $jobOffer->title)
                    ->greeting('Hello ' . $notifiable->name . '!')
                    ->line('We regret to inform you that your application for the following job has been rejected.')
                    ->line('**Job Title:** ' . $jobOffer->title)
                    ->line('Don\'t be discouraged! There are many other opportunities available on SkillSnap.')
                    ->action('Browse More Jobs', url('/job-offers'))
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
