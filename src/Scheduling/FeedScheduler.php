<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Scheduling;

use InvalidArgumentException;
use RuntimeException;
use ZenCode\CommerceFeed\Storage\FeedLockException;
use ZenCode\CommerceFeed\Feed\FeedManager;

final class FeedScheduler
{
    public const GROUP = 'zencode-commerce-feed';
    public const RECURRING = 'zencode_feed_recurring';
    public const MANUAL = 'zencode_feed_manual';
    public const CHANGED = 'zencode_feed_changed';

    public function __construct(
        private readonly FeedManager $manager,
        private readonly int $interval = 3600,
        private readonly FeedRevision $revision = new FeedRevision(),
        private readonly int $changeDelay = 60,
        private readonly SchedulingLock $schedulingLock = new SchedulingLock()
    ) {
        if ($this->changeDelay < 1) {
            throw new InvalidArgumentException(
                'Change delay must be greater than zero.'
            );
        }

        if ($this->interval < 60) {
            throw new InvalidArgumentException(
                'Schedule interval must be at least 60 seconds.'
            );
        }
    }

    public function register(): void
    {
        add_action(self::RECURRING, [$this, 'run']);
        add_action(self::MANUAL, [$this, 'run']);
        add_action(self::CHANGED, [$this, 'run']);

        if (did_action('action_scheduler_init')) {
            $this->ensureSchedule();
        } else {
            add_action(
                'action_scheduler_init',
                [$this, 'ensureSchedule']
            );
        }
    }

    public function ensureSchedule(): void
    {
        if (!function_exists('as_schedule_recurring_action')) {
            return;
        }

        if (
            as_has_scheduled_action(
                self::RECURRING,
                [],
                self::GROUP
            )
        ) {
            return;
        }

        $id = as_schedule_recurring_action(
            time() + $this->interval,
            $this->interval,
            self::RECURRING,
            [],
            self::GROUP,
            true
        );

        if ($id === 0) {
            error_log('Commerce Feed: unable to schedule generation.');
        }
    }

    public function enqueue(): void
    {
        if (!function_exists('as_enqueue_async_action')) {
            throw new RuntimeException(
                'Action Scheduler is unavailable.'
            );
        }

        if (
            as_has_scheduled_action(
                self::MANUAL,
                [],
                self::GROUP
            )
        ) {
            return;
        }

        $id = as_enqueue_async_action(
            self::MANUAL,
            [],
            self::GROUP,
            true
        );

        if (
            $id === 0
            && !as_has_scheduled_action(
                self::MANUAL,
                [],
                self::GROUP
            )
        ) {
            throw new RuntimeException(
                'Unable to enqueue feed generation.'
            );
        }
    }

    public function requestRefresh(): void
    {
        try {
            $this->revision->increment();
            $this->scheduleRefresh();
        } catch (\Throwable $exception) {
            error_log(
                'Commerce Feed refresh request failed: '
                . $exception->getMessage()
            );
        }
    }

    private function scheduleRefresh(): void
    {
        if (!function_exists('as_schedule_single_action')) {
            throw new RuntimeException(
                'Action Scheduler is unavailable.'
            );
        }

        $this->schedulingLock->execute(function (): void {
            $pending = as_get_scheduled_actions(
                [
                    'hook' => self::CHANGED,
                    'group' => self::GROUP,
                    'status' => 'pending',
                    'per_page' => 1
                ],
                'ids'
            );

            if ($pending !== []) {
                return;
            }

            $id = as_schedule_single_action(
                time() + $this->changeDelay,
                self::CHANGED,
                [],
                self::GROUP,
                false
            );

            if ($id === 0) {
                throw new RuntimeException(
                    'Unable to schedule feed refresh.'
                );
            }
        });
    }

    public function run(): void
    {
        $before = $this->revision->current();

        try {
            $this->manager->generate();
        } catch (FeedLockException) {
            $this->scheduleRefresh();
            return;
        }

        if ($this->revision->current() !== $before) {
            $this->scheduleRefresh();
        }
    }

    public static function unschedule(): void
    {
        if (!function_exists('as_unschedule_all_actions')) {
            return;
        }

        as_unschedule_all_actions(
            self::RECURRING,
            [],
            self::GROUP
        );

        as_unschedule_all_actions(
            self::MANUAL,
            [],
            self::GROUP
        );

        as_unschedule_all_actions(
            self::CHANGED,
            [],
            self::GROUP
        );
    }
}
