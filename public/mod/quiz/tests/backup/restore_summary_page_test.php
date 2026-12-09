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

namespace mod_quiz\backup;

use context_module;
use restore_date_testcase;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/phpunit/classes/restore_date_testcase.php');

/**
 * Backup and restore tests for quiz summary page settings and files.
 *
 * @package    mod_quiz
 * @copyright  2026 onwards The Open University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\backup_quiz_activity_structure_step::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\restore_quiz_activity_structure_step::class)]
final class restore_summary_page_test extends restore_date_testcase {
    /**
     * Summary page configuration, content, and embedded files survive backup and restore.
     */
    public function test_restore_preserves_summary_page_settings_and_files(): void {
        global $DB;

        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $quiz = $generator->get_plugin_generator('mod_quiz')->create_instance(['course' => $course->id]);
        $cm = get_coursemodule_from_instance('quiz', $quiz->id, $course->id, false, MUST_EXIST);
        $context = context_module::instance($cm->id);

        $DB->update_record('quiz', (object)[
            'id' => $quiz->id,
            'usesummarypage' => 0,
            'summarytext' => '<p>Saved summary <img src="@@PLUGINFILE@@/guide.png" alt="Guide"></p>',
            'summarytextformat' => FORMAT_MARKDOWN,
        ]);

        $fs = get_file_storage();
        $fs->create_file_from_string([
            'contextid' => $context->id,
            'component' => 'mod_quiz',
            'filearea' => 'summarytext',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => 'guide.png',
        ], 'image-bytes');

        $newcourseid = $this->backup_and_restore($course);
        $restoredquiz = $DB->get_record('quiz', ['course' => $newcourseid], '*', MUST_EXIST);
        $restoredcm = get_coursemodule_from_instance('quiz', $restoredquiz->id, $newcourseid, false, MUST_EXIST);
        $restoredcontext = context_module::instance($restoredcm->id);

        $this->assertSame(0, (int)$restoredquiz->usesummarypage);
        $this->assertSame('<p>Saved summary <img src="@@PLUGINFILE@@/guide.png" alt="Guide"></p>', $restoredquiz->summarytext);
        $this->assertSame((int)FORMAT_MARKDOWN, (int)$restoredquiz->summarytextformat);

        $restoredfile = $fs->get_file($restoredcontext->id, 'mod_quiz', 'summarytext', 0, '/', 'guide.png');
        $this->assertNotFalse($restoredfile);
        $this->assertSame('image-bytes', $restoredfile->get_content());
    }
}
