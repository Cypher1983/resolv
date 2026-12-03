import { signedIn } from '../audience.js';

export default [
	{
		id: 'your-tickets',
		title: 'Your tickets',
		show: signedIn,
		blocks: [
			{ h: 'Dashboard' },
			{ p: 'After you sign in you land on the dashboard. It counts your tickets by status, shows how many were created over the last week and lists your most recent tickets.' },
			{ img: 'customer-dashboard.png', caption: 'The dashboard for a customer' },
			{ h: 'Finding a ticket' },
			{ p: 'My Tickets lists the tickets you can see. Click a status card at the top to show only that status. Search by subject or reference number, or filter by priority, category or system, then choose Apply.' },
			{ img: 'customer-tickets.png', caption: 'My Tickets, with the status cards and filters' },
			{ h: 'Raising a new ticket' },
			{ steps: [
				'Choose New Ticket in the sidebar.',
				'Give the ticket a short subject and describe the problem: what you were doing, what you expected and what happened instead.',
				'Choose a category and the system the problem is in. The list only shows the systems your company uses.',
				'Attach screenshots or documents if they help: up to 5 files of 10 MB each.',
				'Choose Create Ticket. You can follow the ticket from My Tickets, and you are emailed when support replies.',
			] },
			{ img: 'customer-new-ticket.png', caption: 'Raising a new ticket' },
			{ tip: 'Tickets you raise start at Medium priority. If yours is more urgent, say so in the description and support will raise the priority.' },
			{ h: 'Replying and closing' },
			{ p: 'Open a ticket to see the full conversation. Type in the reply box and attach files if needed. When support has asked you a question the ticket shows as Pending; your reply moves it back to Open.' },
			{ p: 'Replying to a Resolved or Closed ticket reopens it and lets the support team know. You can also change the status of your own tickets yourself, for example to close one you no longer need.' },
			{ img: 'customer-ticket.png', caption: 'A ticket from the customer\'s side' },
			{ h: 'Tickets from your colleagues' },
			{ p: 'You normally see only the tickets you raised. Your company can ask for your contact to be allowed to see all of its tickets. You can then open your colleagues\' tickets to follow them, but only the person who raised a ticket can reply to it or change its status.' },
			{ h: 'Your profile' },
			{ p: 'Click your initials in the top-right corner to open your profile. There you can change your name, email address and password, or delete your account.' },
			{ img: 'profile.png', caption: 'The profile page' },
		],
	},
];
