import { allowed } from '../audience.js';

export default [
	{
		id: 'admin-users-teams',
		title: 'Admin: users and teams',
		show: (ctx) => allowed('users.view')(ctx) || allowed('teams.view')(ctx),
		blocks: [
			{ h: 'Users' },
			{ p: 'Create accounts for agents and admins here; customers usually register themselves. Give each user a role, the teams they belong to and their supported applications: new tickets for those systems go to them ahead of other team members. Leave the password empty when editing to keep the current one. You can also mark someone as away while they are on leave.' },
			{ img: 'admin-users.png', caption: 'Admin: Users' },
			{ h: 'Teams' },
			{ p: 'A team is a group of agents that owns tickets. An agent can be in several teams. Mark one or more members as team lead: leads receive escalations for the team\'s tickets. Link a team to the customers it looks after.' },
			{ img: 'admin-teams.png', caption: 'Admin: Teams' },
		],
	},
	{
		id: 'admin-ticket-setup',
		title: 'Admin: categories, priorities and systems',
		show: (ctx) => ['categories.view', 'priorities.view', 'applications.view'].some((p) => allowed(p)(ctx)),
		blocks: [
			{ h: 'Categories' },
			{ p: 'Categories describe what a ticket is about. Give a category a team to route its tickets to that team when the ticket has no system.' },
			{ img: 'admin-categories.png', caption: 'Admin: Categories' },
			{ h: 'Priorities' },
			{ p: 'Each priority has a colour and a time to resolve in business hours: this is its SLA target. A priority that tickets still use cannot be deleted.' },
			{ tip: 'Tickets from customers and guests always start at the priority named Medium, so keep a priority with exactly that name.' },
			{ img: 'admin-priorities.png', caption: 'Admin: Priorities' },
			{ h: 'Systems' },
			{ p: 'Systems are the products or applications you support. Give a system a team so its tickets go straight to the specialists. Only active systems can be chosen on new tickets.' },
			{ img: 'admin-systems.png', caption: 'Admin: Systems' },
		],
	},
	{
		id: 'admin-sla',
		title: 'Admin: business hours, holidays and reminders',
		show: allowed('sla-settings.view'),
		blocks: [
			{ p: 'This page controls when the SLA clock runs and when reminders and escalations are sent. Saving recalculates the deadlines of open tickets.' },
			{ list: [
				'Business hours: the opening and closing time of each weekday, and the timezone. If no day has hours set, the clock runs around the clock.',
				'Reminders and escalation: how many days before agents and customers are reminded, how long a reminder can be ignored, how many business hours a ticket can stay unassigned, and how many days before unanswered tickets are resolved and resolved tickets are closed. Set a value to 0 to turn that step off.',
				'Public holidays: days the clock does not count. Tick "Every year" for holidays on the same date each year; holidays that move, like Easter, need a date for each year.',
			] },
			{ img: 'admin-sla.png', caption: 'Admin: business hours, holidays and reminders' },
			{ tip: 'The SLA hours themselves are set per priority on the Priorities page, and per customer on the Customers page.' },
		],
	},
	{
		id: 'admin-customers',
		title: 'Admin: customers and monthly reports',
		show: allowed('customers.view'),
		blocks: [
			{ p: 'A customer is a company or individual you support. Each customer has:' },
			{ list: [
				'Contacts. One is the default contact, who receives the monthly report. Tick "Should view all tickets" to let a contact see every ticket of their company.',
				'The systems the customer uses. These are the only systems their users can choose on new tickets.',
				'Optional SLA hours per priority, which replace the priority\'s normal target for this customer.',
				'Monthly report settings.',
			] },
			{ img: 'admin-customers.png', caption: 'Admin: Customers' },
			{ h: 'Monthly customer reports' },
			{ p: 'Each month Resolv emails the customer\'s default contact a PDF report on the previous month: the summary figures, SLA by priority, the tickets resolved and those still open. Choose the day of the month it is sent (1 to 28), or untick it to turn the report off for that customer.' },
			{ p: 'Use the Report button on a customer to preview the PDF for any past month, or to send it now.' },
		],
	},
	{
		id: 'admin-api-keys',
		title: 'Admin: API keys',
		show: allowed('api-keys.view'),
		blocks: [
			{ p: 'API keys let other systems create tickets in Resolv, for example the support form on a client\'s website.' },
			{ list: [
				'Application key: belongs to one system and lets that system\'s website create tickets.',
				'Integration key: for monitoring tools and other integrations. Tick only the access it needs.',
			] },
			{ tip: 'The key is shown only once, when you create it. Copy it straight away; if it is lost, create a new one.' },
			{ p: 'Revoke a key to stop it working while keeping it in the list, or delete it to remove it. The Last used column shows whether a key is still in use. Developers can find the technical details in docs/api/ticket-intake.md.' },
			{ img: 'admin-api-keys.png', caption: 'Admin: API keys' },
		],
	},
	{
		id: 'admin-roles',
		title: 'Admin: roles and permissions',
		show: allowed('roles.view'),
		blocks: [
			{ p: 'Resolv has three roles: Admin, Agent and Customer. The Admin role always has every permission. You can choose which permissions the Agent role has; changes apply to every agent straight away.' },
			{ img: 'admin-roles.png', caption: 'Admin: Roles and permissions' },
		],
	},
];
