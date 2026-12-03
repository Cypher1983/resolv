import { everyone } from '../audience.js';

export default [
	{
		id: 'getting-started',
		title: 'Getting started',
		show: everyone,
		blocks: [
			{ p: 'Resolv is where you raise support requests and follow them until they are resolved. Each request is a ticket with its own reference number, such as TKT-00042. You can use Resolv with an account, or without one as a guest.' },
			{ h: 'How a ticket moves along' },
			{ list: [
				'Open: the ticket is with the support team.',
				'Pending: support has replied and is waiting for you. Replying moves the ticket back to Open.',
				'Resolved: support believes the issue is fixed.',
				'Closed: the ticket is finished. You are emailed a link to rate the help you received.',
			] },
			{ tip: 'Replying to a Resolved or Closed ticket reopens it, so there is no need to raise a new ticket for a follow-up on the same problem.' },
			{ h: 'Signing in' },
			{ p: 'Use Sign in at the top of the page with your email address and password. If you have forgotten your password, choose "Forgot your password?" and follow the link that is emailed to you.' },
			{ p: 'When you register, Resolv emails you a verification link. You need to click it before you can use your account. If it does not arrive, check your spam folder or use "Resend Verification Email".' },
			{ img: 'login.png', caption: 'The sign-in page' },
		],
	},
	{
		id: 'without-an-account',
		title: 'Using Resolv without an account',
		show: everyone,
		blocks: [
			{ h: 'Submitting a ticket' },
			{ p: 'The home page has a support form that does not need an account.' },
			{ steps: [
				'Enter your name and email address.',
				'Give the ticket a short subject that sums up the problem.',
				'Choose a category and, if you know it, the system the problem is in. Choosing the system gets your ticket to the right specialist faster.',
				'Describe what you need help with. Include what you expected to happen and what happened instead.',
				'Attach screenshots or documents if they help: up to 5 files of 10 MB each (PDF, Word, Excel, CSV, text and common image formats).',
				'Submit the form. Your reference number is shown on screen and emailed to you.',
			] },
			{ img: 'guest-welcome.png', caption: 'The public support form' },
			{ h: 'Following up on your ticket' },
			{ p: 'Every email Resolv sends you about a ticket has a link to track it. You can also choose Track ticket at the top of any page and enter your reference number with the email address you used.' },
			{ img: 'guest-track.png', caption: 'Looking up a ticket by reference number and email address' },
			{ p: 'Lost your reference number? On the Track ticket page, enter your email address to have the reference numbers of all your tickets emailed to you.' },
			{ p: 'The tracking page shows the ticket status, your original request, any attachments and the conversation with support. Type in the reply box to add information or answer a question.' },
			{ img: 'guest-track-ticket.png', caption: 'Tracking a ticket and replying to support' },
			{ tip: 'Tracking links stop working after a while for security. If an old link no longer opens, look the ticket up again with Track ticket to get a fresh one.' },
			{ h: 'Rating the help you received' },
			{ p: 'When your ticket is closed, the closing email asks "How did we do?". Choose one to five stars and add a comment if you like. The link is valid for 14 days and each ticket can be rated once.' },
			{ h: 'Creating an account later' },
			{ p: 'If you register or sign in with the same email address you used as a guest, your earlier tickets are added to your account automatically and appear under My Tickets.' },
		],
	},
];
