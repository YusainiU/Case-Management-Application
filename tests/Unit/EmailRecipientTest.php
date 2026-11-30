<?php

namespace Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use InvalidArgumentException;
use Simplydigital\NotificationManagement\Notifications\DTO\EmailRecipient;
use Simplydigital\NotificationManagement\Notifications\Mail\NotificationMail;
use Simplydigital\NotificationManagement\Notifications\Services\NotificationService;
use Tests\Support\CreatesNotificationFixtures;
use Tests\TestCase;

class EmailRecipientTest extends TestCase
{
    use RefreshDatabase, CreatesNotificationFixtures;

    public function test_accepts_valid_email(): void
    {
        $recipient = new EmailRecipient(email: 'recipient@example.com', name: 'Recipient');
        $this->assertSame('recipient@example.com', $recipient->email);
        $this->assertSame('Recipient', $recipient->name);
    }

    public function test_rejects_markdown_email(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new EmailRecipient(email: '[recipient@example.com](mailto:recipient@example.com)', name: 'Recipient');
    }

    public function test_notification_recipient_data(): void
    {
        Queue::fake();
        $notification = app(NotificationService::class)->send($this->notificationData());
        $this->assertCount(3, $notification->notificationRecipients);
        foreach (['to' => 'recipient@example.com', 'cc' => 'copy@example.com', 'bcc' => 'blind@example.com'] as $type => $email) {
            $this->assertDatabaseHas('notification_recipients', [
                'notification_id' => $notification->id,
                'type' => $type,
                'email' => $email,
            ]);
        }
    }

    public function test_email_is_sent_to_correct_recipients(): void
    {
        Queue::fake();
        Mail::fake();
        $notification = app(NotificationService::class)->send($this->notificationData());
        Mail::to($notification->toRecipients()['email'])
            ->cc($notification->ccRecipients())
            ->bcc($notification->bccRecipients())
            ->send(new NotificationMail($notification));
        Mail::assertSent(NotificationMail::class, fn ($mail) =>
            $mail->hasTo('recipient@example.com')
            && $mail->hasCc('copy@example.com')
            && $mail->hasBcc('blind@example.com'));
        Mail::assertSentCount(1);
    }
}
