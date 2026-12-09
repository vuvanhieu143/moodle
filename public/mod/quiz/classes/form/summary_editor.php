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

namespace mod_quiz\form;

use cm_info;
use context;
use context_module;
use core_form\dynamic_form;
use html_writer;
use moodle_url;

/**
 * Modal form for editing the quiz summary page content.
 *
 * @package    mod_quiz
 * @copyright  2026 onwards The Open University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class summary_editor extends dynamic_form {
    /** @var cm_info|null Cached course module for the submitted cmid. */
    protected ?cm_info $cm = null;

    /**
     * Define the editor form.
     */
    public function definition(): void {
        $mform = $this->_form;
        $existingclass = $mform->getAttribute('class') ?? '';
        $mform->updateAttributes(['class' => trim($existingclass . ' quiz-summary-editor-form')]);

        $mform->addElement('hidden', 'cmid');
        $mform->setType('cmid', PARAM_INT);

        $context = $this->get_context_for_dynamic_submission();
        $mform->addElement(
            'editor',
            'summarytext_editor',
            get_string('summarypageeditorfield', 'quiz'),
            ['rows' => 12],
            $this->get_editor_options($context)
        );
        $mform->setType('summarytext_editor', PARAM_RAW);
        $mform->addElement(
            'html',
            html_writer::tag('p', get_string('summarypageeditorhelp', 'quiz'), ['class' => 'form-text text-muted small mb-0']),
        );
    }

    /**
     * Get the editor options for this quiz.
     *
     * @param context_module $context Quiz module context.
     * @return array
     */
    protected function get_editor_options(context_module $context): array {
        global $CFG;

        return [
            'subdirs' => true,
            'maxfiles' => EDITOR_UNLIMITED_FILES,
            'maxbytes' => get_user_max_upload_file_size($context, $CFG->maxbytes),
            'context' => $context,
            'noclean' => false,
        ];
    }

    /**
     * Return the submitted course module ID.
     *
     * @return int
     */
    protected function get_cmid(): int {
        return $this->optional_param('cmid', 0, PARAM_INT);
    }

    /**
     * Return the quiz course module for this form submission.
     *
     * @return cm_info
     */
    protected function get_cm(): cm_info {
        if ($this->cm === null) {
            [, $this->cm] = get_course_and_cm_from_cmid($this->get_cmid(), 'quiz');
        }
        return $this->cm;
    }

    /**
     * Get the quiz record for the submitted course module.
     *
     * @return \stdClass
     */
    protected function get_quiz_record(): \stdClass {
        global $DB;

        return $DB->get_record('quiz', ['id' => $this->get_cm()->instance], '*', MUST_EXIST);
    }

    /**
     * Return the module context for the dynamic form.
     *
     * @return context
     */
    protected function get_context_for_dynamic_submission(): context {
        return context_module::instance($this->get_cm()->id);
    }

    /**
     * Ensure the user can manage the quiz.
     */
    protected function check_access_for_dynamic_submission(): void {
        require_capability('mod/quiz:manage', $this->get_context_for_dynamic_submission());
    }

    /**
     * Save the editor content and files.
     *
     * @return array
     */
    public function process_dynamic_submission(): array {
        global $DB;

        $context = $this->get_context_for_dynamic_submission();
        $quiz = $this->get_quiz_record();
        $data = $this->get_data();
        $data->id = $quiz->id;
        $data = file_postupdate_standard_editor(
            $data,
            'summarytext',
            $this->get_editor_options($context),
            $context,
            'mod_quiz',
            'summarytext',
            0,
        );

        $DB->update_record('quiz', (object)[
            'id' => $quiz->id,
            'summarytext' => $data->summarytext,
            'summarytextformat' => $data->summarytextformat,
            'timemodified' => time(),
        ]);

        $quiz->summarytext = $data->summarytext;
        $quiz->summarytextformat = $data->summarytextformat;
        $content = \quiz_format_summary_text($quiz, $context);
        $hascontent = !html_is_blank($content);

        return [
            'preview' => \quiz_summary_text_preview($data->summarytext, $data->summarytextformat),
            'content' => $hascontent ? $content : '',
            'hascontent' => $hascontent,
        ];
    }

    /**
     * Load the saved content into the editor draft area.
     */
    public function set_data_for_dynamic_submission(): void {
        $quiz = $this->get_quiz_record();
        $context = $this->get_context_for_dynamic_submission();
        $editordata = $this->optional_param('summarytext_editor', [], PARAM_RAW);
        $draftitemid = is_array($editordata) ? ($editordata['itemid'] ?? 0) : 0;
        $draftitemid = clean_param($draftitemid, PARAM_INT);
        if ($draftitemid) {
            require_sesskey();
        }
        $editoroptions = $this->get_editor_options($context);
        $text = file_prepare_draft_area(
            $draftitemid,
            $context->id,
            'mod_quiz',
            'summarytext',
            0,
            $editoroptions,
            $quiz->summarytext ?? '',
        );

        $this->set_data((object)[
            'cmid' => $this->get_cmid(),
            'summarytext_editor' => [
                'text' => $text,
                'format' => $quiz->summarytextformat,
                'itemid' => $draftitemid,
            ],
        ]);
    }

    /**
     * Get the page URL used when rendering or submitting the form.
     *
     * @return moodle_url
     */
    protected function get_page_url_for_dynamic_submission(): moodle_url {
        return new moodle_url('/mod/quiz/edit.php', [
            'cmid' => $this->get_cmid(),
        ]);
    }
}
