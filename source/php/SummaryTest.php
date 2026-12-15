<?php

declare(strict_types=1);

namespace {
    if (!function_exists('add_action')) {
        function add_action(...$args) {}
    }
    if (!function_exists('get_field')) {
        function get_field($key, $postId = false)
        {
            return $GLOBALS['customerFeedbackTestFields'][$key] ?? null;
        }
    }
    if (!function_exists('wp_timezone')) {
        function wp_timezone()
        {
            return new \DateTimeZone('Europe/Stockholm');
        }
    }
    if (!function_exists('_get_cron_array')) {
        function _get_cron_array()
        {
            return $GLOBALS['summaryTestEvents'];
        }
    }
    if (!function_exists('wp_unschedule_hook')) {
        function wp_unschedule_hook($hook)
        {
            foreach ($GLOBALS['summaryTestEvents'] as &$events) {
                unset($events[$hook]);
            }
        }
    }
    if (!function_exists('wp_schedule_single_event')) {
        function wp_schedule_single_event($timestamp, $hook, $args)
        {
            $GLOBALS['summaryTestEvents'][$timestamp][$hook] = $args;
        }
    }
    if (!function_exists('get_option')) {
        function get_option($name)
        {
            return $name === 'admin_email' ? 'admin@example.org' : 'Site';
        }
    }
    if (!function_exists('__')) {
        function __($text, $domain = 'default')
        {
            return $text;
        }
    }
    if (!function_exists('wp_mail')) {
        function wp_mail($to, $subject, $message, $headers)
        {
            $GLOBALS['summaryTestMail'][] = $headers;
        }
    }
}

namespace CustomerFeedback {
    use DateTimeImmutable;
    use DateTimeZone;
    use PHPUnit\Framework\TestCase;
    use ReflectionMethod;

    /**
     * Covers summary scheduling and legacy cron migration.
     */
    class SummaryTest extends TestCase
    {
        protected function setUp(): void
        {
            $GLOBALS['summaryTestEvents'] = [];
            $GLOBALS['summaryTestMail'] = [];
            $GLOBALS['customerFeedbackTestFields'] = [];
            Summary::$resultCache = [];
        }

        protected function tearDown(): void
        {
            unset($GLOBALS['summaryTestEvents'], $GLOBALS['summaryTestMail'], $GLOBALS['customerFeedbackTestFields']);
            unset($_GET['page']);
            Summary::$resultCache = [];
        }

        /**
         * @dataProvider scheduleCases
         */
        public function testNextScheduleUsesLocalTime(string $schedule, string $now, string $expected): void
        {
            $method = new ReflectionMethod(Summary::class, 'getScheduleTimestamp');
            $method->setAccessible(true);
            $timezone = new DateTimeZone('Europe/Stockholm');

            $timestamp = $method->invoke(new Summary(), $schedule, new DateTimeImmutable($now, $timezone));

            $this->assertSame((new DateTimeImmutable($expected, $timezone))->getTimestamp(), $timestamp);
        }

        public static function scheduleCases(): array
        {
            return [
                ['daily|monday|09:30', '2026-03-28 10:00', '2026-03-29 09:30'],
                ['daily|monday|02:30', '2026-03-29 04:00', '2026-03-30 02:30'],
                ['weekly|sunday|08:15', '2026-03-29 08:15', '2026-04-05 08:15'],
                ['weekly|sunday|02:30', '2026-03-29 04:00', '2026-04-05 02:30'],
                ['weekly|wednesday|15:45', '2026-12-14 08:00', '2026-12-16 15:45'],
                ['monthly|monday|09:00', '2026-11-02 09:00', '2026-12-07 09:00'],
                ['monthly|sunday|09:00', '2026-02-01 08:00', '2026-02-01 09:00'],
                ['monthly|first|10:00', '2026-12-01 10:00', '2027-01-01 10:00'],
            ];
        }

        public function testMigrationRemovesOldEventsWithoutDuplicatingNewEvents(): void
        {
            $GLOBALS['customerFeedbackTestFields']['customer_feedback_summary'] = [
                ['email_address' => 'one@example.org', 'interval' => 'weekly'],
            ];
            $GLOBALS['summaryTestEvents'][1]['customer-feedback/email_summary'] = ['legacy'];
            $summary = new Summary();

            $summary->migrateSchedule();
            $events = $GLOBALS['summaryTestEvents'];
            $summary->migrateSchedule();

            $this->assertSame($events, $GLOBALS['summaryTestEvents']);
            $this->assertArrayNotHasKey('customer-feedback/email_summary', $events[1]);
            $this->assertCount(2, $events);
        }

        public function testRecipientsAreGroupedByScheduleAndOnlyDueRecipientsReceiveMail(): void
        {
            $GLOBALS['customerFeedbackTestFields']['customer_feedback_summary'] = [
                ['email_address' => 'one@example.org', 'interval' => 'weekly', 'day_of_week' => 'friday', 'time_of_day' => '14:30'],
                ['email_address' => 'two@example.org', 'interval' => 'weekly', 'day_of_week' => 'friday', 'time_of_day' => '14:30:00'],
                ['email_address' => 'other@example.org', 'interval' => 'weekly', 'day_of_week' => 'monday', 'time_of_day' => '14:30'],
                ['email_address' => 'invalid@example.org', 'interval' => 'yearly'],
            ];
            $summary = new class extends Summary {
                public function renderReport($from = null, $to = null, $return = false)
                {
                    return ['Report', true];
                }
            };

            $summary->emailSummary(['weekly|friday|14:30']);

            $this->assertCount(1, $GLOBALS['summaryTestMail']);
            $this->assertContains('Bcc: one@example.org, two@example.org', $GLOBALS['summaryTestMail'][0]);
        }

        public function testSavingOptionsReplacesAllOldAndNewEvents(): void
        {
            $GLOBALS['customerFeedbackTestFields']['customer_feedback_summary'] = [
                ['email_address' => 'one@example.org', 'interval' => 'monthly'],
            ];
            $GLOBALS['summaryTestEvents'][1]['customer-feedback/email_summary'] = ['legacy'];
            $GLOBALS['summaryTestEvents'][2]['customer-feedback/email_summary_v2'] = ['outdated'];
            $_GET['page'] = 'acf-options-feedback-options';

            (new Summary())->schedule('options');

            $events = array_filter($GLOBALS['summaryTestEvents']);
            $this->assertCount(1, $events);
            $this->assertSame([['monthly|first|10:00']], reset($events)['customer-feedback/email_summary_v2']);
        }

        public function testEmptyReportsAreNotSentWhenMultipleSchedulesAreDue(): void
        {
            $GLOBALS['customerFeedbackTestFields']['customer_feedback_summary'] = [
                ['email_address' => 'one@example.org', 'interval' => 'monthly'],
                ['email_address' => 'two@example.org', 'interval' => 'monthly', 'day_of_week' => 'monday'],
            ];
            $summary = new class extends Summary {
                public function renderReport($from = null, $to = null, $return = false)
                {
                    return ['Empty report markup', false];
                }
            };

            $summary->emailSummary(['monthly|first|10:00', 'monthly|monday|10:00']);

            $this->assertSame([], $GLOBALS['summaryTestMail']);
        }
    }
}
