<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace mod_quiz\output;

use advanced_testcase;
use context_module;
use mod_quiz\form\summary_editor;
use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings;
use required_capability_exception;

/**
 * Tests for the quiz summary of attempt page.
 *
 * @package    mod_quiz
 * @copyright  2026 onwards The Open University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class summary_page_test extends advanced_testcase {
    #[\Override]
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        require_once($CFG->dirroot . '/mod/quiz/lib.php');
    }
    /**
     * New quizzes use the existing summary workflow unless a teacher opts out.
     */
    public function test_summary_page_is_enabled_by_default(): void {
        global $DB, $SITE;

        $this->resetAfterTest();
        $quizgenerator = $this->getDataGenerator()->get_plugin_generator('mod_quiz');
        $quiz = $quizgenerator->create_instance(['course' => $SITE->id, 'grade' => 1.0]);

        $this->assertEquals(1, $DB->get_field('quiz', 'usesummarypage', ['id' => $quiz->id]));
    }

    /**
     * The preview helper converts the saved format to plain text before rendering.
     */
    public function test_summary_text_preview_uses_saved_format(): void {
        $preview = \quiz_summary_text_preview('<p>&lt;em&gt;Literal example&lt;/em&gt;</p>', FORMAT_HTML);

        $this->assertSame('<em>Literal example</em>', $preview);
    }

    /**
     * The enabled summary page renders its saved text before the question table.
     */
    public function test_summary_text_is_displayed_before_question_table(): void {
        global $DB, $PAGE, $SITE;

        $this->resetAfterTest();
        $attemptobj = $this->create_attempt(true);
        $quiz = $attemptobj->get_quiz();
        $DB->set_field('quiz', 'summarytext', '<p>Instructions before submitting.</p>', ['id' => $quiz->id]);
        $DB->set_field('quiz', 'summarytextformat', FORMAT_HTML, ['id' => $quiz->id]);
        $attemptobj = quiz_attempt::create($attemptobj->get_attemptid());

        $PAGE->set_context(context_module::instance($attemptobj->get_cmid()));
        $PAGE->set_url($attemptobj->summary_url());
        $PAGE->set_title($attemptobj->summary_page_title());
        $PAGE->set_heading($SITE->fullname);
        $attemptobj->setup_attempt_layout();
        $renderer = $PAGE->get_renderer('mod_quiz');
        $output = $renderer->summary_page($attemptobj, $attemptobj->get_display_options(false));

        $textposition = strpos($output, 'Instructions before submitting.');
        $tableposition = strpos($output, 'quizsummaryofattempt');
        $this->assertNotFalse($textposition);
        $this->assertNotFalse($tableposition);
        $this->assertLessThan($tableposition, $textposition);
    }

    /**
     * A disabled summary fallback does not expose its saved text or question table.
     */
    public function test_disabled_summary_fallback_hides_content_and_table(): void {
        global $DB, $PAGE, $SITE;

        $this->resetAfterTest();
        $attemptobj = $this->create_attempt(false);
        $quiz = $attemptobj->get_quiz();
        $DB->set_field('quiz', 'summarytext', '<p>Hidden summary content.</p>', ['id' => $quiz->id]);
        $attemptobj = quiz_attempt::create($attemptobj->get_attemptid());

        $PAGE->set_context(context_module::instance($attemptobj->get_cmid()));
        $PAGE->set_url($attemptobj->summary_url());
        $PAGE->set_title($attemptobj->summary_page_title());
        $PAGE->set_heading($SITE->fullname);
        $attemptobj->setup_attempt_layout();
        $renderer = $PAGE->get_renderer('mod_quiz');
        $output = $renderer->summary_page($attemptobj, $attemptobj->get_display_options(false));

        $this->assertStringNotContainsString('Hidden summary content.', $output);
        $this->assertStringNotContainsString('quizsummaryofattempt', $output);
        $this->assertStringContainsString(get_string('summarypagesubmitheading', 'quiz'), $output);
    }

    /**
     * Long plain-text previews are truncated to at most 120 characters with an ellipsis.
     */
    public function test_summary_text_preview_truncates_long_text(): void {
        $text = str_repeat('a', 150);
        $preview = \quiz_summary_text_preview("<p>{$text}</p>", FORMAT_HTML);

        $this->assertSame(120, \core_text::strlen($preview));
        $this->assertStringEndsWith('...', $preview);
    }

    /**
     * Managers can save summary text via the dynamic form while students are denied.
     */
    public function test_summary_editor_saves_content_and_requires_manage(): void {
        global $DB;

        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $quiz = $this->getDataGenerator()->get_plugin_generator('mod_quiz')->create_instance(['course' => $course->id]);
        $cm = get_coursemodule_from_instance('quiz', $quiz->id, $course->id, false, MUST_EXIST);

        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');

        $this->setUser($teacher);
        $submitdata = summary_editor::mock_ajax_submit([
            'cmid' => $cm->id,
            'summarytext_editor' => [
                'text' => '<p>Updated summary instructions.</p>',
                'format' => FORMAT_HTML,
                'itemid' => file_get_unused_draft_itemid(),
            ],
        ]);
        $form = new summary_editor(null, null, 'post', '', null, true, $submitdata, true);
        $form->set_data_for_dynamic_submission();
        $this->assertTrue($form->is_validated());
        $result = $form->process_dynamic_submission();

        $this->assertSame('Updated summary instructions.', $result['preview']);
        $this->assertTrue($result['hascontent']);
        $this->assertStringContainsString('Updated summary instructions.', $result['content']);
        $saved = $DB->get_record('quiz', ['id' => $quiz->id], 'summarytext, summarytextformat', MUST_EXIST);
        $this->assertSame('<p>Updated summary instructions.</p>', $saved->summarytext);
        $this->assertSame((int)FORMAT_HTML, (int)$saved->summarytextformat);

        $this->setUser($student);
        $this->expectException(required_capability_exception::class);
        new summary_editor(null, null, 'post', '', null, true, ['cmid' => $cm->id], true);
    }

    /**
     * Files in the summarytext area are denied for invalid itemids, unprivileged users, and disabled summaries.
     */
    public function test_summarytext_pluginfile_access_control(): void {
        global $DB;

        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $quiz = $this->getDataGenerator()->get_plugin_generator('mod_quiz')->create_instance(['course' => $course->id]);
        $cm = get_coursemodule_from_instance('quiz', $quiz->id, $course->id, false, MUST_EXIST);
        $context = context_module::instance($cm->id);

        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $otheruser = $this->getDataGenerator()->create_and_enrol($course, 'guest');

        get_file_storage()->create_file_from_string([
            'contextid' => $context->id,
            'component' => 'mod_quiz',
            'filearea' => 'summarytext',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => 'notice.txt',
        ], 'Summary attachment');

        // Invalid itemid is rejected even when the summary page is enabled.
        $this->setUser($student);
        $this->assertFalse(\quiz_pluginfile($course, $cm, $context, 'summarytext', [1, 'notice.txt'], false));

        // Users without attempt/preview/manage capabilities are denied.
        $this->setUser($otheruser);
        $this->assertFalse(\quiz_pluginfile($course, $cm, $context, 'summarytext', [0, 'notice.txt'], false));

        // Disabling the summary page blocks students from fetching hidden summary files.
        $DB->set_field('quiz', 'usesummarypage', 0, ['id' => $quiz->id]);
        $this->setUser($student);
        $this->assertFalse(\quiz_pluginfile($course, $cm, $context, 'summarytext', [0, 'notice.txt'], false));
    }

    /**
     * Create a quiz attempt for rendering tests.
     *
     * @param bool $usesummarypage Whether the quiz uses its summary page.
     * @return quiz_attempt
     */
    private function create_attempt(bool $usesummarypage): quiz_attempt {
        global $DB, $SITE;

        $quizgenerator = $this->getDataGenerator()->get_plugin_generator('mod_quiz');
        $quiz = $quizgenerator->create_instance(['course' => $SITE->id, 'grade' => 1.0]);
        $questiongenerator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $questiongenerator->create_question_category();
        $question = $questiongenerator->create_question('truefalse', null, ['category' => $category->id]);
        \quiz_add_quiz_question($question->id, $quiz, 0, 1.0);
        quiz_settings::create($quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();
        $DB->set_field('quiz', 'usesummarypage', (int)$usesummarypage, ['id' => $quiz->id]);

        $user = $this->getDataGenerator()->create_user();
        $quizobj = quiz_settings::create($quiz->id, $user->id);
        $quba = \question_engine::make_questions_usage_by_activity('mod_quiz', $quizobj->get_context());
        $quba->set_preferred_behaviour($quizobj->get_quiz()->preferredbehaviour);
        $timenow = time();
        $attempt = \quiz_create_attempt($quizobj, 1, false, $timenow, false, $user->id);
        \quiz_start_new_attempt($quizobj, $quba, $attempt, 1, $timenow);
        \quiz_attempt_save_started($quizobj, $quba, $attempt);

        return quiz_attempt::create($attempt->id);
    }
}
