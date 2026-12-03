import { allowed } from '../audience.js';

export default [
	{
		id: 'reports',
		title: 'Reports',
		show: allowed('reports.view'),
		blocks: [
			{ p: 'Reports shows how support is performing over a period. Admins see every ticket; agents see the tickets owned by their own teams.' },
			{ img: 'reports.png', caption: 'The Reports page' },
			{ h: 'Choosing what to report on' },
			{ p: 'Pick a date range (this month so far by default) and, if you like, a customer, team, agent or priority. All the figures, charts and tables below follow your choice.' },
			{ h: 'What it shows' },
			{ list: [
				'Summary: tickets created and resolved, tickets open now and how many are past their deadline, SLA compliance, average resolution time in business hours, and the average customer rating.',
				'Charts: tickets created against tickets resolved, and SLA compliance, per week (or per month for longer periods).',
				'Breakdowns by priority, customer, team and agent. Click a row to open the matching tickets.',
				'Open tickets past their deadline, most overdue first.',
			] },
			{ tip: 'Every table has an export button that downloads it as a CSV file to open in Excel.' },
		],
	},
];
