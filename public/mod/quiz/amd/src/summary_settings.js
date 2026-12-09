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

/**
 * Edit the summary of attempt content in a modal.
 *
 * @module mod_quiz/summary_settings
 * @copyright 2026 onwards The Open University
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import ModalForm from 'core_form/modalform';
import {getString} from 'core/str';

const SELECTOR = {
    editButton: '[data-action="edit-summary-content"]',
    preview: '#quiz-summary-page-preview',
};

/**
 * Initialise the summary content editor.
 */
export const init = () => {
    document.querySelectorAll(SELECTOR.editButton).forEach(button => {
        button.addEventListener('click', event => {
            event.preventDefault();
            const modalForm = new ModalForm({
                modalConfig: {
                    title: getString('summarypageeditor', 'quiz'),
                },
                formClass: 'mod_quiz\\form\\summary_editor',
                args: {
                    cmid: button.dataset.cmid,
                },
                saveButtonText: getString('savechanges', 'core'),
                returnFocus: button,
            });

            modalForm.addEventListener(modalForm.events.FORM_SUBMITTED, async(event) => {
                const preview = document.querySelector(SELECTOR.preview);
                if (!preview) {
                    return;
                }
                if (event.detail.hascontent) {
                    preview.innerHTML = event.detail.content;
                    preview.classList.remove('text-muted', 'fst-italic');
                } else {
                    preview.textContent = await getString('summarypageempty', 'quiz');
                    preview.classList.add('text-muted', 'fst-italic');
                }
            });
            modalForm.show();
        });
    });
};
