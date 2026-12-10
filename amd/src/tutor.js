// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Course tutor drawer: asks the question, handles the AI policy and shows answers.
 *
 * Opening, closing and focus handling come from the Bootstrap offcanvas component.
 *
 * @module     aiplacement_coursetutor/tutor
 * @copyright  2026 Antonio Pulido
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {askQuestion} from 'aiplacement_coursetutor/repository';
import Policy from 'core_ai/policy';
import Templates from 'core/templates';
import Notification from 'core/notification';
import {addIconToContainer} from 'core/loadingicon';
import {getString} from 'core/str';

/** Errors the server raises for expected situations, shown inline. */
const KNOWN_ERRORS = ['limitreached', 'examinprogress', 'tutordisabled'];

const SELECTORS = {
    FORM: '[data-region="form"]',
    POLICY: '[data-region="policy"]',
    STATUS: '[data-region="status"]',
    ANSWERS: '[data-region="answers"]',
    REMAINING: '[data-region="remaining"]',
    ACCEPT: '[data-action="accept"]',
    DECLINE: '[data-action="decline"]',
};

/**
 * Show the AI policy and resolve once the user accepts or declines it.
 *
 * Declining is not a dead end: the question is still answered with course passages, and the
 * policy is not shown again until the page is reloaded.
 *
 * @param {HTMLElement} root Drawer element.
 * @returns {Promise<void>}
 */
const confirmPolicy = async(root) => {
    const region = root.querySelector(SELECTORS.POLICY);
    const form = root.querySelector(SELECTORS.FORM);
    const {html, js} = await Templates.renderForPromise('core_ai/policyblock', {});
    Templates.replaceNodeContents(region, html, js);
    form.hidden = true;
    region.querySelector(SELECTORS.ACCEPT)?.focus();

    try {
        await new Promise((resolve, reject) => {
            const listener = (e) => {
                const button = e.target.closest(`${SELECTORS.ACCEPT}, ${SELECTORS.DECLINE}`);
                if (!button) {
                    return;
                }
                e.preventDefault();
                region.removeEventListener('click', listener);
                if (button.matches(SELECTORS.DECLINE)) {
                    root.dataset.policydeclined = '1';
                    resolve();
                    return;
                }
                Policy.acceptPolicy().then(() => {
                    root.dataset.policyaccepted = '1';
                    return resolve();
                }).catch(reject);
            };
            region.addEventListener('click', listener);
        });
    } finally {
        region.replaceChildren();
        form.hidden = false;
    }
};

/**
 * Whether the policy must be shown before this question.
 *
 * @param {HTMLElement} root Drawer element.
 * @returns {Promise<Boolean>}
 */
const needsPolicy = async(root) => {
    if (root.dataset.aiavailable !== '1' || root.dataset.policyaccepted === '1' || root.dataset.policydeclined === '1') {
        return false;
    }
    return !(await Policy.getPolicyStatus(M.cfg.userId));
};

/**
 * Show an error inside the drawer when the server explains it, otherwise use the standard dialog.
 *
 * @param {HTMLElement} root Drawer element.
 * @param {Object} error Error from the web service call.
 */
const showError = (root, error) => {
    if (!KNOWN_ERRORS.includes(error?.errorcode)) {
        Notification.exception(error);
        return;
    }
    const alert = document.createElement('div');
    alert.className = 'alert alert-warning';
    alert.textContent = error.message;
    root.querySelector(SELECTORS.STATUS).replaceChildren(alert);
};

/**
 * Render one answer at the top of the answers list.
 *
 * @param {HTMLElement} root Drawer element.
 * @param {String} question The question asked.
 * @param {Object} response Web service response.
 */
const showAnswer = async(root, question, response) => {
    const {html, js} = await Templates.renderForPromise('aiplacement_coursetutor/answer', {
        question,
        mode: response.mode,
        isai: response.mode === 'ai',
        issearch: response.mode === 'search',
        answer: response.answer,
        hassources: response.sources.length > 0,
        sources: response.sources,
    });
    const answers = root.querySelector(SELECTORS.ANSWERS);
    const wrapper = document.createElement('div');
    answers.prepend(wrapper);
    Templates.replaceNodeContents(wrapper, html, js);
    wrapper.querySelector('[data-region="answer-heading"]')?.focus();

    const remaining = root.querySelector(SELECTORS.REMAINING);
    if (response.remaining >= 0) {
        remaining.textContent = await getString('remainingtoday', 'aiplacement_coursetutor', response.remaining);
        remaining.hidden = false;
    }
};

/**
 * Send the question and show the result.
 *
 * @param {HTMLElement} root Drawer element.
 * @param {HTMLFormElement} form The question form.
 */
const submitQuestion = async(root, form) => {
    const textarea = form.elements.question;
    const question = textarea.value.trim();
    if (!question) {
        textarea.focus();
        return;
    }

    if (await needsPolicy(root)) {
        await confirmPolicy(root);
    }

    const status = root.querySelector(SELECTORS.STATUS);
    const submit = form.querySelector('[type="submit"]');
    submit.disabled = true;
    await addIconToContainer(status);
    status.append(await getString('thinking', 'aiplacement_coursetutor'));

    try {
        const response = await askQuestion(Number(root.dataset.contextid), question);
        status.replaceChildren();
        await showAnswer(root, question, response);
        textarea.value = '';
        return;
    } catch (error) {
        status.replaceChildren();
        showError(root, error);
    } finally {
        submit.disabled = false;
    }
    textarea.focus();
};

/**
 * Initialise the drawer.
 *
 * @param {String} drawerId Id of the drawer element.
 */
export const init = (drawerId) => {
    const root = document.getElementById(drawerId);
    if (!root || root.dataset.initialised) {
        return;
    }
    root.dataset.initialised = '1';

    const form = root.querySelector(SELECTORS.FORM);
    form.addEventListener('submit', (e) => {
        e.preventDefault();
        submitQuestion(root, form).catch(Notification.exception);
    });
    form.elements.question.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) {
            e.preventDefault();
            form.requestSubmit();
        }
    });
    root.addEventListener('shown.bs.offcanvas', () => form.elements.question.focus());
};
