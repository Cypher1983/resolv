#!/usr/bin/env node
/**
 * Builds Resolv_User_Manual.docx from the in-app help page, so the two never drift apart.
 *
 *   node scripts/user-manual.mjs [output.docx]
 *
 * Text and screenshots come from resources/js/Pages/Help (the sections shown at /help) and
 * public/images/help. A manual is not filtered by role, so every section is included with a
 * line saying who it is for. Two reference tables that only the manual has follow the help
 * sections; keep them in step with app/Notifications and database/seeders/PermissionSeeder.php.
 */
import { existsSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import {
    AlignmentType,
    BorderStyle,
    Document,
    ImageRun,
    LevelFormat,
    Packer,
    Paragraph,
    ShadingType,
    Table,
    TableCell,
    TableRow,
    TextRun,
    WidthType,
} from 'docx';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const output = process.argv[2] ?? join(root, 'Resolv_User_Manual.docx');
const imageDir = join(root, 'public', 'images', 'help');

const { sections } = await import(pathToFileURL(join(root, 'resources/js/Pages/Help/content.js')).href);

// --- Who each section is for -------------------------------------------------------------

// The Agent role's default permissions (database/seeders/PermissionSeeder.php).
const AGENT_PERMISSIONS = [
    'tickets.view', 'tickets.create', 'tickets.update', 'tickets.link-customer',
    'customers.view', 'customers.create', 'customers.update',
    'categories.view', 'categories.create', 'categories.update',
    'reports.view',
];

const readers = {
    guests: { user: null, isStaff: false, can: () => false },
    customers: { user: { role: 'customer' }, isStaff: false, can: () => false },
    agents: { user: { role: 'agent' }, isStaff: true, can: (p) => AGENT_PERMISSIONS.includes(p) },
    administrators: { user: { role: 'admin' }, isStaff: true, can: () => true },
};

function audience(section) {
    const who = Object.keys(readers).filter((name) => section.show(readers[name]));
    const key = who.join(',');

    return {
        'guests,customers,agents,administrators': 'For everyone',
        'customers,agents,administrators': 'For everyone who is signed in',
        'customers': 'For customers',
        'agents,administrators': 'For agents and administrators',
        'administrators': 'For administrators',
    }[key] ?? `For ${who.join(' and ')}`;
}

// --- Look: matches the original manual (Word's classic Cambria/Calibri theme) -----------

const ACCENT = '4F81BD';
const TEXT_WIDTH = 8640; // US Letter less 1.25" margins, in twentieths of a point

const styles = {
    default: {
        document: { run: { font: 'Calibri', size: 22 }, paragraph: { spacing: { after: 200, line: 276 } } },
        title: { run: { font: 'Cambria', size: 52, color: '17365D' }, paragraph: { spacing: { before: 0, after: 300, line: 240 }, keepNext: true } },
        heading1: { run: { font: 'Cambria', size: 28, bold: true, color: '365F91' }, paragraph: { spacing: { before: 480, after: 80 }, keepNext: true, keepLines: true } },
        heading2: { run: { font: 'Cambria', size: 26, bold: true, color: ACCENT }, paragraph: { spacing: { before: 200, after: 80 }, keepNext: true, keepLines: true } },
    },
};

const numbering = {
    config: [
        {
            reference: 'bullets',
            levels: [{ level: 0, format: LevelFormat.BULLET, text: '•', alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: 720, hanging: 360 } } } }],
        },
        {
            reference: 'steps',
            levels: [{ level: 0, format: LevelFormat.DECIMAL, text: '%1.', alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: 720, hanging: 360 } } } }],
        },
    ],
};

// --- Building blocks ---------------------------------------------------------------------

const text = (value) => new Paragraph({ children: [new TextRun(value)] });
const heading = (value, level) => new Paragraph({ heading: level, children: [new TextRun(value)] });

let stepLists = 0;

function block(item) {
    if (item.h) return [heading(item.h, 'Heading2')];
    if (item.p) return [text(item.p)];

    if (item.list) {
        return item.list.map((entry, i) => new Paragraph({
            numbering: { reference: 'bullets', level: 0 },
            spacing: { after: i === item.list.length - 1 ? 200 : 60 },
            children: [new TextRun(entry)],
        }));
    }

    if (item.steps) {
        const instance = ++stepLists; // a new instance restarts the numbering at 1
        return item.steps.map((entry, i) => new Paragraph({
            numbering: { reference: 'steps', level: 0, instance },
            spacing: { after: i === item.steps.length - 1 ? 200 : 60 },
            children: [new TextRun(entry)],
        }));
    }

    if (item.tip) {
        return [new Paragraph({
            shading: { type: ShadingType.CLEAR, fill: 'FEF3C7', color: 'auto' },
            border: { left: { style: BorderStyle.SINGLE, size: 24, color: 'F59E0B', space: 8 } },
            indent: { left: 160 },
            children: [new TextRun({ text: 'Tip: ', bold: true }), new TextRun(item.tip)],
        })];
    }

    if (item.img) {
        const file = join(imageDir, item.img);
        if (!existsSync(file)) {
            throw new Error(`Missing screenshot ${item.img}: run node scripts/help-screenshots.mjs`);
        }

        // Screenshots are 1280 x 800; show them at the full 6" text width.
        return [
            new Paragraph({
                alignment: AlignmentType.CENTER,
                keepNext: true,
                spacing: { before: 120, after: 60 },
                children: [new ImageRun({ type: 'png', data: readFileSync(file), transformation: { width: 576, height: 360 }, altText: { name: item.img, description: item.caption, title: item.caption } })],
            }),
            new Paragraph({
                alignment: AlignmentType.CENTER,
                spacing: { after: 240 },
                children: [new TextRun({ text: item.caption, italics: true, size: 18, color: '595959' })],
            }),
        ];
    }

    throw new Error(`Unknown help block: ${JSON.stringify(item)}`);
}

function table(widths, rows) {
    const border = { style: BorderStyle.SINGLE, size: 8, color: ACCENT };
    const borders = { top: border, bottom: border, left: border, right: border, insideHorizontal: border, insideVertical: border };

    return new Table({
        width: { size: TEXT_WIDTH, type: WidthType.DXA },
        columnWidths: widths,
        borders,
        rows: rows.map((cells, r) => new TableRow({
            tableHeader: r === 0,
            cantSplit: true,
            children: cells.map((value, c) => new TableCell({
                width: { size: widths[c], type: WidthType.DXA },
                margins: { top: 60, bottom: 60, left: 108, right: 108 },
                shading: r === 0 ? { type: ShadingType.CLEAR, fill: 'DBE5F1', color: 'auto' } : undefined,
                children: [new Paragraph({
                    spacing: { after: 0, line: 240 },
                    children: [new TextRun({ text: value, bold: r === 0 || c === 0, size: 20 })],
                })],
            })),
        })),
    });
}

// --- Reference material only the manual has ---------------------------------------------

const notifications = [
    ['Event', 'Who is notified', 'How'],
    ['New ticket', 'All admins, and the ticket\'s team when nobody could be assigned', 'Email + bell'],
    ['Ticket received', 'The requester', 'Email (+ bell for registered users)'],
    ['Ticket assigned', 'The new assignee', 'Email + bell'],
    ['Ticket taken off your queue', 'The previous assignee', 'Email + bell'],
    ['Priority changed', 'The assignee', 'Email'],
    ['Reply posted', 'Staff reply: the requester. Customer reply or internal note: the assignee', 'Email'],
    ['Ticket reopened by a reply', 'The assignee, or all admins if nobody is assigned', 'Email'],
    ['Ticket linked to a customer', 'Everyone in that customer\'s teams', 'Email + bell'],
    ['SLA warning (80% of the time used)', 'The assignee; else the team\'s available members; else all admins', 'Email + bell'],
    ['SLA breached', 'The assignee; else the team\'s available members; else all admins', 'Email + bell'],
    ['Escalation', 'The team leads, or all admins if the team has none', 'Email + bell'],
    ['Reminder: no reply from support', 'The assignee; else the team\'s available members; else all admins', 'Email + bell'],
    ['Reminder: waiting for your reply', 'The requester', 'Email'],
    ['Ticket resolved automatically', 'The requester', 'Email'],
    ['Ticket closed', 'The requester', 'Email, with the rating link'],
    ['Your ticket references', 'Whoever asks on the Track ticket page', 'Email'],
    ['Monthly customer report', 'The customer\'s default contact (or the customer\'s email)', 'Email with a PDF'],
];

const permissions = [
    ['Area', 'Admin', 'Agent', 'Customer'],
    ['Tickets', 'Everything, including delete', 'View, create, update, link to a customer', 'Their own tickets (and view their company\'s, if allowed)'],
    ['Customers and contacts', 'Everything', 'View, create, update', 'No access'],
    ['Categories', 'Everything', 'View, create, update', 'No access'],
    ['Reports', 'All teams', 'Their own teams', 'No access'],
    ['Users', 'Everything', 'No access', 'No access'],
    ['Teams', 'Everything', 'No access', 'No access'],
    ['Priorities', 'Everything', 'No access', 'No access'],
    ['Systems', 'Everything', 'No access', 'No access'],
    ['API keys', 'Everything', 'No access', 'No access'],
    ['Business hours, holidays and reminders', 'View and change', 'No access', 'No access'],
    ['Roles and permissions', 'View; change the Agent role', 'No access', 'No access'],
];

// --- Assemble ----------------------------------------------------------------------------

const children = [
    new Paragraph({
        heading: 'Title',
        border: { bottom: { style: BorderStyle.SINGLE, size: 8, color: ACCENT, space: 4 } },
        children: [new TextRun('Resolv — User Manual')],
    }),
    text('A guide to using the Resolv helpdesk platform, covering every role: guests without an account, customers, support agents and administrators.'),
    new Paragraph({ children: [new TextRun({ text: 'This manual matches the Help page in Resolv (choose Help in the sidebar, or go to /help), which shows each person only the parts that apply to them.', italics: true, color: '595959' })] }),
];

let number = 0;

for (const section of sections) {
    children.push(heading(`${++number}. ${section.title}`, 'Heading1'));
    children.push(new Paragraph({ spacing: { after: 160 }, children: [new TextRun({ text: audience(section), italics: true, color: '595959' })] }));
    section.blocks.forEach((item) => children.push(...block(item)));
}

children.push(heading(`${++number}. Notifications reference`, 'Heading1'));
children.push(new Paragraph({ spacing: { after: 160 }, children: [new TextRun({ text: 'For everyone', italics: true, color: '595959' })] }));
children.push(text('What sends a notification, who receives it, and how. "Bell" is the notification bell in the header, for signed-in users. Team-wide alerts skip members who are marked away.'));
children.push(table([2600, 3840, 2200], notifications));

children.push(heading(`${++number}. Roles and permissions`, 'Heading1'));
children.push(new Paragraph({ spacing: { after: 160 }, children: [new TextRun({ text: 'For administrators', italics: true, color: '595959' })] }));
children.push(text('What each role can do by default. Admins can change the Agent role\'s permissions on the Roles & Permissions page; the Admin role always has every permission.'));
children.push(table([2160, 2160, 2160, 2160], permissions));

const doc = new Document({
    creator: 'Resolv',
    title: 'Resolv — User Manual',
    description: 'Generated by scripts/user-manual.mjs from the in-app help page.',
    styles,
    numbering,
    sections: [{
        properties: { page: { size: { width: 12240, height: 15840 }, margin: { top: 1440, right: 1800, bottom: 1440, left: 1800 } } },
        children,
    }],
});

writeFileSync(output, await Packer.toBuffer(doc));
console.log(`Wrote ${output}`);
