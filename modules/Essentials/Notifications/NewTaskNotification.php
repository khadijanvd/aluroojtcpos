<?php

namespace Modules\Essentials\Notifications;

use App\Utils\NotificationUtil;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewTaskNotification extends Notification
{
    use Queueable;

    protected $task;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct($task)
    {
        $this->task = $task;
        $notificationUtil = new NotificationUtil();
        $notificationUtil->configureEmail();
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        $channels = ['database', 'mail'];
        if (isPusherEnabled()) {
            $channels[] = 'broadcast';
        }

        return $channels;
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable)
    {
        if(!empty($notifiable->email)){
            return (new MailMessage)
            // ->to_email(__('New Task Assigned - '). $this->task->task)    
            ->subject(__('New Task Assigned - '). $this->task->task)
            ->greeting(__('Hello ') . $notifiable->first_name .' '. $notifiable->last_name . ',')
            ->line(__('You have been assigned a new task.'))
            ->line(__('Task ID: ') . $this->task->task_id)
            ->line(__('Task Title: ') . $this->task->task)
            ->line(__('Task Description: ') . $this->task->description)
            ->action(__('View Task'), action([\Modules\Essentials\Http\Controllers\ToDoController::class, 'show'], $this->task->id));
        }
    }

    /**
     * Get the array representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        return [
            'assigned_by' => $this->task->created_by,
            'task_id' => $this->task->task_id,
            'id' => $this->task->id,
        ];
    }

    /**
     * Get the broadcastable representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return BroadcastMessage
     */
    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage([
            'title' => __('essentials::lang.new_task_added'),
            'body' => strip_tags(__('essentials::lang.new_task_notification', ['assigned_by' => $this->task->assigned_by->user_full_name, 'task_id' => $this->task->task_id])),
            'link' => action([\Modules\Essentials\Http\Controllers\ToDoController::class, 'show'], $this->task->id),
        ]);
    }
}
