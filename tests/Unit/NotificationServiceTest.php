<?php

namespace Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Simplydigital\NotificationManagement\Enums\NotificationStatus;
use Simplydigital\NotificationManagement\Notifications\Jobs\SendNotificationJob;
use Simplydigital\NotificationManagement\Notifications\Services\NotificationService;
use Tests\Support\CreatesNotificationFixtures;
use Tests\TestCase;

class NotificationServiceTest extends TestCase
{
    use RefreshDatabase, CreatesNotificationFixtures;

    public function test_using_raw_mail(): void
    {
        $mailer = Mail::mailer('array');
        $transport = $mailer->getSymfonyTransport();
        $transport->flush();
        $mailer->raw('This is the email body', function ($message) {
            $message->to('text@example.com')->subject('Test Email');
        });
        $this->assertCount(1, $transport->messages());
        $email = $transport->messages()->first()->getOriginalMessage();
        $this->assertSame('Test Email', $email->getSubject());
        $this->assertSame('text@example.com', $email->getTo()[0]->getAddress());
        $this->assertSame('This is the email body', $email->getTextBody());
    }

    public function test_notification(): void
    {
        Queue::fake();
        $data = $this->notificationData();
        $notification = app(NotificationService::class)->send($data);
        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'subject' => $data->subject,
            'trigger_id' => $data->trigger->id,
            'created_by' => $data->createdBy->id,
            'status' => NotificationStatus::Queued->value,
        ]);
        $this->assertCount(3, $notification->notificationRecipients);
    }

    public function test_mail_with_queue(): void
    {
        Queue::fake();
        $notification = app(NotificationService::class)->send($this->notificationData());
        Queue::assertPushedOn('notifications', SendNotificationJob::class, function ($job) use ($notification) {
            return $job->notification->is($notification) && $job->afterCommit === true;
        });
    }
}
