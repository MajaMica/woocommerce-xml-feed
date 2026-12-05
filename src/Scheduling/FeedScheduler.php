<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Scheduling;

use InvalidArgumentException;
use RuntimeException;
use ZenCode\CommerceFeed\Feed\FeedManager;

final class FeedScheduler
{
    public const GROUP = 'zencode-commerce-feed';
    public const RECURRING = 'zencode_feed_recurring';
    public const MANUAL = 'zencode_feed_manual';

    public function __construct(
        private readonly FeedManager $manager,
        private readonly int $interval = 3600
    ) {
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

        if (as_has_scheduled_action(
            self::RECURRING,
            [],
            self::GROUP
        )) {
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

        if (as_has_scheduled_action(
            self::MANUAL,
            [],
            self::GROUP
        )) {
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

    public function run(): void
    {
        $this->manager->generate();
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
    }
}
