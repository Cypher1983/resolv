/**
 * Help page content, in page order. Each section lives in ./sections and has:
 *   id       its #anchor
 *   title
 *   show     who sees it (see ./audience.js)
 *   blocks   the body, made of:
 *     { h: 'Subheading' }
 *     { p: 'Paragraph' }
 *     { list: ['item', ...] }
 *     { steps: ['step', ...] }          numbered
 *     { tip: 'Callout' }
 *     { img: 'file.png', caption: '' }  from public/images/help (scripts/help-screenshots.mjs)
 */
import gettingStarted from './sections/getting-started.js';
import customers from './sections/customers.js';
import agents from './sections/agents.js';
import reports from './sections/reports.js';
import admin from './sections/admin.js';
import faq from './sections/faq.js';

export const sections = [
	...gettingStarted,
	...customers,
	...agents,
	...reports,
	...admin,
	...faq,
];
