<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TemplatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $event, public string $title, public string $body, public array $vars = [], public ?array $mail = null)
    {
    }

    public bool $onlyMail = false;

    public function via(object $notifiable): array
    {
        if ($this->onlyMail) {
            return $this->mailWanted($notifiable) ? ['mail'] : [];
        }

        return array_values(array_filter(['database', $this->mailWanted($notifiable) ? 'mail' : null]));
    }

    public function mailWanted(object $notifiable): bool
    {
        $prefs = (array) ($notifiable->dashboard_prefs['notify'] ?? []);

        return $this->mail && ! empty($notifiable->email) && ($prefs['email'] ?? true);
    }

    public function mailOnly(): static
    {
        $c = clone $this;
        $c->onlyMail = true;

        return $c;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject($this->mail['subject'] ?: $this->title)->line($this->mail['body'] ?: $this->body)->action(__('ui.notify.open'), url($this->vars['url'] ?? '/'));
    }

    public function toArray(object $notifiable): array
    {
        return ['event' => $this->event, 'title' => $this->title, 'body' => $this->body, 'url' => $this->vars['url'] ?? null];
    }
}
