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
 * Suggests content that may answer a support request while its subject is typed.
 *
 * @module     local_ai_helpdesk/knowledge
 * @copyright  2026 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Templates from 'core/templates';

/** How long typing has to pause before the search starts, in milliseconds. */
const DELAY = 400;

/** The shortest subject searched for. */
const MIN_LENGTH = 3;

/**
 * Show suggestions below the subject of the support form, if the form asks for them.
 *
 * @param {HTMLElement} root the dialogue holding the form.
 */
export const init = (root) => {
    const subject = root.querySelector('#id_subject[data-knowledge]');
    if (!subject || subject.dataset.knowledgeReady) {
        return;
    }
    subject.dataset.knowledgeReady = '1';

    const region = document.createElement('div');
    region.className = 'mb-3';
    region.dataset.region = 'local_ai_helpdesk-knowledge';
    region.setAttribute('aria-live', 'polite');
    (subject.closest('.form-group, .fitem') ?? subject).after(region);

    // The page the dialogue was opened on, as in the id of its body: page-mod-forum-view.
    const pagetype = document.body.id.replace(/^page-/, '');
    let timer = null;
    let searched = '';
    // Counts the searches, so that an answer that arrives after a newer search started is dropped.
    let sequence = 0;

    const search = async() => {
        const text = subject.value.trim();
        if (text === searched) {
            return;
        }
        searched = text;
        const current = ++sequence;
        if (text.length < MIN_LENGTH) {
            region.replaceChildren();
            return;
        }
        try {
            const response = await Promise.resolve(Ajax.call([{
                methodname: 'local_ai_helpdesk_search_knowledge',
                args: {query: text, pagetype},
            }])[0]);
            const {html, js} = await Templates.renderForPromise('local_ai_helpdesk/knowledge_suggestions', {
                results: response.results,
                hasresults: response.results.length > 0,
            });
            if (current === sequence) {
                Templates.replaceNodeContents(region, html, js);
            }
        } catch (error) {
            // Suggestions are a help, not part of the request: when they fail, the form works as before.
            if (current === sequence) {
                region.replaceChildren();
            }
        }
    };

    subject.addEventListener(subject.tagName === 'SELECT' ? 'change' : 'input', () => {
        clearTimeout(timer);
        timer = setTimeout(search, DELAY);
    });
};
