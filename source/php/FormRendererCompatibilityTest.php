<?php

declare(strict_types=1);

namespace {
    if (!function_exists('__')) {
        function __($text, $domain = 'default')
        {
            return $text;
        }
    }

    if (!function_exists('is_user_logged_in')) {
        function is_user_logged_in()
        {
            return false;
        }
    }

    if (!function_exists('get_terms')) {
        function get_terms($args = [])
        {
            return $GLOBALS['customerFeedbackTestTerms'] ?? [];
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

            $GLOBALS['customerFeedbackTestTerms'] = [
                (object) ['term_id' => 1, 'name' => 'Topic', 'description' => 'Description'],
            ];
            try {
                $form = new Form();
                $output = $form->renderView('form', $form->getFormData());
            } finally {
                unset($GLOBALS['customerFeedbackTestTerms']);
            }

            static::assertIsString($output);
            static::assertStringContainsString('customer-feedback-form', $output);
            static::assertStringContainsString('customer-feedback-topic-1', $output);
            static::assertStringContainsString('Did the information on this page help you?', $output);
        }
    }
}
