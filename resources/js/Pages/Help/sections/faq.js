import { everyone, signedIn, staff } from '../audience.js';

export default [
	{
		id: 'faq',
		title: 'Frequently asked questions',
		show: everyone,
		blocks: [
			{ h: 'I replied to a closed ticket. What happens now?' },
			{ p: 'The ticket reopens and the support team is told, so there is no need to raise a new one.' },
			{ h: 'My tracking link says it is no longer valid.' },
			{ p: 'Links expire for security. Choose Track ticket and enter your reference number and email address to get a new one.' },
			{ h: 'I did not get my verification email.' },
			{ p: 'Check your spam folder, then use "Resend Verification Email" on the verification screen.' },
			{ h: 'Can I rate a ticket that is still open?' },
			{ p: 'No. The rating link is emailed when the ticket is closed.' },
		],
	},
	{
		id: 'faq-customers',
		title: 'Questions from customers',
		show: (ctx) => signedIn(ctx) && !staff(ctx),
		blocks: [
			{ h: 'Why is my ticket Medium priority?' },
			{ p: 'Every ticket a customer raises starts at Medium. Support can raise it once they have read it, so explain the impact in your description.' },
			{ h: 'Why can I not see my colleague\'s ticket?' },
			{ p: 'You only see your own tickets unless your company has asked for your contact to see all of its tickets. Ask your company\'s main contact or the support team.' },
		],
	},
	{
		id: 'faq-staff',
		title: 'Questions from staff',
		show: staff,
		blocks: [
			{ h: 'Why was a ticket not assigned to anyone?' },
			{ p: 'Either nobody in its team was available, or Resolv could not tell which team it belongs to because it has no system, its category has no team and its customer has no team. Check the Activity timeline on the ticket, then assign it by hand.' },
			{ h: 'Why did the SLA deadline move?' },
			{ p: 'Deadlines move when the priority or customer changes, while the ticket is Pending (the clock is paused), and when an admin changes business hours or holidays.' },
			{ h: 'A ticket belongs to the wrong customer. Can I link it to two?' },
			{ p: 'No. A ticket links to one customer at a time. Linking another customer replaces the previous link.' },
		],
	},
];
