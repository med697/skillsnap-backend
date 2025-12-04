<?php

namespace App\Notifications;

use App\Models\JobApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class JobApplicationReceivedNotification extends Notification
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
        $worker = $application->worker;
        
        return (new MailMessage)
                    ->subject('New Job Application - ' . $jobOffer->title)
                    ->greeting('Hello ' . $notifiable->name . '!')
                    ->line('You have received a new job application for your job offer.')
                    ->line('**Job Title:** ' . $jobOffer->title)
                    ->line('**Applicant:** ' . $worker->name)
                    ->line('**Applicant Email:** ' . $worker->email)
                    ->line('**Main Skill:** ' . ($worker->main_skill ?? 'Not specified'))
                    ->when($application->cover_letter, function ($mail) use ($application) {
                        return $mail->line('**Cover Letter:**')
                                    ->line($application->cover_letter);
                    })
                    ->line('Please review the application and decide whether to accept or reject it.')
                    ->action('Review Application', url('/job-offers/' . $jobOffer->id . '/applications'))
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
            'worker_id' => $this->application->worker_id,
        ];
    }
}
