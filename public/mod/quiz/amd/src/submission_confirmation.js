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
 * A javascript module to handle submission confirmation for quiz.
 *
 * @module    mod_quiz/submission_confirmation
 * @copyright 2022 Huong Nguyen <huongnv13@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @since     4.1
 */

import {exception, saveCancelPromise} from 'core/notification';
import Prefetch from 'core/prefetch';
import Templates from 'core/templates';
import {getString} from 'core/str';

const SELECTOR = {
    attemptSubmitButton: '.path-mod-quiz .btn-finishattempt button',
    attemptSubmitForm: 'form#frm-finishattempt',
    // The navigation script clears the Next button's name when using it to change pages.
    directFinishAction: '.path-mod-quiz [name="next"][data-action="submit-attempt"], ' +
        '.path-mod-quiz .endtestlink[data-action="submit-attempt"]',
    attemptForm: 'form#responseform',
};

const TEMPLATES = {
    submissionConfirmation: 'mod_quiz/submission_confirmation',
};

/**
 * Submit the current attempt form to finish the attempt.
 * @returns {boolean} Whether the form submission proceeded.
 */
const submitAttempt = () => {
    const form = document.querySelector(SELECTOR.attemptForm);
    if (!(form instanceof HTMLFormElement)) {
        return false;
    }

    let finishflag = form.querySelector('input[type="hidden"][data-submission-flag="true"]');
    if (!finishflag) {
        finishflag = document.createElement('input');
        finishflag.type = 'hidden';
        finishflag.name = 'finishattempt';
        finishflag.value = '1';
        finishflag.dataset.submissionFlag = 'true';
        form.append(finishflag);
    }

    let submitted = false;
    const onSubmit = (event) => {
        submitted = !event.defaultPrevented;
    };
    form.addEventListener('submit', onSubmit, {once: true});
    try {
        form.requestSubmit();
    } catch {
        submitted = false;
    }
    form.removeEventListener('submit', onSubmit);

    if (!submitted) {
        finishflag.remove();
    }
    return submitted;
};

/**
 * Autosave the current page via AJAX and return the updated unanswered count.
 * @param {int} fallbackUnanswered Fallback unanswered count if autosave fails.
 * @returns {Promise<int>} Updated unanswered question count.
 */
const saveCurrentPageResponses = async(fallbackUnanswered) => {
    const form = document.querySelector(SELECTOR.attemptForm);
    if (!(form instanceof HTMLFormElement)) {
        return fallbackUnanswered;
    }

    if (typeof window.tinyMCE !== 'undefined') {
        window.tinyMCE.triggerSave();
    }

    const formData = new FormData(form);
    formData.set('includecount', '1');

    try {
        const response = await fetch(`${M.cfg.wwwroot}/mod/quiz/autosave.ajax.php`, {
            method: 'POST',
            body: formData,
        });
        if (!response.ok) {
            return fallbackUnanswered;
        }
        const data = await response.json();
        if (data.status === 'OK' && typeof data.unanswered === 'number') {
            return data.unanswered;
        }
    } catch {
        // Fall back to the initial unanswered count if autosave cannot complete.
    }

    return fallbackUnanswered;
};

/**
 * Register events for the standard summary button and direct-submit controls.
 * @param {int} unAnsweredQuestions Total number of unanswered questions.
 * @param {boolean} savebeforeconfirm Whether to autosave current page answers before showing the modal.
 */
const registerEventListeners = (unAnsweredQuestions, savebeforeconfirm) => {
    const summarySubmitAction = document.querySelector(SELECTOR.attemptSubmitButton);
    if (summarySubmitAction) {
        summarySubmitAction.addEventListener('click', async(event) => {
            event.preventDefault();
            if (await showSubmissionConfirmation(unAnsweredQuestions)) {
                summarySubmitAction.closest(SELECTOR.attemptSubmitForm).submit();
            }
        });
    }

    document.addEventListener('click', async(event) => {
        const target = event.target instanceof Element ? event.target : null;
        const finishAction = target?.closest(SELECTOR.directFinishAction);
        if (!finishAction) {
            return;
        }

        event.preventDefault();
        if (finishAction.dataset.submitting === 'true') {
            return;
        }
        finishAction.dataset.submitting = 'true';

        let submitting = false;
        try {
            const count = savebeforeconfirm
                ? await saveCurrentPageResponses(unAnsweredQuestions)
                : unAnsweredQuestions;
            if (await showSubmissionConfirmation(count)) {
                submitting = submitAttempt();
            }
        } finally {
            if (!submitting) {
                delete finishAction.dataset.submitting;
            }
        }
    });
};

/**
 * Display the confirmation dialogue, distinguishing cancellation from errors.
 * @param {int} unAnsweredQuestions Total number of unanswered questions.
 * @returns {Promise<boolean>} Whether submission was confirmed.
 */
const showSubmissionConfirmation = async(unAnsweredQuestions) => {
    try {
        await saveCancelPromise(
            getString('submission_confirmation', 'quiz'),
            Templates.render(TEMPLATES.submissionConfirmation, {
                hasunanswered: unAnsweredQuestions > 0,
                totalunanswered: unAnsweredQuestions
            }),
            getString('submitallandfinish', 'quiz')
        );
        return true;
    } catch (error) {
        if (error instanceof Error) {
            exception(error);
        }
        return false;
    }
};

/**
 * Initialises.
 * @param {int} unAnsweredQuestions Total number of unanswered questions
 * @param {boolean} savebeforeconfirm Whether to autosave current page answers before showing the modal.
 */
export const init = (unAnsweredQuestions, savebeforeconfirm = false) => {
    Prefetch.prefetchStrings('core', ['submit']);
    Prefetch.prefetchStrings('core_admin', ['confirmation']);
    Prefetch.prefetchStrings('quiz', ['submitallandfinish', 'submission_confirmation']);
    Prefetch.prefetchTemplate(TEMPLATES.submissionConfirmation);
    registerEventListeners(unAnsweredQuestions, savebeforeconfirm);
};
