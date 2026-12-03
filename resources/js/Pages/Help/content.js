/**
 * Help page content.
 *
 * Each section has an `id` (its #anchor), a `title`, a `show(ctx)` filter and `blocks`.
 * ctx is { user, isStaff, can(permission) }; user is null for visitors who are not signed in.
 * Hiding a section is for relevance only: none of this text is secret.
 *
 * Block types:
 *   { h: 'Subheading' }
 *   { p: 'Paragraph' }
 *   { list: ['item', ...] }
 *   { steps: ['step', ...] }       numbered
 *   { tip: 'Callout' }
 *   { img: 'file.png', caption: '' }  from public/images/help (scripts/help-screenshots.mjs)
 */

export const everyone = () => true;
export const signedIn = ({ user }) => !!user;
export const staff = ({ isStaff }) => isStaff;
export const allowed = (permission) => ({ can }) => can(permission);

export const sections = [
	{
		id: 'getting-started',
		title: 'Getting started',
		show: everyone,
		blocks: [
			{ p: 'Resolv is where you raise support requests and follow them until they are resolved. Each request is a ticket with its own reference number, such as TKT-00042.' },
		],
	},
];
