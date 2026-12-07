<?php

namespace {
    if (!function_exists('__')) {
        function __($text, $domain = 'default')
        {
            return $text;
        }
    }
}

namespace CustomerFeedback\Tests {
    use CustomerFeedback\Form;
    use PHPUnit\Framework\TestCase;

    class FormRendererCompatibilityTest extends TestCase
    {
        public function testFeedbackFormRendersWithComponentLibrary(): void
        {
            if (!defined('CUSTOMERFEEDBACK_TEMPLATE_PATH')) {
                define('CUSTOMERFEEDBACK_TEMPLATE_PATH', dirname(__DIR__, 2) . '/templates/');
            }

            $data = [
                'jsonData' => '{}',
                'question' => (object) ['title' => 'Helpful?', 'description' => 'Tell us'],
                'labels' => (object) [
                    'positive' => 'Yes',
                    'negative' => 'No',
                    'submit' => 'Submit',
                    'comment' => (object) ['label' => 'Comment', 'placeholder' => false, 'error' => 'Invalid', 'explain' => false],
                    'email' => (object) ['label' => 'Email', 'placeholder' => 'Email', 'error' => 'Invalid', 'explain' => false],
                    'notification' => (object) ['success' => 'Thanks', 'error' => 'Error', 'alreadysubmitted' => 'Already submitted'],
                    'topic' => (object) ['heading' => 'Topic', 'description' => 'Choose one'],
                ],
                'userEmail' => null,
                'topics' => [(object) ['id' => 1, 'name' => 'Topic', 'description' => 'Description', 'feedbackCapability' => '1', 'feedbackCapabilityEmail' => '0']],
                'gdpr' => (object) ['enabled' => true, 'content' => 'Privacy notice'],
            ];

            $output = (new Form())->renderView('form', $data);

            self::assertIsString($output);
            self::assertStringContainsString('customer-feedback-form', $output);
            self::assertStringContainsString('customer-feedback-topic-1', $output);
            self::assertStringContainsString('Privacy notice', $output);
        }
    }
}
